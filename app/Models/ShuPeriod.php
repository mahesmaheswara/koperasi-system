<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShuPeriod extends Model
{
    const STATUS_DRAFT       = 'draft';
    const STATUS_CALCULATED  = 'calculated';
    const STATUS_DISTRIBUTED = 'distributed';

    protected $fillable = [
        'year', 'period_start', 'period_end',
        'income_interest', 'income_other', 'operational_cost',
        'total_income', 'total_shu',
        'pct_modal', 'pct_usaha', 'pct_cadangan',
        'dana_modal', 'dana_usaha', 'dana_cadangan',
        'total_simpanan_anggota', 'total_pinjaman_anggota',
        'status', 'notes',
        'created_by', 'calculated_by', 'distributed_by',
        'calculated_at', 'distributed_at',
    ];

    protected $casts = [
        'period_start'   => 'date',
        'period_end'     => 'date',
        'calculated_at'  => 'datetime',
        'distributed_at' => 'datetime',
        'income_interest'=> 'decimal:2',
        'income_other'   => 'decimal:2',
        'operational_cost'=>'decimal:2',
        'total_income'   => 'decimal:2',
        'total_shu'      => 'decimal:2',
        'pct_modal'      => 'decimal:2',
        'pct_usaha'      => 'decimal:2',
        'pct_cadangan'   => 'decimal:2',
        'dana_modal'     => 'decimal:2',
        'dana_usaha'     => 'decimal:2',
        'dana_cadangan'  => 'decimal:2',
        'total_simpanan_anggota' => 'decimal:2',
        'total_pinjaman_anggota' => 'decimal:2',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */
    public function distributions(): HasMany
    {
        return $this->hasMany(ShuDistribution::class);
    }

    public function otherIncomes(): HasMany
    {
        return $this->hasMany(ShuOtherIncome::class);
    }

    public function creator(): BelongsTo    { return $this->belongsTo(User::class, 'created_by'); }
    public function calculator(): BelongsTo { return $this->belongsTo(User::class, 'calculated_by'); }
    public function distributor(): BelongsTo{ return $this->belongsTo(User::class, 'distributed_by'); }

    /*
    |--------------------------------------------------------------------------
    | STATUS HELPERS
    |--------------------------------------------------------------------------
    */
    public function isDraft(): bool       { return $this->status === self::STATUS_DRAFT; }
    public function isCalculated(): bool  { return $this->status === self::STATUS_CALCULATED; }
    public function isDistributed(): bool { return $this->status === self::STATUS_DISTRIBUTED; }

    /*
    |--------------------------------------------------------------------------
    | COMPUTED
    |--------------------------------------------------------------------------
    */
    public function getTotalPendapatanAttribute(): float
    {
        return round((float)$this->income_interest + (float)$this->income_other, 2);
    }

    public function getTotalShuNetAttribute(): float
    {
        return round($this->getTotalPendapatanAttribute() - (float)$this->operational_cost, 2);
    }

    public function getPctTotalAttribute(): float
    {
        return round((float)$this->pct_modal + (float)$this->pct_usaha + (float)$this->pct_cadangan, 2);
    }
}