# Alur Sistem

## 1. Siklus koperasi dalam setahun

```mermaid
flowchart LR
    A[Anggota disetujui] --> B[Setor simpanan]
    B --> C[Pinjaman disetujui]
    C --> D[Angsuran masuk]
    D --> E[Jasa menjadi pendapatan]
    B --> F[Bagi hasil bulanan]
    E --> G[Laba tahun berjalan]
    F --> G
    G --> H[Tutup buku]
    H --> I[SHU dibagikan]
    I --> J[Laporan RAT]
```

## 2. Pendaftaran anggota

```mermaid
sequenceDiagram
    actor C as Calon anggota
    participant S as Sistem
    actor A as Admin
    C->>S: Isi formulir pendaftaran
    S->>S: Buat akun (status pending, belum aktif)
    S-->>C: Email tautan verifikasi
    S-->>A: Email pemberitahuan
    C->>S: Klik tautan verifikasi
    A->>S: Setujui atau tolak
    alt Disetujui
        S-->>C: Email persetujuan
        C->>S: Masuk ke portal anggota
    else Ditolak
        S-->>C: Email berisi alasan
    end
```

Portal anggota hanya terbuka bila email terverifikasi, status `active`, dan akun tidak disuspend. Saat akun anggota dibuat, tiga rekening simpanan dan satu skor kredit dibuat otomatis.

## 3. Siklus status pinjaman

```mermaid
stateDiagram-v2
    [*] --> pending: diajukan
    pending --> active: disetujui, jadwal dikunci
    pending --> rejected: ditolak
    active --> overdue: ada angsuran lewat jatuh tempo
    overdue --> active: tunggakan dibayar
    active --> completed: lunas
    overdue --> completed: lunas
    rejected --> [*]
    completed --> [*]
```

Status `defaulted` (macet) tidak pernah ditetapkan otomatis dan tidak diubah oleh sinkronisasi. Saat ini belum ada tombol untuk menetapkannya.

## 4. Persetujuan pinjaman

```mermaid
flowchart TB
    A[Admin menyetujui] --> B[Kunci baris pinjaman]
    B --> C[Status menjadi active]
    C --> D[Jurnal pencairan: piutang bertambah, kas berkurang]
    D --> E[Hitung jadwal dengan aturan saat ini]
    E --> F[Simpan seluruh angsuran]
```

Jadwal dibuat sekali. Mengubah satuan pembulatan setelahnya tidak memengaruhi pinjaman yang sudah berjalan.

## 5. Pembayaran angsuran

```mermaid
sequenceDiagram
    actor A as Admin
    participant R as RepaymentService
    participant L as RepaymentAllocator
    participant J as LedgerPosting
    A->>R: Nominal dan metode
    R->>R: Kunci pinjaman dan angsuran
    alt Nominal melebihi sisa tagihan
        R-->>A: Ditolak
    else Valid
        R->>L: Angsuran urut dari yang tertua
        L-->>R: Alokasi: jasa dulu, lalu pokok
        R->>R: Simpan pembayaran, alokasi, status
        R->>J: Buat jurnal
        R-->>A: Sisa tagihan terbaru
    end
```

## 6. Pelunasan dipercepat

```mermaid
flowchart TB
    A[Buka pratinjau] --> B[Jumlahkan sisa pokok, jasa, dan denda]
    B --> C[Potong diskon jasa untuk angsuran yang belum jatuh tempo]
    C --> D[Bulatkan total ke atas]
    D --> E[Admin mengonfirmasi]
    E --> F{Total masih sama?}
    F -- Tidak --> G[Ditolak, muat ulang pratinjau]
    F -- Ya --> H[Semua angsuran lunas, pinjaman selesai, jurnal dibuat]
```

## 7. Simpanan dan bagi hasil

```mermaid
flowchart LR
    S[Setor] --> J1[Kas bertambah, simpanan bertambah]
    T[Tarik] --> V{Saldo cukup?}
    V -- Ya --> J2[Simpanan berkurang, kas berkurang]
    V -- Tidak --> X[Ditolak]
    B[Bagi hasil bulanan] --> P[Pratinjau per anggota]
    P --> D[Distribusi]
    D --> J3[Beban jasa sukarela, simpanan sukarela bertambah]
```

Rekening yang sudah menerima bagi hasil untuk bulan yang sama dilewati, sehingga distribusi ulang tidak menggandakan saldo.

## 8. Tutup buku dan SHU

```mermaid
flowchart TB
    A[Periksa rekonsiliasi] --> B[Buat periode SHU]
    B --> C[Ambil angka dari pembukuan]
    C --> D[Kalkulasi per anggota]
    D --> E[Tutup buku tahun itu]
    E --> F[Laba dipindah ke empat pos SHU]
    F --> G[Bagikan ke simpanan, tunai, atau transfer]
    G --> H[Jurnal pembayaran dan PPh]
    H --> I[Cetak laporan RAT]
```

- Tutup buku baru bisa dilakukan setelah tahunnya berakhir.
- SHU tidak bisa dibagikan sebelum tahun buku ditutup.
- Tahun buku tidak bisa dibuka lagi setelah SHU-nya dibagikan.
