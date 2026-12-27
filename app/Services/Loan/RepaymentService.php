<?php

namespace App\Services\Loan;

use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Services\Ledger\LedgerPosting;
use App\Services\LoanService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * SATU-SATUNYA jalur pembayaran angsuran dan pelunasan dipercepat.
 * Semua operasi atomik (DB transaction + row lock) dan integer Rupiah.
 */
class RepaymentService
{
    public function __construct(
        private readonly RepaymentAllocator $allocator = new RepaymentAllocator(),
        private readonly SettlementCalculator $settlement = new SettlementCalculator(),
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | BAYAR ANGSURAN — alokasi ke angsuran tertua; jasa dulu, lalu pokok
    |--------------------------------------------------------------------------
    */
    public function pay(
        int $loanId,
        int $amount,
        string $method = 'cash',
        ?int $processedBy = null,
        ?Carbon $paidAt = null
    ): Payment {
        return DB::transaction(function () use ($loanId, $amount, $method, $processedBy, $paidAt) {

            $loan   = $this->lockActiveLoan($loanId);
            $paidAt = $paidAt ?? Carbon::now();

            $installments = $loan->installments()
                ->where('status', '!=', LoanInstallment::STATUS_PAID)
                ->orderBy('installment_number')
                ->lockForUpdate()
                ->get();

            $rows = $installments->map(fn (LoanInstallment $i) => [
                'id'                  => $i->id,
                'interest_remaining'  => $i->getRemainingInterest(),
                'principal_remaining' => $i->getRemainingPrincipal(),
            ])->all();

            $totalRemaining = array_sum(array_column($rows, 'interest_remaining'))
                            + array_sum(array_column($rows, 'principal_remaining'));

            if ($amount > $totalRemaining) {
                throw new DomainException(
                    'Nominal melebihi total sisa tagihan (Rp ' . number_format($totalRemaining, 0, ',', '.') . ').'
                );
            }

            $result = $this->allocator->allocate($rows, $amount);

            $payment = Payment::create([
                'loan_id'             => $loan->id,
                'loan_installment_id' => count($result['allocations']) === 1 ? $result['allocations'][0]['id'] : null,
                'user_id'             => $loan->user_id,
                'payment_type'        => 'installment',
                'payment_method'      => $method,
                'amount'              => $amount,
                'payment_date'        => $paidAt->toDateString(),
                'paid_at'             => $paidAt,
                'processed_by'        => $processedBy,
            ]);

            foreach ($result['allocations'] as $a) {
                /** @var LoanInstallment $inst */
                $inst = $installments->firstWhere('id', $a['id']);

                $inst->paid_interest  += $a['interest'];
                $inst->paid_principal += $a['principal'];

                if ($inst->isFullySettled()) {
                    $inst->status  = LoanInstallment::STATUS_PAID;
                    $inst->paid_at = $paidAt;
                } else {
                    $inst->status = LoanInstallment::STATUS_PARTIAL;
                }
                $inst->save();

                PaymentAllocation::create([
                    'payment_id'          => $payment->id,
                    'loan_installment_id' => $inst->id,
                    'interest_paid'       => $a['interest'],
                    'principal_paid'      => $a['principal'],
                ]);
            }

            $loan->recalculateRemaining();
            LoanService::syncState($loan, $paidAt->copy()->startOfDay());

            LedgerPosting::paymentReceived($payment);

            return $payment->load('allocations');
        });
    }

    /*
    |--------------------------------------------------------------------------
    | PELUNASAN DIPERCEPAT — kutipan (preview) & eksekusi
    |--------------------------------------------------------------------------
    */
    public function quote(Loan $loan, ?Carbon $today = null, bool $lock = false): array
    {
        $installments = $this->unsettled($loan, $lock);

        return $this->quoteFrom($installments, $today);
    }

    /**
     * @param  int|null  $expectedTotal  total yang tadi ditampilkan ke admin; bila berubah, pelunasan ditolak.
     * @return array{loan: Loan, payment: Payment, quote: array}
     */
    public function settle(
        int $loanId,
        ?int $processedBy = null,
        ?int $expectedTotal = null,
        ?Carbon $paidAt = null
    ): array {
        return DB::transaction(function () use ($loanId, $processedBy, $expectedTotal, $paidAt) {

            $loan   = $this->lockActiveLoan($loanId);
            $paidAt = $paidAt ?? Carbon::now();

            $installments = $this->unsettled($loan, true);
            $quote        = $this->quoteFrom($installments, $paidAt);

            if ($quote['total'] <= 0) {
                throw new DomainException('Tidak ada tagihan yang perlu dilunasi.');
            }

            if ($expectedTotal !== null && $expectedTotal !== $quote['total']) {
                throw new DomainException(
                    'Nominal pelunasan berubah (kini Rp ' . number_format($quote['total'], 0, ',', '.')
                    . '). Muat ulang pratinjau lalu konfirmasi kembali.'
                );
            }

            $payment = Payment::create([
                'loan_id'        => $loan->id,
                'user_id'        => $loan->user_id,
                'payment_type'   => 'early_settlement',
                'payment_method' => 'cash',
                'amount'         => $quote['total'],
                'payment_date'   => $paidAt->toDateString(),
                'paid_at'        => $paidAt,
                'processed_by'   => $processedBy,
            ]);

            foreach ($installments as $inst) {
                $waive = $quote['waivers'][$inst->id] ?? 0;
                $extra = $inst->id === $quote['rounding_installment_id'] ? $quote['rounding'] : 0;

                $principalDue = $inst->getRemainingPrincipal();
                $newInterest  = (int) $inst->interest_amount - $waive + $extra;
                $interestDue  = $newInterest - (int) $inst->paid_interest;

                $inst->interest_amount = $newInterest;
                $inst->total_amount    = (int) $inst->total_amount - $waive + $extra;
                $inst->paid_principal  = (int) $inst->principal_amount;
                $inst->paid_interest   = $newInterest;
                $inst->status          = LoanInstallment::STATUS_PAID;
                $inst->paid_at         = $paidAt;
                $inst->save();

                PaymentAllocation::create([
                    'payment_id'          => $payment->id,
                    'loan_installment_id' => $inst->id,
                    'interest_paid'       => $interestDue,
                    'principal_paid'      => $principalDue,
                ]);
            }

            LedgerPosting::paymentReceived($payment);

            $loan->update([
                'total_interest'      => (int) $loan->total_interest - $quote['discount'] + $quote['rounding'],
                'total_payable'       => (int) $loan->total_payable  - $quote['discount'] + $quote['rounding'],
                'rounding_adjustment' => (int) $loan->rounding_adjustment + $quote['rounding'],
                'settlement_discount' => $quote['discount'],
                'remaining_principal' => 0,
                'remaining_interest'  => 0,
                'status'              => Loan::STATUS_COMPLETED,
                'completed_at'        => $paidAt,
            ]);

            return ['loan' => $loan->refresh(), 'payment' => $payment->load('allocations'), 'quote' => $quote];
        });
    }

    /*
    |--------------------------------------------------------------------------
    | INTERNAL
    |--------------------------------------------------------------------------
    */
    private function lockActiveLoan(int $loanId): Loan
    {
        $loan = Loan::lockForUpdate()->findOrFail($loanId);

        if (! in_array($loan->status, [Loan::STATUS_ACTIVE, Loan::STATUS_OVERDUE], true)) {
            throw new DomainException('Pinjaman tidak dalam status aktif atau overdue.');
        }

        return $loan;
    }

    /** @return Collection<int, LoanInstallment> */
    private function unsettled(Loan $loan, bool $lock): Collection
    {
        $query = $loan->installments()
            ->where('status', '!=', LoanInstallment::STATUS_PAID)
            ->orderBy('installment_number');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    private function quoteFrom(Collection $installments, ?Carbon $today): array
    {
        $rows = $installments->map(fn (LoanInstallment $i) => [
            'id'                  => $i->id,
            'no'                  => (int) $i->installment_number,
            'due_date'            => $i->due_date->toDateString(),
            'principal_remaining' => $i->getRemainingPrincipal(),
            'interest_remaining'  => $i->getRemainingInterest(),
        ])->all();

        return $this->settlement->quote(
            $rows,
            (int) $installments->sum('penalty_amount'),
            ($today ?? Carbon::today())->toDateString(),
            (int) config('koperasi.loan.early_settlement_jasa_discount', 0),
            (int) config('koperasi.loan.rounding_unit', 1000)
        );
    }
}
