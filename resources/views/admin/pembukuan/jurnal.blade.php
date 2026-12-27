@extends('layouts.app')
@section('title', 'Jurnal')
@section('page-title', 'Pembukuan')
@section('breadcrumb', 'Daftar jurnal')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/shu.css') }}">
<link rel="stylesheet" href="{{ asset('css/pages/pembukuan.css') }}">
@endpush

@section('content')
@php use App\Support\Rp; @endphp
<div class="dashboard-page">
    @include('admin.pembukuan._head', ['active' => 'jurnal'])

    <div class="page-header">
        <div><div class="page-header-title">Jurnal</div><div class="page-header-sub">Jurnal bersifat tetap; koreksi dilakukan dengan jurnal pembalik</div></div>
        <a href="{{ route('admin.pembukuan.create') }}" class="btn btn-primary">+ Catat Jurnal / Kas</a>
    </div>

    <form method="GET" class="pb-filters">
        <div class="form-group"><label class="form-label">Dari</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div class="form-group"><label class="form-label">Sampai</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        <div class="form-group"><label class="form-label">Jenis</label>
            <select name="type" class="form-control"><option value="">Semua</option>
                @foreach($types as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach
            </select></div>
        <div class="form-group"><label class="form-label">Cari</label><input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="No. / keterangan"></div>
        <button class="btn btn-outline">Terapkan</button>
    </form>

    <div class="card"><div class="card-body">
        <table class="pb-table">
            <thead><tr><th>No. Jurnal</th><th>Tanggal</th><th>Jenis</th><th>Keterangan</th><th class="num">Jumlah</th></tr></thead>
            <tbody>
            @forelse($journals as $j)
                <tr><td><a class="pb-mono" href="{{ route('admin.pembukuan.show', $j) }}">{{ $j->number }}</a></td>
                    <td>{{ $j->date->format('d M Y') }}</td>
                    <td><span class="badge badge-secondary">{{ $types[$j->type] ?? $j->type }}</span></td>
                    <td>{{ $j->description }}</td><td class="num">{{ Rp::fmt($j->total) }}</td></tr>
            @empty
                <tr><td colspan="5" class="pb-muted">Tidak ada jurnal.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="pb-pager">
            @if($journals->onFirstPage())<span>&laquo;</span>@else<a href="{{ $journals->previousPageUrl() }}">&laquo; Sebelumnya</a>@endif
            <span>Hal {{ $journals->currentPage() }} / {{ max($journals->lastPage(), 1) }} &middot; {{ number_format($journals->total(), 0, ',', '.') }} jurnal</span>
            @if($journals->hasMorePages())<a href="{{ $journals->nextPageUrl() }}">Berikutnya &raquo;</a>@endif
        </div>
    </div></div>
</div>
@endsection
