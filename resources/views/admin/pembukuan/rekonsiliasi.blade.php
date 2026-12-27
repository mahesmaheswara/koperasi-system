@extends('layouts.app')
@section('title', 'Rekonsiliasi')
@section('page-title', 'Pembukuan')
@section('breadcrumb', 'Rekonsiliasi buku besar dan buku bantu')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/shu.css') }}">
<link rel="stylesheet" href="{{ asset('css/pages/pembukuan.css') }}">
@endpush

@section('content')
@php use App\Support\Rp; @endphp
<div class="dashboard-page">
    @include('admin.pembukuan._head', ['active' => 'rekonsiliasi'])

    <div class="page-header"><div><div class="page-header-title">Rekonsiliasi</div>
        <div class="page-header-sub">Saldo di buku besar dibandingkan dengan saldo rekening anggota dan jadwal angsuran (per saat ini)</div></div></div>

    <div class="card"><div class="card-body">
        <table class="pb-table">
            <thead><tr><th>Pos</th><th>Sumber buku bantu</th><th class="num">Buku Besar</th><th class="num">Buku Bantu</th><th class="num">Selisih</th><th>Status</th></tr></thead>
            <tbody>
            @foreach($recon['rows'] as $r)
                <tr><td>{{ $r['label'] }}</td><td class="pb-muted">{{ $r['sumber'] }}</td>
                    <td class="num">{{ Rp::fmt($r['buku_besar']) }}</td><td class="num">{{ Rp::fmt($r['buku_bantu']) }}</td>
                    <td class="num">{{ Rp::fmt($r['selisih']) }}</td>
                    <td><span class="badge {{ $r['ok'] ? 'pb-badge-ok' : 'pb-badge-bad' }}">{{ $r['ok'] ? 'Cocok' : 'Selisih' }}</span></td></tr>
            @endforeach
            </tbody>
        </table>
    </div></div>

    @if(! $recon['all_ok'])
        <div class="pb-flash error" style="margin-top:14px">Ada selisih. Penyebab umum: transaksi lama belum dibukukan (jalankan <span class="pb-mono">php artisan ledger:backfill</span>), atau koreksi simpanan yang belum terjurnal.</div>
    @endif
    @if($recon['adjustments'] > 0)
        <div class="pb-flash info" style="margin-top:14px">Terdapat {{ $recon['adjustments'] }} transaksi koreksi simpanan (adjustment). Koreksi tidak dijurnal otomatis karena akun lawannya perlu keputusan pengurus; catat selisihnya lewat jurnal umum.</div>
    @endif
</div>
@endsection
