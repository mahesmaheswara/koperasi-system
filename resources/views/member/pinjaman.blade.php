@extends('member.layout')
@section('title', 'Pinjaman Saya')
@section('page-title', 'Pinjaman')

@section('content')

@if($loans->isEmpty())

<div class="card animate-fadeinup">
    <div class="card-body" style="padding:0">
        <div class="empty-state">
            <div class="empty-state-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                     stroke="var(--text-muted)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="1" x2="12" y2="23"></line>
                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                </svg>
            </div>
            <div class="empty-state-title">Belum ada pinjaman</div>
            <div class="empty-state-desc">Hubungi admin koperasi untuk mengajukan pinjaman baru.</div>
        </div>
    </div>
</div>

@else

<div style="display:flex;flex-direction:column;gap:16px">
    @foreach($loans as $loan)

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
            'pending'   => 'Menunggu',
            'defaulted' => 'Macet',
            default     => ucfirst($loan->status),
        };
    @endphp

    <div class="card animate-fadeinup">
        <div class="card-header">
            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
                <span style="font-family:'DM Mono',monospace;font-size:1.1rem;font-weight:700;color:var(--text-primary);letter-spacing:-.02em">
                    Rp {{ number_format($loan->principal, 0, ',', '.') }}
                </span>
                <span class="badge {{ $statusBadge }}">{{ $statusLabel }}</span>
            </div>
            <a href="{{ route('member.pinjaman.detail', $loan) }}"
               class="btn btn-sm btn-outline" style="white-space:nowrap">
                Detail &amp; Jadwal
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="9 18 15 12 9 6"></polyline>
                </svg>
            </a>
        </div>
        <div class="card-body" style="padding:18px 20px">
            <div class="loan-meta-grid">
                <div>
                    <div class="loan-meta-label">Tenor</div>
                    <div class="loan-meta-value">{{ $loan->tenor_months }} Bulan</div>
                </div>
                <div>
                    <div class="loan-meta-label">Bunga / Bulan</div>
                    <div class="loan-meta-value">{{ $loan->interest_rate }}%</div>
                </div>
                <div>
                    <div class="loan-meta-label">Sisa Pokok</div>
                    <div class="loan-meta-value" style="color:{{ $loan->status === 'completed' ? 'var(--success)' : 'var(--primary)' }}">
                        Rp {{ number_format($loan->remaining_principal, 0, ',', '.') }}
                    </div>
                </div>
                <div>
                    <div class="loan-meta-label">Disetujui</div>
                    <div class="loan-meta-value">
                        {{ $loan->approved_at ? $loan->approved_at->format('d M Y') : '-' }}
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

    @endforeach
</div>

@endif

@endsection
