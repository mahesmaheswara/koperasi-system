<?php
namespace App\Services;

use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Payment;
use App\Services\CreditScoreService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public static function recordPayment(int $loanId, int $installmentId, float $amount, $paymentDate = null)
    {
        $paymentDate = $paymentDate ?? Carbon::now();
        $installment = LoanInstallment::findOrFail($installmentId);

        DB::transaction(function () use ($loanId, $installment, $amount, $paymentDate) {
            Payment::create([
                'loan_id' => $loanId,
                'loan_installment_id' => $installment->id,
                'amount' => $amount,
                'paid_at' => $paymentDate
            ]);

            $installment->status = 'paid';
            $installment->paid_at = $paymentDate;
            $installment->save();

            // Telat bayar → update credit score
            $diff = $paymentDate->diffInDays($installment->due_date, false);
            if ($diff > 0) {
                CreditScoreService::applyPenalty($installment->loan->user_id, $diff);
            }

            // check if loan completed
            $loan = Loan::find($loanId);
            if ($loan->installments()->where('status', 'pending')->count() === 0) {
                $loan->status = 'completed';
                $loan->save();
            }
        });
    }
}