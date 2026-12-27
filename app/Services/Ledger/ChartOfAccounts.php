<?php

namespace App\Services\Ledger;

use App\Models\Account;

/**
 * Daftar akun mengikuti workbook RAT (sheet 01). Akun bertanda custom = tidak ada di workbook,
 * ditambahkan agar alur SHU, PPh, dan biaya RAT bisa dibukukan.
 * Satu entitas: akun MTT dan "Piutang pada Unit" tidak dipakai (saling menghapus saat konsolidasi).
 */
final class ChartOfAccounts
{
    /** key => [kode, nama, tipe, sisi normal, custom] */
    public const ACCOUNTS = [
        // ---- AKTIVA
        'kas'              => ['1000.01',  'Kas pd Unit (USP)',                 'asset',     'debit',  false],
        'bank'             => ['1010',     'Bank',                              'asset',     'debit',  false],
        'piutang_pinjaman' => ['1030.01',  'Pinj. yg Diberikan di Unit',        'asset',     'debit',  false],
        'piutang_angsuran' => ['1030.10',  'Angs./Pelunasan Piutang',           'asset',     'credit', false],
        'piutang_induk'    => ['1032.06',  'Piutang pada Unit (Induk)',         'asset',     'debit',  false],
        'peralatan'        => ['1406',     'Peralatan Kantor',                  'asset',     'debit',  false],
        'akum_penyusutan'  => ['1416.00',  'Akumulasi Peny. Peralatan Kantor',  'asset',     'credit', false],
        // ---- KEWAJIBAN
        'hutang_usaha'     => ['2004',     'Hutang Usaha pd Perush. (PDAM)',    'liability', 'credit', false],
        'simpanan_sukarela'=> ['2012',     'Simpanan Sukarela',                 'liability', 'credit', false],
        'simpanan_lain'    => ['3001.01',  'Simpanan Lain-lain (SWP)',          'liability', 'credit', false],
        'dana_pendidikan'  => ['2010.1',   'Dana Pendidikan',                   'liability', 'credit', false],
        'dana_sosial'      => ['2010.2',   'Dana Sosial',                       'liability', 'credit', false],
        'dana_pengembangan'=> ['2010.4',   'Dana Pengemb. Daerah Kerja',        'liability', 'credit', false],
        'hutang_shu_induk' => ['2051',     'Hutang SHU ke Unit Induk',          'liability', 'credit', true],
        'dana_pengurus'    => ['2052',     'Dana Pengurus & Karyawan',          'liability', 'credit', true],
        'hutang_pph_shu'   => ['2060',     'Hutang PPh atas SHU',               'liability', 'credit', true],
        'biaya_rat_hrs'    => ['2040',     'Biaya RAT yg Harus Dibayar',        'liability', 'credit', false],
        'shu_hrs_dibagi'   => ['2050',     'SHU yg Harus Dibayar/Dibagi',       'liability', 'credit', false],
        // ---- KEKAYAAN BERSIH
        'simpanan_pokok'   => ['3000',     'Simpanan Pokok',                    'equity',    'credit', false],
        'simpanan_wajib'   => ['3001',     'Simpanan Wajib',                    'equity',    'credit', false],
        'modal_disetor'    => ['3004.01',  'Modal Disetor/Modal Tetap (USP)',   'equity',    'credit', false],
        'cad_umum'         => ['3006.00',  'Cad. Um./Modal di Unit (USP)',      'equity',    'credit', false],
        'cad_risiko'       => ['3007.00',  'Cad. Tujuan Risiko/RSK',            'equity',    'credit', false],
        'donasi'           => ['3008',     'Donasi/Sumbangan',                  'equity',    'credit', false],
        'phu'              => ['9100.00',  'PHU di Unit USP (rugi berjalan)',   'equity',    'credit', false],
        // ---- PENDAPATAN
        'pendapatan_jasa'  => ['4100.01',  'Pendapatan Jasa',                   'revenue',   'credit', false],
        'pendapatan_lain'  => ['4200',     'Pendapatan Lain-lain',              'revenue',   'credit', false],
        // ---- BEBAN
        'beban_pph'        => ['7100',     'Beban Pajak Penghasilan (PPh)',     'expense',   'debit',  true],
        'beban_rapat'      => ['7012',     'Beban Rapat-rapat',                 'expense',   'debit',  false],
        'dana_kematian'    => ['2013',     'Dana Kematian',                     'expense',   'debit',  false],
        'beban_atk'        => ['7017.00',  'Beban ATK',                         'expense',   'debit',  false],
        'beban_kelancaran' => ['7010.00',  'Beban Kelancaran Usaha',            'expense',   'debit',  false],
        'beban_listrik'    => ['7013.00',  'Beban Rek. Listrik/Air/Telp.',      'expense',   'debit',  false],
        'purnatugas'       => ['6019',     'Penghargaan Purnatugas',            'expense',   'debit',  false],
        'beban_penyusutan' => ['7300',     'Beban Penyusutan',                  'expense',   'debit',  true],
        'beban_lain'       => ['7017.00.1','Beban Lain-lain',                   'expense',   'debit',  false],
        'rat_uang_hadir'   => ['7201',     'RAT - Uang Hadir',                  'expense',   'debit',  true],
        'rat_konsumsi'     => ['7202',     'RAT - Konsumsi',                    'expense',   'debit',  true],
        'rat_persiapan'    => ['7203',     'RAT - Persiapan',                   'expense',   'debit',  true],
        'rat_bendel'       => ['7204',     'RAT - Bendel',                      'expense',   'debit',  true],
        'rat_lain'         => ['7205',     'RAT - Lain-lain',                   'expense',   'debit',  true],
        'jasa_sukarela'    => ['6009.01',  'Jasa Sukarela (bagi hasil simpanan)','expense',  'debit',  false],
    ];

    /** Buat akun yang belum ada (tidak menimpa nama yang sudah diubah admin). */
    public static function sync(): int
    {
        $created = 0;
        foreach (self::ACCOUNTS as $key => [$code, $name, $type, $normal, $custom]) {
            $account = Account::firstOrCreate(
                ['code' => $code],
                ['key' => $key, 'name' => $name, 'type' => $type, 'normal' => $normal, 'is_custom' => $custom, 'is_active' => true]
            );
            if ($account->wasRecentlyCreated) {
                $created++;
            } elseif ($account->key === null) {
                $account->update(['key' => $key]);
            }
        }
        LedgerService::clearCache();

        return $created;
    }

    /** Tata letak neraca (mengikuti sheet NERACA di workbook). */
    public static function neracaLayout(): array
    {
        return [
            'aktiva' => [
                ['title' => 'I. AKTIVA LANCAR', 'lines' => [
                    ['Kas pd Unit (USP)', ['kas']],
                    ['Bank', ['bank']],
                    ['Piutang Usaha pada Anggota', ['piutang_pinjaman', 'piutang_angsuran']],
                    ['Piutang pada Unit (Induk)', ['piutang_induk']],
                ]],
                ['title' => 'II. AKTIVA TETAP', 'lines' => [
                    ['Peralatan Kantor', ['peralatan']],
                    ['Akumulasi Penyusutan', ['akum_penyusutan']],
                ]],
            ],
            'pasiva' => [
                ['title' => 'III. KEWAJIBAN LANCAR', 'lines' => [
                    ['Simpanan Sukarela', ['simpanan_sukarela']],
                    ['Hutang Usaha pd Perush. (PDAM)', ['hutang_usaha']],
                    ['Hutang SHU ke Unit Induk', ['hutang_shu_induk']],
                    ['Dana Pengurus & Karyawan', ['dana_pengurus']],
                    ['Hutang PPh atas SHU', ['hutang_pph_shu']],
                    ['Dana Pendidikan', ['dana_pendidikan']],
                    ['Dana Sosial', ['dana_sosial']],
                    ['Dana Pengemb. Daerah Kerja', ['dana_pengembangan']],
                ]],
                ['title' => 'IV. KEWAJIBAN JANGKA PANJANG', 'lines' => [
                    ['Simpanan Lain-lain (SWP)', ['simpanan_lain']],
                ]],
                ['title' => 'V. KEKAYAAN BERSIH', 'lines' => [
                    ['Simpanan Pokok', ['simpanan_pokok']],
                    ['Simpanan Wajib', ['simpanan_wajib']],
                    ['Modal Disetor/Modal Tetap (USP)', ['modal_disetor']],
                    ['Cad. Tujuan Risiko/RSK', ['cad_risiko']],
                    ['Cad. Um./Modal di Unit (USP)', ['cad_umum']],
                    ['Donasi/Sumbangan', ['donasi']],
                    ['Biaya RAT yg Harus Dibayar', ['biaya_rat_hrs']],
                    ['SHU yg Harus Dibayar/Dibagi', ['shu_hrs_dibagi']],
                    ['PHU (rugi berjalan, bila ada)', ['phu']],
                    ['SHU Tahun Berjalan (belum ditutup)', [], 'shu_berjalan'],
                ]],
            ],
        ];
    }

    /** Tata letak PHU (mengikuti sheet PHU1). */
    public static function phuLayout(): array
    {
        return [
            'pendapatan' => [
                ['Pendapatan Jasa', 'pendapatan_jasa'],
                ['Pendapatan Lain-lain', 'pendapatan_lain'],
            ],
            'pajak' => [
                ['Beban Pajak Penghasilan (PPh)', 'beban_pph'],
            ],
            'beban' => [
                ['Beban Rapat-rapat', 'beban_rapat'],
                ['Dana Kematian', 'dana_kematian'],
                ['Beban ATK', 'beban_atk'],
                ['Beban Kelancaran Usaha', 'beban_kelancaran'],
                ['Beban Rek. Listrik/Air/Telp.', 'beban_listrik'],
                ['Penghargaan Purnatugas', 'purnatugas'],
                ['Beban Penyusutan', 'beban_penyusutan'],
                ['Beban Lain-lain', 'beban_lain'],
            ],
            'rat' => [
                ['Uang Hadir', 'rat_uang_hadir'],
                ['Konsumsi RAT', 'rat_konsumsi'],
                ['Persiapan-persiapan RAT', 'rat_persiapan'],
                ['Bendel RAT', 'rat_bendel'],
                ['Lain-lain', 'rat_lain'],
                ['Jasa Sukarela (bagi hasil simpanan)', 'jasa_sukarela'],
            ],
        ];
    }
}
