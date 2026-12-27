<?php
namespace Database\Seeders;
use App\Models\User;
use Illuminate\Database\Seeder;

class ActivateAllMembersSeeder extends Seeder
{
    public function run(): void
    {
        User::where('role', 'member')->update([
            'status'             => 'active',
            'is_active'          => true,
            'email_verified_at'  => now(),
        ]);

        $this->command->info('Semua akun member diaktifkan.');
    }
}