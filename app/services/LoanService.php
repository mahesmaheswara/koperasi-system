<?php

namespace App\Services;

use App\Models\Loan;
use App\Models\LoanInstallment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LoanService
{
    /*
    |--------------------------------------------------------------------------
    | CREATE LOAN
    |--------------------------------------------------------------------------
    */

    public static function createLoan(
        int $userId,
        float $amount,
        int $tenorMonths,
        float $interestRate
    ) {
        return DB::transaction(function () use ($userId, $amount, $tenorMonths, $interestRate) {

            $totalInterest = ($amount * $interestRate / 100) * $tenorMonths;
            $totalPayable  = $amount + $totalInterest;

            return Loan::create([
                'user_id'             => $userId,
                'principal'           => $amount,
                'tenor_months'        => $tenorMonths,
                'interest_rate'       => $interestRate,
                'total_interest'      => $totalInterest,
                'total_payable'       => $totalPayable,
                'remaining_principal' => $amount,
                'remaining_interest'  => $totalInterest,
                'status'              => Loan::STATUS_PENDING,
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | APPROVE LOAN + GENERATE SCHEDULE
    |--------------------------------------------------------------------------
    */

    public static function approveLoan(int $loanId, ?int $adminId = null)
    {
        return DB::transaction(function () use ($loanId, $adminId) {

            $loan = Loan::lockForUpdate()->findOrFail($loanId);

            if ($loan->status !== Loan::STATUS_PENDING) {
                return $loan;
            }

            $loan->update([
                'status'      => Loan::STATUS_ACTIVE,
                'approved_by' => $adminId,
                'approved_at' => Carbon::now(),
            ]);

            if ($loan->installments()->exists()) {
                return $loan;
            }

            $principalPerMonth = round($loan->principal / $loan->tenor_months, 2);
            $interestPerMonth  = round($loan->total_interest / $loan->tenor_months, 2);

            for ($i = 1; $i <= $loan->tenor_months; $i++) {

                LoanInstallment::create([
                    'loan_id'            => $loan->id,
                    'installment_number' => $i,
                    'principal_amount'   => $principalPerMonth,
                    'interest_amount'    => $interestPerMonth,
                    'total_amount'       => $principalPerMonth + $interestPerMonth,
                    'due_date'           => Carbon::now()->addMonths($i),
                    'status'             => LoanInstallment::STATUS_UNPAID,
                    'paid_principal'     => 0,
                    'paid_interest'      => 0,
                    'penalty_amount'     => 0,
                ]);
            }

            return $loan;
        });
    }

    /*
    |--------------------------------------------------------------------------
    | ACCELERATE PAYMENT (CORE ENGINE – FULLY SAFE)
    |--------------------------------------------------------------------------
    */

    public static function acceleratePayment(
        int $loanId,
        float $amountPaid,
        ?Carbon $paidAt = null
    ) {
        return DB::transaction(function () use ($loanId, $amountPaid, $paidAt) {

            $loan   = Loan::lockForUpdate()->findOrFail($loanId);
            $paidAt = $paidAt ?? Carbon::now();

            if ($loan->status === Loan::STATUS_COMPLETED) {
                throw new \Exception("Loan already completed.");
            }

            $installments = $loan->installments()
                ->lockForUpdate()
                ->orderBy('installment_number')
                ->get();

            foreach ($installments as $inst) {

                if ($amountPaid <= 0) break;

                if ($inst->status === LoanInstallment::STATUS_PAID) {
                    continue;
                }

                $principalRemaining = $inst->principal_amount - $inst->paid_principal;
                $interestRemaining  = $inst->interest_amount  - $inst->paid_interest;

                /*
                |--------------------------------------------------------------------------
                | Allocation Order:
                | 1. Principal
                | 2. Interest
                |--------------------------------------------------------------------------
                */

                if ($principalRemaining > 0) {
                    $payPrincipal = min($amountPaid, $principalRemaining);
                    $inst->paid_principal += $payPrincipal;
                    $amountPaid -= $payPrincipal;
                }

                if ($amountPaid > 0 && $interestRemaining > 0) {
                    $payInterest = min($amountPaid, $interestRemaining);
                    $inst->paid_interest += $payInterest;
                    $amountPaid -= $payInterest;
                }

                /*
                |--------------------------------------------------------------------------
                | Update Installment Status
                |--------------------------------------------------------------------------
                */

                if (
                    $inst->paid_principal >= $inst->principal_amount &&
                    $inst->paid_interest  >= $inst->interest_amount
                ) {
                    $inst->status = LoanInstallment::STATUS_PAID;
                } else {
                    $inst->status = LoanInstallment::STATUS_PARTIAL;
                }

                $inst->paid_at = $paidAt;
                $inst->save();
            }

            self::recalculateLoanBalance($loan);
            self::updateLoanStatus($loan);

            return $loan->refresh();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | FULL SETTLEMENT
    |--------------------------------------------------------------------------
    */

    public static function fullSettlement(
        int $loanId,
        ?Carbon $paidAt = null
    ) {
        return DB::transaction(function () use ($loanId, $paidAt) {

            $loan   = Loan::lockForUpdate()->findOrFail($loanId);
            $paidAt = $paidAt ?? Carbon::now();

            if ($loan->status === Loan::STATUS_COMPLETED) {
                throw new \Exception("Loan already completed.");
            }

            $installments = $loan->installments()
                ->lockForUpdate()
                ->get();

            $totalPenalty = 0;

            foreach ($installments as $inst) {

                $totalPenalty += (float) $inst->penalty_amount;

                $inst->update([
                    'paid_principal' => $inst->principal_amount,
                    'paid_interest'  => $inst->interest_amount,
                    'status'         => LoanInstallment::STATUS_PAID,
                    'paid_at'        => $paidAt,
                ]);
            }

            $loan->update([
                'remaining_principal' => 0,
                'remaining_interest'  => 0,
                'status'              => Loan::STATUS_COMPLETED,
                'completed_at'        => $paidAt,
            ]);

            return [
                'loan_id'       => $loan->id,
                'settled_at'    => $paidAt,
                'total_penalty' => round($totalPenalty, 2),
                'final_status'  => $loan->status
            ];
        });
    }

    /*
    |--------------------------------------------------------------------------
    | OVERDUE CHECK
    |--------------------------------------------------------------------------
    */

    public static function checkOverdueInstallments(Loan $loan)
    {
        $today = Carbon::today();

        foreach ($loan->installments as $inst) {

            if (
                in_array($inst->status, [
                    LoanInstallment::STATUS_UNPAID,
                    LoanInstallment::STATUS_PARTIAL
                ]) &&
                $inst->due_date < $today
            ) {
                $inst->status = LoanInstallment::STATUS_OVERDUE;
                $inst->save();
            }
        }

        self::updateLoanStatus($loan);
    }

    /*
    |--------------------------------------------------------------------------
    | BALANCE RECALCULATION (SINGLE SOURCE OF TRUTH)
    |--------------------------------------------------------------------------
    */

    private static function recalculateLoanBalance(Loan $loan)
    {
        $loan->remaining_principal =
            $loan->principal - $loan->installments()->sum('paid_principal');

        $loan->remaining_interest =
            $loan->total_interest - $loan->installments()->sum('paid_interest');

        $loan->save();
    }

    /*
    |--------------------------------------------------------------------------
    | STATE MACHINE
    |--------------------------------------------------------------------------
    */

    public static function updateLoanStatus(Loan $loan)
    {
        $loan->refresh();

        $total   = $loan->installments()->count();
        $paid    = $loan->installments()
                        ->where('status', LoanInstallment::STATUS_PAID)
                        ->count();

        $hasOverdue = $loan->installments()
                           ->where('status', LoanInstallment::STATUS_OVERDUE)
                           ->exists();

        if ($total > 0 && $paid === $total) {
            $loan->status = Loan::STATUS_COMPLETED;
        } elseif ($hasOverdue) {
            $loan->status = Loan::STATUS_OVERDUE;
        } else {
            $loan->status = Loan::STATUS_ACTIVE;
        }

        $loan->save();
    }
}