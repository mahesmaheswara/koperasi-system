<?php

namespace App\Services\Ledger;

use App\Models\FiscalYear;
use App\Models\Journal;
use App\Models\ShuPeriod;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Tutup buku tahunan: pendapatan & beban dinolkan, laba bersih dibagi ke pos SHU
 * (mengikuti PHU1: anggota / Induk / cadangan / pengurus). Setelah ditutup, tahun itu terkunci.
 */
final class YearEndService
{
    public static function close(int $year, ?int $by = null): Journal
    {
        // Penutupan hanya setelah tahunnya berakhir; menutup di tengah tahun akan mengunci transaksi yang masih berjalan.
        if (now()->lte(Carbon::create($year, 12, 31)->endOfDay())) {
            throw new LedgerException("Tahun buku {$year} belum berakhir; penutupan baru dapat dilakukan mulai 1 Januari " . ($year + 1) . '.');
        }

        return DB::transaction(function () use ($year, $by) {
            $fy = FiscalYear::firstOrCreate(['year' => $year]);
            $fy = FiscalYear::whereKey($fy->id)->lockForUpdate()->first();

            if ($fy->isClosed()) {
                throw new LedgerException("Tahun buku {$year} sudah ditutup.");
            }

            $pl    = ReportService::plNet($year)->filter(fn ($r) => $r['credit_net'] !== 0);
            $lines = [];
            $laba  = 0;

            foreach ($pl as $r) {
                $n     = $r['credit_net'];                  // >0 saldo kredit, <0 saldo debit
                $laba += $n;
                $lines[] = $n > 0
                    ? ['account' => $r['account']->code, 'debit' => $n, 'memo' => 'tutup pendapatan']
                    : ['account' => $r['account']->code, 'credit' => -$n, 'memo' => 'tutup beban'];
            }

            if (! $lines) {
                throw new LedgerException("Tidak ada transaksi pendapatan/beban pada tahun {$year}.");
            }

            if ($laba > 0) {
                $s = ReportService::splitShu($laba);
                $lines[] = ['account' => 'shu_hrs_dibagi',  'credit' => $s['anggota']['amount'],  'memo' => "SHU anggota {$s['anggota']['pct']}%"];
                $lines[] = ['account' => 'hutang_shu_induk','credit' => $s['induk']['amount'],    'memo' => "disetor ke Induk {$s['induk']['pct']}%"];
                $lines[] = ['account' => 'cad_umum',        'credit' => $s['cadangan']['amount'], 'memo' => "cadangan modal {$s['cadangan']['pct']}%"];
                $lines[] = ['account' => 'dana_pengurus',   'credit' => $s['pengurus']['amount'], 'memo' => "dana pengurus & karyawan {$s['pengurus']['pct']}%"];
                $desc = "Penutupan tahun buku {$year}: laba bersih Rp " . number_format($laba, 0, ',', '.');
            } elseif ($laba < 0) {
                $lines[] = ['account' => 'phu', 'debit' => -$laba, 'memo' => 'rugi tahun berjalan'];
                $desc = "Penutupan tahun buku {$year}: rugi Rp " . number_format(-$laba, 0, ',', '.');
            } else {
                $desc = "Penutupan tahun buku {$year}: impas";
            }

            $journal = LedgerService::post([
                'date'        => Carbon::create($year, 12, 31),
                'type'        => 'CLOSING',
                'description' => $desc,
                'created_by'  => $by,
                'lines'       => $lines,
            ]);

            $fy->update(['status' => 'closed', 'closed_at' => now(), 'closed_by' => $by, 'closing_journal_id' => $journal->id]);

            return $journal;
        });
    }

    /** Buka kembali tahun buku (jurnal penutup dibalik). Ditolak bila SHU tahun itu sudah dibagikan. */
    public static function reopen(int $year, ?int $by = null): void
    {
        DB::transaction(function () use ($year, $by) {
            $fy = FiscalYear::where('year', $year)->lockForUpdate()->first();
            if (! $fy || ! $fy->isClosed()) {
                throw new LedgerException("Tahun buku {$year} tidak dalam keadaan tertutup.");
            }
            if (ShuPeriod::where('year', $year)->where('status', ShuPeriod::STATUS_DISTRIBUTED)->exists()) {
                throw new LedgerException("SHU tahun {$year} sudah dibagikan; tahun buku tidak dapat dibuka kembali.");
            }

            $closing = Journal::findOrFail($fy->closing_journal_id);
            LedgerService::reverse($closing, 'buka kembali tahun buku', $by, Carbon::create($year, 12, 31), allowClosed: true);

            $fy->update(['status' => 'open', 'closed_at' => null, 'closed_by' => null, 'closing_journal_id' => null]);
        });
    }
}
