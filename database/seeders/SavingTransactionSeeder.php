<?php

namespace Database\Seeders;

use App\Models\Savings;
use App\Models\SavingTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SavingTransactionSeeder extends Seeder
{
    /*
    |--------------------------------------------------------------------------
    | ATURAN SIMPANAN:
    | - POKOK  : Rp 5.000 satu kali saat masuk. Tidak pernah berubah.
    | - WAJIB  : Flat Rp 150.000/bulan, dipotong gaji, tidak boleh 0.
    | - SUKARELA: Nominal deal per anggota (monthly_amount), flat tiap bulan.
    |             Beberapa anggota belum deal (monthly_amount = 0) → skip.
    |--------------------------------------------------------------------------
    */

    // Nominal wajib flat semua anggota
    const WAJIB_MONTHLY = 150_000;

    // Deal sukarela per anggota (index sesuai urutan anggota di UserSeeder)
    // 0 = belum deal / tidak ikut sukarela
    const SUKARELA_DEALS = [
        300_000,  // anggota 1
        200_000,  // anggota 2
        0,        // anggota 3 - belum deal
        500_000,  // anggota 4
        0,        // anggota 5
        150_000,  // anggota 6
        0,        // anggota 7
        400_000,  // anggota 8
        0,        // anggota 9
        250_000,  // anggota 10
        0,        // anggota 11
        100_000,  // anggota 12
        0,        // anggota 13
        350_000,  // anggota 14
        0,        // anggota 15
        200_000,  // anggota 16
        0,        // anggota 17
        0,        // anggota 18
        500_000,  // anggota 19
        300_000,  // anggota 20
    ];

    public function run(): void
    {
        SavingTransaction::truncate();

        $members = User::where('role', 'member')
            ->orderBy('id')
            ->get();

        foreach ($members as $idx => $user) {
            $savings = Savings::where('user_id', $user->id)
                ->get()
                ->keyBy('type');

            // ── POKOK: satu kali deposit saat pertama masuk ──────────────────
            if ($pokok = $savings->get('pokok')) {
                if ($pokok->balance > 0) {
                    SavingTransaction::create([
                        'savings_id'  => $pokok->id,
                        'user_id'     => $user->id,
                        'type'        => 'deposit',
                        'amount'      => $pokok->balance,
                        'description' => 'Simpanan pokok awal keanggotaan',
                        'created_at'  => now()->subYears(3),
                        'updated_at'  => now()->subYears(3),
                    ]);
                }
            }

            // ── WAJIB: flat Rp 150.000 tiap bulan ───────────────────────────
            if ($wajib = $savings->get('wajib')) {
                if ($wajib->balance > 0) {
                    $months = (int) round($wajib->balance / self::WAJIB_MONTHLY);
                    $months = max(1, min($months, 36)); // 1-36 bulan

                    for ($m = $months; $m >= 1; $m--) {
                        SavingTransaction::create([
                            'savings_id'  => $wajib->id,
                            'user_id'     => $user->id,
                            'type'        => 'deposit',
                            'amount'      => self::WAJIB_MONTHLY,
                            'description' => 'Setoran simpanan wajib ' . now()->subMonths($m)->format('F Y'),
                            'created_at'  => now()->subMonths($m)->startOfMonth(),
                            'updated_at'  => now()->subMonths($m)->startOfMonth(),
                        ]);
                    }
                }
            }

            // ── SUKARELA: flat monthly_amount dari deal ──────────────────────
            if ($sukarela = $savings->get('sukarela')) {
                $dealAmount = (int) ($sukarela->monthly_amount ?? 0);

                // Fallback ke SUKARELA_DEALS array jika monthly_amount belum diset
                if ($dealAmount === 0 && isset(self::SUKARELA_DEALS[$idx])) {
                    $dealAmount = self::SUKARELA_DEALS[$idx];
                }

                if ($dealAmount > 0 && $sukarela->balance > 0) {
                    $months = (int) round($sukarela->balance / $dealAmount);
                    $months = max(1, min($months, 24)); // 1-24 bulan

                    for ($m = $months; $m >= 1; $m--) {
                        SavingTransaction::create([
                            'savings_id'  => $sukarela->id,
                            'user_id'     => $user->id,
                            'type'        => 'deposit',
                            'amount'      => $dealAmount,
                            'description' => 'Setoran simpanan sukarela ' . now()->subMonths($m)->format('F Y'),
                            'created_at'  => now()->subMonths($m)->startOfMonth(),
                            'updated_at'  => now()->subMonths($m)->startOfMonth(),
                        ]);
                    }

                    // Update monthly_amount di tabel savings sesuai deal
                    $sukarela->update(['monthly_amount' => $dealAmount]);
                }
                // Jika dealAmount = 0, tidak ada transaksi → saldo sukarela = 0
            }
        }

        $this->command->info('SavingTransactionSeeder: ' . SavingTransaction::count() . ' transaksi dibuat.');
    }
}