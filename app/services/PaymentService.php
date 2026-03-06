<?php

namespace App\Services;

use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public static function recordPayment(
        Loan $loan,
        float $amount,
        ?Carbon $paymentDate = null,
        ?int $processedBy = null
    ) {
        return DB::transaction(function () use ($loan, $amount, $paymentDate, $processedBy) {

            $paymentDate = $paymentDate ?? Carbon::now();

            $remainingAmount = $amount;

            // Ambil installment unpaid paling awal
            $installment = $loan->installments()
                ->where('status', '!=', 'paid')
                ->orderBy('installment_number')
                ->first();

            if (!$installment) {
                throw new \Exception("All installments already paid.");
            }

            // =============================
            // 🔹 ALOKASI BUNGA DULU
            // =============================

            $remainingInterest = $installment->interest_amount - $installment->paid_interest;
            $interestPaid = min($remainingAmount, $remainingInterest);
            $remainingAmount -= $interestPaid;

            // =============================
            // 🔹 LALU POKOK
            // =============================

            $remainingPrincipal = $installment->principal_amount - $installment->paid_principal;
            $principalPaid = min($remainingAmount, $remainingPrincipal);
            $remainingAmount -= $principalPaid;

            // =============================
            // 🔹 UPDATE INSTALLMENT
            // =============================

            $installment->increment('paid_interest', $interestPaid);
            $installment->increment('paid_principal', $principalPaid);

            $installment->refresh();

            if (
                $installment->paid_interest >= $installment->interest_amount &&
                $installment->paid_principal >= $installment->principal_amount
            ) {
                $installment->update([
                    'status' => 'paid',
                    'paid_at' => $paymentDate
                ]);
            }

            // =============================
            // 🔹 CREATE PAYMENT RECORD
            // =============================

            Payment::create([
                'loan_id' => $loan->id,
                'loan_installment_id' => $installment->id,
                'user_id' => $loan->user_id,
                'payment_type' => 'installment',
                'amount' => $amount,
                'paid_at' => $paymentDate,
                'payment_date' => $paymentDate->toDateString(),
                'processed_by' => $processedBy
            ]);

            // =============================
            // 🔹 UPDATE LOAN STATUS
            // =============================

            if ($loan->installments()->where('status', '!=', 'paid')->count() === 0) {
                $loan->update(['status' => 'completed']);
            }

            return true;
        });
    }
}