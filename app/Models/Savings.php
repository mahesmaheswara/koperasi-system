<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Savings extends Model
{
    const TYPE_POKOK    = 'pokok';
    const TYPE_WAJIB    = 'wajib';
    const TYPE_SUKARELA = 'sukarela';

    const TYPES = [self::TYPE_POKOK, self::TYPE_WAJIB, self::TYPE_SUKARELA];

    protected $fillable = [
        'user_id',
        'type',
        'balance',
        'monthly_amount', // ← nominal deal bulanan (hanya sukarela)
        'status',
    ];

    protected $casts = [
        'balance'        => 'decimal:2',
        'monthly_amount' => 'decimal:2',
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

    public function transactions(): HasMany
    {
        return $this->hasMany(SavingTransaction::class);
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

    public function scopePokok($query)    { return $query->where('type', self::TYPE_POKOK); }
    public function scopeWajib($query)    { return $query->where('type', self::TYPE_WAJIB); }
    public function scopeSukarela($query) { return $query->where('type', self::TYPE_SUKARELA); }
    public function scopeActive($query)   { return $query->where('status', 'active'); }
    public function scopeOfType($query, string $type) { return $query->where('type', $type); }

    /** Anggota yang sudah ada deal nominal sukarela */
    public function scopeWithDeal($query)
    {
        return $query->where('type', self::TYPE_SUKARELA)->where('monthly_amount', '>', 0);
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS
    |--------------------------------------------------------------------------
    */

    /**
     * Ambil simpanan berdasarkan user + type, buat baru kalau belum ada.
     * Alias dari firstOrCreate — dipanggil oleh SavingService::deposit/adjust.
     */
    public static function getOrCreate(int $userId, string $type): static
    {
        return static::firstOrCreate(
            ['user_id' => $userId, 'type' => $type],
            ['balance' => 0, 'monthly_amount' => 0]
        );
    }

    public static function getBalanceByType(int $userId): array
    {
        $rows = static::where('user_id', $userId)->pluck('balance', 'type');

        $pokok    = (float) ($rows[self::TYPE_POKOK]    ?? 0);
        $wajib    = (float) ($rows[self::TYPE_WAJIB]    ?? 0);
        $sukarela = (float) ($rows[self::TYPE_SUKARELA] ?? 0);

        return [
            'pokok'    => $pokok,
            'wajib'    => $wajib,
            'sukarela' => $sukarela,
            'total'    => $pokok + $wajib + $sukarela,
        ];
    }

    /** Apakah simpanan sukarela ini sudah ada nominal deal? */
    public function hasDeal(): bool
    {
        return $this->type === self::TYPE_SUKARELA && $this->monthly_amount > 0;
    }
}