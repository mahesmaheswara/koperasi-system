# Galeri Screenshot

Semua data pada gambar adalah data fiktif dari `php artisan demo:portfolio`.

## Publik

### Halaman depan

Halaman publik dengan statistik koperasi. Rute: `/`

![Halaman depan](01-landing.webp)

### Masuk

Satu pintu masuk; tujuan ditentukan oleh peran. Rute: `/login`

![Masuk](02-login.webp)

### Pendaftaran anggota

Akun baru berstatus menunggu sampai disetujui admin. Rute: `/register`

![Pendaftaran anggota](03-daftar.webp)

## Admin

### Pusat Kendali

KPI, daftar perlu tindakan, dan skor kesehatan sistem. Rute: `/admin/dashboard`

![Pusat Kendali](10-dashboard-pusat-kendali.webp)

### Dashboard lengkap

Seluruh dashboard: penagihan, grafik, komposisi, aktivitas, analitik detail. Rute: `/admin/dashboard`

![Dashboard lengkap](11-dashboard-lengkap.webp)

### Daftar anggota

Pencarian, saringan, dan persetujuan pendaftar. Rute: `/admin/anggota`

![Daftar anggota](20-anggota-daftar.webp)

### Tambah anggota

Formulir anggota baru. Rute: `/admin/anggota`

![Tambah anggota](21-anggota-tambah.webp)

### Profil anggota: Pinjaman

Profil keuangan satu anggota: utang, pembayaran, jadwal. Rute: `/admin/anggota/2`

![Profil anggota: Pinjaman](22-anggota-pinjaman.webp)

### Profil anggota: Pembayaran

Riwayat pembayaran. Rute: `/admin/anggota/2`

![Profil anggota: Pembayaran](23-anggota-pembayaran.webp)

### Profil anggota: Simpanan

Saldo dan mutasi tiga jenis simpanan. Rute: `/admin/anggota/2`

![Profil anggota: Simpanan](24-anggota-simpanan.webp)

### Profil anggota: SHU & Bagi Hasil

SHU dan bagi hasil yang diterima. Rute: `/admin/anggota/2`

![Profil anggota: SHU & Bagi Hasil](25-anggota-shu.webp)

### Profil anggota: Aktivitas

Linimasa kejadian. Rute: `/admin/anggota/2`

![Profil anggota: Aktivitas](26-anggota-aktivitas.webp)

### Profil anggota: Risiko

Skor kredit dan catatan risiko. Rute: `/admin/anggota/2`

![Profil anggota: Risiko](27-anggota-risiko.webp)

### Daftar pinjaman

Portofolio pinjaman per status. Rute: `/admin/pinjaman`

![Daftar pinjaman](30-pinjaman-daftar.webp)

### Ajukan pinjaman

Formulir pengajuan dengan simulasi angsuran. Rute: `/admin/pinjaman`

![Ajukan pinjaman](31-pinjaman-buat.webp)

### Detail pinjaman

Jadwal angsuran bulat dan alokasi pokok/jasa. Rute: `/admin/pinjaman/1`

![Detail pinjaman](32-pinjaman-detail.webp)

### Bayar angsuran

Pembayaran dialokasikan ke angsuran tertua. Rute: `/admin/pinjaman/1`

![Bayar angsuran](33-pinjaman-bayar.webp)

### Daftar simpanan

Saldo pokok, wajib, dan sukarela. Rute: `/admin/simpanan`

![Daftar simpanan](40-simpanan-daftar.webp)

### Detail simpanan

Mutasi satu rekening. Rute: `/admin/simpanan/15`

![Detail simpanan](41-simpanan-detail.webp)

### Setor simpanan

Formulir setoran. Rute: `/admin/simpanan/3`

![Setor simpanan](42-simpanan-setor.webp)

### Rate & bagi hasil

Pengaturan rate dan distribusi bagi hasil bulanan. Rute: `/admin/simpanan/rate`

![Rate & bagi hasil](43-bagi-hasil.webp)

### Pembukuan

Ringkasan buku besar dan status tahun buku. Rute: `/admin/pembukuan`

![Pembukuan](50-pembukuan.webp)

### Jurnal umum

Jurnal otomatis dan manual. Rute: `/admin/pembukuan/jurnal`

![Jurnal umum](51-jurnal.webp)

### Jurnal manual

Formulir jurnal; debit dan kredit harus sama. Rute: `/admin/pembukuan/jurnal/buat`

![Jurnal manual](52-jurnal-manual.webp)

### Buku besar

Mutasi per akun dengan saldo berjalan. Rute: `/admin/pembukuan/buku-besar`

![Buku besar](53-buku-besar.webp)

### Neraca

Aktiva dan pasiva per tanggal. Rute: `/admin/pembukuan/neraca`

![Neraca](54-neraca.webp)

### Neraca saldo

Total debit dan kredit per akun. Rute: `/admin/pembukuan/neraca-saldo`

![Neraca saldo](55-neraca-saldo.webp)

### Laba rugi (PHU)

Pendapatan, beban, dan pembagian SHU. Rute: `/admin/pembukuan/laba-rugi?year=2026`

![Laba rugi (PHU)](56-laba-rugi.webp)

### Rekonsiliasi

Buku besar dicocokkan dengan buku bantu. Rute: `/admin/pembukuan/rekonsiliasi`

![Rekonsiliasi](57-rekonsiliasi.webp)

### Periode SHU

Daftar periode dan statusnya. Rute: `/admin/shu`

![Periode SHU](60-shu-daftar.webp)

### SHU: Ringkasan

Alur dana dan statistik penerima. Rute: `/admin/shu/1`

![SHU: Ringkasan](61-shu-ringkasan.webp)

### SHU: Anggota

Hitungan per anggota. Rute: `/admin/shu/1`

![SHU: Anggota](62-shu-anggota.webp)

### SHU: Simulator

Uji persentase pos tanpa menyimpan. Rute: `/admin/shu/1`

![SHU: Simulator](63-shu-simulator.webp)

### SHU: Kontrol & Audit

Pemeriksaan konsistensi dan jejak audit. Rute: `/admin/shu/1`

![SHU: Kontrol & Audit](64-shu-kontrol.webp)

### Laporan RAT

Laporan A4 untuk Rapat Anggota Tahunan. Rute: `/admin/shu/1/laporan`

![Laporan RAT](65-shu-laporan-rat.webp)

## Portal anggota

### Portal anggota: Beranda

Ringkasan simpanan dan pinjaman milik sendiri. Rute: `/member/dashboard`

![Portal anggota: Beranda](70-portal-dashboard.webp)

### Portal anggota: Simpanan

Saldo dan mutasi. Rute: `/member/simpanan`

![Portal anggota: Simpanan](71-portal-simpanan.webp)

### Portal anggota: Pinjaman

Daftar pinjaman sendiri. Rute: `/member/pinjaman`

![Portal anggota: Pinjaman](72-portal-pinjaman.webp)

### Portal anggota: Detail pinjaman

Jadwal dan sisa angsuran. Rute: `/member/pinjaman/1`

![Portal anggota: Detail pinjaman](73-portal-pinjaman-detail.webp)

### Portal anggota: Profil

Data diri dan ganti password. Rute: `/member/profile`

![Portal anggota: Profil](74-portal-profil.webp)

## Ponsel

### Ponsel: Pusat Kendali

Dashboard admin di layar 390 px. Rute: `/admin/dashboard`

![Ponsel: Pusat Kendali](80-ponsel-dashboard.webp)

### Ponsel: Detail pinjaman

Detail pinjaman di layar 390 px. Rute: `/admin/pinjaman/1`

![Ponsel: Detail pinjaman](81-ponsel-pinjaman.webp)

### Ponsel: Portal anggota

Portal anggota di layar 390 px. Rute: `/member/dashboard`

![Ponsel: Portal anggota](82-ponsel-portal.webp)
