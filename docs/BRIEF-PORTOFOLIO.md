# Brief untuk Chat Portofolio

Dokumen ini ditujukan untuk asisten yang akan menulis halaman portofolio proyek ini. Semua fakta di bawah berasal dari kode dan sudah diperiksa.

## Yang diminta

1. Baca berkas menurut urutan di bawah.
2. Lihat gambar di `screenshots/`.
3. Susun studi kasus untuk website portofolio Anggara Maheswara (KopiDev).
4. Tanyakan hal di bagian "Perlu ditanyakan" sebelum menulisnya sebagai fakta.

## Urutan baca

| Urutan | Berkas | Untuk apa |
|---|---|---|
| 1 | `docs/01-gambaran-sistem.md` | Masalah dan modul |
| 2 | `docs/03-alur-sistem.md` | Semua alur dalam diagram |
| 3 | `docs/02-arsitektur.md` | Keputusan teknis |
| 4 | `docs/05-aturan-keuangan.md` | Tantangan utama dan contoh hitungan |
| 5 | `docs/04-fitur.md` | Isi tiap halaman |
| 6 | `docs/11-keamanan-dan-batasan.md` | Batas klaim yang aman |
| Bila perlu | `rute.json`, `skema-database.md`, `riwayat-commit.md`, `statistik-kode.md` | Rincian |

## Ringkasan satu paragraf

Koperasi Digital adalah aplikasi web Laravel 12 untuk admin koperasi simpan pinjam. Aplikasi ini mengelola anggota, simpanan, dan pinjaman, lalu mencatat setiap transaksinya sebagai jurnal berpasangan. Dari buku besar itu sistem menghasilkan neraca, laba rugi, dan pembagian SHU untuk Rapat Anggota Tahunan.

## Cerita teknis yang paling kuat

| Tantangan | Solusi | Bukti |
|---|---|---|
| Angsuran berkoma dan sisa pembulatan tercecer | Kalkulator bilangan bulat; sisa dibebankan ke angsuran pertama | Rp5.000.000, 12 bulan, 0,5%: Rp449.000 lalu 11 x Rp441.000 = Rp5.300.000 |
| Saldo operasional dan pembukuan bisa berbeda | Jurnal dibuat dalam transaksi database yang sama, plus rekonsiliasi | `LedgerPosting`, gambar `57-rekonsiliasi` |
| Jurnal ganda saat proses diulang | `source_key` unik per peristiwa | `LedgerService::post` |
| Pembagian SHU sulit ditelusuri | Dihitung dari buku besar, dengan kontrol dan jejak audit | Gambar `61` sampai `65` |
| Admin sulit tahu prioritas | Pusat Kendali: tindakan terurut dan delapan pemeriksaan data | Gambar `10` |

## Angka yang boleh dipakai

| Fakta | Nilai |
|---|---|
| Rute aplikasi | 107 |
| Akun pada bagan akun | 42 |
| Tes unit yang lolos | 55 |
| Pemeriksaan otomatis di dashboard | 8 |
| Peran pengguna | Admin dan anggota, plus halaman publik |

## Jangan diklaim

- Jumlah pengguna, penghematan waktu, atau dampak bisnis. Tidak ada datanya.
- Sudah berjalan di produksi, kecuali Anggara memastikannya.
- Nilai rupiah di gambar sebagai data koperasi nyata. Semuanya fiktif.
- Denda otomatis, skor kredit otomatis, atau pengajuan pinjaman oleh anggota. Belum ada.
- Kepatuhan pajak atau standar akuntansi. Aturannya mengikuti workbook koperasi dan belum diaudit.

## Perlu ditanyakan ke Anggara

1. Bolehkah nama koperasi disebut, atau perlu disamarkan? Namanya terlihat di gambar.
2. Apa status proyek: dipakai, uji coba, atau purwarupa?
3. Berapa lama pengerjaannya dan apa saja perannya?
4. Adakah tautan demo yang boleh dicantumkan?

## Gambar yang disarankan

| Posisi | Berkas |
|---|---|
| Sampul | `10-dashboard-pusat-kendali` |
| Pinjaman | `32-pinjaman-detail`, `33-pinjaman-bayar` |
| Pembukuan | `54-neraca`, `57-rekonsiliasi` |
| SHU | `61-shu-ringkasan`, `65-shu-laporan-rat` |
| Portal anggota | `70-portal-dashboard` |
| Ponsel | `80-ponsel-dashboard`, `82-ponsel-portal` |
