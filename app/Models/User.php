<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    /** Semua akun simpanan (bisa 3: pokok, wajib, sukarela) */
    public function savings(): HasMany
    {
        return $this->hasMany(Savings::class);
    }

    /** Shortcut ke simpanan sukarela */
    public function savingsSukarela(): HasOne
    {
        return $this->hasOne(Savings::class)->where('type', Savings::TYPE_SUKARELA);
    }

    /** Shortcut ke simpanan wajib */
    public function savingsWajib(): HasOne
    {
        return $this->hasOne(Savings::class)->where('type', Savings::TYPE_WAJIB);
    }

    /** Shortcut ke simpanan pokok */
    public function savingsPokok(): HasOne
    {
        return $this->hasOne(Savings::class)->where('type', Savings::TYPE_POKOK);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function creditScore(): HasOne
    {
        return $this->hasOne(CreditScore::class);
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS
    |--------------------------------------------------------------------------
    */

    public function getTotalSavingsBalance(): float
    {
        return (float) $this->savings()->sum('balance');
    }

    public function getSavingsBalanceByType(): array
    {
        return Savings::getBalanceByType($this->id);
    }

    /*
    |--------------------------------------------------------------------------
    | MODEL EVENTS — Auto-create savings & credit score
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::created(function (User $user) {

            if ($user->role !== 'member') {
                return;
            }

            // Buat 3 akun simpanan (pokok, wajib, sukarela)
            foreach (Savings::TYPES as $type) {
                if (!$user->savings()->where('type', $type)->exists()) {
                    $user->savings()->create([
                        'type'    => $type,
                        'balance' => 0,
                        'status'  => 'active',
                    ]);
                }
            }

            // Buat credit score awal
            if (!$user->creditScore()->exists()) {
                $user->creditScore()->create([
                    'score'           => 100,
                    'status'          => 'good',
                    'last_updated_at' => now(),
                ]);
            }
        });
    }
}