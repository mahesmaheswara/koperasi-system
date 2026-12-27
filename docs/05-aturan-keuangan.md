# Aturan Keuangan

Semua angka contoh di halaman ini dihasilkan oleh kode aplikasi, bukan hitungan manual. Nilai aturan diatur di `config/koperasi.php` atau `.env`.

## 1. Jadwal angsuran

1. Total jasa = pokok x persen per bulan x tenor (tetap, tidak menurun).
2. Angsuran bulan ke-2 dan seterusnya = total dibagi tenor, dibulatkan **ke bawah** ke Rp1.000.
3. Angsuran pertama menanggung seluruh sisanya, lalu dibulatkan **ke atas** ke Rp1.000.
4. Selisih pembulatan ke atas dicatat sebagai tambahan jasa.

| Pokok | Jasa/bulan | Tenor | Total bayar | Angsuran 1 | Angsuran 2 dst | Selisih bulat |
|---|---|---|---|---|---|---|
| Rp200.000 | 0,5% | 12 | Rp212.000 | Rp25.000 | Rp17.000 | Rp0 |
| Rp5.000.000 | 0,5% | 12 | Rp5.300.000 | Rp449.000 | Rp441.000 | Rp0 |
| Rp10.000.000 | 0,75% | 24 | Rp11.800.000 | Rp507.000 | Rp491.000 | Rp0 |
| Rp1.000.000 | 0,75% | 7 | Rp1.053.000 | Rp153.000 | Rp150.000 | Rp500 |

Contoh Rp5.000.000: total Rp5.300.000 dibagi 12 = Rp441.666, dibulatkan ke bawah menjadi Rp441.000. Sebelas angsuran = Rp4.851.000, jadi angsuran pertama = Rp5.300.000 - Rp4.851.000 = **Rp449.000**.

Bila angsuran per bulan lebih kecil dari Rp1.000, pembulatan dimatikan agar tidak menjadi nol.

## 2. Alokasi pembayaran

- Angsuran tertua dibayar lebih dulu.
- Dalam satu angsuran, jasa dibayar sebelum pokok.
- Satu pembayaran boleh menutup beberapa angsuran atau hanya sebagian.
- Nominal di atas total sisa tagihan ditolak.

## 3. Pelunasan dipercepat

- Diskon berlaku untuk jasa pada angsuran yang **belum** jatuh tempo.
- Besarnya diatur `KOPERASI_EARLY_SETTLE_DISCOUNT`, bawaan 50%.
- Total akhir dibulatkan ke atas ke Rp1.000.
- Bila total berubah antara pratinjau dan konfirmasi, pelunasan ditolak.

> Nilai 50% berasal dari penafsiran rumus workbook dan perlu dikonfirmasi pengurus sebelum dipakai sungguhan.

## 4. Bagi hasil simpanan sukarela

`bagi hasil = saldo x persen tahunan / 12`, dibulatkan ke rupiah terdekat.

Saldo yang dipakai adalah saldo **saat distribusi dijalankan**, bukan saldo rata-rata atau saldo awal bulan.

## 5. SHU per anggota

Bila angka diambil dari pembukuan, dana untuk anggota adalah 40% laba bersih, dibagi menurut jasa pinjaman yang dibayar tiap anggota:

`SHU anggota = dana anggota x jasa dibayar anggota / jasa dibayar semua anggota`

Hasil per anggota dibulatkan ke bawah, sehingga jumlahnya tidak pernah melebihi dana. PPh bawaan 10% dipotong dari SHU bruto. Dasar pembagian bisa diganti ke pokok yang dibayar lewat `KOPERASI_SHU_BASIS=principal`.

## 6. Parameter

| Variabel | Bawaan | Arti |
|---|---|---|
| `KOPERASI_ROUNDING_UNIT` | 1000 | Satuan pembulatan angsuran |
| `KOPERASI_EARLY_SETTLE_DISCOUNT` | 50 | Diskon jasa pelunasan (%) |
| `KOPERASI_SHU_ANGGOTA` | 40 | Pos anggota (%) |
| `KOPERASI_SHU_INDUK` | 25 | Pos unit induk (%) |
| `KOPERASI_SHU_CADANGAN` | 25 | Pos cadangan modal (%) |
| `KOPERASI_SHU_PENGURUS` | 10 | Pos pengurus dan karyawan (%) |
| `KOPERASI_SHU_PPH` | 10 | PPh SHU (%) |
| `KOPERASI_SHU_BASIS` | interest | Dasar pembagian: `interest` atau `principal` |

Empat pos SHU harus berjumlah 100. Persentase ini mengikuti workbook RAT dan perlu dicocokkan dengan AD/ART.
