# Arsitektur

## Stack

| Lapisan | Teknologi |
|---|---|
| Bahasa dan framework | PHP 8.2+ dan Laravel 12 |
| Database | MySQL / MariaDB |
| Tampilan | Blade, CSS per halaman, JavaScript tanpa framework |
| Grafik | SVG buatan sendiri di Pusat Kendali; Chart.js di widget dashboard lama |
| Autentikasi | Laravel Breeze yang disesuaikan (peran, persetujuan admin, verifikasi email) |
| Tes | Pest dengan SQLite in-memory |

Halaman masuk dan lupa password memakai aset Vite; halaman admin dan portal memakai berkas di `public/` tanpa proses build.

## Lapisan kode

```mermaid
flowchart TB
    B[Browser] --> R[Rute + middleware auth, admin, member]
    R --> C[Controller: validasi dan respons]
    C --> S[Service: aturan bisnis dan transaksi DB]
    S --> K[Kalkulator murni: tanpa database]
    S --> M[(MySQL)]
    S --> P[LedgerPosting]
    P --> L[LedgerService: satu-satunya penulis jurnal]
    L --> M
    M --> RP[ReportService: neraca, laba rugi, rekonsiliasi]
    RP --> C
```

## Service utama

| Service | Tanggung jawab |
|---|---|
| `Loan/LoanScheduleCalculator` | Menyusun jadwal angsuran bulat. Murni, tanpa database |
| `Loan/RepaymentAllocator` | Membagi satu pembayaran ke angsuran. Murni |
| `Loan/SettlementCalculator` | Menghitung pelunasan dipercepat. Murni |
| `Loan/RepaymentService` | Satu-satunya jalur untuk angsuran dan pelunasan |
| `LoanService` | Simulasi, pengajuan, persetujuan, sinkron status |
| `SavingService`, `SavingProfitService` | Mutasi simpanan dan bagi hasil |
| `Ledger/LedgerService` | Menulis dan membalik jurnal |
| `Ledger/LedgerPosting` | Memetakan peristiwa ke jurnal |
| `Ledger/ReportService` | Neraca, neraca saldo, laba rugi, buku besar, rekonsiliasi |
| `Ledger/YearEndService` | Tutup dan buka kembali tahun buku |
| `ShuService` | Hitung dan bagikan SHU |
| `Shu/ShuInsightService`, `Shu/ShuSimulator` | Analisis, kontrol, dan simulasi SHU |
| `Member/MemberProfileService` | Profil keuangan satu anggota |
| `Dashboard/CommandCenterService` | Data Pusat Kendali |

## Keputusan desain

| Keputusan | Alasan | Konsekuensi |
|---|---|---|
| Uang pinjaman dan jurnal bertipe integer | Tidak ada galat pecahan desimal | Kolom simpanan dan SHU masih `decimal`; service menolak nominal setoran dan penarikan yang tidak bulat |
| Kalkulator dipisah dari database | Aturan bisa diuji cepat dan lengkap | Service bertugas mengambil dan menyimpan data |
| Satu jalur pembayaran | Aturan alokasi tidak bisa berbeda antar halaman | Semua pembayaran harus lewat `RepaymentService` |
| Jurnal ditulis dalam transaksi database yang sama | Transaksi dan jurnalnya tersimpan bersama atau batal bersama | Kegagalan jurnal membatalkan transaksinya |
| `source_key` unik per jurnal | Pemanggilan ulang tidak menggandakan jurnal | Backfill aman dijalankan berulang |
| Jurnal tidak diubah | Riwayat tetap utuh | Koreksi memakai jurnal pembalik |
| Baris pinjaman dikunci saat dibayar (`lockForUpdate`) | Dua pembayaran bersamaan tidak saling menimpa | Pembayaran kedua menunggu yang pertama |
| Tiap bagian Pusat Kendali dibungkus pengaman | Satu query gagal tidak menjatuhkan dashboard | Galat dicatat ke log dan bagian itu kosong |

## Struktur folder

```
app/
  Console/Commands/    ledger:backfill, loan:sync-overdue, demo:portfolio
  Http/Controllers/    Admin, Auth, Member
  Http/Middleware/     AdminOnly, EnsureMember
  Mail/                verifikasi, persetujuan, penolakan, reset password
  Services/            aturan bisnis
  Support/Rp.php       format rupiah
config/koperasi.php    pembulatan, diskon pelunasan, pos SHU, PPh
public/css, public/js  aset per halaman
scripts/portfolio/     pembuat screenshot dan paket portofolio
tests/Unit/            tes aturan bisnis
```
