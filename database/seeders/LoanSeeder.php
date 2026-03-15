<?php

namespace Database\Seeders;

use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Payment;
use App\Models\User;
use App\Services\LoanService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class LoanSeeder extends Seeder
{
    public function run(): void
    {
        $members = User::where('role', 'member')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $loanCount = 0;

        // Skenario beragam: [user_idx, principal, rate, tenor, targetStatus, bulan_lalu]
        $scenarios = [
            [0,  5000000,  0.5,  12, 'active',    10],
            [0,  3000000,  0.5,   6, 'completed',  8],
            [1,  10000000, 0.75, 24, 'active',    14],
            [1,  2000000,  0.5,   3, 'completed',  5],
            [2,  7500000,  0.5,  18, 'overdue',   20],
            [2,  1500000,  0.5,   3, 'completed',  6],
            [3,  15000000, 1.0,  36, 'active',     8],
            [4,  4000000,  0.5,  12, 'active',     6],
            [4,  2500000,  0.5,   6, 'overdue',    9],
            [5,  20000000, 0.75, 48, 'active',    12],
            [6,  6000000,  0.5,  12, 'pending',    0],
            [7,  8000000,  0.75, 24, 'active',    18],
            [7,  3000000,  0.5,   6, 'completed',  7],
            [8,  5000000,  0.5,  12, 'overdue',   15],
            [9,  12000000, 0.75, 36, 'active',    10],
            [10, 4500000,  0.5,   9, 'active',     5],
            [11, 2000000,  0.5,   6, 'pending',    0],
            [12, 9000000,  0.75, 24, 'active',    20],
            [13, 3500000,  0.5,  12, 'defaulted', 30],
            [14, 6000000,  0.5,  18, 'active',     9],
        ];

        foreach ($scenarios as [$idx, $principal, $rate, $tenor, $targetStatus, $bulanLalu]) {
            if (!isset($members[$idx])) continue;

            $user = $members[$idx];

            // Buat pinjaman
            $loan = LoanService::createLoan(
                userId:       $user->id,
                amount:       $principal,
                tenorMonths:  $tenor,
                interestRate: $rate,
            );

            // Pending — tidak perlu proses lebih lanjut
            if ($targetStatus === 'pending') {
                $loanCount++;
                continue;
            }

            // Approve
            $approvedAt = now()->subMonths($bulanLalu);
            LoanService::approveLoan($loan->id, 1);

            $loan->update(['approved_at' => $approvedAt]);

            // Update due_date angsuran agar realistis
            $installments = $loan->installments()->orderBy('installment_number')->get();
            foreach ($installments as $i => $inst) {
                $inst->update([
                    'due_date' => $approvedAt->copy()->addMonths($i + 1)->toDateString()
                ]);
            }

            // Proses pembayaran sesuai target status
            match ($targetStatus) {
                'completed' => $this->settleAll($loan, $approvedAt, $tenor),
                'defaulted' => $this->settlePartialAndDefault($loan, $approvedAt),
                'overdue'   => $this->settlePartialAndOverdue($loan, $approvedAt, $bulanLalu),
                'active'    => $this->settlePartial($loan, $approvedAt, $bulanLalu, $tenor),
                default     => null,
            };

            $loanCount++;
        }

        $this->command->info("✅ LoanSeeder: {$loanCount} pinjaman created (active/overdue/completed/pending/defaulted)");
    }

    /*
    |--------------------------------------------------------------------------
    | Lunas semua angsuran
    |--------------------------------------------------------------------------
    */
    private function settleAll(Loan $loan, Carbon $approvedAt, int $tenor): void
    {
        $installments = $loan->installments()->orderBy('installment_number')->get();

        foreach ($installments as $i => $inst) {
            $payDate = $approvedAt->copy()->addMonths($i + 1)->subDays(rand(0, 5));

            $inst->update([
                'paid_principal' => $inst->principal_amount,
                'paid_interest'  => $inst->interest_amount,
                'status'         => LoanInstallment::STATUS_PAID,
                'paid_at'        => $payDate,
            ]);

            Payment::create([
                'loan_id'             => $loan->id,
                'loan_installment_id' => $inst->id,
                'user_id'             => $loan->user_id,
                'payment_type'        => 'installment',
                'amount'              => $inst->total_amount,
                'payment_date'        => $payDate->toDateString(),
                'paid_at'             => $payDate,
                'processed_by'        => 1,
            ]);
        }

        $loan->update([
            'remaining_principal' => 0,
            'remaining_interest'  => 0,
            'status'              => Loan::STATUS_COMPLETED,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Bayar 3 bulan, sisanya macet
    |--------------------------------------------------------------------------
    */
    private function settlePartialAndDefault(Loan $loan, Carbon $approvedAt): void
    {
        $this->payNInstallments($loan, 3, $approvedAt);
        $loan->refresh();
        $loan->recalculateRemaining();
        $loan->update(['status' => Loan::STATUS_DEFAULTED]);
    }

    /*
    |--------------------------------------------------------------------------
    | Bayar beberapa bulan, sisanya overdue
    |--------------------------------------------------------------------------
    */
    private function settlePartialAndOverdue(Loan $loan, Carbon $approvedAt, int $bulanLalu): void
    {
        $paid = max(1, $bulanLalu - rand(2, 4));
        $this->payNInstallments($loan, $paid, $approvedAt);

        $loan->installments()
            ->whereIn('status', [LoanInstallment::STATUS_UNPAID, LoanInstallment::STATUS_PARTIAL])
            ->where('due_date', '<', now()->toDateString())
            ->update(['status' => LoanInstallment::STATUS_OVERDUE]);

        $loan->refresh();
        $loan->recalculateRemaining();
        $loan->update(['status' => Loan::STATUS_OVERDUE]);
    }

    /*
    |--------------------------------------------------------------------------
    | Bayar sesuai bulan berjalan (active)
    |--------------------------------------------------------------------------
    */
    private function settlePartial(Loan $loan, Carbon $approvedAt, int $bulanLalu, int $tenor): void
    {
        $shouldPay = min($bulanLalu, $tenor - 1);
        if ($shouldPay <= 0) return;

        $this->payNInstallments($loan, $shouldPay, $approvedAt);
        $loan->refresh();
        $loan->recalculateRemaining();
        LoanService::updateLoanStatus($loan);
    }

    /*
    |--------------------------------------------------------------------------
    | Helper: bayar N angsuran pertama
    |--------------------------------------------------------------------------
    */
    private function payNInstallments(Loan $loan, int $n, Carbon $approvedAt): void
    {
        $installments = $loan->installments()
            ->orderBy('installment_number')
            ->limit($n)
            ->get();

        foreach ($installments as $i => $inst) {
            $payDate = $approvedAt->copy()->addMonths($i + 1)->subDays(rand(0, 5));

            $inst->update([
                'paid_principal' => $inst->principal_amount,
                'paid_interest'  => $inst->interest_amount,
                'status'         => LoanInstallment::STATUS_PAID,
                'paid_at'        => $payDate,
            ]);

            Payment::create([
                'loan_id'             => $loan->id,
                'loan_installment_id' => $inst->id,
                'user_id'             => $loan->user_id,
                'payment_type'        => 'installment',
                'amount'              => $inst->total_amount,
                'payment_date'        => $payDate->toDateString(),
                'paid_at'             => $payDate,
                'processed_by'        => 1,
            ]);
        }
    }
}