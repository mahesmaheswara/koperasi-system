<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Mass assignable attributes
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    /**
     * Hidden attributes
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Attribute casting
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function savings(): HasOne
    {
        return $this->hasOne(Savings::class);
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
    | Model Events
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::created(function (User $user) {

            // Only auto-create for member role
            if ($user->role !== 'member') {
                return;
            }

            // Prevent duplicate creation
            if (!$user->savings()->exists()) {
                $user->savings()->create([
                    'balance' => 0,
                    'status'  => 'active',
                ]);
            }

            if (!$user->creditScore()->exists()) {
                $user->creditScore()->create([
                    'score'            => 100,
                    'status'           => 'good',
                    'last_updated_at'  => now(),
                ]);
            }
        });
    }
}