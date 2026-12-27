@extends('member.layout')
@section('title', 'Detail Pinjaman')
@section('page-title', 'Detail Pinjaman')

@section('content')

@php
    $paid  = $loan->installments->isNotEmpty() ? $loan->installments->where('status', 'paid')->count() : 0;
    $total = $loan->installments->count();
    $pct   = $total > 0 ? round($paid / $total * 100) : 0;

    $statusBadge = match($loan->status) {
        'active'    => 'badge-success',
        'overdue'   => 'badge-danger',
        'completed' => 'badge-secondary',
        'pending'   => 'badge-warning',
        default     => 'badge-secondary',
    };

    $statusLabel = match($loan->status) {
        'active'    => 'Aktif',
        'overdue'   => 'Jatuh Tempo',
        'completed' => 'Lunas',
        'pending'   => 'Menunggu Persetujuan',
        'defaulted' => 'Macet',
        default     => ucfirst($loan->status),
    };
@endphp

{{-- Back link --}}
<div style="margin-bottom:16px">
    <a href="{{ route('member.pinjaman') }}" class="btn btn-outline btn-sm">
        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="15 18 9 12 15 6"></polyline>
        </svg>
        Kembali ke Daftar Pinjaman
    </a>
</div>

{{-- Summary Card --}}
<div class="card animate-fadeinup" style="margin-bottom:20px">
    <div class="card-header">
        <div style="display:flex;align-items:center;gap:12px">
            <span style="font-size:.875rem;font-weight:700;color:var(--text-primary)">Ringkasan Pinjaman</span>
            <span class="badge {{ $statusBadge }}">{{ $statusLabel }}</span>
        </div>
        @if($loan->approved_at)
        <span style="font-size:12px;color:var(--text-muted)">
            Disetujui {{ $loan->approved_at->format('d M Y') }}
        </span>
        @endif
    </div>
    <div class="card-body" style="padding:20px">
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:20px">
            <div>
                <div class="loan-meta-label">Nominal Pinjaman</div>
                <div style="font-family:'DM Mono',monospace;font-size:1.4rem;font-weight:800;color:var(--text-primary);letter-spacing:-.03em">
                    Rp {{ number_format($loan->principal, 0, ',', '.') }}
                </div>
            </div>
            <div>
                <div class="loan-meta-label">Sisa Pokok</div>
                <div style="font-family:'DM Mono',monospace;font-size:1.4rem;font-weight:800;color:var(--primary);letter-spacing:-.03em">
                    Rp {{ number_format($loan->remaining_principal, 0, ',', '.') }}
                </div>
            </div>
            <div>
                <div class="loan-meta-label">Total Angsuran</div>
                <div style="font-family:'DM Mono',monospace;font-size:1.4rem;font-weight:800;color:var(--text-primary);letter-spacing:-.03em">
                    Rp {{ number_format($loan->installments->sum('total_amount'), 0, ',', '.') }}
                </div>
            </div>
        </div>

        <div class="loan-meta-grid" style="margin-bottom:20px">
            <div>
                <div class="loan-meta-label">Tenor</div>
                <div class="loan-meta-value">{{ $loan->tenor_months }} Bulan</div>
            </div>
            <div>
                <div class="loan-meta-label">Bunga / Bulan</div>
                <div class="loan-meta-value">{{ $loan->interest_rate }}%</div>
            </div>
            <div>
                <div class="loan-meta-label">Angsuran Lunas</div>
                <div class="loan-meta-value" style="color:var(--success)">{{ $paid }} dari {{ $total }}</div>
            </div>
            <div>
                <div class="loan-meta-label">Tanggal Awal</div>
                <div class="loan-meta-value">{{ $loan->created_at->format('d M Y') }}</div>
            </div>
            <div>
                <div style="font-size:11px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px">Batas Lunas</div>
                <div style="font-size:15px;font-weight:700;color:var(--ink)">
                    {{ $loan->installments->sortByDesc('due_date')->first()?->due_date?->format('d M Y') ?? '-' }}
                </div>
            </div>
        </div>

        @if($total > 0)
        <div class="loan-progress">
            <div class="loan-progress-header">
                <span>Progress Pelunasan</span>
                <span>{{ $paid }}/{{ $total }} angsuran ({{ $pct }}%)</span>
            </div>
            <div class="loan-progress-bar">
                <div class="loan-progress-fill {{ $pct >= 100 ? 'complete' : '' }}"
                     style="width:{{ $pct }}%"></div>
            </div>
        </div>
        @endif
    </div>
</div>

{{-- Jadwal Angsuran --}}
<div class="card animate-fadeinup delay-2">
    <div class="card-header">
        <span class="card-title">Jadwal Angsuran</span>
        <span style="font-size:12px;color:var(--text-muted)">{{ $total }} angsuran total</span>
    </div>
    <div class="data-table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:48px">No</th>
                    <th>Jatuh Tempo</th>
                    <th>Pokok</th>
                    <th>Bunga</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Tgl Bayar</th>
                </tr>
            </thead>
            <tbody>
                @forelse($loan->installments->sortBy('due_date') as $inst)
                @php
                    $instBadge = match($inst->status) {
                        'paid'    => 'badge-success',
                        'unpaid'  => 'badge-secondary',
                        'overdue' => 'badge-danger',
                        'partial' => 'badge-warning',
                        default   => 'badge-secondary',
                    };
                    $instLabel = match($inst->status) {
                        'paid'    => 'Lunas',
                        'unpaid'  => 'Belum Bayar',
                        'overdue' => 'Jatuh Tempo',
                        'partial' => 'Sebagian',
                        default   => ucfirst($inst->status),
                    };
                    $isOverdue = $inst->status === 'overdue' || ($inst->status === 'unpaid' && $inst->due_date->isPast());
                @endphp
                <tr style="{{ $isOverdue ? 'background:rgba(239,68,68,.03)' : '' }}">
                    <td style="color:var(--text-muted);font-weight:600">{{ $loop->iteration }}</td>
                    <td style="{{ $isOverdue ? 'color:var(--danger);font-weight:600' : '' }}">
                        {{ $inst->due_date->format('d M Y') }}
                        @if($isOverdue && $inst->status !== 'paid')
                            <div style="font-size:11px;color:var(--danger)">
                                {{ $inst->due_date->diffForHumans() }}
                            </div>
                        @endif
                    </td>
                    <td class="rp-value">Rp {{ number_format($inst->principal_amount, 0, ',', '.') }}</td>
                    <td class="rp-value">Rp {{ number_format($inst->interest_amount, 0, ',', '.') }}</td>
                    <td><span class="rp-value" style="font-weight:700;color:var(--text-primary)">Rp {{ number_format($inst->total_amount, 0, ',', '.') }}</span></td>
                    <td><span class="badge {{ $instBadge }}">{{ $instLabel }}</span></td>
                    <td style="color:var(--text-muted)">
                        {{ $inst->paid_at ? $inst->paid_at->format('d M Y') : '-' }}
                    </td>
                </tr>
                @empty
                <tr class="empty-row">
                    <td colspan="7">Belum ada jadwal angsuran</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
