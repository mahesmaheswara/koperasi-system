<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavingProfit extends Model
{
    protected $fillable = [
        'savings_id',
        'saving_rate_id',
        'principal_amount',
        'profit_amount',
        'period_start',
        'period_end',
        'distributed_at',
        'distributed_by',
        'status',
    ];

    protected $casts = [
        'principal_amount' => 'decimal:2',
        'profit_amount'    => 'decimal:2',
        'period_start'     => 'date',
        'period_end'       => 'date',
        'distributed_at'   => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    public function savings(): BelongsTo
    {
        return $this->belongsTo(Savings::class);
    }

    public function rate(): BelongsTo
    {
        return $this->belongsTo(SavingRate::class, 'saving_rate_id');
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributed_by');
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS
    |--------------------------------------------------------------------------
    */

    public function isPending(): bool      { return $this->status === 'pending'; }
    public function isDistributed(): bool  { return $this->status === 'distributed'; }
    public function isRolledBack(): bool   { return $this->status === 'rolled_back'; }

    public function getPeriodLabel(): string
    {
        return $this->period_start->translatedFormat('F Y');
    }
}