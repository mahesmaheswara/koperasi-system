<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,         // 1. User & anggota dulu
            SavingRateSeeder::class,   // 2. Rate bagi hasil
            SavingTransactionSeeder::class, // 3. Transaksi simpanan
            LoanSeeder::class,         // 4. Pinjaman + angsuran
            SavingProfitSeeder::class, // 5. Distribusi bagi hasil
        ]);
    }
}