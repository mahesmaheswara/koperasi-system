<?php

namespace App\Services\Ledger;

use App\Models\FiscalYear;
use App\Models\Loan;
use App\Models\Payment;
use App\Models\SavingProfit;
use App\Models\SavingTransaction;
use App\Models\ShuDistribution;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Membukukan transaksi yang sudah ada sebelum pembukuan dipakai (idempoten via source_key).
 * Transaksi baru otomatis terjurnal oleh service; backfill hanya untuk data lama.
 */
final class LedgerBackfill
{
    /** Deskripsi setoran non-tunai: sudah dijurnal lewat bagi hasil / SHU, bukan lewat kas. */
    private const NONCASH_PREFIXES = ['Bagi Hasil', 'SHU Bersih Tahun'];

    /**
     * @param  int|string  $openingCash  nominal modal awal (rupiah), 'auto' = secukupnya agar kas tidak minus, 0 = tidak ada
     * @return array<string,int>
     */
    public static function run(int|string $openingCash = 0): array
    {
        ChartOfAccounts::sync();

        $st = ['pinjaman' => 0, 'angsuran' => 0, 'simpanan' => 0, 'bagi_hasil' => 0, 'shu' => 0,
               'dilewati_non_tunai' => 0, 'dilewati_koreksi' => 0, 'dilewati_shu' => 0, 'modal_awal' => 0];

        Loan::whereNotIn('status', ['pending', 'rejected'])->whereNotNull('approved_at')
            ->chunkById(200, function ($loans) use (&$st) {
                foreach ($loans as $loan) {
                    $st['pinjaman'] += (int) optional(LedgerPosting::loanDisbursed($loan))->wasRecentlyCreated;
                }
            });

        Payment::query()->chunkById(500, function ($payments) use (&$st) {
            foreach ($payments as $p) {
                $st['angsuran'] += (int) optional(LedgerPosting::paymentReceived($p))->wasRecentlyCreated;
            }
        });

        $types = DB::table('savings')->pluck('type', 'id');
        SavingTransaction::query()->chunkById(500, function ($txs) use (&$st, $types) {
            foreach ($txs as $tx) {
                if ($tx->type === 'adjustment') {
                    $st['dilewati_koreksi']++;
                    continue;
                }
                if (self::isNonCash((string) $tx->description)) {
                    $st['dilewati_non_tunai']++;
                    continue;
                }
                $type = $types[$tx->savings_id] ?? null;
                if (! $type) {
                    continue;
                }
                $j = $tx->type === 'withdrawal'
                    ? LedgerPosting::savingWithdrawal($tx, $type)
                    : LedgerPosting::savingDeposit($tx, $type);
                $st['simpanan'] += (int) optional($j)->wasRecentlyCreated;
            }
        });

        SavingProfit::where('status', 'distributed')->chunkById(500, function ($rows) use (&$st) {
            foreach ($rows as $r) {
                $st['bagi_hasil'] += (int) optional(LedgerPosting::savingProfit($r))->wasRecentlyCreated;
            }
        });

        // SHU lama hanya dijurnal bila tahun bukunya sudah ditutup (kewajiban SHU baru terbentuk saat penutupan).
        ShuDistribution::where('status', 'paid')->with('period')->chunkById(500, function ($rows) use (&$st) {
            foreach ($rows as $d) {
                $year = $d->period?->year;
                if (! $year || ! FiscalYear::isYearClosed($year)) {
                    $st['dilewati_shu']++;
                    continue;
                }
                $st['shu'] += (int) optional(LedgerPosting::shuPaid($d, $d->paid_method ?: 'simpanan'))->wasRecentlyCreated;
            }
        });

        $st['modal_awal'] = self::postOpeningCash($openingCash);

        return $st;
    }

    /** Hapus seluruh jurnal (HANYA untuk data demo/dev). */
    public static function wipe(): void
    {
        DB::table('journal_lines')->delete();
        DB::table('journals')->delete();
        DB::table('fiscal_years')->delete();
        LedgerService::clearCache();
    }

    private static function postOpeningCash(int|string $openingCash): int
    {
        $earliest = DB::table('journals')->min('date');
        if (! $earliest) {
            return 0;
        }
        $date = Carbon::parse($earliest)->subDay();

        if ($openingCash === 'auto') {
            $kas = LedgerService::account('kas');
            $min = $running = 0;
            $rows = DB::table('journal_lines as l')->join('journals as j', 'j.id', '=', 'l.journal_id')
                ->where('l.account_id', $kas->id)->orderBy('j.date')->orderBy('j.id')
                ->get(['l.debit', 'l.credit']);
            foreach ($rows as $r) {
                $running += (int) $r->debit - (int) $r->credit;
                $min = min($min, $running);
            }
            $openingCash = $min < 0 ? (int) (ceil(-$min / 1_000_000) * 1_000_000) : 0;
        }

        $amount = (int) $openingCash;
        if ($amount <= 0) {
            return 0;
        }

        $j = LedgerService::post([
            'date'        => $date,
            'type'        => 'OPEN',
            'description' => 'Saldo awal kas (modal disetor) - hasil backfill demo',
            'source_key'  => 'opening:backfill-cash',
            'lines'       => [
                ['account' => 'kas', 'debit' => $amount],
                ['account' => 'modal_disetor', 'credit' => $amount],
            ],
        ]);

        return $j->wasRecentlyCreated ? $amount : 0;
    }

    private static function isNonCash(string $description): bool
    {
        foreach (self::NONCASH_PREFIXES as $p) {
            if (str_starts_with($description, $p)) {
                return true;
            }
        }

        return false;
    }
}
