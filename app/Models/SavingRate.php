<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class SavingRate extends Model
{
    protected $fillable = [
        'saving_type',
        'rate_percent',
        'period_start',
        'period_end',
        'created_by',
        'notes',
    ];

    protected $casts = [
        'rate_percent'  => 'decimal:2',
        'period_start'  => 'date',
        'period_end'    => 'date',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function profits(): HasMany
    {
        return $this->hasMany(SavingProfit::class);
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES
    |--------------------------------------------------------------------------
    */

    public function scopeActive($query)
    {
        return $query->whereNull('period_end')
            ->orWhere('period_end', '>=', Carbon::today());
    }

    public function scopeForType($query, string $type)
    {
        return $query->where('saving_type', $type);
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS
    |--------------------------------------------------------------------------
    */

    /**
     * Hitung bagi hasil bulanan dari saldo tertentu
     * Formula: saldo × (rate_tahunan / 12 / 100)
     */
    public function calculateMonthlyProfit(float $balance): float
    {
        return round($balance * ($this->rate_percent / 12 / 100), 2);
    }

    public function isActive(): bool
    {
        return is_null($this->period_end)
            || $this->period_end->greaterThanOrEqualTo(Carbon::today());
    }
}