<?php

namespace App\Services\Dashboard;

use App\Models\FiscalYear;
use App\Models\ShuPeriod;
use App\Services\Ledger\ReportService;
use App\Services\ShuService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * "Pusat Kendali" dashboard admin. Hanya membaca data; uang integer rupiah.
 * Setiap bagian berdiri sendiri supaya satu kegagalan tidak merusak halaman.
 */
class CommandCenterService
{
    private const SEV = ['danger' => 0, 'warn' => 1, 'info' => 2];

    public function build(?int $year = null): array
    {
        $year ??= (int) now()->year;

        return [
            'as_of'      => now(),
            'year'       => $year,
            'kpi'        => $this->safe(fn () => $this->kpi($year), []),
            'actions'    => $this->safe(fn () => $this->actions(), []),
            'health'     => $this->safe(fn () => $this->health(), ['items' => [], 'fail' => 0, 'warn' => 0, 'ok' => 0, 'score' => 0]),
            'collection' => $this->safe(fn () => $this->collection(), []),
            'today'      => $this->safe(fn () => $this->today(), []),
            'daily'      => $this->safe(fn () => $this->daily(14), []),
            'trend'      => $this->safe(fn () => $this->trend(12), []),
            'mix'        => $this->safe(fn () => $this->mix(), []),
            'activity'   => $this->safe(fn () => $this->activity(14), []),
        ];
    }

    private function safe(callable $fn, mixed $fallback): mixed
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            report($e);

            return $fallback;
        }
    }

    /* ------------------------------------------------------------------ util */

    private function int(mixed $v): int
    {
        return (int) round((float) $v);
    }

    /** Tanggal bayar efektif sebuah pembayaran. */
    private function payDate(string $alias = 'p'): string
    {
        return "COALESCE({$alias}.paid_at, {$alias}.payment_date)";
    }

    private function ym(string $expr): string
    {
        return DB::getDriverName() === 'sqlite' ? "strftime('%Y-%m', {$expr})" : "DATE_FORMAT({$expr}, '%Y-%m')";
    }

    private function remainingSql(): string
    {
        return '(i.principal_amount - i.paid_principal) + (i.interest_amount - i.paid_interest)';
    }

    /* ------------------------------------------------------------------ KPI */

    public function kpi(int $year): array
    {
        $live = DB::table('loans')->whereIn('status', ['active', 'overdue']);
        $outP = $this->int((clone $live)->sum('remaining_principal'));
        $outI = $this->int((clone $live)->sum('remaining_interest'));

        $savings = DB::table('savings')->groupBy('type')->selectRaw('type, SUM(balance) s')->pluck('s', 'type');
        $savingTotal = $this->int($savings->sum());

        $members = DB::table('users')->where('role', 'member');
        $mTotal  = (clone $members)->count();
        $mActive = (clone $members)->where('status', 'active')->where('is_active', true)->count();
        $mNew    = (clone $members)->whereDate('created_at', '>=', now()->startOfMonth())->count();

        $thisM = now()->startOfMonth();
        $lastM = now()->subMonthNoOverflow()->startOfMonth();
        $paid  = function (Carbon $from, Carbon $to) {
            return $this->int(DB::table('payments as p')
                ->whereRaw($this->payDate() . ' >= ?', [$from->toDateString()])
                ->whereRaw($this->payDate() . ' < ?', [$to->toDateString()])->sum('amount'));
        };
        $collectedNow  = $paid($thisM, $thisM->copy()->addMonth());
        $collectedPrev = $paid($lastM, $thisM);

        // Jasa diterima bulan ini (dari angsuran yang lunas/sebagian pada bulan tersebut)
        $interest = fn (Carbon $from, Carbon $to) => $this->int(DB::table('loan_installments')
            ->whereNotNull('paid_at')->where('paid_at', '>=', $from)->where('paid_at', '<', $to)->sum('paid_interest'));

        // Tingkat penagihan: angsuran jatuh tempo bulan ini yang sudah terbayar
        $due = DB::table('loan_installments as i')->join('loans as l', 'l.id', '=', 'i.loan_id')
            ->whereNotIn('l.status', ['pending', 'rejected'])
            ->whereBetween('i.due_date', [$thisM->toDateString(), now()->endOfMonth()->toDateString()])
            ->selectRaw('COALESCE(SUM(i.principal_amount + i.interest_amount),0) bill, COALESCE(SUM(i.paid_principal + i.paid_interest),0) got')->first();
        $bill = $this->int($due->bill);
        $got  = min($this->int($due->got), $bill);

        $overdue = $this->int(DB::table('loan_installments as i')->join('loans as l', 'l.id', '=', 'i.loan_id')
            ->whereNotIn('l.status', ['pending', 'rejected', 'completed'])->where('i.status', '!=', 'paid')
            ->whereDate('i.due_date', '<', now()->toDateString())
            ->selectRaw('COALESCE(SUM(' . $this->remainingSql() . '),0) s')->value('s'));

        $kpi = [
            'members'         => ['total' => $mTotal, 'active' => $mActive, 'new' => $mNew],
            'savings_total'   => $savingTotal,
            'savings_type'    => ['pokok' => $this->int($savings['pokok'] ?? 0), 'wajib' => $this->int($savings['wajib'] ?? 0), 'sukarela' => $this->int($savings['sukarela'] ?? 0)],
            'outstanding'     => $outP + $outI,
            'outstanding_principal' => $outP,
            'outstanding_interest'  => $outI,
            'loans_live'      => (clone $live)->count(),
            'collected_month' => $collectedNow,
            'collected_prev'  => $collectedPrev,
            'collected_delta' => $collectedPrev > 0 ? round(($collectedNow - $collectedPrev) / $collectedPrev * 100, 1) : null,
            'interest_month'  => $interest($thisM, $thisM->copy()->addMonth()),
            'interest_prev'   => $interest($lastM, $thisM),
            'bill_month'      => $bill,
            'got_month'       => $got,
            'collection_rate' => $bill > 0 ? round($got / $bill * 100, 1) : null,
            'overdue_amount'  => $overdue,
            'overdue_ratio'   => ($outP + $outI) > 0 ? round($overdue / ($outP + $outI) * 100, 1) : 0.0,
            'ledger'          => ShuService::ledgerActive(),
            'cash'            => null, 'profit' => null,
        ];

        if ($kpi['ledger']) {
            $kpi['cash']   = ReportService::balance('kas') + ReportService::balance('bank');
            $kpi['profit'] = (int) ReportService::labaRugi($year)['laba_bersih_buku'];
        }

        return $kpi;
    }

    /* ------------------------------------------------------------------ perlu tindakan */

    public function actions(): array
    {
        $a = [];
        $add = function (string $sev, string $title, string $detail, string $url, string $cta, int $count = 0, ?int $amount = null) use (&$a) {
            $a[] = compact('sev', 'title', 'detail', 'url', 'cta', 'count', 'amount');
        };
        $rp = fn (int $n) => 'Rp ' . number_format($n, 0, ',', '.');
        $today = now()->toDateString();

        $overdue = DB::table('loan_installments as i')->join('loans as l', 'l.id', '=', 'i.loan_id')
            ->whereNotIn('l.status', ['pending', 'rejected', 'completed'])->where('i.status', '!=', 'paid')->whereDate('i.due_date', '<', $today)
            ->selectRaw('COUNT(*) c, COUNT(DISTINCT l.user_id) m, COALESCE(SUM(' . $this->remainingSql() . '),0) s, MIN(i.due_date) oldest')->first();
        if ($overdue->c > 0) {
            $days = (int) Carbon::parse($overdue->oldest)->diffInDays(now());
            $add('danger', 'Tunggakan angsuran', "{$overdue->c} angsuran dari {$overdue->m} anggota, tertua {$days} hari", '/admin/pinjaman?status=overdue', 'Tagih sekarang', (int) $overdue->c, $this->int($overdue->s));
        }

        $pend = DB::table('loans')->where('status', 'pending')->selectRaw('COUNT(*) c, COALESCE(SUM(principal),0) s, MIN(created_at) oldest')->first();
        if ($pend->c > 0) {
            $age = (int) Carbon::parse($pend->oldest)->diffInDays(now());
            $add($age >= 3 ? 'danger' : 'warn', 'Pinjaman menunggu persetujuan', "{$pend->c} pengajuan, tertua {$age} hari menunggu", '/admin/pinjaman?status=pending', 'Tinjau', (int) $pend->c, $this->int($pend->s));
        }

        $mem = DB::table('users')->where('role', 'member')->where('status', 'pending')->count();
        if ($mem > 0) {
            $add('warn', 'Anggota menunggu verifikasi', "{$mem} pendaftar belum disetujui", '/admin/anggota?status=pending', 'Verifikasi', $mem);
        }

        $week = DB::table('loan_installments as i')->join('loans as l', 'l.id', '=', 'i.loan_id')
            ->whereNotIn('l.status', ['pending', 'rejected', 'completed'])->where('i.status', '!=', 'paid')
            ->whereBetween('i.due_date', [$today, now()->addDays(7)->toDateString()])
            ->selectRaw('COUNT(*) c, COALESCE(SUM(' . $this->remainingSql() . '),0) s')->first();
        if ($week->c > 0) {
            $add('info', 'Jatuh tempo 7 hari ke depan', "{$week->c} angsuran akan jatuh tempo", '/admin/pinjaman?status=active', 'Lihat jadwal', (int) $week->c, $this->int($week->s));
        }

        $stale = $this->staleOverdue();
        if ($stale > 0) {
            $add('warn', 'Status tunggakan belum sinkron', "{$stale} pinjaman sudah lewat jatuh tempo tapi statusnya masih aktif. Jalankan: php artisan loan:sync-overdue", '/admin/pinjaman?status=active', 'Periksa', $stale);
        }

        $defaulted = DB::table('loans')->where('status', 'defaulted')->count();
        if ($defaulted > 0) {
            $add('danger', 'Pinjaman macet', "{$defaulted} pinjaman berstatus macet", '/admin/pinjaman?status=defaulted', 'Tindak lanjut', $defaulted);
        }

        $month = now()->startOfMonth()->toDateString();
        $distributed = DB::table('saving_profits')->where('period_start', $month)->where('status', 'distributed')->exists();
        $hasVol = DB::table('savings')->where('type', 'sukarela')->where('balance', '>', 0)->exists();
        if (! $distributed && $hasVol && now()->day >= 25) {
            $add('info', 'Bagi hasil bulan ini belum dibagikan', 'Simpanan sukarela belum menerima bagi hasil ' . now()->locale('id')->translatedFormat('F Y'), '/admin/simpanan/rate', 'Atur & bagikan');
        }

        if (ShuService::ledgerActive()) {
            $prev = (int) now()->year - 1;
            $fy = FiscalYear::where('year', $prev)->first();
            $hasJournals = DB::table('journals')->whereYear('date', $prev)->exists();
            if ($hasJournals && ! $fy?->isClosed()) {
                $add('warn', "Tahun buku {$prev} belum ditutup", 'Tutup buku diperlukan sebelum SHU dikalkulasi dan dibagikan', '/admin/pembukuan', 'Buka pembukuan');
            } elseif ($hasJournals) {
                $shu = ShuPeriod::where('year', $prev)->first();
                if (! $shu) {
                    $add('warn', "SHU {$prev} belum dibuat", 'Buku besar sudah ditutup; buat periode SHU untuk RAT', '/admin/shu/create', 'Buat periode SHU');
                } elseif (! $shu->isDistributed()) {
                    $add('info', "SHU {$prev} belum dibagikan", 'Status periode: ' . $shu->status, '/admin/shu/' . $shu->id, 'Buka SHU');
                }
            }
            $rec = ReportService::rekonsiliasi();
            if (! $rec['all_ok']) {
                $bad = count(array_filter($rec['rows'], fn ($r) => ! $r['ok']));
                $add('danger', 'Rekonsiliasi tidak cocok', "{$bad} pos buku besar berbeda dari buku bantu", '/admin/pembukuan/rekonsiliasi', 'Periksa selisih', $bad);
            }
        }

        usort($a, fn ($x, $y) => self::SEV[$x['sev']] <=> self::SEV[$y['sev']]);

        return $a;
    }

    private function staleOverdue(): int
    {
        return (int) DB::table('loans as l')->where('l.status', 'active')
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))->from('loan_installments as i')->whereColumn('i.loan_id', 'l.id')
                    ->where('i.status', '!=', 'paid')->whereDate('i.due_date', '<', now()->subDay()->toDateString());
            })->count();
    }

    /* ------------------------------------------------------------------ kesehatan sistem */

    public function health(): array
    {
        $c = [];
        $add = function (string $label, ?bool $ok, string $detail, string $url = '', string $level = 'fail') use (&$c) {
            $c[] = ['label' => $label, 'status' => $ok === null ? 'na' : ($ok ? 'ok' : $level), 'detail' => $detail, 'url' => $url];
        };
        $rp = fn (int $n) => 'Rp ' . number_format($n, 0, ',', '.');

        if (ShuService::ledgerActive()) {
            $tb = ReportService::trialBalance();
            $add('Neraca saldo seimbang', $tb['balanced'], 'Debit ' . $rp($tb['total_debit']) . ' / Kredit ' . $rp($tb['total_credit']), '/admin/pembukuan/neraca-saldo');
            $rec = ReportService::rekonsiliasi();
            $add('Buku besar cocok dengan buku bantu', $rec['all_ok'], $rec['all_ok'] ? 'Piutang dan 3 jenis simpanan cocok' : 'Ada selisih pos', '/admin/pembukuan/rekonsiliasi');
            $nera = ReportService::neraca();
            $add('Neraca aktiva = pasiva', (bool) $nera['balanced'], 'Aktiva ' . $rp((int) $nera['total_aktiva']) . ' / Pasiva ' . $rp((int) $nera['total_pasiva']), '/admin/pembukuan/neraca');
        } else {
            $add('Pembukuan', null, 'Belum ada jurnal; jalankan php artisan ledger:backfill', '/admin/pembukuan');
        }

        // Sisa tagihan pinjaman = jumlah sisa angsuran
        $drift = (int) DB::table('loans as l')
            ->join(DB::raw('(SELECT loan_id, SUM(principal_amount - paid_principal) rp, SUM(interest_amount - paid_interest) ri FROM loan_installments GROUP BY loan_id) x'), 'x.loan_id', '=', 'l.id')
            ->whereIn('l.status', ['active', 'overdue'])
            ->whereRaw('(l.remaining_principal <> x.rp OR l.remaining_interest <> x.ri)')->count();
        $add('Sisa pinjaman = sisa jadwal angsuran', $drift === 0, $drift === 0 ? 'Semua pinjaman berjalan konsisten' : "{$drift} pinjaman tidak konsisten", '/admin/pinjaman');

        $stale = $this->staleOverdue();
        $add('Status tunggakan tersinkron', $stale === 0, $stale === 0 ? 'Penjadwal loan:sync-overdue berjalan' : "{$stale} pinjaman belum diperbarui; cek penjadwal", '/admin/pinjaman', 'warn');

        $odd = (int) DB::table('loan_installments')->whereRaw('(principal_amount + interest_amount) % ? <> 0', [(int) config('koperasi.loan.rounding_unit', 1000)])
            ->whereRaw('installment_number > 1')->count();
        $add('Angsuran berjalan bulat', $odd === 0, $odd === 0 ? 'Semua angsuran kelipatan pembulatan' : "{$odd} angsuran tidak bulat", '/admin/pinjaman', 'warn');

        $over = (int) DB::table('loan_installments')->whereRaw('paid_principal > principal_amount OR paid_interest > interest_amount')->count();
        $add('Tidak ada kelebihan bayar', $over === 0, $over === 0 ? 'Pembayaran tidak melebihi tagihan' : "{$over} angsuran terbayar berlebih", '/admin/pinjaman');

        $neg = (int) DB::table('savings')->where('balance', '<', 0)->count();
        $add('Saldo simpanan tidak negatif', $neg === 0, $neg === 0 ? 'Semua rekening >= 0' : "{$neg} rekening negatif", '/admin/simpanan');

        $ok = count(array_filter($c, fn ($x) => $x['status'] === 'ok'));
        $fail = count(array_filter($c, fn ($x) => $x['status'] === 'fail'));
        $warn = count(array_filter($c, fn ($x) => $x['status'] === 'warn'));
        $scored = count(array_filter($c, fn ($x) => $x['status'] !== 'na'));

        return ['items' => $c, 'ok' => $ok, 'fail' => $fail, 'warn' => $warn,
                'score' => $scored ? (int) round(($ok + $warn * 0.5) / $scored * 100) : 0];
    }

    /* ------------------------------------------------------------------ penagihan */

    public function collection(): array
    {
        $today = Carbon::today();
        $base = DB::table('loan_installments as i')->join('loans as l', 'l.id', '=', 'i.loan_id')
            ->join('users as u', 'u.id', '=', 'l.user_id')
            ->whereNotIn('l.status', ['pending', 'rejected', 'completed'])->where('i.status', '!=', 'paid');

        $rows = (clone $base)->whereDate('i.due_date', '<', $today->toDateString())
            ->selectRaw('l.id loan_id, u.id user_id, u.name, MIN(i.due_date) oldest, COUNT(*) n, SUM(' . $this->remainingSql() . ') amount')
            ->groupBy('l.id', 'u.id', 'u.name')->orderByRaw('MIN(i.due_date) ASC')->get();

        $buckets = [['label' => '1-30 hari', 'min' => 1, 'max' => 30], ['label' => '31-60 hari', 'min' => 31, 'max' => 60],
                    ['label' => '61-90 hari', 'min' => 61, 'max' => 90], ['label' => '> 90 hari', 'min' => 91, 'max' => PHP_INT_MAX]];
        foreach ($buckets as &$b) { $b['amount'] = 0; $b['count'] = 0; }
        unset($b);

        // Bucket dihitung per angsuran (bukan per pinjaman) supaya akurat.
        $inst = (clone $base)->whereDate('i.due_date', '<', $today->toDateString())
            ->selectRaw('i.due_date, (' . $this->remainingSql() . ') amount')->get();
        foreach ($inst as $i) {
            $late = (int) Carbon::parse($i->due_date)->diffInDays($today);
            foreach ($buckets as &$b) {
                if ($late >= $b['min'] && $late <= $b['max']) { $b['amount'] += $this->int($i->amount); $b['count']++; break; }
            }
            unset($b);
        }
        $total = array_sum(array_column($buckets, 'amount'));
        foreach ($buckets as &$b) { $b['pct'] = $total > 0 ? (int) round($b['amount'] / $total * 100) : 0; }
        unset($b);

        $top = $rows->sortByDesc('amount')->take(8)->map(fn ($r) => [
            'loan_id' => $r->loan_id, 'user_id' => $r->user_id, 'name' => $r->name, 'n' => (int) $r->n,
            'amount' => $this->int($r->amount), 'late' => (int) Carbon::parse($r->oldest)->diffInDays($today),
        ])->values()->all();

        $due = (clone $base)->whereBetween('i.due_date', [$today->toDateString(), $today->copy()->addDays(7)->toDateString()])
            ->selectRaw('l.id loan_id, u.id user_id, u.name, i.installment_number no, i.due_date, (' . $this->remainingSql() . ') amount')
            ->orderBy('i.due_date')->limit(8)->get()->map(fn ($r) => [
                'loan_id' => $r->loan_id, 'user_id' => $r->user_id, 'name' => $r->name, 'no' => (int) $r->no,
                'due' => Carbon::parse($r->due_date), 'in_days' => (int) $today->diffInDays(Carbon::parse($r->due_date)), 'amount' => $this->int($r->amount),
            ])->all();

        return ['buckets' => $buckets, 'total' => $total, 'members' => $rows->pluck('user_id')->unique()->count(),
                'top' => $top, 'due_week' => $due];
    }

    /* ------------------------------------------------------------------ hari ini */

    public function today(): array
    {
        $d = now()->toDateString();
        $pay = DB::table('payments as p')->whereRaw('DATE(' . $this->payDate() . ') = ?', [$d])
            ->selectRaw('COUNT(*) c, COALESCE(SUM(amount),0) s')->first();
        $tx = DB::table('saving_transactions')->whereDate('created_at', $d)
            ->selectRaw("COALESCE(SUM(CASE WHEN type='deposit' THEN amount END),0) dep, COALESCE(SUM(CASE WHEN type='withdrawal' THEN amount END),0) wd, COUNT(*) c")->first();
        $dis = DB::table('loans')->whereDate('approved_at', $d)->selectRaw('COUNT(*) c, COALESCE(SUM(principal),0) s')->first();

        return [
            'payments' => (int) $pay->c, 'payments_sum' => $this->int($pay->s),
            'deposit' => $this->int($tx->dep), 'withdraw' => $this->int($tx->wd), 'saving_tx' => (int) $tx->c,
            'disbursed' => (int) $dis->c, 'disbursed_sum' => $this->int($dis->s),
            'net' => $this->int($pay->s) + $this->int($tx->dep) - $this->int($tx->wd) - $this->int($dis->s),
            'new_members' => DB::table('users')->where('role', 'member')->whereDate('created_at', $d)->count(),
        ];
    }

    /* ------------------------------------------------------------------ deret waktu */

    public function daily(int $days): array
    {
        $from = now()->subDays($days - 1)->toDateString();
        $pay = DB::table('payments as p')->whereRaw('DATE(' . $this->payDate() . ') >= ?', [$from])
            ->selectRaw('DATE(' . $this->payDate() . ') d, SUM(amount) s')->groupByRaw('DATE(' . $this->payDate() . ')')->pluck('s', 'd');
        $dep = DB::table('saving_transactions')->where('type', 'deposit')->whereDate('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) d, SUM(amount) s')->groupByRaw('DATE(created_at)')->pluck('s', 'd');

        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $k = $day->toDateString();
            $out[] = ['date' => $k, 'label' => $day->format('d/m'), 'payments' => $this->int($pay[$k] ?? 0), 'deposits' => $this->int($dep[$k] ?? 0)];
        }

        return $out;
    }

    public function trend(int $months): array
    {
        $start = now()->startOfMonth()->subMonthsNoOverflow($months - 1);
        $pay = DB::table('payments as p')->whereRaw($this->payDate() . ' >= ?', [$start->toDateString()])
            ->selectRaw($this->ym($this->payDate()) . ' m, SUM(amount) s')->groupByRaw($this->ym($this->payDate()))->pluck('s', 'm');
        $sav = DB::table('saving_transactions')->where('created_at', '>=', $start)
            ->selectRaw($this->ym('created_at') . " m, SUM(CASE WHEN type='deposit' THEN amount WHEN type='withdrawal' THEN -amount ELSE 0 END) s")
            ->groupByRaw($this->ym('created_at'))->pluck('s', 'm');
        $loan = DB::table('loans')->whereNotNull('approved_at')->where('approved_at', '>=', $start)
            ->selectRaw($this->ym('approved_at') . ' m, SUM(principal) s')->groupByRaw($this->ym('approved_at'))->pluck('s', 'm');

        $out = [];
        for ($i = 0; $i < $months; $i++) {
            $d = $start->copy()->addMonthsNoOverflow($i);
            $k = $d->format('Y-m');
            $out[] = ['key' => $k, 'label' => $d->locale('id')->translatedFormat('M y'), 'collected' => $this->int($pay[$k] ?? 0),
                      'savings_net' => $this->int($sav[$k] ?? 0), 'disbursed' => $this->int($loan[$k] ?? 0)];
        }

        return $out;
    }

    /* ------------------------------------------------------------------ komposisi */

    public function mix(): array
    {
        $loans = DB::table('loans')->groupBy('status')
            ->selectRaw('status, COUNT(*) c, COALESCE(SUM(principal),0) p, COALESCE(SUM(remaining_principal + remaining_interest),0) r')->get()->keyBy('status');
        $status = [];
        foreach (['pending' => 'Menunggu', 'active' => 'Aktif', 'overdue' => 'Menunggak', 'completed' => 'Lunas', 'defaulted' => 'Macet', 'rejected' => 'Ditolak'] as $k => $label) {
            $r = $loans->get($k);
            $status[] = ['key' => $k, 'label' => $label, 'count' => (int) ($r->c ?? 0), 'principal' => $this->int($r->p ?? 0),
                         'outstanding' => in_array($k, ['active', 'overdue']) ? $this->int($r->r ?? 0) : 0];
        }

        $topSavers = DB::table('savings as s')->join('users as u', 'u.id', '=', 's.user_id')
            ->groupBy('u.id', 'u.name')->selectRaw('u.id, u.name, SUM(s.balance) t')->orderByDesc('t')->limit(5)->get()
            ->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'total' => $this->int($r->t)])->all();

        $topBorrowers = DB::table('loans as l')->join('users as u', 'u.id', '=', 'l.user_id')->whereIn('l.status', ['active', 'overdue'])
            ->groupBy('u.id', 'u.name')->selectRaw('u.id, u.name, SUM(l.remaining_principal + l.remaining_interest) t')->orderByDesc('t')->limit(5)->get()
            ->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'total' => $this->int($r->t)])->all();

        return ['loan_status' => $status, 'top_savers' => $topSavers, 'top_borrowers' => $topBorrowers];
    }

    /* ------------------------------------------------------------------ aktivitas */

    public function activity(int $limit): array
    {
        $e = [];
        $push = function ($at, string $kind, string $title, string $who, ?int $amount, ?string $by, ?string $url) use (&$e) {
            if ($at) {
                $e[] = ['at' => Carbon::parse($at), 'kind' => $kind, 'title' => $title, 'who' => $who, 'amount' => $amount, 'by' => $by, 'url' => $url];
            }
        };

        foreach (DB::table('payments as p')->join('users as u', 'u.id', '=', 'p.user_id')->leftJoin('users as s', 's.id', '=', 'p.processed_by')
            ->selectRaw('p.id, p.loan_id, p.amount, p.payment_type, ' . $this->payDate() . ' at, u.id uid, u.name, s.name staff')
            ->orderByRaw($this->payDate() . ' DESC')->limit($limit)->get() as $r) {
            $push($r->at, $r->payment_type === 'early_settlement' ? 'settle' : 'pay', ($r->payment_type === 'early_settlement' ? 'Pelunasan dipercepat' : 'Bayar angsuran') . " #{$r->loan_id}", $r->name, $this->int($r->amount), $r->staff, '/admin/anggota/' . $r->uid);
        }
        foreach (DB::table('saving_transactions as t')->join('users as u', 'u.id', '=', 't.user_id')
            ->selectRaw('t.type, t.amount, t.created_at at, u.id uid, u.name')->orderByDesc('t.created_at')->limit($limit)->get() as $r) {
            $label = ['deposit' => 'Setoran simpanan', 'withdrawal' => 'Penarikan simpanan', 'adjustment' => 'Penyesuaian simpanan'][$r->type] ?? $r->type;
            $push($r->at, $r->type === 'withdrawal' ? 'wd' : 'dep', $label, $r->name, $this->int($r->amount), null, '/admin/anggota/' . $r->uid);
        }
        foreach (DB::table('loans as l')->join('users as u', 'u.id', '=', 'l.user_id')->selectRaw('l.id, l.principal, l.created_at at, u.id uid, u.name')
            ->orderByDesc('l.created_at')->limit($limit)->get() as $r) {
            $push($r->at, 'loan', "Pengajuan pinjaman #{$r->id}", $r->name, $this->int($r->principal), null, '/admin/pinjaman/' . $r->id);
        }
        foreach (DB::table('loans as l')->join('users as u', 'u.id', '=', 'l.user_id')->leftJoin('users as s', 's.id', '=', 'l.approved_by')
            ->whereNotNull('l.approved_at')->selectRaw('l.id, l.principal, l.approved_at at, u.name, s.name staff')->orderByDesc('l.approved_at')->limit($limit)->get() as $r) {
            $push($r->at, 'approve', "Pinjaman #{$r->id} disetujui", $r->name, $this->int($r->principal), $r->staff, '/admin/pinjaman/' . $r->id);
        }
        foreach (DB::table('users')->where('role', 'member')->orderByDesc('created_at')->limit(6)->get(['id', 'name', 'created_at']) as $r) {
            $push($r->created_at, 'member', 'Anggota baru terdaftar', $r->name, null, null, '/admin/anggota/' . $r->id);
        }
        if (ShuService::ledgerActive()) {
            foreach (DB::table('journals as j')->leftJoin('users as s', 's.id', '=', 'j.created_by')->where('j.type', 'JU')
                ->selectRaw('j.id, j.number, j.description, j.created_at at, s.name staff')->orderByDesc('j.created_at')->limit(5)->get() as $r) {
                $push($r->at, 'journal', "Jurnal manual {$r->number}", (string) $r->description, null, $r->staff, '/admin/pembukuan/jurnal/' . $r->id);
            }
        }

        usort($e, fn ($a, $b) => $b['at']->timestamp <=> $a['at']->timestamp);

        return array_slice($e, 0, $limit);
    }
}
