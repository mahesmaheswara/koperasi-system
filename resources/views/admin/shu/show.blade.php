@extends('layouts.app')
@section('title', 'SHU ' . $period->year)
@section('page-title', 'SHU ' . $period->year)
@section('breadcrumb', 'Detail Sisa Hasil Usaha tahun ' . $period->year)

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/shu.css') }}">
@endpush

@section('content')
<div class="dashboard-page">

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px;">
        <a href="{{ route('admin.shu.index') }}" class="btn btn-outline btn-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
            Kembali
        </a>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            @if($period->isCalculated() || $period->isDistributed())
            <a href="{{ route('admin.shu.export', $period) }}" class="btn btn-outline btn-sm">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Export CSV
            </a>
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
            @elseif($period->isCalculated())
                🔢 SHU {{ $period->year }} sudah dikalkulasi — siap untuk didistribusikan
            @else
                📝 Draft — lengkapi data lalu kalkulasi SHU
            @endif
        </div>
    </div>

    {{-- 4 stat cards --}}
    <div class="simpanan-stat-grid animate-fadeinup delay-1" style="grid-template-columns:repeat(4,1fr);margin-bottom:16px;">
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
            <div class="stat-card-label">Total SHU Bersih</div>
            <div class="stat-card-value rp-value" style="color:var(--success)">Rp {{ number_format($period->total_shu, 0, ',', '.') }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Dana Cadangan</div>
            <div class="stat-card-value rp-value">Rp {{ number_format($period->dana_cadangan, 0, ',', '.') }}</div>
            <div class="stat-card-sub">{{ $period->pct_cadangan }}% dari total SHU</div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">

        {{-- Rincian Pendapatan --}}
        <div class="card animate-fadeinup delay-2">
            <div class="card-header">
                <span class="card-title">Rincian Pendapatan</span>
                @if(!$period->isDistributed())
                <button class="btn btn-outline btn-sm" onclick="shuShow.openAddIncome()">+ Pendapatan Lain</button>
                @endif
            </div>
            <div class="card-body">
                <div class="payment-summary">
                    <div class="payment-summary-row">
                        <span>Bunga Pinjaman (auto)</span>
                        <span class="rp-value">Rp {{ number_format($period->income_interest, 0, ',', '.') }}</span>
                    </div>
                    @foreach($period->otherIncomes as $inc)
                    <div class="payment-summary-row" id="inc-row-{{ $inc->id }}">
                        <span>{{ $inc->description }}</span>
                        <span style="display:flex;align-items:center;gap:8px;">
                            <span class="rp-value">Rp {{ number_format($inc->amount, 0, ',', '.') }}</span>
                            @if(!$period->isDistributed())
                            <button onclick="shuShow.deleteIncome({{ $inc->id }})" style="color:var(--danger);background:none;border:none;cursor:pointer;font-size:.8rem;">✕</button>
                            @endif
                        </span>
                    </div>
                    @endforeach
                    <div class="payment-summary-row total">
                        <span>Total Pendapatan</span>
                        <span class="rp-value" id="totalPendapatan">Rp {{ number_format($period->income_interest + $period->income_other, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Alokasi SHU --}}
        <div class="card animate-fadeinup delay-2">
            <div class="card-header"><span class="card-title">Alokasi SHU</span></div>
            <div class="card-body">
                <div class="payment-summary">
                    <div class="payment-summary-row"><span>Dana Jasa Modal ({{ $period->pct_modal }}%)</span><span class="rp-value" style="color:var(--color-pokok)">Rp {{ number_format($period->dana_modal, 0, ',', '.') }}</span></div>
                    <div class="payment-summary-row"><span>Dana Jasa Usaha ({{ $period->pct_usaha }}%)</span><span class="rp-value" style="color:var(--color-wajib)">Rp {{ number_format($period->dana_usaha, 0, ',', '.') }}</span></div>
                    <div class="payment-summary-row"><span>Dana Cadangan ({{ $period->pct_cadangan }}%)</span><span class="rp-value" style="color:#7c3aed">Rp {{ number_format($period->dana_cadangan, 0, ',', '.') }}</span></div>
                    <div class="payment-summary-row total"><span>Total SHU Dibagikan</span><span class="rp-value">Rp {{ number_format($period->dana_modal + $period->dana_usaha, 0, ',', '.') }}</span></div>
                </div>
                <div style="margin-top:10px;font-size:.78rem;color:var(--text-muted);">
                    Basis kalkulasi: {{ number_format($period->total_simpanan_anggota, 0, ',', '.') }} simpanan ·
                    {{ number_format($period->total_pinjaman_anggota, 0, ',', '.') }} pinjaman terbayar
                </div>
            </div>
        </div>

    </div>

    {{-- Tabel distribusi per anggota --}}
    <div class="card animate-fadeinup delay-3">
        <div class="card-header">
            <span class="card-title">Distribusi SHU per Anggota</span>
            <span class="badge badge-secondary" id="distTotal">{{ $period->distributions->count() }} anggota</span>
        </div>
        <div class="card-body">
            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Anggota</th>
                            <th>Simpanan</th>
                            <th>Pinjaman Terbayar</th>
                            <th>Bobot Modal</th>
                            <th>Bobot Usaha</th>
                            <th>Jasa Modal</th>
                            <th>Jasa Usaha</th>
                            <th>Total SHU</th>
                            <th>Status</th>
                            @if($period->isDistributed())
                            <th>Slip</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody id="distTableBody">
                        @forelse($period->distributions->sortByDesc('shu_total') as $dist)
                        <tr>
                            <td>
                                <a href="/admin/anggota/{{ $dist->user_id }}" style="font-weight:600;color:var(--primary)">{{ $dist->user?->name ?? '-' }}</a>
                                <div style="font-size:.72rem;color:var(--text-muted)">{{ $dist->user?->email ?? '' }}</div>
                            </td>
                            <td class="rp-value">Rp {{ number_format($dist->simpanan_total, 0, ',', '.') }}</td>
                            <td class="rp-value">Rp {{ number_format($dist->pinjaman_total, 0, ',', '.') }}</td>
                            <td>{{ round($dist->bobot_modal * 100, 4) }}%</td>
                            <td>{{ round($dist->bobot_usaha * 100, 4) }}%</td>
                            <td class="rp-value" style="color:var(--color-pokok)">Rp {{ number_format($dist->shu_modal, 0, ',', '.') }}</td>
                            <td class="rp-value" style="color:var(--color-wajib)">Rp {{ number_format($dist->shu_usaha, 0, ',', '.') }}</td>
                            <td class="rp-value" style="font-weight:700">Rp {{ number_format($dist->shu_total, 0, ',', '.') }}</td>
                            <td><span class="badge {{ $dist->status === 'paid' ? 'badge-success' : 'badge-secondary' }}">{{ $dist->status === 'paid' ? 'Dibayar' : 'Pending' }}</span></td>
                            @if($period->isDistributed())
                            <td>
                                <a href="{{ route('admin.shu.slip', [$period, $dist]) }}" target="_blank" class="btn btn-outline btn-sm">Print</a>
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr class="empty-row"><td colspan="10">Belum ada data distribusi. Kalkulasi terlebih dahulu.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

{{-- Modal Preview --}}
<div class="modal-backdrop" id="modalPreview">
    <div class="modal" style="max-width:700px;">
        <div class="modal-header">
            <span class="modal-title">Preview Kalkulasi SHU {{ $period->year }}</span>
            <button class="modal-close" onclick="document.getElementById('modalPreview').classList.remove('open')">✕</button>
        </div>
        <div class="modal-body" id="previewBody" style="max-height:500px;overflow-y:auto;">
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
                <div class="payment-summary-row"><span>Total SHU dibagikan</span><span class="rp-value">Rp {{ number_format($period->dana_modal + $period->dana_usaha, 0, ',', '.') }}</span></div>
                <div class="payment-summary-row"><span>Jumlah anggota</span><span>{{ $period->distributions->count() }} anggota</span></div>
            </div>
            <div class="form-group">
                <label class="form-label">Metode Pembayaran <span>*</span></label>
                <select class="form-control" id="distMethod">
                    <option value="simpanan">Masuk Simpanan Sukarela (otomatis)</option>
                    <option value="tunai">Tunai (catat saja)</option>
                    <option value="transfer">Transfer Bank (catat saja)</option>
                </select>
                <div class="form-hint">Metode "Masuk Simpanan" akan otomatis menambah saldo sukarela anggota.</div>
            </div>
            <div style="background:var(--warning-light);border:1px solid #fcd34d;border-radius:var(--radius-sm);padding:10px 14px;font-size:.8rem;">
                <strong style="color:#92400e;">Perhatian:</strong>
                <span style="color:#a16207;"> Distribusi tidak dapat dibatalkan. Pastikan kalkulasi sudah benar.</span>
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
<script src="{{ asset('js/pages/shu.js') }}"></script>
@endpush