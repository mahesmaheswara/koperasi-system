@extends('layouts.app')
@section('title', 'Neraca')
@section('page-title', 'Pembukuan')
@section('breadcrumb', 'Neraca per tanggal')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/shu.css') }}">
<link rel="stylesheet" href="{{ asset('css/pages/pembukuan.css') }}">
@endpush

@section('content')
@php use App\Support\Rp; @endphp
<div class="dashboard-page">
    @include('admin.pembukuan._head', ['active' => 'neraca'])

    <form method="GET" class="pb-filters">
        <div class="form-group"><label class="form-label">Per tanggal</label><input type="date" name="as_of" value="{{ $asOf }}" class="form-control"></div>
        <button class="btn btn-outline">Tampilkan</button>
        <button type="button" class="btn btn-outline no-print" onclick="window.print()">Cetak</button>
        <span class="badge {{ $n['balanced'] ? 'pb-badge-ok' : 'pb-badge-bad' }}" style="padding:8px 12px">
            {{ $n['balanced'] ? 'Neraca balance' : 'Neraca tidak balance, selisih ' . Rp::fmt($n['selisih']) }}</span>
    </form>

    <div style="text-align:center;margin-bottom:12px">
        <div style="font-weight:800;font-size:1.05rem">NERACA</div>
        <div class="pb-muted">Koperasi Karyawan &quot;Tirto Langgeng&quot; &middot; per {{ \Carbon\Carbon::parse($asOf)->translatedFormat('d F Y') }}</div>
    </div>

    <div class="pb-grid-2">
        @foreach([['AKTIVA', $n['aktiva'], $n['total_aktiva'], 'TOTAL AKTIVA'], ['PASIVA', $n['pasiva'], $n['total_pasiva'], 'TOTAL PASIVA']] as [$title, $sections, $total, $totalLabel])
        <div class="card"><div class="card-header"><span class="card-title">{{ $title }}</span></div>
        <div class="card-body">
            <table class="pb-table">
                @foreach($sections as $sec)
                    <tr class="sec"><td colspan="2">{{ $sec['title'] }}</td></tr>
                    @foreach($sec['lines'] as $line)
                        <tr><td class="indent">{{ $line['label'] }}</td><td class="num">{{ Rp::num($line['amount']) }}</td></tr>
                    @endforeach
                    <tr class="sub"><td class="indent">Sub jumlah</td><td class="num">{{ Rp::num($sec['subtotal']) }}</td></tr>
                @endforeach
                <tr class="tot"><td>{{ $totalLabel }}</td><td class="num">{{ Rp::fmt($total) }}</td></tr>
            </table>
        </div></div>
        @endforeach
    </div>
    <p class="pb-muted" style="font-size:.78rem;margin-top:12px">Pendapatan jasa diakui saat diterima. &quot;SHU Tahun Berjalan&quot; = pendapatan dikurangi beban yang belum ditutup; setelah tutup buku, nilainya pindah ke SHU yg harus dibagi, cadangan, dan dana-dana.</p>
</div>
@endsection
