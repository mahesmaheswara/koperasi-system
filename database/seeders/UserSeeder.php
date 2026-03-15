<?php

namespace Database\Seeders;

use App\Models\CreditScore;
use App\Models\Savings;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    // Nama-nama Indonesia yang realistis
    private array $namaDepan = [
        'Budi', 'Siti', 'Ahmad', 'Dewi', 'Rizky', 'Nur', 'Andi', 'Rina',
        'Hendra', 'Yuli', 'Dian', 'Fajar', 'Lestari', 'Agus', 'Wati',
        'Bayu', 'Fitri', 'Wahyu', 'Sri', 'Riko', 'Indah', 'Yoga',
        'Maya', 'Arif', 'Ratna',
    ];

    private array $namaBelakang = [
        'Santoso', 'Rahayu', 'Wijaya', 'Kusuma', 'Pratama', 'Sari',
        'Hidayat', 'Permana', 'Wibowo', 'Anggraini', 'Susanto', 'Putra',
        'Lestari', 'Nugroho', 'Handayani', 'Setiawan', 'Maharani',
        'Purnomo', 'Safitri', 'Gunawan', 'Utami', 'Firmansyah',
        'Cahyani', 'Kurniawan', 'Prasetiyo',
    ];

    public function run(): void
    {
        // ── Admin ─────────────────────────────────────────────────
        User::firstOrCreate(
            ['email' => 'admin@koperasi.com'],
            [
                'name'      => 'Super Admin',
                'password'  => Hash::make('password'),
                'role'      => 'admin',
                'is_active' => true,
            ]
        );

        // ── 20 Anggota ────────────────────────────────────────────
        $members = [];
        for ($i = 0; $i < 20; $i++) {
            $nama  = $this->namaDepan[$i] . ' ' . $this->namaBelakang[$i];
            $email = strtolower($this->namaDepan[$i]) . '.' . strtolower($this->namaBelakang[$i]) . '@gmail.com';

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name'      => $nama,
                    'password'  => Hash::make('password'),
                    'role'      => 'member',
                    'is_active' => $i < 18, // 2 anggota non-aktif
                ]
            );

            // Pastikan 3 akun simpanan ada
            foreach (Savings::TYPES as $type) {
                Savings::firstOrCreate(
                    ['user_id' => $user->id, 'type' => $type],
                    ['balance' => 0, 'status' => 'active']
                );
            }

            // Credit score bervariasi
            $scoreMap = [
                'good'    => [80, 100],
                'warning' => [50, 79],
                'blocked' => [0, 49],
            ];
            $status = $i < 14 ? 'good' : ($i < 18 ? 'warning' : 'blocked');
            [$min, $max] = $scoreMap[$status];

            CreditScore::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'score'           => rand($min, $max),
                    'status'          => $status,
                    'last_updated_at' => now()->subDays(rand(1, 90)),
                ]
            );

            $members[] = $user;
        }

        // ── Set saldo simpanan realistis ───────────────────────────
        // POKOK : Rp 5.000 satu kali saat masuk (15 aktif, 5 belum bayar)
        // WAJIB : flat Rp 150.000/bln × jumlah bulan
        // SUKARELA: flat monthly_amount × jumlah bulan (0 = belum deal)

        // Pokok: 5000 untuk 15 anggota aktif, 0 untuk 5 sisanya
        $pokoks = array_merge(array_fill(0, 15, 5000), array_fill(0, 5, 0));

        // Wajib: Rp 150.000 × bulan (16 = 24 bln, 12 = 18 bln, dst. Beberapa belum bayar)
        $wajibMonths = [24, 18, 21, 8,  15, 24, 4,  24, 12, 24, 18, 9,  21, 6, 15, 2, 0, 0, 0, 0];
        $wajibs      = array_map(fn($m) => $m * 150_000, $wajibMonths);

        // Sukarela: deal nominal per anggota, 0 = belum deal
        $sukarelaDeal   = [300_000, 200_000, 0, 500_000, 0, 150_000, 0, 400_000, 0, 250_000, 0, 100_000, 0, 350_000, 0, 200_000, 0, 0, 500_000, 300_000];
        $sukarelaMonths = [16,      18,      0, 12,      0, 20,      0, 18,      0, 14,      0, 16,      0, 10,      0, 8,       0, 0, 6,       8      ];
        $sukarelaBal    = array_map(fn($deal, $months) => $deal * $months, $sukarelaDeal, $sukarelaMonths);

        foreach ($members as $i => $user) {
            Savings::where('user_id', $user->id)->where('type', 'pokok')
                ->update(['balance' => $pokoks[$i] ?? 0]);

            Savings::where('user_id', $user->id)->where('type', 'wajib')
                ->update(['balance' => $wajibs[$i] ?? 0]);

            Savings::where('user_id', $user->id)->where('type', 'sukarela')
                ->update([
                    'balance'        => $sukarelaBal[$i]  ?? 0,
                    'monthly_amount' => $sukarelaDeal[$i] ?? 0,
                ]);
        }

        $this->command->info('✅ UserSeeder: 1 admin + 20 anggota created');
    }
}