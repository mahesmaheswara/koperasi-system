# Skema Database

Dibuat otomatis oleh `php artisan demo:portfolio --schema=...` dari hasil migrasi. Tabel bawaan Laravel (cache, jobs, sessions) tidak ditampilkan.

## accounts

| Kolom | Tipe | Null | Kunci | Default | Relasi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PRI |  |  |
| `code` | varchar(20) |  | UNI |  |  |
| `key` | varchar(40) | ya | UNI |  |  |
| `name` | varchar(120) |  |  |  |  |
| `type` | varchar(10) |  |  |  |  |
| `normal` | varchar(6) |  |  |  |  |
| `is_custom` | tinyint(1) |  |  | `0` |  |
| `is_active` | tinyint(1) |  |  | `1` |  |
| `created_at` | timestamp | ya |  |  |  |
| `updated_at` | timestamp | ya |  |  |  |

## account_verifications

| Kolom | Tipe | Null | Kunci | Default | Relasi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PRI |  |  |
| `user_id` | bigint(20) unsigned |  | MUL |  | users |
| `token` | varchar(64) |  | UNI |  |  |
| `type` | enum('email_verify','admin_notify') |  |  | `'email_verify'` |  |
| `expires_at` | timestamp |  |  |  |  |
| `verified_at` | timestamp | ya |  |  |  |
| `created_at` | timestamp | ya |  |  |  |
| `updated_at` | timestamp | ya |  |  |  |

## credit_scores

| Kolom | Tipe | Null | Kunci | Default | Relasi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PRI |  |  |
| `user_id` | bigint(20) unsigned |  | MUL |  | users |
| `score` | int(11) |  |  | `100` |  |
| `status` | enum('good','warning','blocked') |  |  | `'good'` |  |
| `last_updated_at` | timestamp | ya |  |  |  |
| `created_at` | timestamp | ya |  |  |  |
| `updated_at` | timestamp | ya |  |  |  |

## fiscal_years

| Kolom | Tipe | Null | Kunci | Default | Relasi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PRI |  |  |
| `year` | smallint(5) unsigned |  | UNI |  |  |
| `status` | varchar(10) |  |  | `'open'` |  |
| `closed_at` | timestamp | ya |  |  |  |
| `closed_by` | bigint(20) unsigned | ya |  |  |  |
| `closing_journal_id` | bigint(20) unsigned | ya |  |  |  |
| `created_at` | timestamp | ya |  |  |  |
| `updated_at` | timestamp | ya |  |  |  |

## fraud_logs

| Kolom | Tipe | Null | Kunci | Default | Relasi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PRI |  |  |
| `user_id` | bigint(20) unsigned |  | MUL |  | users |
| `loan_id` | bigint(20) unsigned | ya | MUL |  | loans |
| `created_by` | bigint(20) unsigned | ya | MUL |  | users |
| `level` | varchar(255) |  |  | `'minor'` |  |
| `category` | enum('late_payment','manipulation','document_fraud','other') |  |  |  |  |
| `severity` | enum('light','medium','heavy') |  | MUL |  |  |
| `description` | text |  |  |  |  |
| `impact_score` | int(11) |  |  | `0` |  |
| `created_at` | timestamp | ya |  |  |  |
| `updated_at` | timestamp | ya |  |  |  |

## journals

| Kolom | Tipe | Null | Kunci | Default | Relasi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PRI |  |  |
| `number` | varchar(30) | ya | UNI |  |  |
| `date` | date |  | MUL |  |  |
| `type` | varchar(10) |  | MUL |  |  |
| `description` | varchar(255) |  |  |  |  |
| `source_key` | varchar(80) | ya | UNI |  |  |
| `source_type` | varchar(120) | ya | MUL |  |  |
| `source_id` | bigint(20) unsigned | ya |  |  |  |
| `reversal_of` | bigint(20) unsigned | ya | MUL |  |  |
| `created_by` | bigint(20) unsigned | ya |  |  |  |
| `created_at` | timestamp | ya |  |  |  |
| `updated_at` | timestamp | ya |  |  |  |

## journal_lines

| Kolom | Tipe | Null | Kunci | Default | Relasi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PRI |  |  |
| `journal_id` | bigint(20) unsigned |  | MUL |  | journals |
| `account_id` | bigint(20) unsigned |  | MUL |  | accounts |
| `debit` | bigint(20) unsigned |  |  | `0` |  |
| `credit` | bigint(20) unsigned |  |  | `0` |  |
| `memo` | varchar(255) | ya |  |  |  |
| `created_at` | timestamp | ya |  |  |  |
| `updated_at` | timestamp | ya |  |  |  |

## loans

| Kolom | Tipe | Null | Kunci | Default | Relasi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PRI |  |  |
| `user_id` | bigint(20) unsigned |  | MUL |  | users |
| `principal` | bigint(20) unsigned |  |  | `0` |  |
| `interest_rate` | decimal(5,2) |  |  | `0.50` |  |
| `tenor_months` | int(11) |  |  | `1` |  |
| `total_interest` | bigint(20) unsigned | ya |  |  |  |
| `total_payable` | bigint(20) unsigned | ya |  |  |  |
| `rounding_adjustment` | int(10) unsigned |  |  | `0` |  |
| `settlement_discount` | bigint(20) unsigned |  |  | `0` |  |
| `remaining_principal` | bigint(20) unsigned |  |  | `0` |  |
| `remaining_interest` | bigint(20) unsigned |  |  | `0` |  |
| `status` | enum('pending','active','overdue','completed','rejected','defaulted') |  | MUL | `'pending'` |  |
| `approved_by` | bigint(20) unsigned | ya | MUL |  | users |
| `approved_at` | timestamp | ya |  |  |  |
| `completed_at` | timestamp | ya |  |  |  |
| `created_at` | timestamp | ya |  |  |  |
| `updated_at` | timestamp | ya |  |  |  |

## loan_installments

| Kolom | Tipe | Null | Kunci | Default | Relasi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PRI |  |  |
| `loan_id` | bigint(20) unsigned |  | MUL |  | loans |
| `installment_number` | int(11) |  |  |  |  |
| `due_date` | date |  |  |  |  |
| `principal_amount` | bigint(20) unsigned |  |  |  |  |
| `interest_amount` | bigint(20) unsigned |  |  |  |  |
| `total_amount` | bigint(20) unsigned |  |  |  |  |
| `paid_principal` | bigint(20) unsigned |  |  | `0` |  |
| `paid_interest` | bigint(20) unsigned |  |  | `0` |  |
| `penalty_amount` | bigint(20) unsigned |  |  | `0` |  |
| `status` | enum('unpaid','partial','paid','overdue') |  | MUL | `'unpaid'` |  |
| `paid_at` | timestamp | ya |  |  |  |
| `created_at` | timestamp | ya |  |  |  |
| `updated_at` | timestamp | ya |  |  |  |

## payments

| Kolom | Tipe | Null | Kunci | Default | Relasi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PRI |  |  |
| `loan_id` | bigint(20) unsigned |  | MUL |  | loans |
| `loan_installment_id` | bigint(20) unsigned | ya | MUL |  | loan_installments |
| `user_id` | bigint(20) unsigned |  | MUL |  | users |
| `payment_type` | enum('installment','early_settlement','penalty') |  | MUL |  |  |
| `payment_method` | varchar(50) | ya |  |  |  |
| `amount` | bigint(20) unsigned |  |  |  |  |
| `paid_at` | timestamp | ya |  |  |  |
| `payment_date` | date |  |  |  |  |
| `processed_by` | bigint(20) unsigned | ya | MUL |  | users |
| `created_at` | timestamp | ya |  |  |  |
| `updated_at` | timestamp | ya |  |  |  |

## payment_allocations

| Kolom | Tipe | Null | Kunci | Default | Relasi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PRI |  |  |
| `payment_id` | bigint(20) unsigned |  | MUL |  | payments |
| `loan_installment_id` | bigint(20) unsigned |  | MUL |  | loan_installments |
| `interest_paid` | bigint(20) unsigned |  |  | `0` |  |
| `principal_paid` | bigint(20) unsigned |  |  | `0` |  |
| `created_at` | timestamp | ya |  |  |  |
| `updated_at` | timestamp | ya |  |  |  |

## savings

| Kolom | Tipe | Null | Kunci | Default | Relasi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PRI |  |  |
| `user_id` | bigint(20) unsigned |  | MUL |  | users |
| `balance` | decimal(15,2) |  |  | `0.00` |  |
| `monthly_amount` | decimal(15,2) |  |  | `0.00` |  |
| `status` | enum('active','frozen','closed') |  |  | `'active'` |  |
| `created_at` | timestamp | ya |  |  |  |
| `updated_at` | timestamp | ya |  |  |  |
| `type` | enum('pokok','wajib','sukarela') |  |  | `'sukarela'` |  |

## saving_profits

| Kolom | Tipe | Null | Kunci | Default | Relasi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PRI |  |  |
| `savings_id` | bigint(20) unsigned |  | MUL |  | savings |
| `saving_rate_id` | bigint(20) unsigned |  | MUL |  | saving_rates |
| `principal_amount` | decimal(15,2) |  |  |  |  |
| `profit_amount` | decimal(15,2) |  |  |  |  |
| `period_start` | date |  |  |  |  |
| `period_end` | date |  |  |  |  |
| `distributed_at` | timestamp | ya |  |  |  |
| `distributed_by` | bigint(20) unsigned | ya | MUL |  | users |
| `status` | enum('pending','distributed','rolled_back') |  |  | `'pending'` |  |
| `created_at` | timestamp | ya |  |  |  |
| `updated_at` | timestamp | ya |  |  |  |

## saving_rates

| Kolom | Tipe | Null | Kunci | Default | Relasi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PRI |  |  |
| `saving_type` | enum('sukarela') |  |  | `'sukarela'` |  |
| `rate_percent` | decimal(5,2) |  |  |  |  |
| `period_start` | date |  |  |  |  |
| `period_end` | date | ya |  |  |  |
| `created_by` | bigint(20) unsigned | ya | MUL |  | users |
| `notes` | text | ya |  |  |  |
| `created_at` | timestamp | ya |  |  |  |
| `updated_at` | timestamp | ya |  |  |  |

## saving_transactions

| Kolom | Tipe | Null | Kunci | Default | Relasi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PRI |  |  |
| `savings_id` | bigint(20) unsigned |  | MUL |  | savings |
| `user_id` | bigint(20) unsigned |  | MUL |  | users |
| `created_by` | bigint(20) unsigned | ya | MUL |  | users |
| `type` | enum('deposit','withdrawal','adjustment') |  | MUL |  |  |
| `amount` | decimal(15,2) |  |  |  |  |
| `description` | text | ya |  |  |  |
| `created_at` | timestamp | ya |  |  |  |
| `updated_at` | timestamp | ya |  |  |  |

## shu_distributions

| Kolom | Tipe | Null | Kunci | Default | Relasi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PRI |  |  |
| `shu_period_id` | bigint(20) unsigned |  | MUL |  | shu_periods |
| `user_id` | bigint(20) unsigned |  | MUL |  | users |
| `simpanan_total` | decimal(15,2) |  |  | `0.00` |  |
| `pinjaman_total` | decimal(15,2) |  |  | `0.00` |  |
| `bobot_modal` | decimal(10,8) |  |  | `0.00000000` |  |
| `bobot_usaha` | decimal(10,8) |  |  | `0.00000000` |  |
| `shu_modal` | decimal(15,2) |  |  | `0.00` |  |
| `shu_usaha` | decimal(15,2) |  |  | `0.00` |  |
| `shu_total` | decimal(15,2) |  |  | `0.00` |  |
| `pph_rate` | decimal(5,2) |  |  | `10.00` |  |
| `pph_amount` | decimal(15,2) |  |  | `0.00` |  |
| `shu_net` | decimal(15,2) |  |  | `0.00` |  |
| `status` | enum('pending','paid') |  |  | `'pending'` |  |
| `paid_method` | enum('simpanan','tunai','transfer') | ya |  |  |  |
| `paid_at` | timestamp | ya |  |  |  |
| `paid_by` | bigint(20) unsigned | ya | MUL |  | users |
| `created_at` | timestamp | ya |  |  |  |
| `updated_at` | timestamp | ya |  |  |  |

## shu_other_incomes

| Kolom | Tipe | Null | Kunci | Default | Relasi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PRI |  |  |
| `shu_period_id` | bigint(20) unsigned |  | MUL |  | shu_periods |
| `description` | varchar(255) |  |  |  |  |
| `amount` | decimal(15,2) |  |  |  |  |
| `created_by` | bigint(20) unsigned | ya | MUL |  | users |
| `created_at` | timestamp | ya |  |  |  |
| `updated_at` | timestamp | ya |  |  |  |

## shu_periods

| Kolom | Tipe | Null | Kunci | Default | Relasi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PRI |  |  |
| `year` | smallint(6) |  | UNI |  |  |
| `period_start` | date |  |  |  |  |
| `period_end` | date |  |  |  |  |
| `income_interest` | decimal(15,2) |  |  | `0.00` |  |
| `income_other` | decimal(15,2) |  |  | `0.00` |  |
| `operational_cost` | decimal(15,2) |  |  | `0.00` |  |
| `total_income` | decimal(15,2) |  |  | `0.00` |  |
| `total_shu` | decimal(15,2) |  |  | `0.00` |  |
| `pct_modal` | decimal(5,2) |  |  | `40.00` |  |
| `pct_usaha` | decimal(5,2) |  |  | `40.00` |  |
| `pct_cadangan` | decimal(5,2) |  |  | `20.00` |  |
| `dana_modal` | decimal(15,2) |  |  | `0.00` |  |
| `dana_usaha` | decimal(15,2) |  |  | `0.00` |  |
| `dana_cadangan` | decimal(15,2) |  |  | `0.00` |  |
| `total_simpanan_anggota` | decimal(15,2) |  |  | `0.00` |  |
| `total_pinjaman_anggota` | decimal(15,2) |  |  | `0.00` |  |
| `status` | enum('draft','calculated','distributed') |  |  | `'draft'` |  |
| `notes` | text | ya |  |  |  |
| `created_by` | bigint(20) unsigned | ya | MUL |  | users |
| `calculated_by` | bigint(20) unsigned | ya | MUL |  | users |
| `distributed_by` | bigint(20) unsigned | ya | MUL |  | users |
| `calculated_at` | timestamp | ya |  |  |  |
| `distributed_at` | timestamp | ya |  |  |  |
| `created_at` | timestamp | ya |  |  |  |
| `updated_at` | timestamp | ya |  |  |  |

## users

| Kolom | Tipe | Null | Kunci | Default | Relasi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned |  | PRI |  |  |
| `name` | varchar(255) |  |  |  |  |
| `email` | varchar(255) |  | UNI |  |  |
| `no_hp` | varchar(20) | ya |  |  |  |
| `alamat` | varchar(255) | ya |  |  |  |
| `tanggal_lahir` | date | ya |  |  |  |
| `tanggal_bergabung` | date | ya |  |  |  |
| `avatar` | varchar(255) | ya |  |  |  |
| `email_verified_at` | timestamp | ya |  |  |  |
| `password` | varchar(255) |  |  |  |  |
| `remember_token` | varchar(100) | ya |  |  |  |
| `created_at` | timestamp | ya |  |  |  |
| `updated_at` | timestamp | ya |  |  |  |
| `role` | varchar(255) |  |  | `'admin'` |  |
| `is_active` | tinyint(1) |  |  | `1` |  |
| `status` | enum('pending','active','rejected') |  |  | `'active'` |  |
| `rejection_reason` | text | ya |  |  |  |
| `approved_at` | timestamp | ya |  |  |  |
| `approved_by` | bigint(20) unsigned | ya | MUL |  | users |
