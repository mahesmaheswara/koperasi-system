@extends('layouts.app')
@section('title', 'SHU ' . $period->year)
@section('page-title', 'SHU ' . $period->year)
@section('breadcrumb', 'Detail Sisa Hasil Usaha tahun ' . $period->year)

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/shu.css') }}">
<link rel="stylesheet" href="{{ asset('css/pages/shu-insight.css') }}">
@endpush

@section('content')
<div class="dashboard-page">

    @if(session('success'))<div class="shu-status-banner calculated" style="margin-bottom:12px"><div style="font-weight:700;font-size:.85rem">{{ session('success') }}</div></div>@endif
    @if(session('error'))<div class="shu-status-banner draft" style="margin-bottom:12px"><div style="font-weight:700;font-size:.85rem;color:var(--danger)">{{ session('error') }}</div></div>@endif

    {{-- Toolbar --}}
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px;">
        <a href="{{ route('admin.shu.index') }}" class="btn btn-outline btn-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
            Kembali
        </a>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">

            {{-- PPh Rate input — hanya muncul kalau belum distributed --}}
            @if(!$period->isDistributed())
            <div style="display:flex;align-items:center;gap:6px;background:var(--surface-2);border:1px solid var(--border);border-radius:var(--radius-sm);padding:4px 10px;font-size:.8rem;">
                <label for="pphRateInput" style="color:var(--text-muted);white-space:nowrap">PPh SHU</label>
                <input type="number" id="pphRateInput" value="{{ $pphRate ?? 10 }}" min="0" max="30" step="0.5"
                    style="width:54px;border:none;background:transparent;font-weight:600;text-align:center;font-size:.8rem;outline:none">
                <span style="color:var(--text-muted)">%</span>
            </div>
            @endif

            @if($period->isCalculated() || $period->isDistributed())
            <a href="{{ route('admin.shu.laporan', $period) }}" target="_blank" class="btn btn-outline btn-sm">Laporan RAT</a>
            <a href="{{ route('admin.shu.export', $period) }}" class="btn btn-outline btn-sm">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Export CSV
            </a>
            @endif

            @if($period->isDraft())
            <form method="POST" action="{{ route('admin.shu.sync-ledger', $period) }}" style="display:inline">
                @csrf
                <button class="btn btn-outline btn-sm" title="Isi pendapatan, biaya, dan persentase dari buku besar (PHU tahun {{ $period->year }})">Ambil dari Pembukuan</button>
            </form>
            @endif

            @if(!$period->isDistributed())
            <button class="btn btn-outline btn-sm" onclick="shuShow.openPreview()">Preview Kalkulasi</button>
            <button class="btn btn-primary btn-sm" onclick="shuShow.calculate()">
                {{ $period->isCalculated() ? 'Hitung Ulang' : 'Kalkulasi SHU' }}
            </button>
            @endif

            @if($period->isCalculated())
            <button class="btn btn-primary btn-sm" style="background:var(--success)" onclick="shuShow.openDistribute()">
                Distribusikan SHU
            </button>
            @endif
        </div>
    </div>

    {{-- Status banner --}}
    <div class="shu-status-banner {{ $period->status }} animate-fadeinup">
        <div style="font-weight:700;font-size:.875rem;">
            @if($period->isDistributed())
                ✅ SHU {{ $period->year }} sudah didistribusikan pada {{ $period->distributed_at?->format('d M Y') }}
                @if($pphRate > 0)
                — PPh {{ $pphRate }}% (Rp {{ number_format($totalPph, 0, ',', '.') }}) sudah dipotong
                @endif
            @elseif($period->isCalculated())
                🔢 SHU {{ $period->year }} sudah dikalkulasi — siap untuk didistribusikan
            @else
                📝 Draft — lengkapi data lalu kalkulasi SHU
            @endif
        </div>
    </div>

    {{-- 5 stat cards (tambah PPh & SHU Bersih) --}}
    @php
        $cols = ($period->isCalculated() || $period->isDistributed()) ? 'repeat(5,1fr)' : 'repeat(4,1fr)';
    @endphp
    <div class="simpanan-stat-grid animate-fadeinup delay-1" style="grid-template-columns:{{ $cols }};margin-bottom:16px;">
        <div class="stat-card">
            <div class="stat-card-label">Total Pendapatan</div>
            <div class="stat-card-value rp-value">Rp {{ number_format($period->income_interest + $period->income_other, 0, ',', '.') }}</div>
            <div class="stat-card-sub">Bunga + pendapatan lain</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Biaya Operasional</div>
            <div class="stat-card-value rp-value" style="color:var(--danger)">Rp {{ number_format($period->operational_cost, 0, ',', '.') }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Total SHU Kotor</div>
            <div class="stat-card-value rp-value">Rp {{ number_format($period->total_shu, 0, ',', '.') }}</div>
        </div>
        @if($period->isCalculated() || $period->isDistributed())
        <div class="stat-card">
            <div class="stat-card-label">PPh SHU ({{ $pphRate }}%)</div>
            <div class="stat-card-value rp-value" style="color:var(--danger)">- Rp {{ number_format($totalPph, 0, ',', '.') }}</div>
            <div class="stat-card-sub">Dipotong sebelum dibagikan</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">SHU Bersih Dibagikan</div>
            <div class="stat-card-value rp-value" style="color:var(--success)">Rp {{ number_format($totalShuNet, 0, ',', '.') }}</div>
        </div>
        @else
        <div class="stat-card">
            <div class="stat-card-label">Dana Cadangan</div>
            <div class="stat-card-value rp-value">Rp {{ number_format($period->dana_cadangan, 0, ',', '.') }}</div>
            <div class="stat-card-sub">{{ $period->pct_cadangan }}% dari total SHU</div>
        </div>
        @endif
    </div>

    {{-- Tab --}}
    <div class="shu-tabs" role="tablist">
        <button class="stab active" data-tab="ringkasan">Ringkasan</button>
        <button class="stab" data-tab="anggota">Anggota <span class="stab-n">{{ $insight['stats']['members'] }}</span></button>
        <button class="stab" data-tab="simulator">Simulator</button>
        <button class="stab" data-tab="kontrol">Kontrol & Audit
            @if($insight['controls']['fail'] > 0)<span class="stab-n bad">{{ $insight['controls']['fail'] }}</span>
            @elseif($insight['controls']['warn'] > 0)<span class="stab-n warn">{{ $insight['controls']['warn'] }}</span>@endif
        </button>
    </div>

    <section class="stab-panel active" id="stab-ringkasan">@include('admin.shu.partials.tab-ringkasan')</section>
    <section class="stab-panel" id="stab-anggota">@include('admin.shu.partials.tab-anggota')</section>
    <section class="stab-panel" id="stab-simulator">@include('admin.shu.partials.tab-simulator')</section>
    <section class="stab-panel" id="stab-kontrol">@include('admin.shu.partials.tab-kontrol')</section>

</div>

{{-- Modal Preview --}}
<div class="modal-backdrop" id="modalPreview">
    <div class="modal" style="max-width:720px;">
        <div class="modal-header">
            <span class="modal-title">Preview Kalkulasi SHU {{ $period->year }}</span>
            <button class="modal-close" onclick="document.getElementById('modalPreview').classList.remove('open')">✕</button>
        </div>
        <div class="modal-body" id="previewBody" style="max-height:520px;overflow-y:auto;">
            <div style="text-align:center;padding:20px;color:var(--text-muted)">Menghitung...</div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="document.getElementById('modalPreview').classList.remove('open')">Tutup</button>
        </div>
    </div>
</div>

{{-- Modal Distribusi --}}
<div class="modal-backdrop" id="modalDistribute">
    <div class="modal" style="max-width:440px;">
        <div class="modal-header">
            <span class="modal-title">Distribusikan SHU {{ $period->year }}</span>
            <button class="modal-close" onclick="document.getElementById('modalDistribute').classList.remove('open')">✕</button>
        </div>
        <div class="modal-body">
            <div class="payment-summary" style="margin-bottom:14px;">
                <div class="payment-summary-row"><span>Total SHU Kotor</span><span class="rp-value">Rp {{ number_format($period->dana_modal + $period->dana_usaha, 0, ',', '.') }}</span></div>
                <div class="payment-summary-row" style="color:var(--danger)"><span>PPh SHU ({{ $pphRate }}%)</span><span class="rp-value">- Rp {{ number_format($totalPph, 0, ',', '.') }}</span></div>
                <div class="payment-summary-row total"><span>SHU Bersih yang Dibagikan</span><span class="rp-value" style="color:var(--success)">Rp {{ number_format($totalShuNet, 0, ',', '.') }}</span></div>
                <div class="payment-summary-row"><span>Jumlah anggota</span><span>{{ $period->distributions->count() }} anggota</span></div>
            </div>
            <div id="distPphInfo" style="font-size:.78rem;color:var(--text-muted);margin-bottom:12px;"></div>
            <div class="form-group">
                <label class="form-label">Metode Pembayaran <span>*</span></label>
                <select class="form-control" id="distMethod">
                    <option value="simpanan">Masuk Simpanan Sukarela (otomatis)</option>
                    <option value="tunai">Tunai (catat saja)</option>
                    <option value="transfer">Transfer Bank (catat saja)</option>
                </select>
                <div class="form-hint">Nominal yang masuk ke simpanan adalah SHU bersih (sudah dipotong PPh).</div>
            </div>
            <div style="background:var(--warning-light);border:1px solid #fcd34d;border-radius:var(--radius-sm);padding:10px 14px;font-size:.8rem;">
                <strong style="color:#92400e;">Perhatian:</strong>
                <span style="color:#a16207;"> Distribusi tidak dapat dibatalkan. Pastikan kalkulasi dan PPh sudah benar.</span>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="document.getElementById('modalDistribute').classList.remove('open')">Batal</button>
            <button class="btn btn-primary" id="btnDistribute" onclick="shuShow.distribute()">
                <span id="btnDistributeText">Distribusikan Sekarang</span>
            </button>
        </div>
    </div>
</div>

{{-- Modal Tambah Pendapatan --}}
<div class="modal-backdrop" id="modalAddIncome">
    <div class="modal" style="max-width:400px;">
        <div class="modal-header">
            <span class="modal-title">Tambah Pendapatan Lain</span>
            <button class="modal-close" onclick="document.getElementById('modalAddIncome').classList.remove('open')">✕</button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label class="form-label">Nama Pendapatan <span>*</span></label>
                <input type="text" class="form-control" id="incomeDesc" placeholder="misal: Denda administrasi, Pendapatan jasa">
            </div>
            <div class="form-group">
                <label class="form-label">Nominal <span>*</span></label>
                <input type="number" class="form-control" id="incomeAmount" placeholder="Masukkan nominal..." min="1">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="document.getElementById('modalAddIncome').classList.remove('open')">Batal</button>
            <button class="btn btn-primary" onclick="shuShow.addIncome()">
                <span id="btnAddIncomeText">Tambah</span>
            </button>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
const SHU_ROUTES = {
    preview:    '{{ route("admin.shu.preview", $period) }}',
    calculate:  '{{ route("admin.shu.calculate", $period) }}',
    distribute: '{{ route("admin.shu.distribute", $period) }}',
    addIncome:  '{{ route("admin.shu.income.add", $period) }}',
    deleteIncome: (id) => `/admin/shu/{{ $period->id }}/income/${id}`,
    index:      '{{ route("admin.shu.index") }}',
};
</script>
<script>
const SHU_INSIGHT = { simulate: '{{ route("admin.shu.simulate", $period) }}', annotate: false };
</script>
<script src="{{ asset('js/pages/shu.js') }}"></script>
<script src="{{ asset('js/pages/shu-insight.js') }}"></script>
@endpush