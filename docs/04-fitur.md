# Fitur per Modul

Semua gambar memakai data fiktif. Koleksi lengkapnya ada di [galeri](screenshots/README.md).

## Pusat Kendali

![Pusat Kendali](screenshots/10-dashboard-pusat-kendali.webp)

| Bagian | Isi |
|---|---|
| 8 KPI | Kas dan bank, simpanan, piutang, laba, penerimaan angsuran, tingkat penagihan, rasio tunggakan, anggota aktif |
| Perlu tindakan | Tunggakan, pengajuan, pendaftar, pinjaman macet, bagi hasil, tutup buku, SHU, rekonsiliasi; diurutkan menurut urgensi |
| Kesehatan sistem | Delapan pemeriksaan dan skor 0-100 |
| Penagihan | Umur tunggakan, delapan penunggak terbesar, jatuh tempo tujuh hari |
| Grafik | Kas harian 14 hari dan tren 12 bulan |
| Aktivitas | Gabungan pembayaran, simpanan, pinjaman, anggota, dan jurnal manual |

Delapan pemeriksaan: neraca saldo seimbang, buku besar cocok dengan buku bantu, aktiva sama dengan pasiva, sisa pinjaman sama dengan sisa jadwal, status tunggakan sinkron, angsuran bulat, tidak ada kelebihan bayar, saldo simpanan tidak negatif.

## Anggota

![Daftar anggota](screenshots/20-anggota-daftar.webp)

- Cari, saring menurut status, ekspor CSV.
- Setujui atau tolak pendaftar, suspend, dan reset password.
- Profil keuangan dengan enam tab: Pinjaman, Pembayaran, Simpanan, SHU & Bagi Hasil, Aktivitas, Risiko.

![Profil anggota](screenshots/22-anggota-pinjaman.webp)

## Pinjaman

![Detail pinjaman](screenshots/32-pinjaman-detail.webp)

- Simulasi angsuran di formulir pengajuan.
- Persetujuan yang mengunci jadwal dan membuat jurnal pencairan.
- Pembayaran sebagian, satu, atau beberapa angsuran sekaligus.
- Pelunasan dipercepat dengan pratinjau.
- Cetak jadwal dan ekspor CSV.

![Bayar angsuran](screenshots/33-pinjaman-bayar.webp)

## Simpanan

![Daftar simpanan](screenshots/40-simpanan-daftar.webp)

- Tiga rekening per anggota: pokok, wajib, sukarela.
- Setor, tarik, koreksi, dan ekspor mutasi.
- Rate bagi hasil dengan riwayat, pratinjau, dan distribusi bulanan.

![Bagi hasil](screenshots/43-bagi-hasil.webp)

## Pembukuan

![Neraca](screenshots/54-neraca.webp)

- Jurnal otomatis dan manual, jurnal pembalik.
- Buku besar, neraca, neraca saldo, laba rugi.
- Rekonsiliasi dan tutup buku.

![Rekonsiliasi](screenshots/57-rekonsiliasi.webp)

## SHU dan RAT

![Ringkasan SHU](screenshots/61-shu-ringkasan.webp)

- Angka ditarik dari buku besar.
- Analisis per anggota, simulator, kontrol, dan jejak audit.
- Slip per anggota, ekspor CSV, dan laporan RAT A4.

![Laporan RAT](screenshots/65-shu-laporan-rat.webp)

## Portal anggota

![Portal anggota](screenshots/70-portal-dashboard.webp)

- Saldo tiga jenis simpanan dan mutasinya.
- Pinjaman milik sendiri beserta jadwal.
- Ubah profil, foto, dan password.
- Data pinjaman anggota lain ditolak dengan kode 403.
