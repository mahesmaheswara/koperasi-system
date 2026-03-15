<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShuOtherIncome extends Model
{
    protected $fillable = ['shu_period_id', 'description', 'amount', 'created_by'];

    protected $casts = ['amount' => 'decimal:2'];

    public function period(): BelongsTo  { return $this->belongsTo(ShuPeriod::class, 'shu_period_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}