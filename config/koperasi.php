<?php

return [

    'loan' => [

        /*
        |----------------------------------------------------------------------
        | Satuan pembulatan angsuran (Rupiah)
        |----------------------------------------------------------------------
        | 1000 = angsuran selalu kelipatan Rp 1.000.
        | Angsuran bulan ke-2 dst dibulatkan KE BAWAH dan sama rata; seluruh
        | sisa pembulatan (pokok + jasa) dibebankan ke angsuran pertama, lalu
        | angsuran pertama dibulatkan KE ATAS ke kelipatan yang sama.
        | Selisih pembulatan ke atas dicatat sebagai tambahan jasa.
        */
        'rounding_unit' => (int) env('KOPERASI_ROUNDING_UNIT', 1000),

        /*
        |----------------------------------------------------------------------
        | Diskon jasa untuk pelunasan dipercepat (%)
        |----------------------------------------------------------------------
        | Berlaku hanya untuk jasa pada angsuran yang BELUM jatuh tempo.
        | 0 = tanpa diskon. Nilai 50 mengikuti dugaan dari formula workbook
        | (sheet 3: jasa pelunasan = sisa angsuran / 2 x jasa per angsuran);
        | WAJIB dikonfirmasi ke pengurus sebelum dipakai produksi.
        */
        'early_settlement_jasa_discount' => (int) env('KOPERASI_EARLY_SETTLE_DISCOUNT', 50),
    ],

    'shu' => [

        /*
        |----------------------------------------------------------------------
        | Pembagian SHU unit simpan pinjam (%) - total harus 100
        |----------------------------------------------------------------------
        | Mengikuti workbook RAT (sheet PHU1): 40% anggota bertransaksi, 25% disetor
        | ke Induk, 25% cadangan modal, 10% dana pengurus & karyawan.
        | WAJIB dikonfirmasi pengurus / AD-ART.
        */
        'pools' => [
            'anggota'  => (int) env('KOPERASI_SHU_ANGGOTA', 40),
            'induk'    => (int) env('KOPERASI_SHU_INDUK', 25),
            'cadangan' => (int) env('KOPERASI_SHU_CADANGAN', 25),
            'pengurus' => (int) env('KOPERASI_SHU_PENGURUS', 10),
        ],

        // PPh atas SHU anggota (%), flat sesuai workbook (sheet SHU kolom L).
        'pph_rate' => (int) env('KOPERASI_SHU_PPH', 10),

        // Dasar pembagian ke anggota: 'interest' = jasa pinjaman yang dibayar (workbook),
        // 'principal' = pokok yang dibayar (perilaku lama sistem).
        'member_basis' => env('KOPERASI_SHU_BASIS', 'interest'),
    ],

];
