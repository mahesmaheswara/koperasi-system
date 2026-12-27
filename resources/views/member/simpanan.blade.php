@extends('member.layout')
@section('title', 'Simpanan Saya')
@section('page-title', 'Simpanan')

@section('content')

{{-- 3 Stat Cards --}}
<div class="member-stat-grid" style="grid-template-columns:repeat(3,1fr)">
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
</div>

{{-- Tabel Riwayat Transaksi --}}
<div class="card animate-fadeinup delay-4">
    <div class="card-header">
        <span class="card-title">Riwayat Transaksi Simpanan</span>
        <span style="font-size:12px;color:var(--text-muted);font-weight:500">
            {{ $transactions->total() }} transaksi
        </span>
    </div>
    <div class="data-table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Jenis Simpanan</th>
                    <th>Tipe</th>
                    <th>Nominal</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $tx)
                <tr>
                    <td style="color:var(--text-primary);font-weight:500">
                        {{ $tx->created_at->format('d M Y') }}
                        <div style="font-size:11px;color:var(--text-muted)">{{ $tx->created_at->format('H:i') }}</div>
                    </td>
                    <td>
                        @php
                            $type = $tx->savings->type ?? '-';
                            $typeBadge = match($type) {
                                'pokok'    => 'badge-success',
                                'wajib'    => 'badge-primary',
                                'sukarela' => 'badge-warning',
                                default    => 'badge-secondary',
                            };
                        @endphp
                        <span class="badge {{ $typeBadge }}">{{ ucfirst($type) }}</span>
                    </td>
                    <td>
                        <span class="badge {{ match($tx->type) {
                            'deposit'    => 'badge-success',
                            'withdrawal' => 'badge-danger',
                            'adjustment' => 'badge-info',
                            default      => 'badge-secondary',
                        } }}">
                            {{ match($tx->type) {
                                'deposit'    => 'Setor',
                                'withdrawal' => 'Tarik',
                                'adjustment' => 'Koreksi',
                                default      => $tx->type,
                            } }}
                        </span>
                    </td>
                    <td>
                        <span class="rp-value" style="font-weight:700;color:{{ $tx->type === 'deposit' ? 'var(--success)' : ($tx->type === 'withdrawal' ? 'var(--danger)' : 'var(--info)') }}">
                            {{ $tx->type === 'deposit' ? '+' : ($tx->type === 'withdrawal' ? '-' : '') }}Rp {{ number_format($tx->amount, 0, ',', '.') }}
                        </span>
                    </td>
                    <td style="font-size:12px;color:var(--text-muted);max-width:200px">
                        {{ $tx->description ?? '-' }}
                    </td>
                </tr>
                @empty
                <tr class="empty-row">
                    <td colspan="5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                            <line x1="2" y1="10" x2="22" y2="10"></line>
                        </svg>
                        Belum ada transaksi simpanan
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($transactions->hasPages())
    <div class="card-footer">
        <div class="pagination-info">
            Menampilkan {{ $transactions->firstItem() }}–{{ $transactions->lastItem() }}
            dari {{ $transactions->total() }} transaksi
        </div>
        <div style="display:flex;gap:6px;align-items:center">
            @if($transactions->onFirstPage())
                <button class="pagination-btn" disabled>
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"></polyline></svg>
                </button>
            @else
                <a href="{{ $transactions->previousPageUrl() }}" class="pagination-btn">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"></polyline></svg>
                </a>
            @endif
            <span style="font-size:.75rem;color:var(--text-muted)">
                Hal {{ $transactions->currentPage() }} / {{ $transactions->lastPage() }}
            </span>
            @if($transactions->hasMorePages())
                <a href="{{ $transactions->nextPageUrl() }}" class="pagination-btn">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
                </a>
            @else
                <button class="pagination-btn" disabled>
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
                </button>
            @endif
        </div>
    </div>
    @endif
</div>

@endsection
