@extends('layouts.app')
@section('title', 'Neraca Saldo')
@section('page-title', 'Pembukuan')
@section('breadcrumb', 'Neraca saldo')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/shu.css') }}">
<link rel="stylesheet" href="{{ asset('css/pages/pembukuan.css') }}">
@endpush

@section('content')
@php use App\Support\Rp; @endphp
<div class="dashboard-page">
    @include('admin.pembukuan._head', ['active' => 'neraca-saldo'])

    <form method="GET" class="pb-filters">
        <div class="form-group"><label class="form-label">Per tanggal</label><input type="date" name="as_of" value="{{ $tb['as_of'] }}" class="form-control"></div>
        <button class="btn btn-outline">Tampilkan</button>
        <span class="badge {{ $tb['balanced'] ? 'pb-badge-ok' : 'pb-badge-bad' }}" style="padding:8px 12px">{{ $tb['balanced'] ? 'Debit = Kredit' : 'Debit tidak sama dengan kredit' }}</span>
    </form>

    <div class="card"><div class="card-body">
        <table class="pb-table">
            <thead><tr><th>Kode</th><th>Nama Akun</th><th class="num">Mutasi Debit</th><th class="num">Mutasi Kredit</th><th class="num">Saldo Debit</th><th class="num">Saldo Kredit</th></tr></thead>
            <tbody>
            @forelse($tb['rows'] as $r)
                <tr><td class="pb-mono"><a href="{{ route('admin.pembukuan.buku-besar', ['account' => $r['account']->code]) }}">{{ $r['account']->code }}</a></td>
                    <td>{{ $r['account']->name }}</td>
                    <td class="num">{{ Rp::num($r['debit']) }}</td><td class="num">{{ Rp::num($r['credit']) }}</td>
                    <td class="num">{{ Rp::num($r['saldo_d']) }}</td><td class="num">{{ Rp::num($r['saldo_k']) }}</td></tr>
            @empty
                <tr><td colspan="6" class="pb-muted">Belum ada jurnal.</td></tr>
            @endforelse
                <tr class="tot"><td colspan="4">TOTAL</td><td class="num">{{ Rp::fmt($tb['total_debit']) }}</td><td class="num">{{ Rp::fmt($tb['total_credit']) }}</td></tr>
            </tbody>
        </table>
    </div></div>
</div>
@endsection
