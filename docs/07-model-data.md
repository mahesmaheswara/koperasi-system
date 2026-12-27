# Model Data

Kolom, tipe, dan relasi lengkap ada di [skema database](skema-database.md), yang dibuat otomatis dari hasil migrasi.

## Diagram relasi

```mermaid
erDiagram
    users ||--o{ savings : "memiliki"
    users ||--o{ loans : "meminjam"
    users ||--o{ credit_scores : "dinilai"
    users ||--o{ fraud_logs : "dicatat"
    users ||--o{ account_verifications : "verifikasi"
    savings ||--o{ saving_transactions : "mutasi"
    savings ||--o{ saving_profits : "bagi hasil"
    saving_rates ||--o{ saving_profits : "dasar"
    loans ||--o{ loan_installments : "jadwal"
    loans ||--o{ payments : "dibayar"
    payments ||--o{ payment_allocations : "dibagi"
    loan_installments ||--o{ payment_allocations : "menerima"
    shu_periods ||--o{ shu_distributions : "dibagikan"
    shu_periods ||--o{ shu_other_incomes : "pendapatan lain"
    users ||--o{ shu_distributions : "menerima"
    journals ||--|{ journal_lines : "baris"
    accounts ||--o{ journal_lines : "akun"
    fiscal_years |o--o| journals : "jurnal penutup"
```

## Arti tabel

| Tabel | Isi |
|---|---|
| `users` | Admin dan anggota, termasuk status persetujuan |
| `savings` | Satu baris per anggota per jenis simpanan, menyimpan saldo |
| `saving_transactions` | Setoran, penarikan, koreksi |
| `saving_rates`, `saving_profits` | Riwayat rate dan bagi hasil yang dibagikan |
| `loans` | Pinjaman dan sisa pokok/jasa |
| `loan_installments` | Jadwal angsuran dan jumlah yang sudah dibayar |
| `payments`, `payment_allocations` | Uang masuk dan pembagiannya ke angsuran |
| `accounts` | Bagan akun |
| `journals`, `journal_lines` | Buku besar |
| `fiscal_years` | Tahun buku dan statusnya |
| `shu_periods`, `shu_distributions`, `shu_other_incomes` | SHU per tahun dan per anggota |
| `credit_scores`, `fraud_logs` | Data risiko anggota |
| `account_verifications` | Token verifikasi email |

## Hubungan jurnal dengan transaksi

Jurnal menunjuk transaksi asalnya lewat `source_type`, `source_id`, dan `source_key` yang unik, bukan foreign key:

| Pola `source_key` | Asal |
|---|---|
| `loan:{id}:disbursement` | Pencairan pinjaman |
| `payment:{id}` | Angsuran atau pelunasan |
| `saving_tx:{id}` | Setoran atau penarikan |
| `saving_profit:{id}` | Bagi hasil |
| `shu_dist:{id}` | Pembayaran SHU |
| `reversal:{id}` | Pembalik jurnal |
