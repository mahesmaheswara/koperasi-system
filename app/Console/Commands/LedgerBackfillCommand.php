<?php

namespace App\Console\Commands;

use App\Services\Ledger\LedgerBackfill;
use Illuminate\Console\Command;

class LedgerBackfillCommand extends Command
{
    protected $signature = 'ledger:backfill
        {--fresh : Hapus SEMUA jurnal lalu bangun ulang (hanya untuk data demo/dev)}
        {--opening-cash=0 : Modal awal kas: angka rupiah, "auto" (secukupnya agar kas tidak minus), atau 0}
        {--force : Lewati konfirmasi}';

    protected $description = 'Bukukan transaksi lama (pinjaman, angsuran, simpanan, bagi hasil) ke buku besar. Idempoten.';

    public function handle(): int
    {
        if ($this->option('fresh')) {
            if (! $this->option('force') && ! $this->confirm('Ini MENGHAPUS seluruh jurnal dan status tutup buku. Lanjut?')) {
                return self::FAILURE;
            }
            LedgerBackfill::wipe();
            $this->warn('Seluruh jurnal dihapus.');
        }

        $opening = $this->option('opening-cash');
        $stats   = LedgerBackfill::run($opening === 'auto' ? 'auto' : (int) $opening);

        $this->table(['Jurnal baru', 'Jumlah'], collect($stats)->map(fn ($v, $k) => [str_replace('_', ' ', $k), number_format($v, 0, ',', '.')])->values()->all());
        $this->info('Selesai. Cek Pembukuan > Rekonsiliasi untuk memastikan buku besar cocok dengan buku bantu.');

        return self::SUCCESS;
    }
}
