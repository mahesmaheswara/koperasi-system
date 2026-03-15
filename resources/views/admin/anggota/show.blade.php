@extends('layouts.app')

@section('title', 'Detail Anggota — ' . $anggota->name)
@section('page-title', 'Detail Anggota')
@section('breadcrumb', 'Informasi lengkap anggota')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/anggota.css') }}">
@endpush

@section('content')
<div class="dashboard-page anggota-show-page">

    {{-- Back button --}}
    <div style="margin-bottom:16px;">
        <a href="{{ route('admin.anggota.index') }}" class="btn btn-outline btn-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
            Kembali ke Daftar
        </a>
    </div>

    {{-- Profile Card --}}
    <div class="profile-card animate-fadeinup">
        <div class="profile-avatar-lg">
            {{ strtoupper(substr($anggota->name, 0, 2)) }}
        </div>
        <div style="flex:1;">
            <div class="profile-name">{{ $anggota->name }}</div>
            <div class="profile-email">{{ $anggota->email }}</div>
            <div style="margin-top:6px;display:flex;gap:8px;flex-wrap:wrap;">
                <span class="badge {{ $anggota->is_active ? 'badge-success' : 'badge-danger' }}">
                    {{ $anggota->is_active ? 'Aktif' : 'Non-aktif' }}
                </span>
                <span class="badge badge-secondary">Bergabung {{ $anggota->created_at?->format('d M Y') }}</span>
            </div>
        </div>
        <div style="display:flex;gap:8px;">
            <button class="btn btn-outline btn-sm" onclick="showEditFromDetail({{ $anggota->id }}, '{{ $anggota->name }}', '{{ $anggota->email }}', {{ $anggota->is_active ? 'true' : 'false' }})">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                Edit
            </button>
        </div>
    </div>

    {{-- Stat Cards --}}
    <div class="show-stat-grid animate-fadeinup delay-1">

        {{-- Saldo Simpanan --}}
        <div class="stat-card">
            <div class="stat-card-label">Saldo Simpanan</div>
            <div class="stat-card-value rp-value">
                Rp {{ number_format($anggota->savings->sum('balance'), 0, ',', '.') }}
            </div>
            <div class="stat-card-sub">
                Status: {{ $anggota->savings->where('status', 'active')->count() > 0 ? 'Aktif' : 'Non-aktif' }}
            </div>
        </div>

        {{-- Total Pinjaman --}}
        <div class="stat-card">
            <div class="stat-card-label">Total Pinjaman</div>
            <div class="stat-card-value">{{ $loanSummary['total'] }} pinjaman</div>
            <div class="stat-card-sub">
                {{ $loanSummary['active'] }} aktif
                @if($loanSummary['overdue'] > 0)
                    · <span style="color:var(--danger)">{{ $loanSummary['overdue'] }} overdue</span>
                @endif
                · {{ $loanSummary['completed'] }} selesai
            </div>
        </div>

        {{-- Outstanding --}}
        <div class="stat-card">
            <div class="stat-card-label">Total Outstanding</div>
            <div class="stat-card-value rp-value">
                Rp {{ number_format($anggota->loans->whereIn('status',['active','overdue'])->sum(fn($l) => $l->remaining_principal + $l->remaining_interest), 0, ',', '.') }}
            </div>
            <div class="stat-card-sub">Sisa pokok + bunga berjalan</div>
        </div>

        {{-- Credit Score --}}
        <div class="stat-card">
            <div class="stat-card-label">Credit Score</div>
            <div class="stat-card-value">{{ $anggota->creditScore?->score ?? 100 }} / 100</div>
            <div class="stat-card-sub">
                <span class="credit-badge credit-{{ $anggota->creditScore?->status ?? 'good' }}">
                    {{ ucfirst($anggota->creditScore?->status ?? 'good') }}
                </span>
            </div>
        </div>

    </div>

    {{-- ── RIWAYAT PINJAMAN ──────────────────────────────────── --}}
    <div class="card animate-fadeinup delay-2" style="margin-bottom:20px;">
        <div class="card-header">
            <span class="card-title">Riwayat Pinjaman</span>
            <span class="badge badge-secondary">{{ $loanSummary['total'] }} total</span>
        </div>
        <div style="padding:12px 16px 0;">
            <div class="filter-tabs" id="loanFilterTabs">
                <button class="filter-tab active" data-status="" onclick="showLoans.filterTab(this, '')">Semua</button>
                <button class="filter-tab" data-status="active" onclick="showLoans.filterTab(this, 'active')">Aktif</button>
                <button class="filter-tab" data-status="overdue" onclick="showLoans.filterTab(this, 'overdue')">Overdue</button>
                <button class="filter-tab" data-status="completed" onclick="showLoans.filterTab(this, 'completed')">Selesai</button>
                <button class="filter-tab" data-status="pending" onclick="showLoans.filterTab(this, 'pending')">Pending</button>
            </div>
        </div>
        <div class="card-body">
            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Tgl Pengajuan</th>
                            <th>Pokok</th>
                            <th>Bunga</th>
                            <th>Tenor</th>
                            <th>Sisa Tagihan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="loanTableBody">
                        <tr class="empty-row">
                            <td colspan="7">Memuat data...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer">
            <span id="loanTableInfo" style="font-size:.75rem;color:var(--text-muted);">-</span>
            <div style="display:flex;gap:6px;">
                <button class="pagination-btn" id="loanPrevBtn" onclick="showLoans.prevPage()" disabled>
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                </button>
                <button class="pagination-btn" id="loanNextBtn" onclick="showLoans.nextPage()" disabled>
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
            </div>
        </div>
    </div>

    {{-- ── RIWAYAT SIMPANAN ──────────────────────────────────── --}}
    <div class="card animate-fadeinup delay-3">
        <div class="card-header">
            <span class="card-title">Riwayat Transaksi Simpanan</span>
        </div>
        <div class="card-body">
            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jenis</th>
                            <th>Nominal</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody id="savingTableBody">
                        <tr class="empty-row">
                            <td colspan="4">Memuat data...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer">
            <span id="savingTableInfo" style="font-size:.75rem;color:var(--text-muted);">-</span>
            <div style="display:flex;gap:6px;">
                <button class="pagination-btn" id="savingPrevBtn" onclick="showSavings.prevPage()" disabled>
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                </button>
                <button class="pagination-btn" id="savingNextBtn" onclick="showSavings.nextPage()" disabled>
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
            </div>
        </div>
    </div>

</div>

{{-- Modal Edit (reuse dari index) --}}
@include('admin.anggota.partials.modal-edit')

@endsection

@push('scripts')
<script>
    const ANGGOTA_ID = {{ $anggota->id }};
    const ROUTES_SHOW = {
        loans:    '/admin/anggota/api/{{ $anggota->id }}/loans',
        savings:  '/admin/anggota/api/{{ $anggota->id }}/saving-transactions',
        update:   '/admin/anggota/{{ $anggota->id }}',
    };
</script>
<script src="{{ asset('js/pages/anggota-show.js') }}"></script>
@endpush