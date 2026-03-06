<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class Loan extends Model
{
    /*
    |--------------------------------------------------------------------------
    | STATUS CONSTANTS
    |--------------------------------------------------------------------------
    */

    const STATUS_PENDING   = 'pending';
    const STATUS_ACTIVE    = 'active';
    const STATUS_OVERDUE   = 'overdue';
    const STATUS_COMPLETED = 'completed';
    const STATUS_DEFAULTED = 'defaulted';

    /*
    |--------------------------------------------------------------------------
    | MASS ASSIGNMENT
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'user_id',
        'principal',
        'interest_rate',
        'tenor_months',
        'total_interest',
        'total_payable',
        'remaining_principal',
        'remaining_interest',
        'status',
        'approved_by',
        'approved_at',
    ];

    /*
    |--------------------------------------------------------------------------
    | CASTS
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'principal'            => 'decimal:2',
        'total_interest'       => 'decimal:2',
        'total_payable'        => 'decimal:2',
        'remaining_principal'  => 'decimal:2',
        'remaining_interest'   => 'decimal:2',
        'approved_at'          => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(LoanInstallment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /*
    |--------------------------------------------------------------------------
    | STATE CHECK HELPERS
    |--------------------------------------------------------------------------
    */

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_OVERDUE;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isDefaulted(): bool
    {
        return $this->status === self::STATUS_DEFAULTED;
    }

    /*
    |--------------------------------------------------------------------------
    | QUERY SCOPES
    |--------------------------------------------------------------------------
    */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_OVERDUE);
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /*
    |--------------------------------------------------------------------------
    | FINANCIAL CALCULATION
    |--------------------------------------------------------------------------
    */

    /**
     * Recalculate remaining principal & interest from installments.
     * This will update snapshot columns.
     */
    public function recalculateRemaining(): void
    {
        $remainingPrincipal = $this->installments()
            ->sum(DB::raw('principal_amount - paid_principal'));

        $remainingInterest = $this->installments()
            ->sum(DB::raw('interest_amount - paid_interest'));

        $this->remaining_principal = round(max($remainingPrincipal, 0), 2);
        $this->remaining_interest  = round(max($remainingInterest, 0), 2);

        $this->save();
    }

    /**
     * Get remaining principal dynamically (without snapshot).
     */
    public function getRemainingPrincipal(): float
    {
        return round(
            $this->installments()
                ->sum(DB::raw('principal_amount - paid_principal')),
            2
        );
    }

    /**
     * Get remaining interest dynamically (without snapshot).
     */
    public function getRemainingInterest(): float
    {
        return round(
            $this->installments()
                ->sum(DB::raw('interest_amount - paid_interest')),
            2
        );
    }

    /**
     * Total remaining payable.
     */
    public function getRemainingTotal(): float
    {
        return round(
            $this->remaining_principal + $this->remaining_interest,
            2
        );
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS REFRESH LOGIC
    |--------------------------------------------------------------------------
    */

    /**
     * Refresh loan status based on installment condition.
     */
    public function refreshStatus(): void
    {
        // 1️⃣ If any installment overdue → loan overdue
        $hasOverdue = $this->installments()
            ->where('status', LoanInstallment::STATUS_OVERDUE)
            ->exists();

        if ($hasOverdue) {
            $this->update(['status' => self::STATUS_OVERDUE]);
            return;
        }

        // 2️⃣ If all paid & no remaining principal → completed
        $hasUnpaid = $this->installments()
            ->whereIn('status', [
                LoanInstallment::STATUS_UNPAID,
                LoanInstallment::STATUS_PARTIAL
            ])
            ->exists();

        if (!$hasUnpaid && $this->remaining_principal <= 0) {
            $this->update(['status' => self::STATUS_COMPLETED]);
            return;
        }

        // 3️⃣ Default active
        $this->update(['status' => self::STATUS_ACTIVE]);
    }
}   