# Koperasi Digital

Aplikasi web untuk koperasi simpan pinjam: anggota, simpanan, pinjaman, pembukuan berpasangan, dan pembagian SHU untuk Rapat Anggota Tahunan.

![Pusat Kendali](docs/screenshots/10-dashboard-pusat-kendali.webp)

> Semua data pada gambar adalah data fiktif.

## Yang dikerjakan sistem ini

| Modul | Fungsi |
|---|---|
| Pusat Kendali | KPI, daftar tindakan menurut urgensi, dan delapan pemeriksaan kesehatan data |
| Pinjaman | Angsuran bulat, pembayaran sebagian atau sekaligus, pelunasan dipercepat |
| Simpanan | Pokok, wajib, sukarela, dan bagi hasil bulanan |
| Pembukuan | Jurnal otomatis, neraca, laba rugi, rekonsiliasi, tutup buku |
| SHU | Perhitungan dari buku besar, simulator, kontrol, laporan RAT A4 |
| Portal anggota | Simpanan dan pinjaman milik sendiri |

## Hal teknis yang menarik

- **Uang tanpa pecahan.** Pinjaman Rp5.000.000 selama 12 bulan menjadi Rp449.000 lalu 11 x Rp441.000, tepat Rp5.300.000.
- **Transaksi dan jurnal tersimpan bersama.** Keduanya berada dalam satu transaksi database.
- **Aman diulang.** Tiap jurnal otomatis punya kunci unik, sehingga proses ulang tidak menggandakan catatan.
- **Aturan terpisah dari database.** Kalkulator jadwal, alokasi, dan pelunasan bisa diuji sendiri.

## Alur utama

```mermaid
flowchart LR
    A[Simpanan dan pinjaman] --> B[Jurnal otomatis]
    B --> C[Buku besar]
    C --> D[Neraca dan laba rugi]
    D --> E[Tutup buku]
    E --> F[SHU anggota]
    F --> G[Laporan RAT]
```

## Tampilan

| Detail pinjaman | Neraca |
|---|---|
| ![Detail pinjaman](docs/screenshots/32-pinjaman-detail.webp) | ![Neraca](docs/screenshots/54-neraca.webp) |

| Ringkasan SHU | Portal anggota |
|---|---|
| ![SHU](docs/screenshots/61-shu-ringkasan.webp) | ![Portal](docs/screenshots/70-portal-dashboard.webp) |

[Lihat semua gambar](docs/screenshots/README.md)

## Stack

PHP 8.2+, Laravel 12, MySQL/MariaDB, Blade, JavaScript tanpa framework, Pest.

## Mulai

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
# buat database "koperasi" dan sesuaikan DB_* di .env
php artisan migrate --seed
php artisan ledger:backfill --opening-cash=auto
npm install
npm run build
php artisan serve
```

Panduan lengkap, akun contoh, dan penjadwal: [docs/09-instalasi.md](docs/09-instalasi.md).

## Dokumentasi

Mulai dari [docs/README.md](docs/README.md): arsitektur, alur, aturan keuangan, model data, rute, pengujian, serta keamanan dan batasan.

## Pembuat

Anggara Maheswara, KopiDev.
