<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class LoanInstallment extends Model
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | STATUS CONSTANTS
    |--------------------------------------------------------------------------
    */

    const STATUS_UNPAID  = 'unpaid';
    const STATUS_PARTIAL = 'partial';
    const STATUS_PAID    = 'paid';
    const STATUS_OVERDUE = 'overdue';

    /*
    |--------------------------------------------------------------------------
    | MASS ASSIGNMENT
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'loan_id',
        'installment_number',
        'due_date',
        'principal_amount',
        'interest_amount',
        'total_amount',
        'paid_principal',
        'paid_interest',
        'penalty_amount',
        'status',
        'paid_at'
    ];

    /*
    |--------------------------------------------------------------------------
    | CASTS
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'due_date'         => 'date',
        'paid_at'          => 'datetime',
        'principal_amount' => 'decimal:2',
        'interest_amount'  => 'decimal:2',
        'total_amount'     => 'decimal:2',
        'paid_principal'   => 'decimal:2',
        'paid_interest'    => 'decimal:2',
        'penalty_amount'   => 'decimal:2',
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

    /*
    |--------------------------------------------------------------------------
    | STATE CHECK HELPERS
    |--------------------------------------------------------------------------
    */

    public function isUnpaid(): bool
    {
        return $this->status === self::STATUS_UNPAID;
    }

    public function isPartial(): bool
    {
        return $this->status === self::STATUS_PARTIAL;
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_OVERDUE;
    }

    /*
    |--------------------------------------------------------------------------
    | FINANCIAL CALCULATIONS
    |--------------------------------------------------------------------------
    */

    public function getTotalWithPenalty(): float
    {
        return round(
            (float) $this->total_amount +
            (float) $this->penalty_amount,
            2
        );
    }

    public function getPaidTotal(): float
    {
        return round(
            (float) $this->paid_principal +
            (float) $this->paid_interest,
            2
        );
    }

    public function getRemainingPrincipal(): float
    {
        return round(
            max((float)$this->principal_amount - (float)$this->paid_principal, 0),
            2
        );
    }

    public function getRemainingInterest(): float
    {
        return round(
            max((float)$this->interest_amount - (float)$this->paid_interest, 0),
            2
        );
    }

    public function getRemainingTotal(): float
    {
        return round(
            max($this->getTotalWithPenalty() - $this->getPaidTotal(), 0),
            2
        );
    }

    public function isFullySettled(): bool
    {
        return $this->getPaidTotal() >= $this->getTotalWithPenalty();
    }

    /*
    |--------------------------------------------------------------------------
    | OVERDUE LOGIC
    |--------------------------------------------------------------------------
    */

    public function shouldBeOverdue(): bool
    {
        if ($this->isPaid()) {
            return false;
        }

        return Carbon::now()->greaterThan($this->due_date);
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS RECONCILIATION
    |--------------------------------------------------------------------------
    */

    /**
     * Recalculate installment status safely.
     */
    public function refreshStatus(): void
    {
        // 1️⃣ Fully paid
        if ($this->isFullySettled()) {

            $this->status = self::STATUS_PAID;

            if (!$this->paid_at) {
                $this->paid_at = Carbon::now();
            }

        // 2️⃣ Partial payment
        } elseif ($this->getPaidTotal() > 0) {

            $this->status = self::STATUS_PARTIAL;

        // 3️⃣ Overdue check
        } elseif ($this->shouldBeOverdue()) {

            $this->status = self::STATUS_OVERDUE;

        // 4️⃣ Default unpaid
        } else {

            $this->status = self::STATUS_UNPAID;
        }

        $this->save();
    }

    /*
    |--------------------------------------------------------------------------
    | OPTIONAL: SAFE PAYMENT APPLY (ATOMIC READY)
    |--------------------------------------------------------------------------
    */

    /**
     * Apply principal & interest payment safely.
     * Does NOT handle penalty logic automatically.
     */
    public function payments()
    {
        return $this->hasMany(Payment::class, 'loan_installment_id');
    }
    public function applyPayment(float $principal, float $interest): void
    {
        $this->paid_principal += $principal;
        $this->paid_interest  += $interest;

        $this->refreshStatus();
    }
}