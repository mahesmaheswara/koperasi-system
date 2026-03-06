<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Savings;
use App\Services\SavingService;

class MonthlyKoperasiRun extends Command
{
    protected $signature = 'koperasi:monthly-run';

    protected $description = 'Run monthly koperasi process (interest, checks, etc)';

    public function handle()
    {
        $this->info("🚀 Starting Monthly Koperasi Process...");

        $savingsAccounts = Savings::all();

        foreach ($savingsAccounts as $saving) {

            $userId = $saving->user_id;

            // ambil saldo dari service
            $balance = SavingService::getBalance($userId);

            if ($balance <= 0) {
                continue;
            }

            // bunga 0.5% per bulan
            $interest = $balance * 0.005;

            SavingService::deposit(
                $userId,
                $interest,
                "Bunga simpanan bulan " . now()->format('F Y')
            );

            $this->line("✔ Interest applied for user {$userId}");
        }

        $this->info("✅ Monthly process completed.");
    }
}