@extends('layouts.app')
@section('title', 'Jurnal ' . $journal->number)
@section('page-title', 'Pembukuan')
@section('breadcrumb', 'Detail jurnal')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/shu.css') }}">
<link rel="stylesheet" href="{{ asset('css/pages/pembukuan.css') }}">
@endpush

@section('content')
@php use App\Support\Rp; use App\Models\Journal; @endphp
<div class="dashboard-page">
    @include('admin.pembukuan._head', ['active' => 'jurnal'])

    <div class="card animate-fadeinup">
        <div class="card-header">
            <span class="card-title pb-mono">{{ $journal->number }}</span>
            <span>
                @if($reversed)<span class="badge badge-warning">Sudah dibalik</span>@endif
                @if($journal->reversal_of)<span class="badge badge-secondary">Jurnal pembalik</span>@endif
            </span>
        </div>
        <div class="card-body">
            <table class="pb-table" style="margin-bottom:14px">
                <tr><td class="pb-muted" style="width:160px">Tanggal</td><td>{{ $journal->date->format('d M Y') }}</td></tr>
                <tr><td class="pb-muted">Jenis</td><td>{{ Journal::TYPES[$journal->type] ?? $journal->type }}</td></tr>
                <tr><td class="pb-muted">Keterangan</td><td>{{ $journal->description }}</td></tr>
                <tr><td class="pb-muted">Dicatat oleh</td><td>{{ $journal->creator?->name ?? 'Sistem' }} &middot; {{ $journal->created_at->format('d M Y H:i') }}</td></tr>
                @if($reversalOf)<tr><td class="pb-muted">Membalik</td><td><a class="pb-mono" href="{{ route('admin.pembukuan.show', $reversalOf) }}">{{ $reversalOf->number }}</a></td></tr>@endif
            </table>

            <table class="pb-table">
                <thead><tr><th>Akun</th><th>Memo</th><th class="num">Debit</th><th class="num">Kredit</th></tr></thead>
                <tbody>
                @foreach($journal->lines as $l)
                    <tr><td class="{{ $l->credit > 0 ? 'indent' : '' }}"><span class="pb-mono">{{ $l->account->code }}</span> {{ $l->account->name }}</td>
                        <td class="pb-muted">{{ $l->memo }}</td>
                        <td class="num">{{ $l->debit ? Rp::fmt($l->debit) : '' }}</td><td class="num">{{ $l->credit ? Rp::fmt($l->credit) : '' }}</td></tr>
                @endforeach
                <tr class="sub"><td colspan="2">Jumlah</td><td class="num">{{ Rp::fmt($journal->lines->sum('debit')) }}</td><td class="num">{{ Rp::fmt($journal->lines->sum('credit')) }}</td></tr>
                </tbody>
            </table>
        </div>
        @if(! $reversed && ! $journal->reversal_of)
        <form method="POST" action="{{ route('admin.pembukuan.reverse', $journal) }}" class="pb-filters no-print" style="padding:0 20px 20px"
              onsubmit="return confirm('Buat jurnal pembalik untuk {{ $journal->number }}?')">
            @csrf
            <div class="form-group" style="min-width:300px"><label class="form-label">Alasan pembalikan</label>
                <input type="text" name="reason" class="form-control" maxlength="150" required placeholder="mis. salah akun"></div>
            <button class="btn btn-outline">Balik Jurnal</button>
        </form>
        @endif
    </div>
    <div style="margin-top:12px"><a href="{{ route('admin.pembukuan.jurnal') }}" class="btn btn-outline btn-sm">&laquo; Daftar jurnal</a></div>
</div>
@endsection
