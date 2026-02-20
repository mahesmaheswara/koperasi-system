<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends Model
{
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

    protected $casts = [
    'principal' => 'decimal:2',
    'total_interest' => 'decimal:2',
    'total_payable' => 'decimal:2',
    'remaining_principal' => 'decimal:2',
    'remaining_interest' => 'decimal:2',
    ];
}
