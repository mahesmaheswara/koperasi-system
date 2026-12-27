@extends('member.layout')
@section('title', 'Dashboard Saya')
@section('page-title', 'Dashboard')

@section('content')

{{-- Welcome Banner --}}
<div class="member-hero animate-fadeinup">
    <div>
        <div class="member-hero-greeting">Selamat datang, {{ $user->name }}!</div>
        <div class="member-hero-sub">Pantau simpanan dan pinjaman Anda secara real-time.</div>
    </div>
    <div class="member-hero-date">
        {{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }}
    </div>
</div>

{{-- Alert Angsuran Jatuh Tempo --}}
@if($nextInstallment && ($nextInstallment->status === 'overdue' || $nextInstallment->due_date->isPast()))
<div class="member-alert warning animate-fadeinup">
    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"
         stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
        <line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line>
    </svg>
    <span>Angsuran Anda sudah jatuh tempo sejak <strong>{{ $nextInstallment->due_date->format('d M Y') }}</strong>.
    Segera hubungi admin koperasi untuk melakukan pembayaran.</span>
</div>
@elseif($nextInstallment && $nextInstallment->due_date->diffInDays(now()) <= 7)
<div class="member-alert info animate-fadeinup">
    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"
         stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"></circle>
        <line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line>
    </svg>
    <span>Angsuran Anda jatuh tempo pada <strong>{{ $nextInstallment->due_date->format('d M Y') }}</strong>
    ({{ $nextInstallment->due_date->diffForHumans() }}).</span>
</div>
@endif

{{-- 4 Stat Cards --}}
<div class="member-stat-grid">
    <div class="stat-card success animate-fadeinup delay-1">
        <div class="label">Simpanan Pokok</div>
        <div class="value">Rp {{ number_format($balances['pokok'], 0, ',', '.') }}</div>
        <div class="sub">Tidak dapat ditarik</div>
    </div>
    <div class="stat-card primary animate-fadeinup delay-2">
        <div class="label">Simpanan Wajib</div>
        <div class="value">Rp {{ number_format($balances['wajib'], 0, ',', '.') }}</div>
        <div class="sub">Dibayar rutin tiap bulan</div>
    </div>
    <div class="stat-card warning animate-fadeinup delay-3">
        <div class="label">Simpanan Sukarela</div>
        <div class="value">Rp {{ number_format($balances['sukarela'], 0, ',', '.') }}</div>
        <div class="sub">Termasuk bagi hasil</div>
    </div>
    <div class="stat-card info animate-fadeinup delay-4">
        <div class="label">Total Simpanan</div>
        <div class="value">Rp {{ number_format($balances['total'], 0, ',', '.') }}</div>
        <div class="sub">Seluruh jenis simpanan</div>
    </div>
</div>

{{-- 2 Column: Pinjaman Aktif + Transaksi Terakhir --}}
<div class="member-grid-2">

    {{-- Pinjaman Aktif --}}
    <div class="card animate-fadeinup delay-5">
        <div class="card-header">
            <span class="card-title">Pinjaman Aktif</span>
            <a href="{{ route('member.pinjaman') }}" class="btn btn-sm btn-outline">Lihat Semua</a>
        </div>
        <div class="card-body" style="padding:20px">
            @if($activeLoan)
                <div>
                    <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--text-muted);margin-bottom:6px">
                        Sisa Pokok
                    </div>
                    <div style="font-family:'DM Mono',monospace;font-size:1.6rem;font-weight:800;color:var(--text-primary);letter-spacing:-.03em;line-height:1.1">
                        Rp {{ number_format($activeLoan->remaining_principal, 0, ',', '.') }}
                    </div>
                    <div style="margin-top:8px">
                        <span class="badge {{ $activeLoan->status === 'overdue' ? 'badge-danger' : 'badge-success' }}">
                            {{ $activeLoan->status === 'overdue' ? 'Jatuh Tempo' : 'Aktif' }}
                        </span>
                    </div>
                </div>

                @if($nextInstallment)
                <div class="angsuran-box">
                    <div class="angsuran-box-label">Angsuran Berikutnya</div>
                    <div class="angsuran-box-row">
                        <span style="color:var(--text-muted)">Jatuh Tempo</span>
                        <span style="font-weight:600;color:var(--text-primary)">
                            {{ $nextInstallment->due_date->format('d M Y') }}
                        </span>
                    </div>
                    <div class="angsuran-box-row">
                        <span style="color:var(--text-muted)">Total Bayar</span>
                        <span style="font-weight:700;color:var(--primary);font-family:'DM Mono',monospace">
                            Rp {{ number_format($nextInstallment->total_amount, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
                @endif

                @php
                    $paid  = $activeLoan->installments->where('status', 'paid')->count();
                    $total = $activeLoan->installments->count();
                    $pct   = $total > 0 ? round($paid / $total * 100) : 0;
                @endphp
                @if($total > 0)
                <div class="loan-progress">
                    <div class="loan-progress-header">
                        <span>Progress Pelunasan</span>
                        <span>{{ $paid }}/{{ $total }} ({{ $pct }}%)</span>
                    </div>
                    <div class="loan-progress-bar">
                        <div class="loan-progress-fill {{ $pct >= 100 ? 'complete' : '' }}"
                             style="width:{{ $pct }}%"></div>
                    </div>
                </div>
                @endif

                <div style="margin-top:14px">
                    <a href="{{ route('member.pinjaman.detail', $activeLoan) }}"
                       class="btn btn-outline btn-sm" style="width:100%;justify-content:center">
                        Detail & Jadwal Angsuran
                    </a>
                </div>
            @else
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none"
                             stroke="var(--text-muted)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                    </div>
                    <div class="empty-state-title">Tidak ada pinjaman aktif</div>
                    <div class="empty-state-desc">Hubungi admin untuk mengajukan pinjaman baru.</div>
                </div>
            @endif
        </div>
    </div>

    {{-- Transaksi Terakhir --}}
    <div class="card animate-fadeinup delay-6">
        <div class="card-header">
            <span class="card-title">Transaksi Terakhir</span>
            <a href="{{ route('member.simpanan') }}" class="btn btn-sm btn-outline">Semua</a>
        </div>
        <div class="card-body" style="padding:0">
            @forelse($recentTransactions as $tx)
            <div class="tx-item">
                <div class="tx-item-left">
                    <div class="tx-icon {{ $tx->type }}">
                        @if($tx->type === 'deposit')
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" y1="19" x2="12" y2="5"></line>
                                <polyline points="5 12 12 5 19 12"></polyline>
                            </svg>
                        @elseif($tx->type === 'withdrawal')
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" y1="5" x2="12" y2="19"></line>
                                <polyline points="19 12 12 19 5 12"></polyline>
                            </svg>
                        @else
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline>
                                <polyline points="17 6 23 6 23 12"></polyline>
                            </svg>
                        @endif
                    </div>
                    <div>
                        <div class="tx-label">{{ str_replace('_', ' ', $tx->type) }}</div>
                        <div class="tx-date">
                            {{ ucfirst($tx->savings->type ?? '-') }} • {{ $tx->created_at->format('d M Y') }}
                        </div>
                    </div>
                </div>
                <div class="tx-amount {{ $tx->type }}">
                    {{ $tx->type === 'deposit' ? '+' : ($tx->type === 'withdrawal' ? '-' : '') }}Rp {{ number_format($tx->amount, 0, ',', '.') }}
                </div>
            </div>
            @empty
            <div class="empty-state" style="padding:36px">
                <div class="empty-state-desc">Belum ada transaksi</div>
            </div>
            @endforelse
        </div>
    </div>

</div>

@endsection
