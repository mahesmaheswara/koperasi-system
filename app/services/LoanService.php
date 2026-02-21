<?php
namespace App\Services;

use App\Models\Loan;
use App\Models\LoanInstallment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LoanService
{
    public static function createLoan(int $userId, float $amount, int $tenorMonths, float $interestRate)
    {
        return DB::transaction(function () use ($userId, $amount, $tenorMonths, $interestRate) {
            $totalInterest = $amount * $interestRate / 100 * $tenorMonths;
            $totalPayable = $amount + $totalInterest;

            return Loan::create([
                'user_id' => $userId,
                'principal' => $amount,
                'tenor_months' => $tenorMonths,
                'interest_rate' => $interestRate,
                'total_interest' => $totalInterest,
                'total_payable' => $totalPayable,
                'remaining_principal' => $amount,
                'remaining_interest' => $totalInterest,
                'status' => 'pending',
            ]);
        });
    }

    public static function approveLoan(int $loanId, ?int $adminId = null)
    {
        return DB::transaction(function () use ($loanId, $adminId) {

            $loan = Loan::findOrFail($loanId);

            // Update status & approved info
            $loan->status = 'approved';
            $loan->approved_by = $adminId;
            $loan->approved_at = Carbon::now();
            $loan->save();

            // Cek apakah installments sudah pernah dibuat
            $existing = LoanInstallment::where('loan_id', $loanId)->count();
            if ($existing > 0) {
                // Sudah ada, langsung return loan tanpa recreate
                return $loan;
            }

            // Kalau belum ada, generate installments
            $principalPerMonth = $loan->principal / $loan->tenor_months;
            $interestPerMonth  = $loan->total_interest / $loan->tenor_months;

            for ($i = 1; $i <= $loan->tenor_months; $i++) {
                LoanInstallment::create([
                    'loan_id' => $loan->id,
                    'installment_number' => $i,
                    'principal_amount' => $principalPerMonth,
                    'interest_amount' => $interestPerMonth,
                    'total_amount' => $principalPerMonth + $interestPerMonth,
                    'due_date' => Carbon::now()->addMonths($i),
                    'status' => 'unpaid',
                    'paid_principal' => 0,
                    'paid_interest' => 0,
                    'penalty_amount' => 0,
                ]);
            }

            return $loan;
        });
    }

    public static function acceleratePayment(int $loanId, float $amountPaid, ?Carbon $paidAt = null)
    {
        return DB::transaction(function () use ($loanId, $amountPaid, $paidAt) {
            $loan = Loan::findOrFail($loanId);
            $paidAt = $paidAt ?? Carbon::now();

            $installments = LoanInstallment::where('loan_id', $loanId)
                                ->orderBy('installment_number')
                                ->get();

            foreach ($installments as $inst) {
                $remainingInstallment = $inst->total_amount - ($inst->paid_principal + $inst->paid_interest);

                if ($amountPaid >= $remainingInstallment) {
                    $inst->paid_principal = $inst->principal_amount;
                    $inst->paid_interest = $inst->interest_amount;
                    $inst->status = 'paid';
                    $amountPaid -= $remainingInstallment;
                } else {
                    $inst->paid_principal += min($amountPaid, $inst->principal_amount - $inst->paid_principal);
                    $inst->paid_interest  += min($amountPaid, $inst->interest_amount - $inst->paid_interest);
                    $inst->status = 'partial';
                    $amountPaid = 0;
                }

                $inst->paid_at = $paidAt;
                $inst->save();

                if ($amountPaid <= 0) break;
            }

            $loan->remaining_principal = $loan->principal - $installments->sum('paid_principal');
            $loan->remaining_interest  = $loan->total_interest - $installments->sum('paid_interest');
            $loan->status = ($loan->remaining_principal + $loan->remaining_interest <= 0) ? 'completed' : 'active';
            $loan->save();

            return $loan;
        });
    }
}