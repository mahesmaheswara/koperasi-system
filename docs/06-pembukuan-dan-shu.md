# Pembukuan dan SHU

## Aturan buku besar

- Total debit selalu sama dengan total kredit; jurnal yang tidak seimbang ditolak.
- Nominal harus rupiah bulat dan tidak negatif.
- Jurnal tidak punya fungsi ubah atau hapus di aplikasi. Koreksi dibuat lewat jurnal pembalik.
- Tahun buku yang sudah ditutup menolak jurnal baru.

Daftar 42 akun ada di `app/Services/Ledger/ChartOfAccounts.php` dan mengikuti kode akun workbook RAT.

## Jurnal otomatis

| Peristiwa | Debit | Kredit |
|---|---|---|
| Pinjaman dicairkan | Piutang pinjaman | Kas |
| Angsuran atau pelunasan | Kas, atau Bank untuk transfer/debit | Piutang (pokok), Pendapatan jasa, Pendapatan lain (denda/selisih) |
| Setor simpanan | Kas | Simpanan pokok/wajib/sukarela |
| Tarik simpanan | Simpanan | Kas |
| Bagi hasil | Beban jasa sukarela | Simpanan sukarela |
| SHU dibayar | SHU yang harus dibagi (bruto) | Simpanan sukarela, Kas, atau Bank (bersih); Hutang PPh |
| Tutup buku | Semua pendapatan | Semua beban dan empat pos SHU |

Jasa diakui saat uang diterima (basis kas). Diskon pelunasan tidak dijurnal karena jasanya memang tidak diterima.

## Jenis nomor jurnal

Format nomor: `JENIS-TAHUN-NOMOR`, misalnya `AUTO-2026-000123`.

| Jenis | Arti |
|---|---|
| `AUTO` | Dibuat sistem dari transaksi |
| `BKM`, `BKK`, `JU` | Dicatat admin: bukti kas masuk, bukti kas keluar, jurnal umum |
| `OPEN` | Saldo awal (dicatat admin atau hasil backfill) |
| `CLOSING` | Penutupan tahun |

## Rekonsiliasi

Empat pos dibandingkan antara buku besar dan buku bantu: piutang anggota, simpanan pokok, wajib, dan sukarela. Selisih berarti ada transaksi yang belum terjurnal. **Koreksi saldo (Adjust) simpanan tidak membuat jurnal otomatis**; admin perlu mencatat jurnal umum penyeimbangnya.

## Tutup buku

Pendapatan dan beban dinolkan per 31 Desember. Laba bersih dibagi ke empat pos: anggota 40%, induk 25%, cadangan 25%, pengurus 10%. Sisa pembulatan masuk cadangan. Bila rugi, nilainya masuk akun PHU dan tidak ada SHU.

## Contoh dari data demo (tahun buku lalu)

| Pos | Persen | Jumlah |
|---|---|---|
| Laba bersih | 100% | Rp1.425.000 |
| Dana anggota | 40% | Rp570.000 |
| Disetor ke induk | 25% | Rp356.250 |
| Cadangan modal | 25% | Rp356.250 |
| Pengurus dan karyawan | 10% | Rp142.500 |
| PPh dari dana anggota | 10% | Rp57.000 |
| Diterima anggota | | Rp513.000 |

## Halaman SHU

| Tab | Isi |
|---|---|
| Ringkasan | Alur dana, pembagian pos, statistik penerima, sebaran, banding tahun lalu |
| Anggota | Hitungan per anggota dengan pencarian dan pengurutan |
| Simulator | Ubah pendapatan, biaya, dan persentase tanpa menyimpan |
| Kontrol & Audit | Pemeriksaan konsistensi dan urutan kejadian |

Laporan RAT tersedia sebagai halaman A4 yang bisa dicetak atau disimpan sebagai PDF.
