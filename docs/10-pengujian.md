# Pengujian

```powershell
php artisan config:clear
php vendor\bin\pest tests\Unit
```

Hasil terakhir: **55 tes lolos** (sekitar 4 detik). Jumlah assertion lebih dari satu juta karena jadwal angsuran diuji pada banyak kombinasi pokok, tenor, dan jasa.

| Berkas tes | Yang dijaga |
|---|---|
| `LoanScheduleCalculatorTest` | Angsuran bulat, jumlah angsuran sama dengan total |
| `RepaymentAllocatorTest` | Urutan alokasi: tertua dulu, jasa sebelum pokok |
| `SettlementCalculatorTest` | Diskon dan pembulatan pelunasan |
| `LoanRepaymentFlowTest` | Alur pinjaman sampai lunas di database |
| `LedgerCoreTest` | Konsistensi bagan akun: kode unik, sisi normal, tata letak neraca |
| `LedgerFlowTest` | Jurnal seimbang, idempoten, pembalik, posting transaksi, tutup buku, backfill |
| `MemberProfileServiceTest` | Angka profil anggota |
| `ShuInsightTest` | Statistik, simulator, kontrol SHU |
| `CommandCenterServiceTest` | Umur tunggakan dan ketahanan dashboard |

## Pengaman database

Tes membuat dan menghapus tabel. `tests/TestCase.php` menghentikan tes bila koneksinya bukan SQLite in-memory, misalnya karena config sedang ter-cache.

## Belum tercakup

- Tes `tests/Feature` bawaan Breeze gagal di SQLite karena migrasi memakai sintaks MySQL.
- Belum ada tes otomatis untuk controller, halaman, dan alur di browser. `scripts/portfolio/capture.mjs` membuka 43 tampilan dan melaporkan status HTTP serta galat JavaScript, tetapi tidak memeriksa isi halaman.
- Belum ada CI.
