@extends('layouts.app')

@section('title', 'Kelola Rate Bagi Hasil')
@section('page-title', 'Rate & Bagi Hasil')
@section('breadcrumb', 'Kelola rate simpanan sukarela')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/simpanan.css') }}">
@endpush

@section('content')
<div class="dashboard-page">

    <div style="margin-bottom:16px;">
        <a href="{{ route('admin.simpanan.index') }}" class="btn btn-outline btn-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
            Kembali ke Daftar Simpanan
        </a>
    </div>

    {{-- Rate aktif --}}
    <div class="rate-active-card animate-fadeinup">
        <div class="rate-active-label">Rate Bagi Hasil Sukarela Aktif</div>
        @if($currentRate)
            <div class="rate-active-value">{{ $currentRate->rate_percent }}% / tahun</div>
            <div class="rate-active-since">Berlaku sejak {{ $currentRate->period_start->format('d M Y') }}</div>
        @else
            <div class="rate-active-value">Belum ada rate</div>
            <div class="rate-active-since">Set rate baru di bawah</div>
        @endif
    </div>

    <div style="display:grid;grid-template-columns:1fr 1.4fr;gap:16px;margin-bottom:20px;" class="animate-fadeinup delay-1">

        {{-- Form set rate --}}
        <div class="card">
            <div class="card-header">
                <span class="card-title">Set Rate Baru</span>
            </div>
            <div class="modal-body" style="padding:16px;">
                <div class="form-group">
                    <label class="form-label">Rate Tahunan (%) <span>*</span></label>
                    <input type="number" class="form-control" id="newRatePercent" step="0.25" min="0" max="100"
                           placeholder="Contoh: 6.00"
                           value="{{ $currentRate?->rate_percent ?? '' }}">
                    <div class="form-hint">Akan otomatis menutup rate aktif sebelumnya.</div>
                    <div class="form-error" id="err-rate"></div>
                </div>
                <div class="form-group">
                    <label class="form-label">Berlaku Mulai Tanggal <span>*</span></label>
                    <input type="date" class="form-control" id="newRateStart"
                           value="{{ now()->addMonth()->startOfMonth()->format('Y-m-d') }}">
                    <div class="form-error" id="err-start"></div>
                </div>
                <div class="form-group">
                    <label class="form-label">Catatan (opsional)</label>
                    <input type="text" class="form-control" id="newRateNotes" placeholder="misal: kenaikan rate Q2 2026">
                </div>
                <button class="btn btn-primary" style="width:100%;" onclick="ratePage.saveRate()">
                    <span id="btnSaveRateText">Simpan Rate Baru</span>
                </button>
            </div>
        </div>

        {{-- Distribusi bagi hasil --}}
        <div class="card">
            <div class="card-header">
                <span class="card-title">Distribusi Bagi Hasil Bulanan</span>
                <span class="badge badge-warning" style="font-size:.7rem;">Preview sebelum distribute</span>
            </div>
            <div style="padding:16px;">
                <div style="display:flex;gap:8px;margin-bottom:12px;align-items:flex-end;">
                    <div class="form-group" style="flex:1;margin:0;">
                        <label class="form-label">Periode</label>
                        <input type="month" class="form-control" id="distributePeriod"
                               value="{{ now()->format('Y-m') }}">
                    </div>
                    <button class="btn btn-outline" onclick="ratePage.preview()">
                        <span id="btnPreviewText">Preview</span>
                    </button>
                </div>

                {{-- Preview result --}}
                <div class="distribute-preview" id="previewBox" style="display:none;">
                    <div class="distribute-preview-row">
                        <span>Periode</span>
                        <span id="previewPeriod">-</span>
                    </div>
                    <div class="distribute-preview-row">
                        <span>Rate digunakan</span>
                        <span id="previewRate">-</span>
                    </div>
                    <div class="distribute-preview-row">
                        <span>Jumlah akun</span>
                        <span id="previewAccounts">-</span>
                    </div>
                    <div class="distribute-preview-row">
                        <span>Total saldo awal</span>
                        <span id="previewPrincipal">-</span>
                    </div>
                    <div class="distribute-preview-row">
                        <span>Estimasi total bagi hasil</span>
                        <span class="profit-amount" id="previewProfit">-</span>
                    </div>
                </div>

                <div id="previewItems" style="display:none;max-height:180px;overflow-y:auto;margin-bottom:12px;">
                    <table class="data-table" style="font-size:.75rem;">
                        <thead>
                            <tr><th>Anggota</th><th>Saldo Awal</th><th>Bagi Hasil</th><th>Status</th></tr>
                        </thead>
                        <tbody id="previewItemsBody"></tbody>
                    </table>
                </div>

                <button class="btn btn-primary" style="width:100%;display:none;" id="btnDistribute"
                        onclick="ratePage.distribute()">
                    <span id="btnDistributeText">Distribute Bagi Hasil</span>
                </button>
            </div>
        </div>
    </div>

    {{-- History Rate --}}
    <div class="card animate-fadeinup delay-2">
        <div class="card-header">
            <span class="card-title">History Rate</span>
        </div>
        <div class="card-body">
            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Rate (%/thn)</th>
                            <th>Berlaku Mulai</th>
                            <th>Berlaku Sampai</th>
                            <th>Catatan</th>
                            <th>Dibuat Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rateHistory as $rate)
                        <tr>
                            <td class="rp-value" style="font-weight:700;">{{ $rate->rate_percent }}%</td>
                            <td>{{ $rate->period_start->format('d M Y') }}</td>
                            <td>
                                @if($rate->period_end)
                                    {{ $rate->period_end->format('d M Y') }}
                                @else
                                    <span class="badge badge-success">Aktif</span>
                                @endif
                            </td>
                            <td style="color:var(--text-muted);">{{ $rate->notes ?? '-' }}</td>
                            <td>{{ $rate->creator?->name ?? 'System' }}</td>
                        </tr>
                        @empty
                        <tr class="empty-row"><td colspan="5">Belum ada history rate.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
const RATE_ROUTES = {
    store:      '{{ route("admin.simpanan.rate.store") }}',
    preview:    '{{ route("admin.simpanan.rate.preview") }}',
    distribute: '{{ route("admin.simpanan.rate.distribute") }}',
};
</script>
<script src="{{ asset('js/pages/simpanan.js') }}"></script>
@endpush