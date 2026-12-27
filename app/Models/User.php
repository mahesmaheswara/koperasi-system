<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'is_active',
        'no_hp', 'alamat', 'tanggal_lahir', 'tanggal_bergabung',
        'status', 'rejection_reason', 'approved_at', 'approved_by',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
            'tanggal_lahir'     => 'date',
            'tanggal_bergabung' => 'date',
            'approved_at'       => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */
    public function savings(): HasMany
    {
        return $this->hasMany(Savings::class);
    }

    public function savingsSukarela(): HasOne
    {
        return $this->hasOne(Savings::class)->where('type', Savings::TYPE_SUKARELA);
    }

    public function savingsWajib(): HasOne
    {
        return $this->hasOne(Savings::class)->where('type', Savings::TYPE_WAJIB);
    }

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

    public function savingTransactions(): HasMany
    {
        return $this->hasMany(SavingTransaction::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function accountVerifications(): HasMany
    {
        return $this->hasMany(AccountVerification::class);
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS — Role
    |--------------------------------------------------------------------------
    */
    public function isAdmin(): bool  { return $this->role === 'admin'; }
    public function isMember(): bool { return $this->role === 'member'; }

    public function getRedirectRoute(): string
    {
        return $this->isAdmin() ? 'admin.dashboard' : 'member.dashboard';
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS — Status
    |--------------------------------------------------------------------------
    */
    public function isPending(): bool  { return $this->status === 'pending'; }
    public function isActive(): bool   { return $this->status === 'active'; }
    public function isRejected(): bool { return $this->status === 'rejected'; }

    public function canLogin(): bool
    {
        // Admin selalu bisa login
        if ($this->isAdmin()) return true;
        // Member harus email verified + status active
        return $this->hasVerifiedEmail() && $this->isActive();
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS — Savings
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
    | MODEL EVENTS
    |--------------------------------------------------------------------------
    */
    protected static function booted(): void
    {
        static::created(function (User $user) {
            if ($user->role !== 'member') return;

            foreach (Savings::TYPES as $type) {
                if (!$user->savings()->where('type', $type)->exists()) {
                    $user->savings()->create([
                        'type'    => $type,
                        'balance' => 0,
                        'status'  => 'active',
                    ]);
                }
            }

            if (!$user->creditScore()->exists()) {
                $user->creditScore()->create([
                    'score'           => 100,
                    'status'          => 'good',
                    'last_updated_at' => now(),
                ]);
            }
        });
    }

    public function getAvatarUrl(): string
    {
        if ($this->avatar && \Storage::disk('public')->exists($this->avatar)) {
            return asset('storage/' . $this->avatar);
        }
        // Default avatar: inisial nama
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name)
            . '&background=1a56db&color=fff&size=128&bold=true';
    }
}