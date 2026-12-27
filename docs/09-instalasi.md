# Instalasi

## Kebutuhan

| Perangkat lunak | Versi |
|---|---|
| PHP | 8.2 ke atas, dengan `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`; `pdo_sqlite` untuk tes |
| MySQL atau MariaDB | MySQL 8 atau MariaDB 10.x |
| Composer | 2.x |
| Node.js | 20.19 ke atas |

Aplikasi diuji dengan PHP 8.3 dan MariaDB 10.11.

## Langkah (PowerShell)

```powershell
git clone https://github.com/mahesmaheswara/koperasi-system.git
cd koperasi-system
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Buat database bernama `koperasi`, sesuaikan `DB_*` di `.env`, lalu:

```powershell
php artisan migrate --seed
php artisan ledger:backfill --opening-cash=auto
php artisan storage:link
npm install
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`. Seeder membuat admin contoh `admin@koperasi.com` dengan password `password`. **Akun ini hanya untuk pengembangan; ganti sebelum dipakai sungguhan.**

`--opening-cash=auto` menambahkan modal awal secukupnya agar kas data contoh tidak minus. Jangan pakai opsi ini untuk data nyata.

## Perintah artisan

| Perintah | Fungsi | Mengubah data |
|---|---|---|
| `loan:sync-overdue` | Memperbarui status tunggakan; dijadwalkan pukul 01.00 | Ya, status saja |
| `ledger:backfill` | Membuat jurnal untuk transaksi lama; aman diulang | Ya, menambah jurnal |
| `ledger:backfill --fresh` | Menghapus semua jurnal lalu membangun ulang | **Menghapus jurnal** |
| `demo:portfolio` | Mengisi database terpisah `<nama_db>_portfolio` | Hanya database demo |
| `demo:ultra` | Perintah lama | **Mengosongkan tabel pinjaman dan simpanan. Jangan dijalankan** |
| `koperasi:monthly-run` | Perintah lama, digantikan menu Rate & Bagi Hasil | Jangan dijalankan |

## Penjadwal

Sinkronisasi tunggakan hanya berjalan bila penjadwal Laravel aktif:

```powershell
php artisan schedule:work
```

Di server Linux, pakai cron `* * * * * php /path/artisan schedule:run`.

## Membuat ulang screenshot

```powershell
Set-ExecutionPolicy -Scope Process -ExecutionPolicy Bypass
& ".\scripts\portfolio\export.ps1"
```

Hasilnya `portfolio-export.zip`. Skrip memakai database demo terpisah dan Microsoft Edge atau Chrome yang sudah terpasang.
