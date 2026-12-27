<?php

namespace App\Services;

use App\Models\FiscalYear;
use App\Models\Journal;
use App\Models\Loan;
use App\Models\Savings;
use App\Models\ShuDistribution;
use App\Models\ShuOtherIncome;
use App\Models\ShuPeriod;
use App\Models\User;
use App\Services\Ledger\LedgerPosting;
use App\Services\Ledger\LedgerException;
use App\Services\Ledger\ReportService;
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
    public static function preview(ShuPeriod $period, float $pphRate = 10.0): array
    {
        $members = User::where('role', 'member')
            ->where('is_active', true)
            ->with('savings')
            ->get();

        $totalIncome  = (int) round((float)$period->income_interest + (float)$period->income_other);
        $totalShu     = (int) round($totalIncome - (float)$period->operational_cost);
        $danaModal    = self::pctOf($totalShu, $period->pct_modal);
        $danaUsaha    = self::pctOf($totalShu, $period->pct_usaha);
        $danaCadangan = self::pctOf($totalShu, $period->pct_cadangan);

        $totalSimpanan = $members->sum(fn($m) => $m->savings->sum('balance'));
        $totalPinjaman = self::getTotalPinjamanAnggota($members, $period->year);

        $items = $members->map(function ($member) use ($danaModal, $danaUsaha, $totalSimpanan, $totalPinjaman, $period, $pphRate) {
            $simpananMember = (float) $member->savings->sum('balance');
            $pinjamanMember = (float) self::getPinjamanAnggota($member->id, $period->year);

            $bobotModal = $totalSimpanan > 0 ? $simpananMember / $totalSimpanan : 0;
            $bobotUsaha = $totalPinjaman > 0 ? $pinjamanMember / $totalPinjaman : 0;

            // Dibulatkan ke bawah per anggota: jumlah seluruh anggota tidak pernah melebihi dana pos.
            $shuModal  = (int) floor($danaModal * $bobotModal + 1e-6);
            $shuUsaha  = (int) floor($danaUsaha * $bobotUsaha + 1e-6);
            $shuTotal  = $shuModal + $shuUsaha;

            // PPh SHU (bulat); netto = bruto - PPh
            $pphAmount = (int) round($shuTotal * $pphRate / 100);
            $shuNet    = $shuTotal - $pphAmount;

            return [
                'user_id'        => $member->id,
                'name'           => $member->name,
                'simpanan_total' => $simpananMember,
                'pinjaman_total' => $pinjamanMember,
                'bobot_modal'    => round($bobotModal * 100, 4),
                'bobot_usaha'    => round($bobotUsaha * 100, 4),
                'shu_modal'      => $shuModal,
                'shu_usaha'      => $shuUsaha,
                'shu_total'      => $shuTotal,
                'pph_rate'       => $pphRate,
                'pph_amount'     => $pphAmount,
                'shu_net'        => $shuNet,
                'already_paid'   => ShuDistribution::where('shu_period_id', $period->id)
                    ->where('user_id', $member->id)
                    ->where('status', 'paid')
                    ->exists(),
            ];
        })->sortByDesc('shu_total')->values();

        return [
            'period_id'         => $period->id,
            'year'              => $period->year,
            'total_income'      => $totalIncome,
            'operational_cost'  => (float)$period->operational_cost,
            'total_shu'         => $totalShu,
            'dana_modal'        => $danaModal,
            'dana_usaha'        => $danaUsaha,
            'dana_cadangan'     => $danaCadangan,
            'pct_modal'         => (float)$period->pct_modal,
            'pct_usaha'         => (float)$period->pct_usaha,
            'pct_cadangan'      => (float)$period->pct_cadangan,
            'pph_rate'          => $pphRate,
            'total_pph'         => round($items->sum('pph_amount'), 2),
            'total_shu_net'     => round($items->sum('shu_net'), 2),
            'total_simpanan'    => $totalSimpanan,
            'total_pinjaman'    => $totalPinjaman,
            'total_members'     => $members->count(),
            'total_shu_dibagi'  => round($items->sum('shu_total'), 2),
            'items'             => $items,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | CALCULATE — Hitung dan simpan distribusi ke database
    |--------------------------------------------------------------------------
    */
    public static function calculate(ShuPeriod $period, int $calculatedBy, float $pphRate = 10.0): ShuPeriod
    {
        if ($period->isDistributed()) {
            throw new \Exception('Periode ini sudah didistribusikan, tidak bisa dihitung ulang.');
        }

        return DB::transaction(function () use ($period, $calculatedBy, $pphRate) {

            $preview = self::preview($period, $pphRate);

            // Hapus distribusi lama kalau ada (recalculate)
            ShuDistribution::where('shu_period_id', $period->id)->delete();

            // Simpan distribusi per anggota — sekarang termasuk pph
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
                    'pph_rate'       => $item['pph_rate'],
                    'pph_amount'     => $item['pph_amount'],
                    'shu_net'        => $item['shu_net'],
                    'status'         => 'pending',
                ]);
            }

            $period->update([
                'total_income'           => $preview['total_income'],
                'total_shu'              => $preview['total_shu'],
                'dana_modal'             => $preview['dana_modal'],
                'dana_usaha'             => $preview['dana_usaha'],
                'dana_cadangan'          => $preview['dana_cadangan'],
                'total_simpanan_anggota' => $preview['total_simpanan'],
                'total_pinjaman_anggota' => $preview['total_pinjaman'],
                'status'                 => ShuPeriod::STATUS_CALCULATED,
                'calculated_by'          => $calculatedBy,
                'calculated_at'          => now(),
            ]);

            return $period->fresh();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | DISTRIBUTE — Bayarkan SHU ke semua anggota
    |--------------------------------------------------------------------------
    | PENTING: yang masuk ke simpanan / dibayarkan adalah shu_net (sudah dipotong PPh)
    | bukan shu_total
    */
    public static function distribute(ShuPeriod $period, string $method, int $distributedBy): array
    {
        if (!$period->isCalculated()) {
            throw new \Exception('Periode harus dikalkulasi dulu sebelum didistribusikan.');
        }

        // Bila pembukuan dipakai, SHU baru boleh dibagikan setelah tahun buku ditutup
        // (penutupan itulah yang membentuk kewajiban "SHU yg harus dibagi" di neraca).
        if (self::ledgerActive() && !FiscalYear::isYearClosed($period->year)) {
            throw new \Exception("Tutup buku tahun {$period->year} dulu di menu Pembukuan sebelum membagikan SHU.");
        }

        return DB::transaction(function () use ($period, $method, $distributedBy) {

            $distributions = ShuDistribution::where('shu_period_id', $period->id)
                ->where('status', 'pending')
                ->where('shu_total', '>', 0)
                ->get();

            $distributed  = 0;
            $totalPaid    = 0;
            $totalPph     = 0;

            foreach ($distributions as $dist) {

                // Gunakan shu_net (sudah dipotong PPh) bukan shu_total
                $amountToDistribute = (float) $dist->shu_net_effective;

                if ($amountToDistribute <= 0) continue;

                // Kalau method simpanan — masuk ke saldo sukarela pakai shu_net
                if ($method === 'simpanan') {
                    SavingService::deposit(
                        userId:      $dist->user_id,
                        amount:      $amountToDistribute,
                        type:        Savings::TYPE_SUKARELA,
                        description: "SHU Bersih Tahun {$period->year} (setelah PPh {$dist->pph_rate}%)",
                        createdBy:   $distributedBy,
                        postLedger:  false,     // non-tunai: dijurnal oleh LedgerPosting::shuPaid
                    );
                }

                $dist->update([
                    'status'      => 'paid',
                    'paid_method' => $method,
                    'paid_at'     => now(),
                    'paid_by'     => $distributedBy,
                ]);

                if (self::ledgerActive()) {
                    LedgerPosting::shuPaid($dist->refresh(), $method);
                }

                $distributed++;
                $totalPaid += $amountToDistribute;
                $totalPph  += (float) $dist->pph_amount;
            }

            $period->update([
                'status'         => ShuPeriod::STATUS_DISTRIBUTED,
                'distributed_by' => $distributedBy,
                'distributed_at' => now(),
            ]);

            return [
                'distributed'   => $distributed,
                'total_paid'    => round($totalPaid, 2),   // total shu_net yang dibayarkan
                'total_pph'     => round($totalPph, 2),    // total PPh yang dipotong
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
    private static function getTotalPinjamanAnggota(Collection $members, int $year): float
    {
        return $members->sum(fn($m) => self::getPinjamanAnggota($m->id, $year));
    }

    private static function getPinjamanAnggota(int $userId, int $year): float
    {
        return (float) DB::table('loan_installments')
            ->join('loans', 'loans.id', '=', 'loan_installments.loan_id')
            ->where('loans.user_id', $userId)
            ->whereYear('loan_installments.paid_at', $year)
            ->where('loan_installments.status', 'paid')
            ->sum('loan_installments.' . (config('koperasi.shu.member_basis', 'interest') === 'principal' ? 'paid_principal' : 'paid_interest'));
    }

    /*
    |--------------------------------------------------------------------------
    | PEMBUKUAN — angka SHU diambil dari buku besar (PHU)
    |--------------------------------------------------------------------------
    */
    public static function ledgerActive(): bool
    {
        return Journal::query()->exists();
    }

    /**
     * Isi pendapatan, biaya, dan persentase pos dari buku besar (PHU tahun periode).
     * total_shu pada periode = laba bersih buku besar, sehingga SHU selalu cocok dengan neraca.
     */
    public static function syncFromLedger(ShuPeriod $period): array
    {
        if (!$period->isDraft()) {
            throw new \Exception('Hanya periode berstatus draft yang dapat disinkronkan dari pembukuan.');
        }

        $phu = ReportService::labaRugi($period->year);
        $laba = (int) $phu['laba_bersih_buku'];
        if ($laba <= 0) {
            throw new LedgerException("Tahun {$period->year} belum memiliki laba bersih di pembukuan (Rp " . number_format($laba, 0, ',', '.') . ').');
        }

        $jasa  = (int) $phu['pendapatan']['lines'][0]['amount'];
        $lain  = (int) $phu['pendapatan']['lines'][1]['amount'];
        $biaya = $jasa + $lain - $laba;                    // seluruh beban, pajak, dan biaya RAT
        $pools = config('koperasi.shu.pools');

        $period->update([
            'income_interest'  => $jasa,
            'income_other'     => $lain,
            'operational_cost' => $biaya,
            'pct_modal'        => 0,
            'pct_usaha'        => $pools['anggota'],
            'pct_cadangan'     => $pools['cadangan'],
        ]);

        return ['laba_bersih' => $laba, 'income_interest' => $jasa, 'income_other' => $lain, 'operational_cost' => $biaya, 'pembagian' => $phu['pembagian']];
    }

    /** Persentase (dua desimal) dari nominal bulat, tanpa float. */
    private static function pctOf(int $amount, mixed $pct): int
    {
        return intdiv($amount * (int) round((float) $pct * 100), 10000);
    }

    public static function syncInterestIncome(ShuPeriod $period): float
    {
        $income = self::getInterestIncome($period->year);
        $period->update(['income_interest' => $income]);
        return $income;
    }
}