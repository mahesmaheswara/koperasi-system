@extends('layouts.app')
@section('title', 'PHU ' . $year)
@section('page-title', 'Pembukuan')
@section('breadcrumb', 'Perhitungan Hasil Usaha dan pembagian SHU')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/shu.css') }}">
<link rel="stylesheet" href="{{ asset('css/pages/pembukuan.css') }}">
@endpush

@section('content')
@php use App\Support\Rp; $closed = $fy?->isClosed(); $laba = $phu['laba_bersih_buku']; @endphp
<div class="dashboard-page">
    @include('admin.pembukuan._head', ['active' => 'laba-rugi'])

    <form method="GET" class="pb-filters">
        <div class="form-group"><label class="form-label">Tahun</label>
            <input type="number" name="year" value="{{ $year }}" min="2000" max="2100" class="form-control" style="width:110px"></div>
        <button class="btn btn-outline">Tampilkan</button>
        <button type="button" class="btn btn-outline no-print" onclick="window.print()">Cetak</button>
        <span class="badge {{ $closed ? 'badge-secondary' : 'badge-success' }}" style="padding:8px 12px">{{ $closed ? 'Tahun buku ditutup' : 'Tahun buku terbuka' }}</span>
    </form>

    <div class="pb-grid-2">
        <div class="card"><div class="card-header"><span class="card-title">Perhitungan Hasil Usaha {{ $year }}</span></div>
        <div class="card-body">
            <table class="pb-table">
                <tr class="sec"><td colspan="2">I. PENDAPATAN</td></tr>
                @foreach($phu['pendapatan']['lines'] as $l)<tr><td class="indent">{{ $l['label'] }}</td><td class="num">{{ Rp::num($l['amount']) }}</td></tr>@endforeach
                <tr class="sub"><td class="indent">Jumlah pendapatan</td><td class="num">{{ Rp::num($phu['pendapatan']['total']) }}</td></tr>

                <tr class="sec"><td colspan="2">II. PAJAK PENGHASILAN (PPh)</td></tr>
                @foreach($phu['pajak']['lines'] as $l)<tr><td class="indent">{{ $l['label'] }}</td><td class="num">{{ Rp::num($l['amount']) }}</td></tr>@endforeach
                <tr class="sub"><td class="indent">Laba setelah pajak</td><td class="num">{{ Rp::num($phu['laba_setelah_pajak']) }}</td></tr>

                <tr class="sec"><td colspan="2">III. BEBAN KELANCARAN USAHA</td></tr>
                @foreach($phu['beban']['lines'] as $l)<tr><td class="indent">{{ $l['label'] }}</td><td class="num">{{ Rp::num($l['amount']) }}</td></tr>@endforeach
                <tr class="sub"><td class="indent">Laba kotor</td><td class="num">{{ Rp::num($phu['laba_kotor']) }}</td></tr>

                <tr class="sec"><td colspan="2">IV. BIAYA-BIAYA RAT</td></tr>
                @foreach($phu['rat']['lines'] as $l)<tr><td class="indent">{{ $l['label'] }}</td><td class="num">{{ Rp::num($l['amount']) }}</td></tr>@endforeach
                <tr class="tot"><td>LABA BERSIH</td><td class="num">{{ Rp::fmt($laba) }}</td></tr>
            </table>
            @if($phu['akun_lain'] !== 0)
                <div class="pb-flash error" style="margin-top:10px">Ada akun pendapatan/beban di luar tata letak sebesar {{ Rp::fmt($phu['akun_lain']) }}; laba bersih di atas memakai angka buku besar.</div>
            @endif
        </div></div>

        <div>
            <div class="card"><div class="card-header"><span class="card-title">V. Pembagian SHU</span></div>
            <div class="card-body">
                <table class="pb-table">
                    <tr><td>Dibagikan kepada anggota bertransaksi (USP)</td><td class="num">{{ $phu['pembagian']['anggota']['pct'] }}%</td><td class="num">{{ Rp::fmt($phu['pembagian']['anggota']['amount']) }}</td></tr>
                    <tr><td>Disetorkan ke Unit Induk</td><td class="num">{{ $phu['pembagian']['induk']['pct'] }}%</td><td class="num">{{ Rp::fmt($phu['pembagian']['induk']['amount']) }}</td></tr>
                    <tr><td>Cadangan modal</td><td class="num">{{ $phu['pembagian']['cadangan']['pct'] }}%</td><td class="num">{{ Rp::fmt($phu['pembagian']['cadangan']['amount']) }}</td></tr>
                    <tr><td>Dana pengurus &amp; karyawan</td><td class="num">{{ $phu['pembagian']['pengurus']['pct'] }}%</td><td class="num">{{ Rp::fmt($phu['pembagian']['pengurus']['amount']) }}</td></tr>
                    <tr class="tot"><td colspan="2">Jumlah</td><td class="num">{{ Rp::fmt($phu['pembagian']['total']) }}</td></tr>
                </table>
                <p class="pb-muted" style="font-size:.78rem;margin-top:8px">Persentase diatur di <span class="pb-mono">config/koperasi.php</span> (mengikuti workbook RAT). Sisa pembulatan masuk cadangan.</p>
            </div></div>

            <div class="card" style="margin-top:16px"><div class="card-header"><span class="card-title">Tutup Buku &amp; SHU</span></div>
            <div class="card-body no-print">
                <ol style="padding-left:18px;font-size:.85rem;line-height:1.7;margin:0 0 12px">
                    <li>Pastikan <a href="{{ route('admin.pembukuan.rekonsiliasi') }}">rekonsiliasi</a> cocok dan seluruh biaya tahun {{ $year }} sudah dicatat.</li>
                    <li>Tutup buku: pendapatan &amp; beban dinolkan, laba bersih dibagi ke pos SHU, tahun terkunci.</li>
                    <li>Buat periode SHU {{ $year }}, klik <b>Ambil dari Pembukuan</b>, lalu kalkulasi dan distribusikan.</li>
                </ol>
                @if($closed)
                    <form method="POST" action="{{ route('admin.pembukuan.buka') }}" onsubmit="return confirm('Buka kembali tahun buku {{ $year }}? Jurnal penutup akan dibalik.')" style="display:inline">
                        @csrf <input type="hidden" name="year" value="{{ $year }}">
                        <button class="btn btn-outline">Buka Kembali Tahun Buku</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.pembukuan.tutup') }}" onsubmit="return confirm('Tutup buku tahun {{ $year }}? Setelah ditutup, jurnal bertanggal {{ $year }} ditolak.')" style="display:inline">
                        @csrf <input type="hidden" name="year" value="{{ $year }}">
                        <button class="btn btn-primary">Tutup Buku {{ $year }}</button>
                    </form>
                @endif
                @if($shuPeriod)
                    <a href="{{ route('admin.shu.show', $shuPeriod) }}" class="btn btn-outline" style="margin-left:6px">Buka SHU {{ $year }}</a>
                @else
                    <a href="{{ route('admin.shu.create') }}" class="btn btn-outline" style="margin-left:6px">Buat Periode SHU</a>
                @endif
            </div></div>
        </div>
    </div>
</div>
@endsection
