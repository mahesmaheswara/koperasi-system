@extends('layouts.app')
@section('title', 'Pembukuan')
@section('page-title', 'Pembukuan')
@section('breadcrumb', 'Jurnal, buku besar, neraca, dan PHU')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/shu.css') }}">
<link rel="stylesheet" href="{{ asset('css/pages/pembukuan.css') }}">
@endpush

@section('content')
@php use App\Support\Rp; @endphp
<div class="dashboard-page">
    @include('admin.pembukuan._head', ['active' => 'index'])

    <div class="page-header">
        <div>
            <div class="page-header-title">Pembukuan Koperasi</div>
            <div class="page-header-sub">Semua transaksi pinjaman, angsuran, dan simpanan otomatis menjadi jurnal</div>
        </div>
        <a href="{{ route('admin.pembukuan.create') }}" class="btn btn-primary">+ Catat Jurnal / Kas</a>
    </div>

    @if($journals === 0)
        <div class="pb-flash info">Buku besar masih kosong. Untuk membukukan data lama jalankan <span class="pb-mono">php artisan ledger:backfill</span>; transaksi baru akan terjurnal otomatis.</div>
    @endif

    <div class="simpanan-stat-grid animate-fadeinup" style="grid-template-columns:repeat(4,1fr)">
        <div class="stat-card"><div class="stat-card-label">Kas + Bank</div><div class="stat-card-value rp-value">{{ Rp::fmt($stat['kas']) }}</div></div>
        <div class="stat-card"><div class="stat-card-label">Piutang Anggota</div><div class="stat-card-value rp-value">{{ Rp::fmt($stat['piutang']) }}</div></div>
        <div class="stat-card"><div class="stat-card-label">Total Simpanan</div><div class="stat-card-value rp-value">{{ Rp::fmt($stat['simpanan']) }}</div></div>
        <div class="stat-card"><div class="stat-card-label">SHU Tahun Berjalan</div><div class="stat-card-value rp-value">{{ Rp::fmt($stat['shu']) }}</div></div>
    </div>

    <div class="pb-grid-2" style="margin-top:16px">
        <div class="card animate-fadeinup delay-1">
            <div class="card-header"><span class="card-title">Pemeriksaan</span></div>
            <div class="card-body">
                <table class="pb-table">
                    <tr><td>Neraca seimbang</td>
                        <td class="num"><span class="badge {{ $neraca['balanced'] ? 'pb-badge-ok' : 'pb-badge-bad' }}">{{ $neraca['balanced'] ? 'Seimbang' : 'Selisih ' . Rp::fmt($neraca['selisih']) }}</span></td></tr>
                    <tr><td>Buku besar cocok dengan buku bantu</td>
                        <td class="num"><span class="badge {{ $recon['all_ok'] ? 'pb-badge-ok' : 'pb-badge-bad' }}">{{ $recon['all_ok'] ? 'Cocok' : 'Ada selisih' }}</span>
                            <a href="{{ route('admin.pembukuan.rekonsiliasi') }}" class="pb-muted" style="margin-left:8px">detail</a></td></tr>
                    <tr><td>Koreksi simpanan belum terjurnal</td><td class="num">{{ $recon['adjustments'] }} transaksi</td></tr>
                    <tr><td>Jumlah jurnal</td><td class="num">{{ number_format($journals, 0, ',', '.') }}</td></tr>
                </table>
            </div>
        </div>

        <div class="card animate-fadeinup delay-1">
            <div class="card-header"><span class="card-title">Tahun Buku</span></div>
            <div class="card-body">
                <table class="pb-table">
                    @forelse($fiscalYears as $y)
                        <tr><td>{{ $y->year }}</td>
                            <td class="num"><span class="badge {{ $y->isClosed() ? 'badge-secondary' : 'badge-success' }}">{{ $y->isClosed() ? 'Ditutup ' . $y->closed_at?->format('d M Y') : 'Terbuka' }}</span></td></tr>
                    @empty
                        <tr><td class="pb-muted">Belum ada tahun buku yang ditutup. Penutupan dilakukan di <a href="{{ route('admin.pembukuan.laba-rugi') }}">PHU / Laba Rugi</a>.</td></tr>
                    @endforelse
                </table>
            </div>
        </div>
    </div>

    <div class="card animate-fadeinup delay-2" style="margin-top:16px">
        <div class="card-header"><span class="card-title">Jurnal Terakhir</span><a href="{{ route('admin.pembukuan.jurnal') }}" class="btn btn-outline btn-sm">Semua jurnal</a></div>
        <div class="card-body">
            <table class="pb-table">
                <thead><tr><th>No. Jurnal</th><th>Tanggal</th><th>Keterangan</th><th class="num">Jumlah</th></tr></thead>
                <tbody>
                @forelse($recent as $j)
                    <tr><td><a class="pb-mono" href="{{ route('admin.pembukuan.show', $j) }}">{{ $j->number }}</a></td>
                        <td>{{ $j->date->format('d M Y') }}</td><td>{{ $j->description }}</td><td class="num">{{ Rp::fmt($j->total) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="pb-muted">Belum ada jurnal.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
