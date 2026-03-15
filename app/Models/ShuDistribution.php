<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShuDistribution extends Model
{
    protected $fillable = [
        'shu_period_id', 'user_id',
        'simpanan_total', 'pinjaman_total',
        'bobot_modal', 'bobot_usaha',
        'shu_modal', 'shu_usaha', 'shu_total',
        'status', 'paid_method', 'paid_at', 'paid_by',
    ];

    protected $casts = [
        'simpanan_total' => 'decimal:2',
        'pinjaman_total' => 'decimal:2',
        'bobot_modal'    => 'decimal:8',
        'bobot_usaha'    => 'decimal:8',
        'shu_modal'      => 'decimal:2',
        'shu_usaha'      => 'decimal:2',
        'shu_total'      => 'decimal:2',
        'paid_at'        => 'datetime',
    ];

    public function period(): BelongsTo { return $this->belongsTo(ShuPeriod::class, 'shu_period_id'); }
    public function user(): BelongsTo   { return $this->belongsTo(User::class); }
    public function payer(): BelongsTo  { return $this->belongsTo(User::class, 'paid_by'); }

    public function isPending(): bool { return $this->status === 'pending'; }
    public function isPaid(): bool    { return $this->status === 'paid'; }
}