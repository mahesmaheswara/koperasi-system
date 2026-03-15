<?php

namespace Database\Seeders;

use App\Models\SavingRate;
use Illuminate\Database\Seeder;

class SavingRateSeeder extends Seeder
{
    public function run(): void
    {
        // History rate — naik dari tahun ke tahun
        $rates = [
            ['rate_percent' => 4.50, 'period_start' => '2024-01-01', 'period_end' => '2024-06-30', 'notes' => 'Rate semester 1 2024'],
            ['rate_percent' => 5.00, 'period_start' => '2024-07-01', 'period_end' => '2024-12-31', 'notes' => 'Kenaikan rate semester 2 2024'],
            ['rate_percent' => 5.50, 'period_start' => '2025-01-01', 'period_end' => '2025-06-30', 'notes' => 'Rate semester 1 2025'],
            ['rate_percent' => 6.00, 'period_start' => '2025-07-01', 'period_end' => '2025-12-31', 'notes' => 'Kenaikan rate semester 2 2025'],
            ['rate_percent' => 6.50, 'period_start' => '2026-01-01', 'period_end' => null,         'notes' => 'Rate aktif 2026 — berlaku sekarang'],
        ];

        foreach ($rates as $rate) {
            SavingRate::firstOrCreate(
                ['period_start' => $rate['period_start'], 'saving_type' => 'sukarela'],
                [
                    'saving_type'  => 'sukarela',
                    'rate_percent' => $rate['rate_percent'],
                    'period_end'   => $rate['period_end'],
                    'notes'        => $rate['notes'],
                    'created_by'   => 1,
                ]
            );
        }

        $this->command->info('✅ SavingRateSeeder: 5 rate periods created (aktif: 6.5%/thn)');
    }
}
