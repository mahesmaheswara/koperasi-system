# Gambaran Sistem

Koperasi Digital adalah aplikasi web untuk admin koperasi simpan pinjam. Kasus nyatanya adalah koperasi karyawan yang pembukuannya semula dikerjakan di workbook Excel untuk Rapat Anggota Tahunan (RAT).

## Masalah yang diselesaikan

| Sebelumnya di Excel | Di sistem ini |
|---|---|
| Angsuran muncul dengan pecahan rupiah | Semua uang pinjaman dan jurnal disimpan sebagai bilangan bulat; angsuran dibulatkan ke Rp1.000 |
| Saldo pinjaman, simpanan, dan neraca dihitung di sheet terpisah | Setiap transaksi langsung menghasilkan jurnal berpasangan |
| SHU disusun manual menjelang RAT | SHU dihitung dari laba di buku besar, lengkap dengan laporan siap cetak |
| Kesalahan baru terlihat saat tutup buku | Dashboard memeriksa delapan kontrol setiap kali dibuka |

## Peran pengguna

| Peran | Bisa melakukan | Pintu masuk |
|---|---|---|
| Pengunjung | Melihat statistik umum, mendaftar | `/`, `/register` |
| Anggota | Melihat simpanan dan pinjaman sendiri, mengubah profil | `/member/dashboard` |
| Admin | Mengelola semua modul | `/admin/dashboard` |

Anggota tidak mengajukan pinjaman dari portal; pengajuan dicatat oleh admin.

## Modul

| Modul | Fungsi inti |
|---|---|
| Dashboard | KPI, daftar hal yang perlu ditindak, pemeriksaan kesehatan data |
| Anggota | Pendaftaran, persetujuan, profil keuangan lengkap |
| Pinjaman | Simulasi, pengajuan, persetujuan, angsuran, pelunasan dipercepat |
| Simpanan | Pokok, wajib, sukarela; setor, tarik, koreksi, bagi hasil bulanan |
| Pembukuan | Jurnal, buku besar, neraca, laba rugi, rekonsiliasi, tutup buku |
| SHU | Perhitungan, simulasi, kontrol, pembagian, laporan RAT |
| Portal anggota | Data milik sendiri |

## Istilah

| Istilah | Arti |
|---|---|
| Simpanan pokok | Setoran satu kali saat menjadi anggota |
| Simpanan wajib | Setoran rutin bulanan |
| Simpanan sukarela | Tabungan bebas; menerima bagi hasil bulanan |
| Jasa | Bunga pinjaman, dihitung tetap (flat) per bulan |
| SHU | Sisa Hasil Usaha, yaitu laba yang dibagi setelah tutup buku |
| PHU | Perhitungan Hasil Usaha, setara laporan laba rugi |
| RAT | Rapat Anggota Tahunan |
| Buku bantu | Rincian operasional (angsuran, saldo rekening) yang harus cocok dengan buku besar |
