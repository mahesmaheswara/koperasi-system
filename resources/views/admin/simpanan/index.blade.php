@extends('layouts.app')

@section('title', 'Manajemen Simpanan')
@section('page-title', 'Manajemen Simpanan')
@section('breadcrumb', 'Daftar simpanan seluruh anggota')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/simpanan.css') }}">
@endpush

@section('content')
<div class="dashboard-page">

    {{-- Page Header --}}
    <div class="page-header">
        <div>
            <div class="page-header-title">Daftar Simpanan</div>
            <div class="page-header-sub">Kelola simpanan pokok, wajib, dan sukarela anggota</div>
        </div>
        <div style="display:flex;gap:8px;">
            <a href="{{ route('admin.simpanan.rate.index') }}" class="btn btn-outline">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                Kelola Rate & Bagi Hasil
            </a>
            <a href="{{ route('admin.simpanan.export') }}" class="btn btn-outline">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Export CSV
            </a>
        </div>
    </div>

    {{-- Stat Cards --}}
    <div class="simpanan-stat-grid" id="statCards">
        @foreach(['total_all' => 'Total Simpanan', 'total_pokok' => 'Pokok', 'total_wajib' => 'Wajib', 'total_sukarela' => 'Sukarela'] as $key => $label)
        <div class="stat-card animate-fadeinup">
            <div class="stat-card-label">{{ $label }}</div>
            <div class="stat-card-value rp-value skeleton" id="stat-{{ $key }}">&nbsp;</div>
            <div class="stat-card-sub" id="stat-sub-{{ $key }}">&nbsp;</div>
        </div>
        @endforeach
    </div>

    {{-- Toolbar --}}
    <div class="anggota-toolbar">
        <div class="search-input-wrap">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" class="search-input" id="searchInput" placeholder="Cari nama atau email..." oninput="simpanan.search(this.value)">
        </div>
        <select class="filter-select" id="statusFilter" onchange="simpanan.filterStatus(this.value)">
            <option value="">Semua Status</option>
            <option value="aktif">Aktif</option>
            <option value="nonaktif">Non-aktif</option>
        </select>
    </div>

    {{-- Tabel --}}
    <div class="anggota-table-wrap animate-fadeinup">
        <table class="anggota-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Anggota</th>
                    <th style="color:var(--color-pokok)">Pokok</th>
                    <th style="color:var(--color-wajib)">Wajib</th>
                    <th style="color:var(--color-sukarela)">Sukarela</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody id="simpananTableBody">
                @for($i = 0; $i < 5; $i++)
                <tr><td colspan="8"><div class="skeleton" style="height:36px;border-radius:6px;">&nbsp;</div></td></tr>
                @endfor
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <div style="display:flex;align-items:center;justify-content:space-between;margin-top:12px;font-size:.8rem;color:var(--text-muted);">
        <span id="tableInfo">Memuat...</span>
        <div style="display:flex;gap:6px;align-items:center;">
            <button class="pagination-btn" id="prevBtn" onclick="simpanan.prevPage()" disabled>
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
            </button>
            <span id="pageInfo" style="padding:0 8px;line-height:28px;"></span>
            <button class="pagination-btn" id="nextBtn" onclick="simpanan.nextPage()" disabled>
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
        </div>
    </div>

</div>

@include('admin.simpanan.partials.modal-deposit')
@include('admin.simpanan.partials.modal-tarik')
@include('admin.simpanan.partials.modal-adjust')

@endsection

@push('scripts')
<script>
const SIMPANAN_ROUTES = {
    list:    '{{ route("admin.simpanan.api.list") }}',
    summary: '{{ route("admin.simpanan.api.summary") }}',
    show:    (id) => `/admin/simpanan/${id}`,
    deposit: (id) => `/admin/simpanan/${id}/deposit`,
    withdraw:(id) => `/admin/simpanan/${id}/withdraw`,
    adjust:  (id) => `/admin/simpanan/${id}/adjust`,
};
</script>
<script src="{{ asset('js/pages/simpanan.js') }}"></script>
@endpush