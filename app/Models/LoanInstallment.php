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
        'principal_amount' => 'integer',
        'interest_amount'  => 'integer',
        'total_amount'     => 'integer',
        'paid_principal'   => 'integer',
        'paid_interest'    => 'integer',
        'penalty_amount'   => 'integer',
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
    | FINANCIAL (integer Rupiah)
    |--------------------------------------------------------------------------
    */

    public function getTotalWithPenalty(): int
    {
        return (int) $this->total_amount + (int) $this->penalty_amount;
    }

    public function getPaidTotal(): int
    {
        return (int) $this->paid_principal + (int) $this->paid_interest;
    }

    public function getRemainingPrincipal(): int
    {
        return max((int) $this->principal_amount - (int) $this->paid_principal, 0);
    }

    public function getRemainingInterest(): int
    {
        return max((int) $this->interest_amount - (int) $this->paid_interest, 0);
    }

    public function getRemainingTotal(): int
    {
        return max($this->getTotalWithPenalty() - $this->getPaidTotal(), 0);
    }

    /** Lunas = pokok & jasa terbayar penuh (denda ditagih terpisah). */
    public function isFullySettled(): bool
    {
        return $this->getRemainingPrincipal() === 0 && $this->getRemainingInterest() === 0;
    }

    public function shouldBeOverdue(): bool
    {
        if ($this->isFullySettled()) {
            return false;
        }

        return Carbon::today()->greaterThan($this->due_date);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'loan_installment_id');
    }

    public function allocations()
    {
        return $this->hasMany(PaymentAllocation::class);
    }
}
