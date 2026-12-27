<?php

namespace App\Services;

use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Services\Ledger\LedgerPosting;
use App\Services\Loan\LoanScheduleCalculator;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Siklus hidup pinjaman: simulasi → pengajuan → persetujuan (jadwal dikunci) → sinkron status.
 * Pembayaran & pelunasan ada di App\Services\Loan\RepaymentService.
 */
class LoanService
{
    /*
    |--------------------------------------------------------------------------
    | SIMULASI — sumber tunggal hitungan (dipakai form, API simulasi, dan approve)
    |--------------------------------------------------------------------------
    */
    public static function simulate(int $principal, float $monthlyRatePercent, int $tenorMonths): array
    {
        $calculator = LoanScheduleCalculator::fromConfig();

        return $calculator->build(
            $principal,
            $tenorMonths,
            LoanScheduleCalculator::totalJasa($principal, $monthlyRatePercent, $tenorMonths)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PENGAJUAN
    |--------------------------------------------------------------------------
    */
    public static function createLoan(
        int $userId,
        int|float $amount,
        int $tenorMonths,
        float $interestRate
    ): Loan {
        $principal = (int) round($amount);
        $schedule  = self::simulate($principal, $interestRate, $tenorMonths);

        return Loan::create([
            'user_id'             => $userId,
            'principal'           => $principal,
            'tenor_months'        => $tenorMonths,
            'interest_rate'       => $interestRate,
            'total_interest'      => $schedule['total_interest'],
            'total_payable'       => $schedule['total_payable'],
            'rounding_adjustment' => $schedule['rounding_adjustment'],
            'remaining_principal' => $principal,
            'remaining_interest'  => $schedule['total_interest'],
            'status'              => Loan::STATUS_PENDING,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | PERSETUJUAN — jadwal angsuran dibuat SEKALI di sini dan dikunci
    |--------------------------------------------------------------------------
    */
    public static function approveLoan(int $loanId, ?int $adminId = null): Loan
    {
        return DB::transaction(function () use ($loanId, $adminId) {

            $loan = Loan::lockForUpdate()->findOrFail($loanId);

            if ($loan->status !== Loan::STATUS_PENDING) {
                return $loan;
            }

            $approvedAt = Carbon::now();

            $loan->update([
                'status'      => Loan::STATUS_ACTIVE,
                'approved_by' => $adminId,
                'approved_at' => $approvedAt,
            ]);

            // Pencairan = Dr Piutang, Cr Kas (idempoten per pinjaman).
            LedgerPosting::loanDisbursed($loan);

            if ($loan->installments()->exists()) {
                return $loan;
            }

            // Hitung ulang dengan konfigurasi saat persetujuan, lalu kunci.
            $schedule = self::simulate(
                (int) $loan->principal,
                (float) $loan->interest_rate,
                (int) $loan->tenor_months
            );

            $loan->update([
                'total_interest'      => $schedule['total_interest'],
                'total_payable'       => $schedule['total_payable'],
                'rounding_adjustment' => $schedule['rounding_adjustment'],
                'remaining_principal' => $schedule['principal'],
                'remaining_interest'  => $schedule['total_interest'],
            ]);

            $now  = Carbon::now();
            $rows = [];

            foreach ($schedule['installments'] as $row) {
                $rows[] = [
                    'loan_id'            => $loan->id,
                    'installment_number' => $row['no'],
                    'due_date'           => $approvedAt->copy()->addMonthsNoOverflow($row['no'])->toDateString(),
                    'principal_amount'   => $row['principal'],
                    'interest_amount'    => $row['interest'],
                    'total_amount'       => $row['total'],
                    'paid_principal'     => 0,
                    'paid_interest'      => 0,
                    'penalty_amount'     => 0,
                    'status'             => LoanInstallment::STATUS_UNPAID,
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ];
            }

            LoanInstallment::insert($rows);

            return $loan->refresh();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | SINKRON STATUS — satu-satunya tempat status angsuran & pinjaman dihitung
    |--------------------------------------------------------------------------
    */
    public static function syncState(Loan $loan, ?Carbon $today = null): Loan
    {
        $loan->refresh();

        if (in_array($loan->status, [Loan::STATUS_PENDING, Loan::STATUS_REJECTED], true)) {
            return $loan;
        }

        $today = ($today ?? Carbon::today())->toDateString();

        // Belum lunas & lewat jatuh tempo → overdue.
        $loan->installments()
            ->whereIn('status', [
                LoanInstallment::STATUS_UNPAID,
                LoanInstallment::STATUS_PARTIAL,
                LoanInstallment::STATUS_OVERDUE,
            ])
            ->whereDate('due_date', '<', $today)
            ->update(['status' => LoanInstallment::STATUS_OVERDUE]);

        // Overdue yang ternyata belum jatuh tempo (mis. tanggal digeser) → kembalikan.
        $loan->installments()
            ->where('status', LoanInstallment::STATUS_OVERDUE)
            ->whereDate('due_date', '>=', $today)
            ->update([
                'status' => DB::raw(
                    "CASE WHEN paid_principal + paid_interest > 0 THEN 'partial' ELSE 'unpaid' END"
                ),
            ]);

        $total = $loan->installments()->count();
        $open  = $loan->installments()->where('status', '!=', LoanInstallment::STATUS_PAID)->count();

        if ($total === 0) {
            return $loan;
        }

        if ($open === 0) {
            $loan->status       = Loan::STATUS_COMPLETED;
            $loan->completed_at = $loan->completed_at ?? Carbon::now();
        } elseif ($loan->status === Loan::STATUS_DEFAULTED) {
            // macet ditetapkan manual — tidak diubah otomatis
        } elseif ($loan->installments()->where('status', LoanInstallment::STATUS_OVERDUE)->exists()) {
            $loan->status = Loan::STATUS_OVERDUE;
        } else {
            $loan->status = Loan::STATUS_ACTIVE;
        }

        $loan->save();

        return $loan;
    }

    /** Alias lama (dipakai seeder). */
    public static function updateLoanStatus(Loan $loan): Loan
    {
        return self::syncState($loan);
    }

    /** Alias lama. */
    public static function checkOverdueInstallments(Loan $loan): Loan
    {
        return self::syncState($loan);
    }
}
