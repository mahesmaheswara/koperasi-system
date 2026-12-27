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
    const STATUS_REJECTED  = 'rejected';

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
        'rounding_adjustment',
        'settlement_discount',
        'status',
        'approved_by',
        'approved_at',
        'completed_at',
    ];

    /*
    |--------------------------------------------------------------------------
    | CASTS
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'principal'            => 'integer',
        'total_interest'       => 'integer',
        'total_payable'        => 'integer',
        'remaining_principal'  => 'integer',
        'remaining_interest'   => 'integer',
        'rounding_adjustment'  => 'integer',
        'settlement_discount'  => 'integer',
        'approved_at'          => 'datetime',
        'completed_at'         => 'datetime',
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
    | FINANCIAL (integer Rupiah)
    |--------------------------------------------------------------------------
    */

    /**
     * Hitung ulang snapshot sisa pokok & jasa dari angsuran.
     */
    public function recalculateRemaining(): void
    {
        $this->remaining_principal = max((int) $this->installments()
            ->sum(DB::raw('principal_amount - paid_principal')), 0);

        $this->remaining_interest = max((int) $this->installments()
            ->sum(DB::raw('interest_amount - paid_interest')), 0);

        $this->save();
    }

    public function getRemainingPrincipal(): int
    {
        return (int) $this->installments()->sum(DB::raw('principal_amount - paid_principal'));
    }

    public function getRemainingInterest(): int
    {
        return (int) $this->installments()->sum(DB::raw('interest_amount - paid_interest'));
    }

    public function getRemainingTotal(): int
    {
        return (int) $this->remaining_principal + (int) $this->remaining_interest;
    }
}
