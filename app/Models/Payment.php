<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class Payment extends Model
{
    /*
    |--------------------------------------------------------------------------
    | MASS ASSIGNMENT
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'loan_id',
        'loan_installment_id',
        'amount',
        'paid_at',
        'user_id',
        'payment_type',
        'payment_date',
        'processed_by', 
        
    ];

    /*
    |--------------------------------------------------------------------------
    | CASTS
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'amount'  => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function installment(): BelongsTo
    {
        return $this->belongsTo(
            LoanInstallment::class,
            'loan_installment_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SAFE PAYMENT PROCESSOR (OPTIONAL BUT READY)
    |--------------------------------------------------------------------------
    */

    /**
     * Apply this payment to its installment safely.
     * This method:
     * - updates installment paid amounts
     * - refresh installment status
     * - refresh loan snapshot
     * - refresh loan status
     *
     * Uses DB transaction for atomicity.
     */
    public function process(): void
    {
        DB::transaction(function () {

            $installment = $this->installment;
            $loan        = $this->loan;

            if (!$installment || !$loan) {
                throw new \Exception('Invalid loan or installment relation.');
            }

            $remaining = $installment->getRemainingTotal();

            if ($remaining <= 0) {
                return;
            }

            $paymentAmount = min($this->amount, $remaining);

            /*
            |--------------------------------------------------------------------------
            | Allocation Strategy:
            | 1️⃣ Interest first
            | 2️⃣ Then principal
            |--------------------------------------------------------------------------
            */

            $interestRemaining  = $installment->getRemainingInterest();
            $principalRemaining = $installment->getRemainingPrincipal();

            $interestPaid = min($paymentAmount, $interestRemaining);
            $principalPaid = min(
                $paymentAmount - $interestPaid,
                $principalRemaining
            );

            $installment->paid_interest  += $interestPaid;
            $installment->paid_principal += $principalPaid;

            $installment->refreshStatus();

            $loan->recalculateRemaining();
            $loan->refreshStatus();

            if (!$this->paid_at) {
                $this->paid_at = Carbon::now();
                $this->save();
            }
        });
    }
}