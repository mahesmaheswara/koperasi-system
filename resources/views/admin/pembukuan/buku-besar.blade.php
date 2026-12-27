@extends('layouts.app')
@section('title', 'Buku Besar')
@section('page-title', 'Pembukuan')
@section('breadcrumb', 'Buku besar per akun')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/shu.css') }}">
<link rel="stylesheet" href="{{ asset('css/pages/pembukuan.css') }}">
@endpush

@section('content')
@php use App\Support\Rp; $a = $report['account']; @endphp
<div class="dashboard-page">
    @include('admin.pembukuan._head', ['active' => 'buku-besar'])

    <form method="GET" class="pb-filters">
        <div class="form-group" style="min-width:320px"><label class="form-label">Akun</label>
            <select name="account" class="form-control">
                @foreach($accounts as $acc)<option value="{{ $acc->code }}" @selected($acc->id === $a->id)>{{ $acc->code }} - {{ $acc->name }}</option>@endforeach
            </select></div>
        <div class="form-group"><label class="form-label">Dari</label><input type="date" name="from" value="{{ $from }}" class="form-control"></div>
        <div class="form-group"><label class="form-label">Sampai</label><input type="date" name="to" value="{{ $to }}" class="form-control"></div>
        <button class="btn btn-outline">Tampilkan</button>
        <button type="button" class="btn btn-outline no-print" onclick="window.print()">Cetak</button>
    </form>

    <div class="card"><div class="card-header"><span class="card-title"><span class="pb-mono">{{ $a->code }}</span> {{ $a->name }}</span>
        <span class="pb-muted" style="font-size:.8rem">saldo normal {{ $a->normal === 'debit' ? 'debit' : 'kredit' }}</span></div>
    <div class="card-body">
        <table class="pb-table">
            <thead><tr><th>Tanggal</th><th>No. Jurnal</th><th>Keterangan</th><th class="num">Debit</th><th class="num">Kredit</th><th class="num">Saldo</th></tr></thead>
            <tbody>
                <tr class="sec"><td colspan="5">Saldo awal</td><td class="num">{{ Rp::fmt($report['opening']) }}</td></tr>
                @forelse($report['rows'] as $r)
                    <tr><td>{{ \Carbon\Carbon::parse($r['date'])->format('d M Y') }}</td>
                        <td><a class="pb-mono" href="{{ route('admin.pembukuan.show', $r['journal_id']) }}">{{ $r['number'] }}</a></td>
                        <td>{{ $r['description'] }}</td>
                        <td class="num">{{ Rp::num($r['debit']) }}</td><td class="num">{{ Rp::num($r['credit']) }}</td><td class="num">{{ Rp::fmt($r['balance']) }}</td></tr>
                @empty
                    <tr><td colspan="6" class="pb-muted">Tidak ada mutasi pada periode ini.</td></tr>
                @endforelse
                <tr class="sub"><td colspan="3">Jumlah mutasi</td><td class="num">{{ Rp::num($report['total_debit']) }}</td><td class="num">{{ Rp::num($report['total_credit']) }}</td><td></td></tr>
                <tr class="tot"><td colspan="5">Saldo akhir</td><td class="num">{{ Rp::fmt($report['closing']) }}</td></tr>
            </tbody>
        </table>
    </div></div>
</div>
@endsection
