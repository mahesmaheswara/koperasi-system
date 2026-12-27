<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Journal extends Model
{
    public const TYPES = [
        'BKM'     => 'Bukti Kas Masuk',
        'BKK'     => 'Bukti Kas Keluar',
        'JU'      => 'Jurnal Umum',
        'OPEN'    => 'Saldo Awal',
        'AUTO'    => 'Otomatis (sistem)',
        'CLOSING' => 'Penutupan Tahun',
    ];

    protected $fillable = [
        'number', 'date', 'type', 'description', 'source_key', 'source_type', 'source_id',
        'reversal_of', 'created_by',
    ];

    protected $casts = ['date' => 'date'];

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reversalOfJournal(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of');
    }

    public function isReversed(): bool
    {
        return self::where('reversal_of', $this->id)->exists();
    }

    public function total(): int
    {
        return (int) $this->lines->sum('debit');
    }
}
