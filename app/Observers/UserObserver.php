<?php

namespace App\Observers;

use App\Models\CreditScore;
use App\Models\Savings;
use App\Models\User;

class UserObserver
{
    /**
     * Handle the User "created" event.
     * Auto-buat 3 akun simpanan (pokok, wajib, sukarela) untuk member baru.
     */
    public function created(User $user): void
    {
        if ($user->role !== 'member') {
            return;
        }

        // Buat 3 akun simpanan terpisah
        foreach (Savings::TYPES as $type) {
            Savings::firstOrCreate(
                ['user_id' => $user->id, 'type' => $type],
                ['balance' => 0, 'status' => 'active']
            );
        }

        // Buat credit score awal
        CreditScore::firstOrCreate(
            ['user_id' => $user->id],
            [
                'score'           => 100,
                'status'          => 'good',
                'last_updated_at' => now(),
            ]
        );
    }

    public function updated(User $user): void {}
    public function deleted(User $user): void {}
    public function restored(User $user): void {}
    public function forceDeleted(User $user): void {}
}