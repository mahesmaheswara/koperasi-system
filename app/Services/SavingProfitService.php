<?php

namespace App\Services;

use App\Models\Savings;
use App\Models\SavingProfit;
use App\Models\SavingRate;
use App\Services\Ledger\LedgerPosting;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SavingProfitService
{
    /*
    |--------------------------------------------------------------------------
    | PREVIEW — Simulasi bagi hasil sebelum distribusi
    |--------------------------------------------------------------------------
    | Menghitung estimasi tanpa menyimpan ke database
    */
    public static function preview(
        string $periodStart,
        ?float $customRate = null
    ): array {
        $start = Carbon::parse($periodStart)->startOfMonth();

        // Ambil rate yang berlaku (atau gunakan custom rate untuk simulasi)
        $rate = $customRate
            ? (object)['rate_percent' => $customRate, 'id' => null]
            : SavingRateService::getRateForDate($start);

        if (!$rate) {
            throw new \Exception('Tidak ada rate yang berlaku untuk periode ini.');
        }

        // Ambil semua akun sukarela aktif
        $accounts = Savings::sukarela()->active()->with('user:id,name')->get();

        $items = $accounts->map(function ($savings) use ($start, $rate) {
            // Saldo AWAL periode = saldo saat tanggal 1 bulan
            // Karena kita tidak snapshot saldo harian, pakai saldo saat ini
            // (untuk production bisa gunakan event sourcing dari transactions)
            $principalAmount = (float) $savings->balance;
            $profitAmount    = round(
                $principalAmount * ($rate->rate_percent / 12 / 100),
                0
            );

            return [
                'savings_id'       => $savings->id,
                'user_id'          => $savings->user_id,
                'name'             => $savings->user?->name ?? '-',
                'principal_amount' => $principalAmount,
                'profit_amount'    => $profitAmount,
                'rate_percent'     => $rate->rate_percent,
                'already_done'     => SavingProfit::where('savings_id', $savings->id)
                    ->where('period_start', $start->toDateString())
                    ->whereIn('status', ['pending', 'distributed'])
                    ->exists(),
            ];
        });

        return [
            'period_start'  => $start->toDateString(),
            'period_end'    => $start->copy()->endOfMonth()->toDateString(),
            'period_label'  => $start->format('F Y'),
            'rate_percent'  => $rate->rate_percent,
            'rate_id'       => $rate->id ?? null,
            'total_accounts'=> $items->count(),
            'total_profit'  => round($items->sum('profit_amount'), 2),
            'items'         => $items,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | DISTRIBUTE — Eksekusi distribusi bagi hasil
    |--------------------------------------------------------------------------
    | Buat record SavingProfit + deposit ke saldo sukarela masing-masing anggota
    */
    public static function distribute(
        string $periodStart,
        int    $distributedBy
    ): array {
        $start = Carbon::parse($periodStart)->startOfMonth();
        $end   = $start->copy()->endOfMonth();

        $rate = SavingRateService::getRateForDate($start);

        if (!$rate) {
            throw new \Exception('Tidak ada rate yang berlaku untuk periode ' . $start->format('F Y') . '.');
        }

        return DB::transaction(function () use ($start, $end, $rate, $distributedBy) {

            $accounts = Savings::sukarela()->active()->lockForUpdate()->get();
            $results  = [];
            $skipped  = 0;

            foreach ($accounts as $savings) {

                // Skip jika sudah pernah didistribusi bulan ini
                $alreadyExists = SavingProfit::where('savings_id', $savings->id)
                    ->where('period_start', $start->toDateString())
                    ->whereIn('status', ['pending', 'distributed'])
                    ->exists();

                if ($alreadyExists) {
                    $skipped++;
                    continue;
                }

                $principalAmount = (float) $savings->balance;

                // Saldo 0 tidak perlu diproses
                if ($principalAmount <= 0) {
                    continue;
                }

                $profitAmount = round(
                    $principalAmount * ($rate->rate_percent / 12 / 100),
                    0
                );

                if ($profitAmount <= 0) {
                    continue;
                }

                // 1. Buat record profit
                $profit = SavingProfit::create([
                    'savings_id'       => $savings->id,
                    'saving_rate_id'   => $rate->id,
                    'principal_amount' => $principalAmount,
                    'profit_amount'    => $profitAmount,
                    'period_start'     => $start->toDateString(),
                    'period_end'       => $end->toDateString(),
                    'distributed_at'   => now(),
                    'distributed_by'   => $distributedBy,
                    'status'           => 'distributed',
                ]);

                // 2. Deposit ke saldo sukarela anggota
                SavingService::deposit(
                    userId:      $savings->user_id,
                    amount:      $profitAmount,
                    type:        Savings::TYPE_SUKARELA,
                    description: "Bagi Hasil " . $start->format('F Y'),
                    createdBy:   $distributedBy,
                    postLedger:  false,     // non-tunai: dijurnal sebagai beban jasa sukarela
                );

                LedgerPosting::savingProfit($profit);

                $results[] = [
                    'savings_id'    => $savings->id,
                    'user_id'       => $savings->user_id,
                    'profit_amount' => $profitAmount,
                ];
            }

            return [
                'period_label'     => $start->format('F Y'),
                'distributed'      => count($results),
                'skipped'          => $skipped,
                'total_distributed'=> round(collect($results)->sum('profit_amount'), 2),
                'rate_percent'     => $rate->rate_percent,
            ];
        });
    }

    /*
    |--------------------------------------------------------------------------
    | GET PROFIT HISTORY — Riwayat bagi hasil per akun sukarela
    |--------------------------------------------------------------------------
    */
    public static function getProfitHistory(int $savingsId)
    {
        return SavingProfit::where('savings_id', $savingsId)
            ->with('rate:id,rate_percent,period_start')
            ->orderBy('period_start', 'desc')
            ->get();
    }

    /*
    |--------------------------------------------------------------------------
    | GET SUMMARY — Total bagi hasil yang sudah didistribusikan
    |--------------------------------------------------------------------------
    */
    public static function getSummary(): array
    {
        return [
            'total_distributed'  => (float) SavingProfit::where('status', 'distributed')->sum('profit_amount'),
            'total_accounts'     => Savings::sukarela()->active()->count(),
            'last_period'        => SavingProfit::where('status', 'distributed')
                ->orderBy('period_start', 'desc')
                ->value('period_start'),
        ];
    }
}