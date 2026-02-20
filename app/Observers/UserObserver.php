<?php

namespace App\Observers;

use App\Models\CreditScore;
use App\Models\Savings;
use App\Models\User;

class UserObserver
{
    /**
     * Handle the User "created" event.
     */
    public function created(User $user): void
    {
        // Hanya untuk member
        if ($user->role === 'member') {

            Savings::create([
                'user_id' => $user->id,
                'balance' => 0,
                'status' => 'active',
            ]);

            CreditScore::create([
                'user_id' => $user->id,
                'score' => 100,
                'status' => 'good',
                'last_updated_at' => now(),
            ]);
        }
    }

    /**
     * Handle the User "updated" event.
     */
    public function updated(User $user): void
    {
        //
    }

    /**
     * Handle the User "deleted" event.
     */
    public function deleted(User $user): void
    {
        //
    }

    /**
     * Handle the User "restored" event.
     */
    public function restored(User $user): void
    {
        //
    }

    /**
     * Handle the User "force deleted" event.
     */
    public function forceDeleted(User $user): void
    {
        //
    }
}
