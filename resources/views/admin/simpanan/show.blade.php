@extends('layouts.app')

@section('title', 'Simpanan — ' . $anggota->name)
@section('page-title', 'Detail Simpanan')
@section('breadcrumb', 'Rincian simpanan anggota')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/simpanan.css') }}">
@endpush

@section('content')
<div class="dashboard-page">

    {{-- Back --}}
    <div style="margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <a href="{{ route('admin.simpanan.index') }}" class="btn btn-outline btn-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
            Kembali
        </a>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button class="btn btn-primary btn-sm" onclick="showSimpanan.openDeposit()">Setor</button>
            <button class="btn btn-outline btn-sm" onclick="showSimpanan.openTarik()">Tarik</button>
            <button class="btn btn-outline btn-sm" onclick="showSimpanan.openAdjust()">Adjust</button>
            <a href="{{ route('admin.simpanan.export-transactions', $anggota) }}" class="btn btn-outline btn-sm">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Export Transaksi
            </a>
        </div>
    </div>

    {{-- Profile --}}
    <div class="profile-card animate-fadeinup" style="margin-bottom:16px;">
        <div class="profile-avatar-lg">{{ strtoupper(substr($anggota->name, 0, 2)) }}</div>
        <div style="flex:1;">
            <div class="profile-name">{{ $anggota->name }}</div>
            <div class="profile-email">{{ $anggota->email }}</div>
            <div style="margin-top:6px;">
                <span class="badge {{ $anggota->is_active ? 'badge-success' : 'badge-danger' }}">
                    {{ $anggota->is_active ? 'Aktif' : 'Non-aktif' }}
                </span>
            </div>
        </div>
        <a href="{{ route('admin.anggota.show', $anggota) }}" class="btn btn-outline btn-sm">Lihat Profil</a>
    </div>

    {{-- 3 Type Cards --}}
    <div class="savings-type-grid animate-fadeinup delay-1">

        {{-- Pokok --}}
        <div class="savings-type-card pokok">
            <div class="savings-type-label">Simpanan Pokok</div>
            <div class="savings-type-value rp-value">
                Rp {{ number_format($balances['pokok'], 0, ',', '.') }}
            </div>
            <div class="savings-type-sub">Dibayar sekali saat jadi anggota</div>
            <div class="savings-type-sub" style="margin-top:4px;color:var(--danger);font-size:.7rem;">
                ⚠ Tidak dapat ditarik
            </div>
        </div>

        {{-- Wajib --}}
        <div class="savings-type-card wajib">
            <div class="savings-type-label">Simpanan Wajib</div>
            <div class="savings-type-value rp-value">
                Rp {{ number_format($balances['wajib'], 0, ',', '.') }}
            </div>
            <div class="savings-type-sub">Setor rutin setiap bulan</div>
        </div>

        {{-- Sukarela --}}
        <div class="savings-type-card sukarela">
            <div class="savings-type-label">Simpanan Sukarela</div>
            <div class="savings-type-value rp-value">
                Rp {{ number_format($balances['sukarela'], 0, ',', '.') }}
            </div>
            <div class="savings-type-sub">Bebas setor & tarik</div>
            @php
                $rate = \App\Services\SavingRateService::getCurrentRate();
                $monthlyProfit = $rate ? round($balances['sukarela'] * ($rate->rate_percent / 12 / 100), 0) : 0;
            @endphp
            @if($rate && $balances['sukarela'] > 0)
            <div class="profit-estimate">
                ≈ Rp {{ number_format($monthlyProfit, 0, ',', '.') }}/bln ({{ $rate->rate_percent }}%/thn)
            </div>
            @endif
        </div>

    </div>

    {{-- Total Gabungan --}}
    <div class="stat-card animate-fadeinup delay-2" style="margin-bottom:20px;">
        <div class="stat-card-label">Total Saldo Gabungan</div>
        <div class="stat-card-value rp-value">Rp {{ number_format($balances['total'], 0, ',', '.') }}</div>
        <div class="stat-card-sub">Pokok + Wajib + Sukarela</div>
    </div>

    {{-- Riwayat Transaksi --}}
    <div class="card animate-fadeinup delay-3" style="margin-bottom:20px;">
        <div class="card-header">
            <span class="card-title">Riwayat Transaksi</span>
        </div>
        <div style="padding:10px 16px 0;">
            <div class="tx-filter-tabs">
                <button class="filter-tab active" onclick="showSimpanan.filterTx(this,'','')">Semua</button>
                <button class="filter-tab" onclick="showSimpanan.filterTx(this,'pokok','')">Pokok</button>
                <button class="filter-tab" onclick="showSimpanan.filterTx(this,'wajib','')">Wajib</button>
                <button class="filter-tab" onclick="showSimpanan.filterTx(this,'sukarela','')">Sukarela</button>
                <select class="filter-select" style="font-size:.75rem;padding:4px 8px;" onchange="showSimpanan.filterTxType(this.value)">
                    <option value="">Semua Jenis</option>
                    <option value="deposit">Deposit</option>
                    <option value="withdrawal">Penarikan</option>
                    <option value="adjustment">Adjustment</option>
                </select>
            </div>
        </div>
        <div class="card-body">
            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jenis Simpanan</th>
                            <th>Transaksi</th>
                            <th>Nominal</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody id="txTableBody">
                        <tr class="empty-row"><td colspan="5">Memuat...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer">
            <span id="txInfo" style="font-size:.75rem;color:var(--text-muted);">-</span>
            <div style="display:flex;gap:6px;">
                <button class="pagination-btn" id="txPrevBtn" onclick="showSimpanan.txPrev()" disabled>
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                </button>
                <button class="pagination-btn" id="txNextBtn" onclick="showSimpanan.txNext()" disabled>
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
            </div>
        </div>
    </div>

    {{-- Riwayat Bagi Hasil --}}
    <div class="card animate-fadeinup delay-4">
        <div class="card-header">
            <span class="card-title">Riwayat Bagi Hasil Sukarela</span>
        </div>
        <div class="card-body">
            <div class="data-table-wrapper">
                <table class="data-table profit-table">
                    <thead>
                        <tr>
                            <th>Periode</th>
                            <th>Saldo Awal</th>
                            <th>Rate</th>
                            <th>Bagi Hasil</th>
                            <th>Tanggal Distribusi</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="profitTableBody">
                        <tr class="empty-row"><td colspan="6">Memuat...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

@include('admin.simpanan.partials.modal-deposit')
@include('admin.simpanan.partials.modal-tarik')
@include('admin.simpanan.partials.modal-adjust')

@endsection

@push('scripts')
<script>
const SHOW_SIMPANAN_ROUTES = {
    transactions:  '{{ route("admin.simpanan.api.transactions", $anggota) }}',
    profitHistory: '{{ route("admin.simpanan.api.profit-history", $anggota) }}',
    deposit:       '{{ route("admin.simpanan.deposit", $anggota) }}',
    withdraw:      '{{ route("admin.simpanan.withdraw", $anggota) }}',
    adjust:        '{{ route("admin.simpanan.adjust", $anggota) }}',
};
const ANGGOTA_BALANCES = @json($balances);

// SIMPANAN_ROUTES alias untuk simpanan.js (doDeposit/doTarik/doAdjust)
const SIMPANAN_ROUTES = SHOW_SIMPANAN_ROUTES;
</script>
<script src="{{ asset('js/pages/simpanan.js') }}"></script>
<script src="{{ asset('js/pages/simpanan-show.js') }}"></script>
@endpush