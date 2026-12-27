<?php

namespace App\Services\Shu;

use App\Models\FiscalYear;
use App\Models\ShuDistribution;
use App\Models\ShuPeriod;
use App\Services\Ledger\LedgerService;
use App\Services\Ledger\ReportService;
use App\Services\ShuService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Data lengkap untuk dashboard SHU / laporan RAT satu periode:
 * alur dana, pos pembagian, statistik penerima, banding tahun lalu,
 * kontrol & rekonsiliasi ke buku besar, dan jejak audit.
 * Semua uang integer rupiah; tidak mengubah data apa pun.
 */
class ShuInsightService
{
    public function dashboard(ShuPeriod $p): array
    {
        $p->loadMissing(['distributions.user', 'otherIncomes.creator', 'creator', 'calculator', 'distributor']);

        $flow   = $this->flow($p);
        $dist   = $p->distributions;
        $stats  = $this->stats($dist, $flow['member_pool']);
        $rows   = $this->memberRows($dist, $stats);
        $ledger = $this->ledger($p, $flow, $dist);

        return [
            'flow'       => $flow,
            'stats'      => $stats,
            'members'    => $rows,
            'histogram'  => $this->histogram($dist),
            'compare'    => $this->compare($p, $flow, $stats),
            'ledger'     => $ledger,
            'controls'   => $this->controls($p, $flow, $stats, $dist, $ledger),
            'audit'      => $this->audit($p, $ledger),
        ];
    }

    /* ------------------------------------------------------------------ alur dana */

    public function flow(ShuPeriod $p): array
    {
        $jasa  = (int) round((float) $p->income_interest);
        $lain  = (int) round((float) $p->income_other);
        $cost  = (int) round((float) $p->operational_cost);
        $total = $jasa + $lain;
        $shu   = $total - $cost;

        $pools = (array) config('koperasi.shu.pools');
        $ledgerStyle = (float) $p->pct_modal === 0.0
            && (float) $p->pct_usaha === (float) ($pools['anggota'] ?? -1);

        $base = max($shu, 0);
        if ($ledgerStyle) {
            $s = ReportService::splitShu($base);
            $pos = [
                ['key' => 'anggota',  'label' => 'SHU anggota (bertransaksi)', 'pct' => $s['anggota']['pct'],  'amount' => $s['anggota']['amount'],  'tone' => 'green'],
                ['key' => 'induk',    'label' => 'Disetor ke Induk',           'pct' => $s['induk']['pct'],    'amount' => $s['induk']['amount'],    'tone' => 'blue'],
                ['key' => 'cadangan', 'label' => 'Cadangan modal',             'pct' => $s['cadangan']['pct'], 'amount' => $s['cadangan']['amount'], 'tone' => 'purple'],
                ['key' => 'pengurus', 'label' => 'Dana pengurus & karyawan',   'pct' => $s['pengurus']['pct'], 'amount' => $s['pengurus']['amount'], 'tone' => 'amber'],
            ];
            $memberPool = $s['anggota']['amount'];
        } else {
            $modal = $this->pctOf($base, $p->pct_modal);
            $usaha = $this->pctOf($base, $p->pct_usaha);
            $cad   = $this->pctOf($base, $p->pct_cadangan);
            $pos = [
                ['key' => 'modal',    'label' => 'Jasa modal (simpanan)', 'pct' => (float) $p->pct_modal,    'amount' => $modal, 'tone' => 'green'],
                ['key' => 'usaha',    'label' => 'Jasa usaha (pinjaman)', 'pct' => (float) $p->pct_usaha,    'amount' => $usaha, 'tone' => 'blue'],
                ['key' => 'cadangan', 'label' => 'Cadangan koperasi',     'pct' => (float) $p->pct_cadangan, 'amount' => $cad,   'tone' => 'purple'],
            ];
            $memberPool = $modal + $usaha;
        }

        $allocated = array_sum(array_column($pos, 'amount'));
        $pctSum    = array_sum(array_column($pos, 'pct'));

        return [
            'mode'         => $ledgerStyle ? 'pools' : 'pct',
            'jasa'         => $jasa,
            'lain'         => $lain,
            'total_income' => $total,
            'cost'         => $cost,
            'shu'          => $shu,
            'pos'          => $pos,
            'pct_sum'      => round((float) $pctSum, 2),
            'allocated'    => $allocated,
            'unallocated'  => $base - $allocated,
            'member_pool'  => $memberPool,
            'other_incomes'=> $p->otherIncomes->map(fn ($i) => [
                'label' => $i->description, 'amount' => (int) round((float) $i->amount), 'by' => $i->creator?->name,
            ])->all(),
            'cost_ratio'   => $total > 0 ? round($cost / $total * 100, 1) : 0.0,
            'margin'       => $total > 0 ? round($shu / $total * 100, 1) : 0.0,
        ];
    }

    /* ------------------------------------------------------------------ statistik */

    public function stats(Collection $dist, int $memberPool): array
    {
        $n       = $dist->count();
        $sumGross = (int) round((float) $dist->sum('shu_total'));
        $sumPph   = (int) round((float) $dist->sum('pph_amount'));
        $sumNet   = (int) round((float) $dist->sum('shu_net'));
        $paid     = $dist->where('status', 'paid');
        $pending  = $dist->where('status', '!=', 'paid');

        $positive = $dist->filter(fn ($d) => (float) $d->shu_total > 0)->sortByDesc('shu_total')->values();
        $vals     = $positive->map(fn ($d) => (int) round((float) $d->shu_total))->all();   // menurun
        $m        = count($vals);

        $median = 0;
        if ($m) {
            $asc = array_reverse($vals);
            $median = $m % 2 ? $asc[intdiv($m, 2)] : intdiv($asc[$m / 2 - 1] + $asc[$m / 2], 2);
        }

        $topN   = $m ? max(1, (int) ceil($m * 0.10)) : 0;
        $topSum = array_sum(array_slice($vals, 0, $topN));

        return [
            'members'       => $n,
            'receiving'     => $m,
            'zero'          => $n - $m,
            'sum_gross'     => $sumGross,
            'sum_pph'       => $sumPph,
            'sum_net'       => $sumNet,
            'rounding'      => $memberPool - $sumGross,            // sisa pembulatan (tetap di koperasi)
            'avg_gross'     => $m ? intdiv($sumGross, $m) : 0,
            'avg_net'       => $m ? intdiv($sumNet, $m) : 0,
            'median_gross'  => $median,
            'max_gross'     => $m ? $vals[0] : 0,
            'min_gross'     => $m ? $vals[$m - 1] : 0,
            'top10_count'   => $topN,
            'top10_share'   => $sumGross > 0 ? round($topSum / $sumGross * 100, 1) : 0.0,
            'gini'          => $this->gini($vals),
            'paid_count'    => $paid->count(),
            'paid_net'      => (int) round((float) $paid->sum('shu_net')),
            'pending_count' => $pending->where('shu_total', '>', 0)->count(),
            'pending_net'   => (int) round((float) $pending->sum('shu_net')),
            'paid_pct'      => $n ? round($paid->count() / $n * 100, 1) : 0.0,
        ];
    }

    private function gini(array $vals): float
    {
        $n = count($vals);
        $sum = array_sum($vals);
        if ($n < 2 || $sum <= 0) {
            return 0.0;
        }
        sort($vals);
        $acc = 0;
        foreach ($vals as $i => $v) {
            $acc += ($i + 1) * $v;
        }

        return round((2 * $acc) / ($n * $sum) - ($n + 1) / $n, 3);
    }

    public function histogram(Collection $dist): array
    {
        $edges = [
            ['Rp 0', 0, 0], ['< 100 rb', 1, 99_999], ['100-250 rb', 100_000, 249_999],
            ['250-500 rb', 250_000, 499_999], ['500 rb-1 jt', 500_000, 999_999], ['>= 1 jt', 1_000_000, PHP_INT_MAX],
        ];
        $out = [];
        foreach ($edges as [$label, $lo, $hi]) {
            $c = $dist->filter(function ($d) use ($lo, $hi) {
                $v = (int) round((float) $d->shu_net);

                return $v >= $lo && $v <= $hi;
            })->count();
            $out[] = ['label' => $label, 'count' => $c];
        }
        $max = max(array_column($out, 'count') ?: [0]);
        foreach ($out as &$b) {
            $b['pct'] = $max > 0 ? (int) round($b['count'] / $max * 100) : 0;
        }

        return $out;
    }

    /* ------------------------------------------------------------------ baris anggota */

    public function memberRows(Collection $dist, array $stats): array
    {
        $sumGross = max($stats['sum_gross'], 1);
        $avg      = max($stats['avg_gross'], 1);

        return $dist->sortByDesc(fn ($d) => (float) $d->shu_total)->values()->map(function ($d, $i) use ($sumGross, $avg) {
            $gross = (int) round((float) $d->shu_total);

            return [
                'rank' => $i + 1, 'id' => $d->id, 'user_id' => $d->user_id,
                'name' => $d->user?->name ?? '-', 'email' => $d->user?->email ?? '',
                'simpanan' => (int) round((float) $d->simpanan_total),
                'pinjaman' => (int) round((float) $d->pinjaman_total),
                'bobot_modal' => round((float) $d->bobot_modal * 100, 4),
                'bobot_usaha' => round((float) $d->bobot_usaha * 100, 4),
                'shu_modal' => (int) round((float) $d->shu_modal),
                'shu_usaha' => (int) round((float) $d->shu_usaha),
                'gross' => $gross,
                'pph'   => (int) round((float) $d->pph_amount),
                'net'   => (int) round((float) $d->shu_net),
                'share' => round($gross / $sumGross * 100, 2),
                'vs_avg' => $gross > 0 ? round(($gross - $avg) / $avg * 100) : null,
                'status' => $d->status, 'paid_method' => $d->paid_method, 'paid_at' => $d->paid_at,
            ];
        })->all();
    }

    /* ------------------------------------------------------------------ banding tahun lalu */

    public function compare(ShuPeriod $p, array $flow, array $stats): array
    {
        $prev = ShuPeriod::where('year', $p->year - 1)->first();
        if (! $prev) {
            return ['has' => false];
        }
        $pf = $this->flow($prev->loadMissing('otherIncomes'));
        $ps = $this->stats($prev->distributions()->get(), $pf['member_pool']);

        $row = fn (string $label, int $now, int $before) => [
            'label' => $label, 'now' => $now, 'before' => $before, 'delta' => $now - $before,
            'pct' => $before != 0 ? round(($now - $before) / abs($before) * 100, 1) : null,
        ];

        return [
            'has' => true, 'year' => $prev->year,
            'rows' => [
                $row('Pendapatan jasa', $flow['jasa'], $pf['jasa']),
                $row('Total pendapatan', $flow['total_income'], $pf['total_income']),
                $row('Biaya operasional', $flow['cost'], $pf['cost']),
                $row('SHU kotor', $flow['shu'], $pf['shu']),
                $row('Dana untuk anggota', $flow['member_pool'], $pf['member_pool']),
                $row('Rata-rata SHU bruto / anggota', $stats['avg_gross'], $ps['avg_gross']),
                $row('Anggota penerima', $stats['receiving'], $ps['receiving']),
            ],
        ];
    }

    /* ------------------------------------------------------------------ buku besar */

    public function ledger(ShuPeriod $p, array $flow, Collection $dist): array
    {
        if (! ShuService::ledgerActive()) {
            return ['active' => false];
        }

        $fy     = FiscalYear::where('year', $p->year)->first();
        $laba   = (int) ReportService::labaRugi($p->year)['laba_bersih_buku'];
        $pool   = ReportService::splitShu(max($laba, 0))['anggota']['amount'];

        $paidIds = $dist->where('status', 'paid')->pluck('id');
        $sum = ['gross' => 0, 'net' => 0, 'pph' => 0, 'journals' => 0];
        if ($paidIds->isNotEmpty()) {
            $q = DB::table('journals')
                ->where('source_type', (new ShuDistribution)->getMorphClass())
                ->whereIn('source_id', $paidIds)
                ->whereNull('reversal_of');
            $jids = $q->pluck('id');
            $sum['journals'] = $jids->count();
            if ($jids->isNotEmpty()) {
                $hrs = LedgerService::account('shu_hrs_dibagi')->id;
                $pph = LedgerService::account('hutang_pph_shu')->id;
                $lines = DB::table('journal_lines')->whereIn('journal_id', $jids)->get();
                $sum['gross'] = (int) $lines->where('account_id', $hrs)->sum('debit');
                $sum['pph']   = (int) $lines->where('account_id', $pph)->sum('credit');
                $sum['net']   = $sum['gross'] - $sum['pph'];
            }
        }

        return [
            'active'     => true,
            'closed'     => (bool) $fy?->isClosed(),
            'closed_at'  => $fy?->closed_at,
            'laba'       => $laba,
            'pool'       => $pool,
            'paid'       => $sum,
            'outstanding'=> $pool - $sum['gross'],
        ];
    }

    /* ------------------------------------------------------------------ kontrol */

    public function controls(ShuPeriod $p, array $flow, array $stats, Collection $dist, array $ledger): array
    {
        $c = [];
        $add = function (string $label, ?bool $ok, string $detail, string $level = 'fail') use (&$c) {
            $c[] = ['label' => $label, 'status' => $ok === null ? 'na' : ($ok ? 'ok' : $level), 'detail' => $detail];
        };
        $rp = fn (int $n) => 'Rp ' . number_format($n, 0, ',', '.');

        $add('Persentase pos berjumlah 100%', abs($flow['pct_sum'] - 100) < 0.005,
            "Jumlah pos {$flow['pct_sum']}%");
        $add('SHU kotor = pendapatan - biaya', $flow['shu'] === (int) round((float) $p->total_shu) || ! $p->isCalculated() && ! $p->isDistributed(),
            'Dihitung ' . $rp($flow['shu']) . ', tersimpan ' . $rp((int) round((float) $p->total_shu)));

        if ($dist->isEmpty()) {
            $add('Distribusi per anggota', null, 'Belum dikalkulasi.');
        } else {
            $add('Jumlah dibagi tidak melebihi dana anggota', $stats['sum_gross'] <= $flow['member_pool'],
                'Dibagi ' . $rp($stats['sum_gross']) . ' dari dana ' . $rp($flow['member_pool']));
            $add('Sisa pembulatan wajar (< 1 rupiah x jumlah anggota)', $stats['rounding'] >= 0 && $stats['rounding'] < max($stats['members'], 1),
                'Sisa ' . $rp($stats['rounding']) . ' untuk ' . $stats['members'] . ' anggota');

            $badRows = $dist->filter(fn ($d) => (int) round((float) $d->shu_net) !== (int) round((float) $d->shu_total) - (int) round((float) $d->pph_amount))->count();
            $add('Netto = bruto - PPh pada setiap baris', $badRows === 0, $badRows === 0 ? 'Semua baris konsisten' : "{$badRows} baris tidak konsisten");

            $bm = round((float) $dist->sum('bobot_modal') * 100, 2);
            $bu = round((float) $dist->sum('bobot_usaha') * 100, 2);
            $add('Bobot jasa modal berjumlah 100%', (float) $p->dana_modal <= 0 || abs($bm - 100) < 0.01, "Jumlah bobot {$bm}%");
            $add('Bobot jasa usaha berjumlah 100%', (float) $p->dana_usaha <= 0 || abs($bu - 100) < 0.01, "Jumlah bobot {$bu}%", 'warn');

            if ($stats['zero'] > 0) {
                $add('Anggota tanpa SHU', false, "{$stats['zero']} anggota bobotnya nol (tidak punya simpanan/jasa terbayar)", 'warn');
            }
            if ($p->isDistributed()) {
                $add('Seluruh SHU sudah dibayar', $stats['pending_count'] === 0,
                    $stats['pending_count'] === 0 ? 'Tidak ada yang tertunda' : "{$stats['pending_count']} anggota belum dibayar");
            }
        }

        if (! $ledger['active']) {
            $add('Rekonsiliasi buku besar', null, 'Pembukuan belum dipakai.');
        } else {
            $add('Tahun buku ' . $p->year . ' sudah ditutup', $ledger['closed'], $ledger['closed'] ? 'Ditutup ' . $ledger['closed_at']?->format('d M Y') : 'Belum ditutup (wajib sebelum SHU dibagikan)', 'warn');
            if ($flow['mode'] === 'pools') {
                $add('Dana anggota = pos SHU anggota di buku besar', $flow['member_pool'] === $ledger['pool'],
                    'Periode ' . $rp($flow['member_pool']) . ' vs buku besar ' . $rp($ledger['pool']));
            }
            $paidGross = (int) round((float) $dist->where('status', 'paid')->sum('shu_total'));
            $paidPph   = (int) round((float) $dist->where('status', 'paid')->sum('pph_amount'));
            $add('SHU terbayar = jurnal pembayaran', $paidGross === $ledger['paid']['gross'],
                'Sistem ' . $rp($paidGross) . ' vs jurnal ' . $rp($ledger['paid']['gross']));
            $add('PPh terpotong = hutang PPh di jurnal', $paidPph === $ledger['paid']['pph'],
                'Sistem ' . $rp($paidPph) . ' vs jurnal ' . $rp($ledger['paid']['pph']));
        }

        $fails = count(array_filter($c, fn ($x) => $x['status'] === 'fail'));
        $warns = count(array_filter($c, fn ($x) => $x['status'] === 'warn'));

        return ['items' => $c, 'fail' => $fails, 'warn' => $warns, 'ok' => count(array_filter($c, fn ($x) => $x['status'] === 'ok'))];
    }

    /* ------------------------------------------------------------------ audit */

    public function audit(ShuPeriod $p, array $ledger): array
    {
        $e = [];
        $add = function ($at, string $what, ?string $by, string $detail = '') use (&$e) {
            if ($at) {
                $e[] = ['at' => $at, 'what' => $what, 'by' => $by, 'detail' => $detail];
            }
        };

        $add($p->created_at, 'Periode dibuat', $p->creator?->name);
        foreach ($p->otherIncomes as $i) {
            $add($i->created_at, 'Pendapatan lain ditambahkan', $i->creator?->name, $i->description . ' - Rp ' . number_format((float) $i->amount, 0, ',', '.'));
        }
        $add($p->calculated_at, 'SHU dikalkulasi', $p->calculator?->name);
        if (($ledger['active'] ?? false) && $ledger['closed']) {
            $add($ledger['closed_at'], 'Tahun buku ditutup', null, 'Laba bersih Rp ' . number_format($ledger['laba'], 0, ',', '.'));
        }
        $paidAt = $p->distributions->where('status', 'paid')->max('paid_at');
        $add($p->distributed_at ?? $paidAt, 'SHU didistribusikan', $p->distributor?->name,
            $p->distributions->where('status', 'paid')->count() . ' anggota');

        usort($e, fn ($a, $b) => $a['at']->timestamp <=> $b['at']->timestamp);

        return $e;
    }

    private function pctOf(int $amount, mixed $pct): int
    {
        return intdiv($amount * (int) round((float) $pct * 100), 10000);
    }
}
