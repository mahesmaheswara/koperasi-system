<?php

namespace App\Services;

use App\Models\Loan;
use App\Models\Savings;
use App\Models\ShuDistribution;
use App\Models\ShuOtherIncome;
use App\Models\ShuPeriod;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ShuService
{
    /*
    |--------------------------------------------------------------------------
    | GET INTEREST INCOME — Total bunga terbayar dalam periode
    |--------------------------------------------------------------------------
    */
    public static function getInterestIncome(int $year): float
    {
        $start = Carbon::create($year)->startOfYear()->toDateString();
        $end   = Carbon::create($year)->endOfYear()->toDateString();

        // Sum bunga dari angsuran yang terbayar dalam periode
        return (float) DB::table('loan_installments')
            ->whereBetween('paid_at', [$start, $end])
            ->where('status', 'paid')
            ->sum('paid_interest');
    }

    /*
    |--------------------------------------------------------------------------
    | PREVIEW — Simulasi kalkulasi tanpa menyimpan ke database
    |--------------------------------------------------------------------------
    */
    public static function preview(ShuPeriod $period): array
    {
        $members = User::where('role', 'member')
            ->where('is_active', true)
            ->with('savings')
            ->get();

        // Hitung total SHU
        $totalIncome      = round((float)$period->income_interest + (float)$period->income_other, 2);
        $totalShu         = round($totalIncome - (float)$period->operational_cost, 2);
        $danaModal        = round($totalShu * ((float)$period->pct_modal    / 100), 2);
        $danaUsaha        = round($totalShu * ((float)$period->pct_usaha    / 100), 2);
        $danaCadangan     = round($totalShu * ((float)$period->pct_cadangan / 100), 2);

        // Snapshot total partisipasi anggota aktif
        $totalSimpanan = $members->sum(fn($m) => $m->savings->sum('balance'));
        $totalPinjaman = self::getTotalPinjamanAnggota($members, $period->year);

        $items = $members->map(function ($member) use ($danaModal, $danaUsaha, $totalSimpanan, $totalPinjaman, $period) {
            $simpananMember = (float) $member->savings->sum('balance');
            $pinjamanMember = (float) self::getPinjamanAnggota($member->id, $period->year);

            $bobotModal = $totalSimpanan > 0 ? $simpananMember / $totalSimpanan : 0;
            $bobotUsaha = $totalPinjaman > 0 ? $pinjamanMember / $totalPinjaman : 0;

            $shuModal = round($danaModal * $bobotModal, 2);
            $shuUsaha = round($danaUsaha * $bobotUsaha, 2);
            $shuTotal = round($shuModal + $shuUsaha, 2);

            return [
                'user_id'        => $member->id,
                'name'           => $member->name,
                'simpanan_total' => $simpananMember,
                'pinjaman_total' => $pinjamanMember,
                'bobot_modal'    => round($bobotModal * 100, 4),  // dalam %
                'bobot_usaha'    => round($bobotUsaha * 100, 4),
                'shu_modal'      => $shuModal,
                'shu_usaha'      => $shuUsaha,
                'shu_total'      => $shuTotal,
                'already_paid'   => ShuDistribution::where('shu_period_id', $period->id)
                    ->where('user_id', $member->id)
                    ->where('status', 'paid')
                    ->exists(),
            ];
        })->sortByDesc('shu_total')->values();

        return [
            'period_id'        => $period->id,
            'year'             => $period->year,
            'total_income'     => $totalIncome,
            'operational_cost' => (float)$period->operational_cost,
            'total_shu'        => $totalShu,
            'dana_modal'       => $danaModal,
            'dana_usaha'       => $danaUsaha,
            'dana_cadangan'    => $danaCadangan,
            'pct_modal'        => (float)$period->pct_modal,
            'pct_usaha'        => (float)$period->pct_usaha,
            'pct_cadangan'     => (float)$period->pct_cadangan,
            'total_simpanan'   => $totalSimpanan,
            'total_pinjaman'   => $totalPinjaman,
            'total_members'    => $members->count(),
            'total_shu_dibagi' => round($items->sum('shu_total'), 2),
            'items'            => $items,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | CALCULATE — Hitung dan simpan distribusi ke database
    |--------------------------------------------------------------------------
    */
    public static function calculate(ShuPeriod $period, int $calculatedBy): ShuPeriod
    {
        if ($period->isDistributed()) {
            throw new \Exception('Periode ini sudah didistribusikan, tidak bisa dihitung ulang.');
        }

        return DB::transaction(function () use ($period, $calculatedBy) {

            $preview = self::preview($period);

            // Hapus distribusi lama kalau ada (recalculate)
            ShuDistribution::where('shu_period_id', $period->id)->delete();

            // Simpan distribusi per anggota
            foreach ($preview['items'] as $item) {
                ShuDistribution::create([
                    'shu_period_id'  => $period->id,
                    'user_id'        => $item['user_id'],
                    'simpanan_total' => $item['simpanan_total'],
                    'pinjaman_total' => $item['pinjaman_total'],
                    'bobot_modal'    => $item['bobot_modal'] / 100,
                    'bobot_usaha'    => $item['bobot_usaha'] / 100,
                    'shu_modal'      => $item['shu_modal'],
                    'shu_usaha'      => $item['shu_usaha'],
                    'shu_total'      => $item['shu_total'],
                    'status'         => 'pending',
                ]);
            }

            // Update period dengan computed values
            $period->update([
                'total_income'            => $preview['total_income'],
                'total_shu'               => $preview['total_shu'],
                'dana_modal'              => $preview['dana_modal'],
                'dana_usaha'              => $preview['dana_usaha'],
                'dana_cadangan'           => $preview['dana_cadangan'],
                'total_simpanan_anggota'  => $preview['total_simpanan'],
                'total_pinjaman_anggota'  => $preview['total_pinjaman'],
                'status'                  => ShuPeriod::STATUS_CALCULATED,
                'calculated_by'           => $calculatedBy,
                'calculated_at'           => now(),
            ]);

            return $period->fresh();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | DISTRIBUTE — Bayarkan SHU ke semua anggota
    |--------------------------------------------------------------------------
    | method: 'simpanan' = masuk ke saldo sukarela
    |          'tunai'   = catat saja, tidak masuk saldo
    |          'transfer'= catat saja, tidak masuk saldo
    */
    public static function distribute(ShuPeriod $period, string $method, int $distributedBy): array
    {
        if (!$period->isCalculated()) {
            throw new \Exception('Periode harus dikalkulasi dulu sebelum didistribusikan.');
        }

        return DB::transaction(function () use ($period, $method, $distributedBy) {

            $distributions = ShuDistribution::where('shu_period_id', $period->id)
                ->where('status', 'pending')
                ->where('shu_total', '>', 0)
                ->get();

            $distributed = 0;
            $totalPaid   = 0;

            foreach ($distributions as $dist) {

                // Kalau method simpanan — masuk ke saldo sukarela
                if ($method === 'simpanan') {
                    SavingService::deposit(
                        userId:      $dist->user_id,
                        amount:      (float) $dist->shu_total,
                        type:        \App\Models\Savings::TYPE_SUKARELA,
                        description: "SHU Tahun {$period->year}",
                        createdBy:   $distributedBy,
                    );
                }

                $dist->update([
                    'status'      => 'paid',
                    'paid_method' => $method,
                    'paid_at'     => now(),
                    'paid_by'     => $distributedBy,
                ]);

                $distributed++;
                $totalPaid += (float) $dist->shu_total;
            }

            // Update periode ke distributed
            $period->update([
                'status'         => ShuPeriod::STATUS_DISTRIBUTED,
                'distributed_by' => $distributedBy,
                'distributed_at' => now(),
            ]);

            return [
                'distributed'   => $distributed,
                'total_paid'    => round($totalPaid, 2),
                'method'        => $method,
                'period_year'   => $period->year,
            ];
        });
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORT CSV DATA
    |--------------------------------------------------------------------------
    */
    public static function getExportData(ShuPeriod $period): Collection
    {
        return ShuDistribution::where('shu_period_id', $period->id)
            ->with('user:id,name,email')
            ->orderByDesc('shu_total')
            ->get();
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS PRIVATE
    |--------------------------------------------------------------------------
    */

    /**
     * Total pinjaman yang dibayar (principal terbayar) oleh semua anggota
     * dalam tahun tertentu — digunakan sebagai basis bobot usaha
     */
    private static function getTotalPinjamanAnggota(Collection $members, int $year): float
    {
        return $members->sum(fn($m) => self::getPinjamanAnggota($m->id, $year));
    }

    /**
     * Total cicilan pokok yang dibayar anggota dalam tahun tersebut
     * (bukan outstanding, tapi partisipasi membayar)
     */
    private static function getPinjamanAnggota(int $userId, int $year): float
    {
        return (float) DB::table('loan_installments')
            ->join('loans', 'loans.id', '=', 'loan_installments.loan_id')
            ->where('loans.user_id', $userId)
            ->whereYear('loan_installments.paid_at', $year)
            ->where('loan_installments.status', 'paid')
            ->sum('loan_installments.paid_principal');
    }

    /*
    |--------------------------------------------------------------------------
    | AUTO-FILL INTEREST INCOME — Update income_interest dari data payments
    |--------------------------------------------------------------------------
    */
    public static function syncInterestIncome(ShuPeriod $period): float
    {
        $income = self::getInterestIncome($period->year);

        $period->update(['income_interest' => $income]);

        return $income;
    }
}