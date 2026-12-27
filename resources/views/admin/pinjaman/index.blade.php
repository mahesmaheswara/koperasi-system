@extends('layouts.app')

@section('title', 'Manajemen Pinjaman')
@section('page-title', 'Manajemen Pinjaman')
@section('breadcrumb', 'Daftar seluruh pinjaman anggota')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/pinjaman.css') }}">
@endpush

@section('content')
<div class="dashboard-page">

    {{-- Page Header --}}
    <div class="page-header">
        <div>
            <div class="page-header-title">Daftar Pinjaman</div>
            <div class="page-header-sub">Kelola pengajuan dan pembayaran pinjaman anggota</div>
        </div>
        <button class="btn btn-primary" onclick="pinjaman.openBuat()">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Buat Pinjaman
        </button>
    </div>

    {{-- Toolbar --}}
    <div class="anggota-toolbar">
        <div class="search-input-wrap">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" class="search-input" id="searchInput" placeholder="Cari nama anggota..." oninput="pinjaman.search(this.value)">
        </div>
        <select class="filter-select" id="statusFilter" onchange="pinjaman.filter(this.value)">
            <option value="">Semua Status</option>
            <option value="pending">Pending</option>
            <option value="active">Aktif</option>
            <option value="overdue">Overdue</option>
            <option value="completed">Selesai</option>
            <option value="rejected">Ditolak</option>
            <option value="defaulted">Macet</option>
        </select>
        <a href="{{ route('admin.pinjaman.export') }}" class="btn btn-outline">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Export CSV
        </a>
    </div>

    {{-- Tabel --}}
    <div class="anggota-table-wrap animate-fadeinup">
        <table class="anggota-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Anggota</th>
                    <th>Pokok Pinjaman</th>
                    <th>Bunga / Tenor</th>
                    <th>Sisa Tagihan</th>
                    <th>Status</th>
                    <th>Tgl Pengajuan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody id="pinjamanTableBody">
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
            <button class="pagination-btn" id="prevBtn" onclick="pinjaman.prevPage()" disabled>
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
            </button>
            <span id="pageInfo" style="padding:0 8px;line-height:28px;"></span>
            <button class="pagination-btn" id="nextBtn" onclick="pinjaman.nextPage()" disabled>
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
        </div>
    </div>

</div>

@include('admin.pinjaman.partials.modal-buat')

@endsection

@push('scripts')
<script>
const PINJAMAN_ROUTES = {
    list:    '{{ route("admin.pinjaman.api.list") }}',
    members: '{{ route("admin.pinjaman.api.members") }}',
    store:   '{{ route("admin.pinjaman.store") }}',
    simulate: '{{ route("admin.pinjaman.api.simulate") }}',
    show:    (id) => `/admin/pinjaman/${id}`,
    approve: (id) => `/admin/pinjaman/${id}/approve`,
    reject:  (id) => `/admin/pinjaman/${id}/reject`,
};
</script>
<script src="{{ asset('js/pages/pinjaman.js') }}"></script>
@endpush