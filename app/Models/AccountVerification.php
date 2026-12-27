<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AccountVerification extends Model
{
    protected $fillable = ['user_id', 'token', 'type', 'expires_at', 'verified_at'];

    protected $casts = [
        'expires_at'  => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isUsed(): bool
    {
        return $this->verified_at !== null;
    }

    public static function generateFor(User $user, string $type = 'email_verify'): self
    {
        // Hapus token lama
        static::where('user_id', $user->id)->where('type', $type)->delete();

        return static::create([
            'user_id'    => $user->id,
            'token'      => Str::random(64),
            'type'       => $type,
            'expires_at' => now()->addHours(24),
        ]);
    }
}