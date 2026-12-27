<?php

namespace App\Services\Ledger;

use App\Models\Account;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Laporan turunan buku besar: neraca, PHU/laba rugi, buku besar, neraca saldo, rekonsiliasi. */
final class ReportService
{
    /**
     * Total debit/kredit per akun, dengan filter tanggal.
     *
     * @return Collection<int, array{debit:int, credit:int}>  kunci = account_id
     */
    public static function totals(?string $from = null, ?string $to = null, bool $excludeClosing = false): Collection
    {
        return DB::table('journal_lines as l')
            ->join('journals as j', 'j.id', '=', 'l.journal_id')
            ->when($from, fn ($q) => $q->whereDate('j.date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('j.date', '<=', $to))
            ->when($excludeClosing, fn ($q) => $q->where('j.type', '!=', 'CLOSING'))
            ->groupBy('l.account_id')
            ->selectRaw('l.account_id, SUM(l.debit) as d, SUM(l.credit) as c')
            ->get()
            ->mapWithKeys(fn ($r) => [(int) $r->account_id => ['debit' => (int) $r->d, 'credit' => (int) $r->c]]);
    }

    /** Saldo satu akun (sesuai sisi normalnya) per tanggal. */
    public static function balance(string $key, ?string $asOf = null): int
    {
        $a = LedgerService::account($key);
        $t = self::totals(null, $asOf)->get($a->id, ['debit' => 0, 'credit' => 0]);

        return $a->signed($t['debit'], $t['credit']);
    }

    /** Neraca saldo per tanggal. */
    public static function trialBalance(?string $asOf = null): array
    {
        $asOf   ??= now()->toDateString();
        $totals = self::totals(null, $asOf);
        $rows   = [];
        $sumD   = $sumC = 0;

        foreach (Account::orderBy('code')->get() as $a) {
            $t = $totals->get($a->id, ['debit' => 0, 'credit' => 0]);
            if ($t['debit'] === 0 && $t['credit'] === 0) {
                continue;
            }
            $net  = $t['debit'] - $t['credit'];
            $rows[] = [
                'account' => $a,
                'debit'   => $t['debit'],
                'credit'  => $t['credit'],
                'saldo_d' => max($net, 0),
                'saldo_k' => max(-$net, 0),
            ];
            $sumD += max($net, 0);
            $sumC += max(-$net, 0);
        }

        return ['as_of' => $asOf, 'rows' => $rows, 'total_debit' => $sumD, 'total_credit' => $sumC, 'balanced' => $sumD === $sumC];
    }

    /** Neraca per tanggal (tata letak mengikuti workbook). */
    public static function neraca(?string $asOf = null): array
    {
        $asOf    ??= now()->toDateString();
        $totals  = self::totals(null, $asOf);
        $byKey   = Account::whereNotNull('key')->get()->keyBy('key');
        $mention = [];

        $net = function (array $keys, string $side) use ($totals, $byKey, &$mention) {
            $sum = 0;
            foreach ($keys as $k) {
                $mention[$k] = true;
                $a = $byKey->get($k);
                if (! $a) {
                    continue;
                }
                $t    = $totals->get($a->id, ['debit' => 0, 'credit' => 0]);
                $sum += $side === 'debit' ? $t['debit'] - $t['credit'] : $t['credit'] - $t['debit'];
            }

            return $sum;
        };

        // SHU berjalan = saldo kredit seluruh akun pendapatan dan beban (termasuk jurnal penutup).
        $shuBerjalan = 0;
        foreach (Account::whereIn('type', ['revenue', 'expense'])->get() as $a) {
            $t = $totals->get($a->id, ['debit' => 0, 'credit' => 0]);
            $shuBerjalan += $t['credit'] - $t['debit'];
        }

        $build = function (array $sections, string $side) use ($net, $shuBerjalan) {
            $out = [];
            foreach ($sections as $sec) {
                $lines = [];
                foreach ($sec['lines'] as $line) {
                    $amount  = ($line[2] ?? null) === 'shu_berjalan' ? $shuBerjalan : $net($line[1], $side);
                    $lines[] = ['label' => $line[0], 'amount' => $amount];
                }
                $out[] = ['title' => $sec['title'], 'lines' => $lines, 'subtotal' => array_sum(array_column($lines, 'amount'))];
            }

            return $out;
        };

        $layout = ChartOfAccounts::neracaLayout();
        $aktiva = $build($layout['aktiva'], 'debit');
        $pasiva = $build($layout['pasiva'], 'credit');

        // Akun neraca yang tidak ada di tata letak (mis. akun tambahan admin) tetap dihitung agar neraca tidak timpang.
        $extraA = $extraP = [];
        foreach (Account::whereIn('type', ['asset', 'liability', 'equity'])->get() as $a) {
            if ($a->key && isset($mention[$a->key])) {
                continue;
            }
            $t = $totals->get($a->id, ['debit' => 0, 'credit' => 0]);
            if ($t['debit'] === 0 && $t['credit'] === 0) {
                continue;
            }
            if ($a->type === 'asset') {
                $extraA[] = ['label' => "{$a->code} {$a->name}", 'amount' => $t['debit'] - $t['credit']];
            } else {
                $extraP[] = ['label' => "{$a->code} {$a->name}", 'amount' => $t['credit'] - $t['debit']];
            }
        }
        if ($extraA) {
            $aktiva[] = ['title' => 'AKUN LAINNYA', 'lines' => $extraA, 'subtotal' => array_sum(array_column($extraA, 'amount'))];
        }
        if ($extraP) {
            $pasiva[] = ['title' => 'AKUN LAINNYA', 'lines' => $extraP, 'subtotal' => array_sum(array_column($extraP, 'amount'))];
        }

        $totalA = array_sum(array_column($aktiva, 'subtotal'));
        $totalP = array_sum(array_column($pasiva, 'subtotal'));

        return [
            'as_of'        => $asOf,
            'aktiva'       => $aktiva,
            'pasiva'       => $pasiva,
            'total_aktiva' => $totalA,
            'total_pasiva' => $totalP,
            'selisih'      => $totalA - $totalP,
            'balanced'     => $totalA === $totalP,
            'shu_berjalan' => $shuBerjalan,
        ];
    }

    /** Saldo bertanda (sesuai sisi normal) akun pendapatan/beban untuk satu tahun, tanpa jurnal penutup. */
    public static function plNet(int $year): Collection
    {
        $totals = self::totals("{$year}-01-01", "{$year}-12-31", excludeClosing: true);

        return Account::whereIn('type', ['revenue', 'expense'])->get()->mapWithKeys(function ($a) use ($totals) {
            $t = $totals->get($a->id, ['debit' => 0, 'credit' => 0]);

            return [$a->id => ['account' => $a, 'credit_net' => $t['credit'] - $t['debit']]];
        });
    }

    /** PHU / Laba Rugi tahun berjalan + pembagian SHU (mengikuti sheet PHU1). */
    public static function labaRugi(int $year): array
    {
        $byKey = Account::whereNotNull('key')->get()->keyBy('key');
        $plNet = self::plNet($year);
        $layout = ChartOfAccounts::phuLayout();

        $amount = function (string $key) use ($byKey, $plNet) {
            $a = $byKey->get($key);
            if (! $a) {
                return 0;
            }
            $n = $plNet->get($a->id)['credit_net'] ?? 0;

            return $a->type === 'revenue' ? $n : -$n;         // pendapatan: kredit; beban: debit
        };

        $section = function (array $lines) use ($amount) {
            $rows = array_map(fn ($l) => ['label' => $l[0], 'amount' => $amount($l[1])], $lines);

            return ['lines' => $rows, 'total' => array_sum(array_column($rows, 'amount'))];
        };

        $pendapatan = $section($layout['pendapatan']);
        $pajak      = $section($layout['pajak']);
        $beban      = $section($layout['beban']);
        $rat        = $section($layout['rat']);

        $labaSetelahPajak = $pendapatan['total'] - $pajak['total'];
        $labaKotor        = $labaSetelahPajak - $beban['total'];
        $labaBersih       = $labaKotor - $rat['total'];

        // Pastikan seluruh akun pendapatan/beban masuk hitungan (termasuk akun tambahan admin).
        $computedNet = $plNet->sum('credit_net');
        $unmapped    = $computedNet - $labaBersih;

        return [
            'year'              => $year,
            'pendapatan'        => $pendapatan,
            'pajak'             => $pajak,
            'laba_setelah_pajak'=> $labaSetelahPajak,
            'beban'             => $beban,
            'laba_kotor'        => $labaKotor,
            'rat'               => $rat,
            'laba_bersih'       => $labaBersih,
            'akun_lain'         => $unmapped,       // bukan nol bila ada akun P&L di luar tata letak
            'laba_bersih_buku'  => $computedNet,    // angka sebenarnya dari buku besar
            'pembagian'         => self::splitShu(max($computedNet, 0)),
        ];
    }

    /** Pembagian laba bersih ke pos SHU; sisa pembulatan masuk cadangan. */
    public static function splitShu(int $laba): array
    {
        $p = config('koperasi.shu.pools');
        $anggota  = intdiv($laba * (int) $p['anggota'], 100);
        $induk    = intdiv($laba * (int) $p['induk'], 100);
        $pengurus = intdiv($laba * (int) $p['pengurus'], 100);
        $cadangan = $laba - $anggota - $induk - $pengurus;

        return [
            'anggota'  => ['pct' => (int) $p['anggota'],  'amount' => $anggota],
            'induk'    => ['pct' => (int) $p['induk'],    'amount' => $induk],
            'cadangan' => ['pct' => (int) $p['cadangan'], 'amount' => $cadangan],
            'pengurus' => ['pct' => (int) $p['pengurus'], 'amount' => $pengurus],
            'total'    => $laba,
        ];
    }

    /** Buku besar satu akun: saldo awal, mutasi berurutan dengan saldo berjalan, saldo akhir. */
    public static function bukuBesar(Account $account, string $from, string $to): array
    {
        $before = self::totals(null, Carbon::parse($from)->subDay()->toDateString())->get($account->id, ['debit' => 0, 'credit' => 0]);
        $opening = $account->signed($before['debit'], $before['credit']);

        $rows = DB::table('journal_lines as l')
            ->join('journals as j', 'j.id', '=', 'l.journal_id')
            ->where('l.account_id', $account->id)
            ->whereDate('j.date', '>=', $from)->whereDate('j.date', '<=', $to)
            ->orderBy('j.date')->orderBy('j.id')->orderBy('l.id')
            ->get(['j.id as journal_id', 'j.number', 'j.date', 'j.type', 'j.description', 'l.debit', 'l.credit', 'l.memo']);

        $running = $opening;
        $out     = [];
        $sumD    = $sumC = 0;
        foreach ($rows as $r) {
            $running += $account->signed((int) $r->debit, (int) $r->credit);
            $sumD    += (int) $r->debit;
            $sumC    += (int) $r->credit;
            $out[]    = [
                'journal_id'  => (int) $r->journal_id,
                'number'      => $r->number,
                'date'        => $r->date,
                'type'        => $r->type,
                'description' => $r->description . ($r->memo ? " ({$r->memo})" : ''),
                'debit'       => (int) $r->debit,
                'credit'      => (int) $r->credit,
                'balance'     => $running,
            ];
        }

        return ['account' => $account, 'opening' => $opening, 'rows' => $out, 'total_debit' => $sumD, 'total_credit' => $sumC, 'closing' => $running];
    }

    /**
     * Rekonsiliasi buku besar vs buku bantu (saldo per saat ini).
     * Selisih berarti ada transaksi yang belum/tidak terjurnal.
     */
    public static function rekonsiliasi(): array
    {
        $byKey  = Account::whereNotNull('key')->get()->keyBy('key');
        $totals = self::totals();
        $ledger = function (string $key, string $side = 'credit') use ($byKey, $totals) {
            $a = $byKey->get($key);
            $t = $a ? $totals->get($a->id, ['debit' => 0, 'credit' => 0]) : ['debit' => 0, 'credit' => 0];

            return $side === 'debit' ? $t['debit'] - $t['credit'] : $t['credit'] - $t['debit'];
        };

        $piutangBuku = $ledger('piutang_pinjaman', 'debit') - $ledger('piutang_angsuran', 'credit');
        $piutangBantu = (int) DB::table('loan_installments as i')
            ->join('loans as l', 'l.id', '=', 'i.loan_id')
            ->whereNotIn('l.status', ['pending', 'rejected'])
            ->selectRaw('COALESCE(SUM(i.principal_amount - i.paid_principal),0) as s')->value('s');

        $saving = DB::table('savings')->groupBy('type')->selectRaw('type, SUM(balance) as s')->pluck('s', 'type');

        $checks = [
            ['Piutang Usaha pada Anggota', $piutangBuku, $piutangBantu, 'Sisa pokok angsuran (pinjaman aktif)'],
            ['Simpanan Pokok', $ledger('simpanan_pokok'), (int) round((float) ($saving['pokok'] ?? 0)), 'Saldo rekening simpanan pokok'],
            ['Simpanan Wajib', $ledger('simpanan_wajib'), (int) round((float) ($saving['wajib'] ?? 0)), 'Saldo rekening simpanan wajib'],
            ['Simpanan Sukarela', $ledger('simpanan_sukarela'), (int) round((float) ($saving['sukarela'] ?? 0)), 'Saldo rekening simpanan sukarela'],
        ];

        $rows = array_map(fn ($c) => [
            'label' => $c[0], 'buku_besar' => $c[1], 'buku_bantu' => $c[2], 'selisih' => $c[1] - $c[2], 'ok' => $c[1] === $c[2], 'sumber' => $c[3],
        ], $checks);

        return [
            'rows'        => $rows,
            'all_ok'      => ! collect($rows)->contains(fn ($r) => ! $r['ok']),
            'adjustments' => (int) DB::table('saving_transactions')->where('type', 'adjustment')->count(),
        ];
    }
}
