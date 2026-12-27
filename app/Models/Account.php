<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    protected $fillable = ['code', 'key', 'name', 'type', 'normal', 'is_custom', 'is_active'];

    protected $casts = ['is_custom' => 'boolean', 'is_active' => 'boolean'];

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function isDebitNormal(): bool
    {
        return $this->normal === 'debit';
    }

    /** Saldo bertanda sesuai sisi normal akun. */
    public function signed(int $debit, int $credit): int
    {
        return $this->isDebitNormal() ? $debit - $credit : $credit - $debit;
    }
}
