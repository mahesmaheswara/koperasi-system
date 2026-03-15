<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Angsuran #{{ $pinjaman->id }} — {{ $pinjaman->user->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/pages/pinjaman.css') }}">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f0f4f8; color: #0f172a; }
        .rp-value { font-family: 'DM Mono', monospace; font-size: 0.825rem; }
    </style>
</head>
<body>

<div class="print-page">

    {{-- Kop surat --}}
    <div class="print-header">
        <div class="print-kop">KOPERASI TIRTA LANGGENG</div>
        <div class="print-kop-sub">Jl. Sunan Kalijaga No.16, Stinggil, Bintoro, Kec. Demak, Kabupaten Demak, Jawa Tengah 59517 &mdash; Telp. (0291) 685525</div>
        <hr class="print-divider">
        <hr class="print-divider2">
        <div style="font-size:1rem;font-weight:700;margin-bottom:4px;">JADWAL ANGSURAN PINJAMAN</div>
        <div style="font-size:0.8rem;color:#64748b;">Dokumen ini dicetak pada {{ now()->format('d F Y H:i') }}</div>
    </div>

    {{-- Info pinjaman --}}
    <div class="print-info-grid">
        <div class="print-info-row">
            <span class="print-info-label">No Pinjaman</span>
            <span class="print-info-val">#{{ $pinjaman->id }}</span>
        </div>
        <div class="print-info-row">
            <span class="print-info-label">Status</span>
            <span class="print-info-val">{{ ucfirst($pinjaman->status) }}</span>
        </div>
        <div class="print-info-row">
            <span class="print-info-label">Nama Anggota</span>
            <span class="print-info-val">{{ $pinjaman->user->name }}</span>
        </div>
        <div class="print-info-row">
            <span class="print-info-label">Tgl Disetujui</span>
            <span class="print-info-val">{{ $pinjaman->approved_at?->format('d M Y') ?? '-' }}</span>
        </div>
        <div class="print-info-row">
            <span class="print-info-label">Pokok Pinjaman</span>
            <span class="print-info-val rp-value">Rp {{ number_format($pinjaman->principal, 0, ',', '.') }}</span>
        </div>
        <div class="print-info-row">
            <span class="print-info-label">Total Bayar</span>
            <span class="print-info-val rp-value">Rp {{ number_format($pinjaman->total_payable ?? 0, 0, ',', '.') }}</span>
        </div>
        <div class="print-info-row">
            <span class="print-info-label">Bunga / Bulan</span>
            <span class="print-info-val">{{ $pinjaman->interest_rate }}%</span>
        </div>
        <div class="print-info-row">
            <span class="print-info-label">Tenor</span>
            <span class="print-info-val">{{ $pinjaman->tenor_months }} bulan</span>
        </div>
    </div>

    {{-- Jadwal --}}
    <table class="print-table">
        <thead>
            <tr>
                <th style="width:40px">No</th>
                <th>Jatuh Tempo</th>
                <th>Pokok</th>
                <th>Bunga</th>
                <th>Total Angsuran</th>
                <th>Denda</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pinjaman->installments as $inst)
            <tr>
                <td style="text-align:center">{{ $inst->installment_number }}</td>
                <td>{{ $inst->due_date?->format('d M Y') }}</td>
                <td class="rp-value">Rp {{ number_format($inst->principal_amount, 0, ',', '.') }}</td>
                <td class="rp-value">Rp {{ number_format($inst->interest_amount, 0, ',', '.') }}</td>
                <td class="rp-value">Rp {{ number_format($inst->total_amount, 0, ',', '.') }}</td>
                <td class="rp-value">{{ $inst->penalty_amount > 0 ? 'Rp '.number_format($inst->penalty_amount, 0, ',', '.') : '—' }}</td>
                <td>{{ ucfirst($inst->status) }}</td>
            </tr>
            @empty
            <tr><td colspan="7" style="text-align:center;padding:20px;">Jadwal belum tersedia.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background:#f5f5f5;font-weight:700;">
                <td colspan="2" style="text-align:right;padding:8px 10px;">Total</td>
                <td class="rp-value">Rp {{ number_format($pinjaman->principal, 0, ',', '.') }}</td>
                <td class="rp-value">Rp {{ number_format($pinjaman->total_interest ?? 0, 0, ',', '.') }}</td>
                <td class="rp-value">Rp {{ number_format($pinjaman->total_payable ?? 0, 0, ',', '.') }}</td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
    </table>

    {{-- Tanda tangan --}}
    <div class="print-footer" style="margin-top:48px;">
        <div style="text-align:center;width:180px;">
            <div style="font-size:.8rem;margin-bottom:60px;">Anggota,</div>
            <div style="border-top:1px solid #333;padding-top:6px;font-size:.8rem;">{{ $pinjaman->user->name }}</div>
        </div>
        <div style="text-align:center;width:180px;">
            <div style="font-size:.8rem;margin-bottom:60px;">Admin Koperasi,</div>
            <div style="border-top:1px solid #333;padding-top:6px;font-size:.8rem;">Om Anang</div>
        </div>
    </div>

    {{-- Print button (tidak ikut tercetak) --}}
    <div class="no-print" style="margin-top:32px;text-align:center;">
        <button onclick="window.print()" style="padding:10px 28px;background:#1a56db;color:#fff;border:none;border-radius:8px;font-family:inherit;font-size:.875rem;font-weight:600;cursor:pointer;">
            Cetak Dokumen
        </button>
        <button onclick="window.close()" style="margin-left:10px;padding:10px 20px;background:#f1f5f9;border:1px solid #e2e8f0;border-radius:8px;font-family:inherit;font-size:.875rem;cursor:pointer;">
            Tutup
        </button>
    </div>

</div>

</body>
</html>