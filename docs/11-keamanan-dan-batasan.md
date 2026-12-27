# Keamanan dan Batasan

## Kontrol yang sudah ada

| Area | Kontrol |
|---|---|
| Akses | Middleware terpisah untuk admin dan anggota |
| Login | Maksimal 5 percobaan gagal sebelum ditunda |
| Password | Hash bcrypt |
| Formulir | Token CSRF Laravel |
| Data anggota | Anggota hanya bisa membuka pinjaman miliknya |
| Uang | Transaksi database, penguncian baris, dan nominal bulat |
| Pembukuan | Jurnal seimbang, tidak diubah, tahun terkunci |

## Wajib sebelum produksi

| Hal | Alasan |
|---|---|
| Ganti akun admin contoh | Password seeder tertulis di repo publik |
| Hapus kotak info akses di halaman login | Menampilkan alamat email admin |
| `APP_DEBUG=false`, `APP_ENV=production` | Halaman galat bisa membocorkan konfigurasi |
| Simpan kredensial hanya di `.env` | Berkas ini tidak masuk git |
| Aktifkan penjadwal dan cadangan database | Status tunggakan bergantung pada penjadwal |
| Konfirmasi aturan ke pengurus | Diskon pelunasan, pos SHU, dan PPh berasal dari penafsiran workbook |

## Batasan yang diketahui

| Batasan | Dampak |
|---|---|
| Setelah mendaftar, pengguna diarahkan ke halaman yang butuh login | Pesan "cek email" tidak terlihat; pengguna mendarat di halaman login |
| Reset password oleh admin mengirim password lewat email | Password terbaca di kotak surat |
| Kolom `users.role` memiliki nilai bawaan `admin` di database | Kode pembuat akun harus selalu mengisi peran secara eksplisit |
| Koreksi saldo simpanan tidak membuat jurnal | Rekonsiliasi berselisih sampai admin mencatat jurnal umum |
| Denda belum dihitung otomatis | Kolom denda ada, tetapi tidak ada proses yang mengisinya |
| Skor kredit tidak berubah otomatis | Layanannya ada, tetapi belum dipanggil dari alur pembayaran |
| Status macet belum punya tombol | Hanya bisa diubah lewat database |
| Bagi hasil memakai saldo saat distribusi | Setoran menjelang distribusi ikut mendapat hasil sebulan penuh |
| `demo:ultra` mengosongkan tabel | Jangan dijalankan pada database berisi data |
| `koperasi:monthly-run` memakai pemanggilan lama | Gagal saat dijalankan |
| Satu tingkat admin | Belum ada pemisahan pembuat dan penyetuju transaksi |
