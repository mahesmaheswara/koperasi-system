<?php

namespace Database\Seeders;

use App\Models\Savings;
use App\Models\SavingProfit;
use App\Models\SavingRate;
use App\Models\SavingTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SavingProfitSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = Savings::sukarela()->active()->where('balance', '>', 0)->get();
        $count    = 0;

        // Distribusi 3 bulan terakhir (bukan bulan ini — belum didistribusi)
        $periods = [
            Carbon::now()->subMonths(3)->startOfMonth(),
            Carbon::now()->subMonths(2)->startOfMonth(),
            Carbon::now()->subMonths(1)->startOfMonth(),
        ];

        foreach ($periods as $periodStart) {
            $periodEnd = $periodStart->copy()->endOfMonth();

            // Cari rate yang berlaku
            $rate = SavingRate::where('saving_type', 'sukarela')
                ->where('period_start', '<=', $periodStart)
                ->where(function($q) use ($periodStart) {
                    $q->whereNull('period_end')
                      ->orWhere('period_end', '>=', $periodStart);
                })
                ->orderBy('period_start', 'desc')
                ->first();

            if (!$rate) continue;

            foreach ($accounts as $savings) {
                // Skip kalau sudah ada
                if (SavingProfit::where('savings_id', $savings->id)
                    ->where('period_start', $periodStart->toDateString())
                    ->exists()) continue;

                $principalAmount = (float) $savings->balance;
                if ($principalAmount <= 0) continue;

                $profitAmount = round($principalAmount * ($rate->rate_percent / 12 / 100), 0);
                if ($profitAmount <= 0) continue;

                $distributedAt = $periodEnd->copy()->addDays(rand(1, 5));

                // 1. Catat profit
                SavingProfit::create([
                    'savings_id'       => $savings->id,
                    'saving_rate_id'   => $rate->id,
                    'principal_amount' => $principalAmount,
                    'profit_amount'    => $profitAmount,
                    'period_start'     => $periodStart->toDateString(),
                    'period_end'       => $periodEnd->toDateString(),
                    'distributed_at'   => $distributedAt,
                    'distributed_by'   => 1,
                    'status'           => 'distributed',
                ]);

                // 2. Tambah ke saldo sukarela
                $savings->increment('balance', $profitAmount);

                // 3. Catat transaksi
                SavingTransaction::create([
                    'savings_id'  => $savings->id,
                    'user_id'     => $savings->user_id,
                    'type'        => 'deposit',
                    'amount'      => $profitAmount,
                    'description' => 'Bagi Hasil ' . $periodStart->format('F Y'),
                    'created_by'  => 1,
                    'created_at'  => $distributedAt,
                    'updated_at'  => $distributedAt,
                ]);

                $count++;
            }
        }

        $this->command->info("✅ SavingProfitSeeder: {$count} distribusi bagi hasil (3 bulan terakhir)");
    }
}