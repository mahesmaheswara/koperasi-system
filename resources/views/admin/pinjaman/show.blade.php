@extends('layouts.app')

@section('title', 'Detail Pinjaman #' . $pinjaman->id)
@section('page-title', 'Detail Pinjaman')
@section('breadcrumb', 'Informasi lengkap & jadwal angsuran')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/pinjaman.css') }}">
@endpush

@section('content')
<div class="dashboard-page">

    {{-- Back + actions --}}
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px;">
        <a href="{{ route('admin.pinjaman.index') }}" class="btn btn-outline btn-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
            Kembali
        </a>
        <div style="display:flex;gap:8px;">
            <a href="{{ route('admin.pinjaman.print', $pinjaman) }}" target="_blank" class="btn btn-outline btn-sm">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                Print Jadwal
            </a>
            @if($pinjaman->isActive() || $pinjaman->isOverdue())
            <button class="btn btn-primary btn-sm" onclick="showPinjaman.openBayar()">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                Catat Pembayaran
            </button>
            @endif
        </div>
    </div>

    {{-- Approval bar (hanya muncul jika pending) --}}
    @if($pinjaman->isPending())
    <div class="approval-bar animate-fadeinup">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        <div>
            <div class="approval-bar-text">Pinjaman ini menunggu persetujuan admin</div>
            <div class="approval-bar-sub">Setelah disetujui, jadwal angsuran akan dibuat otomatis</div>
        </div>
        <button class="btn btn-primary btn-sm" onclick="showPinjaman.approve({{ $pinjaman->id }})">Setujui</button>
        <button class="btn btn-danger btn-sm" onclick="showPinjaman.reject({{ $pinjaman->id }})">Tolak</button>
    </div>
    @endif

    {{-- Profile anggota + status pinjaman --}}
    <div class="profile-card animate-fadeinup" style="margin-bottom:16px;">
        <div class="profile-avatar-lg">{{ strtoupper(substr($pinjaman->user->name ?? 'A', 0, 2)) }}</div>
        <div style="flex:1;">
            <div class="profile-name">{{ $pinjaman->user->name ?? '-' }}</div>
            <div class="profile-email">{{ $pinjaman->user->email ?? '-' }}</div>
            <div style="margin-top:6px;display:flex;gap:8px;flex-wrap:wrap;">
                <span class="loan-status status-{{ $pinjaman->status }}">{{ ucfirst($pinjaman->status) }}</span>
                <span class="badge badge-secondary">Pinjaman #{{ $pinjaman->id }}</span>
                @if($pinjaman->approved_at)
                <span class="badge badge-secondary">Disetujui {{ $pinjaman->approved_at->format('d M Y') }}</span>
                @endif
            </div>
        </div>
        <a href="{{ route('admin.anggota.show', $pinjaman->user_id) }}" class="btn btn-outline btn-sm">
            Lihat Profil Anggota
        </a>
    </div>

    {{-- Info cards --}}
    <div class="loan-info-grid animate-fadeinup delay-1">
        <div class="stat-card">
            <div class="stat-card-label">Pokok Pinjaman</div>
            <div class="stat-card-value rp-value">Rp {{ number_format($pinjaman->principal, 0, ',', '.') }}</div>
            <div class="stat-card-sub">Tenor {{ $pinjaman->tenor_months }} bulan</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Total Bunga</div>
            <div class="stat-card-value rp-value">Rp {{ number_format($pinjaman->total_interest ?? 0, 0, ',', '.') }}</div>
            <div class="stat-card-sub">{{ $pinjaman->interest_rate }}% / bulan</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Sisa Tagihan</div>
            <div class="stat-card-value rp-value" style="color:{{ ($pinjaman->remaining_principal + $pinjaman->remaining_interest) > 0 ? 'var(--danger)' : 'var(--success)' }}">
                Rp {{ number_format($pinjaman->remaining_principal + $pinjaman->remaining_interest, 0, ',', '.') }}
            </div>
            <div class="stat-card-sub">
                <div class="repay-progress">
                    @php
                        $total = $pinjaman->total_payable ?? 1;
                        $remaining = $pinjaman->remaining_principal + $pinjaman->remaining_interest;
                        $pct = $total > 0 ? round((($total - $remaining) / $total) * 100) : 0;
                    @endphp
                    <div class="repay-progress-fill {{ $pct < 30 ? 'danger' : '' }}" style="width:{{ $pct }}%"></div>
                </div>
                {{ $pct }}% terbayar
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Progres Angsuran</div>
            <div class="stat-card-value">{{ $summary['paid'] }} / {{ $summary['total_installments'] }}</div>
            <div class="stat-card-sub">
                {{ $summary['unpaid'] }} belum bayar
                @if($summary['overdue'] > 0)
                · <span style="color:var(--danger)">{{ $summary['overdue'] }} overdue</span>
                @endif
            </div>
        </div>
    </div>

    {{-- Jadwal Angsuran --}}
    <div class="card animate-fadeinup delay-2" style="margin-bottom:20px;">
        <div class="card-header">
            <span class="card-title">Jadwal Angsuran</span>
            <span class="badge badge-secondary">{{ $summary['total_installments'] }} angsuran</span>
        </div>
        <div class="card-body">
            @if($pinjaman->installments->isEmpty())
                <div class="empty-state" style="padding:32px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin:0 auto 12px;opacity:.35;display:block;"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <p style="font-size:.825rem;color:var(--text-muted);text-align:center;">Jadwal angsuran belum dibuat. Setujui pinjaman terlebih dahulu.</p>
                </div>
            @else
            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Jatuh Tempo</th>
                            <th>Pokok</th>
                            <th>Bunga</th>
                            <th>Denda</th>
                            <th>Total</th>
                            <th>Terbayar</th>
                            <th>Sisa</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pinjaman->installments as $inst)
                        <tr class="row-{{ $inst->status }}">
                            <td>{{ $inst->installment_number }}</td>
                            <td>{{ $inst->due_date?->format('d M Y') }}</td>
                            <td class="rp-value">Rp {{ number_format($inst->principal_amount, 0, ',', '.') }}</td>
                            <td class="rp-value">Rp {{ number_format($inst->interest_amount, 0, ',', '.') }}</td>
                            <td class="rp-value">{{ $inst->penalty_amount > 0 ? 'Rp '.number_format($inst->penalty_amount, 0, ',', '.') : '—' }}</td>
                            <td class="rp-value">Rp {{ number_format($inst->getTotalWithPenalty(), 0, ',', '.') }}</td>
                            <td class="rp-value">Rp {{ number_format($inst->getPaidTotal(), 0, ',', '.') }}</td>
                            <td class="rp-value {{ $inst->getRemainingTotal() == 0 ? 'remaining-zero' : 'remaining-nonzero' }}">
                                Rp {{ number_format($inst->getRemainingTotal(), 0, ',', '.') }}
                            </td>
                            <td><span class="inst-status inst-{{ $inst->status }}">{{ ucfirst($inst->status) }}</span></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>

    {{-- Riwayat Pembayaran --}}
    <div class="card animate-fadeinup delay-3">
        <div class="card-header">
            <span class="card-title">Riwayat Pembayaran</span>
            <span class="badge badge-secondary">Total: Rp {{ number_format($summary['total_paid_amount'], 0, ',', '.') }}</span>
        </div>
        <div class="card-body">
            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tgl Bayar</th>
                            <th>Nominal</th>
                            <th>Jenis</th>
                            <th>Diproses Oleh</th>
                        </tr>
                    </thead>
                    <tbody id="paymentTableBody">
                        @forelse($pinjaman->payments as $pay)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($pay->payment_date)->format('d M Y') }}</td>
                            <td class="rp-value">Rp {{ number_format($pay->amount, 0, ',', '.') }}</td>
                            <td><span class="badge badge-secondary">{{ ucfirst(str_replace('_', ' ', $pay->payment_type)) }}</span></td>
                            <td>{{ $pay->processed_by ?? 'Admin' }}</td>
                        </tr>
                        @empty
                        <tr class="empty-row"><td colspan="4">Belum ada riwayat pembayaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

@include('admin.pinjaman.partials.modal-bayar')

@endsection

@push('scripts')
<script>
const SHOW_ROUTES = {
    approve:        '/admin/pinjaman/{{ $pinjaman->id }}/approve',
    reject:         '/admin/pinjaman/{{ $pinjaman->id }}/reject',
    payment:        '/admin/pinjaman/{{ $pinjaman->id }}/payment',
    settlePreview:  '/admin/pinjaman/{{ $pinjaman->id }}/settle-preview',
    settle:         '/admin/pinjaman/{{ $pinjaman->id }}/settle',
    installments:   '/admin/pinjaman/api/{{ $pinjaman->id }}/installments',
    payments:       '/admin/pinjaman/api/{{ $pinjaman->id }}/payments',
    redirect:       '/admin/pinjaman/{{ $pinjaman->id }}',
};
const LOAN_DATA = {
    remainingPrincipal: {{ $pinjaman->remaining_principal }},
    remainingInterest:  {{ $pinjaman->remaining_interest }},
    remainingTotal:     {{ $pinjaman->remaining_principal + $pinjaman->remaining_interest }},
    status:             '{{ $pinjaman->status }}',
};
</script>
<script src="{{ asset('js/pages/pinjaman-show.js') }}"></script>
@endpush