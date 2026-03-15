@extends('layouts.app')
@section('title', 'Sisa Hasil Usaha (SHU)')
@section('page-title', 'SHU')
@section('breadcrumb', 'Sisa Hasil Usaha koperasi')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/shu.css') }}">
@endpush

@section('content')
<div class="dashboard-page">

    <div class="page-header">
        <div>
            <div class="page-header-title">Sisa Hasil Usaha (SHU)</div>
            <div class="page-header-sub">Kelola dan distribusikan SHU tahunan kepada anggota</div>
        </div>
        <a href="{{ route('admin.shu.create') }}" class="btn btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Buat Periode SHU
        </a>
    </div>

    {{-- Summary --}}
    <div class="simpanan-stat-grid animate-fadeinup" style="grid-template-columns:repeat(4,1fr)">
        <div class="stat-card">
            <div class="stat-card-label">Total Periode</div>
            <div class="stat-card-value">{{ $summary['total_periods'] }} periode</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Sudah Didistribusi</div>
            <div class="stat-card-value">{{ $summary['total_distributed'] }} periode</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Tahun Terakhir</div>
            <div class="stat-card-value">{{ $summary['latest_year'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Total SHU Dibagikan</div>
            <div class="stat-card-value rp-value">Rp {{ number_format($summary['total_shu_all_time'], 0, ',', '.') }}</div>
        </div>
    </div>

    {{-- Tabel periode --}}
    <div class="card animate-fadeinup delay-1">
        <div class="card-header">
            <span class="card-title">Riwayat Periode SHU</span>
        </div>
        <div class="card-body">
            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tahun</th>
                            <th>Periode</th>
                            <th>Total Pendapatan</th>
                            <th>Biaya Ops</th>
                            <th>Total SHU</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($periods as $p)
                        <tr>
                            <td style="font-weight:700;font-size:.95rem">{{ $p->year }}</td>
                            <td style="font-size:.8rem;color:var(--text-muted)">
                                {{ $p->period_start->format('d M Y') }} – {{ $p->period_end->format('d M Y') }}
                            </td>
                            <td class="rp-value">Rp {{ number_format($p->income_interest + $p->income_other, 0, ',', '.') }}</td>
                            <td class="rp-value" style="color:var(--danger)">Rp {{ number_format($p->operational_cost, 0, ',', '.') }}</td>
                            <td class="rp-value" style="font-weight:700">Rp {{ number_format($p->total_shu, 0, ',', '.') }}</td>
                            <td>
                                @if($p->status === 'distributed')
                                    <span class="badge badge-success">Didistribusikan</span>
                                @elseif($p->status === 'calculated')
                                    <span class="badge badge-warning">Dikalkulasi</span>
                                @else
                                    <span class="badge badge-secondary">Draft</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('admin.shu.show', $p) }}" class="btn btn-outline btn-sm">Detail</a>
                            </td>
                        </tr>
                        @empty
                        <tr class="empty-row">
                            <td colspan="7">Belum ada periode SHU. <a href="{{ route('admin.shu.create') }}">Buat sekarang</a>.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection