@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

@php
    $totalPrincipal   = $loan->principal;
    $totalInterest    = $loan->total_interest;
    $totalPayable     = $loan->total_payable;

    $totalPaid        = $loan->installments->sum(fn($i) => $i->getPaidTotal());
    $totalPenalty     = $loan->installments->sum('penalty_amount');

    $progress = $totalPayable > 0
        ? ($totalPaid / $totalPayable) * 100
        : 0;

    $monthlyInstallment = $loan->tenor_months > 0
        ? $totalPayable / $loan->tenor_months
        : 0;
@endphp

{{-- ================= HEADER ================= --}}
<div class="flex flex-col md:flex-row md:items-center md:justify-between mb-10 gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">
            Detail Pinjaman #{{ $loan->id }}
        </h1>
        <p class="text-gray-500 mt-1">
            Anggota:
            <span class="font-semibold text-gray-700">
                {{ $loan->user?->name ?? '-' }}
            </span>
        </p>
    </div>

    <div class="flex gap-2 flex-wrap">
        <a href="{{ route('admin.loans.index') }}"
           class="px-4 py-2 bg-gray-100 hover:bg-gray-200 rounded-xl text-sm">
            ← Kembali
        </a>

        <a href="{{ route('admin.loans.print', $loan) }}"
           class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm shadow">
            Cetak
        </a>

        @if($loan->status === 'active')
            <a href="{{ route('admin.loans.payment', $loan) }}"
               class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-xl text-sm shadow">
                Pembayaran
            </a>
        @endif
    </div>
</div>

{{-- ================= INFO KEUANGAN ================= --}}
<div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-10">

    <div class="bg-white p-6 rounded-2xl shadow">
        <p class="text-sm text-gray-500">Pokok Pinjaman</p>
        <p class="text-2xl font-bold mt-1">
            Rp {{ number_format($totalPrincipal, 0, ',', '.') }}
        </p>
    </div>

    <div class="bg-white p-6 rounded-2xl shadow">
        <p class="text-sm text-gray-500">Total Bunga</p>
        <p class="text-2xl font-bold mt-1 text-orange-600">
            Rp {{ number_format($totalInterest, 0, ',', '.') }}
        </p>
    </div>

    <div class="bg-white p-6 rounded-2xl shadow">
        <p class="text-sm text-gray-500">Total Tagihan</p>
        <p class="text-2xl font-bold mt-1 text-indigo-600">
            Rp {{ number_format($totalPayable, 0, ',', '.') }}
        </p>
    </div>

    <div class="bg-white p-6 rounded-2xl shadow">
        <p class="text-sm text-gray-500">Cicilan per Bulan</p>
        <p class="text-2xl font-bold mt-1 text-green-600">
            Rp {{ number_format($monthlyInstallment, 0, ',', '.') }}
        </p>
    </div>
</div>

{{-- ================= PENJELASAN BUNGA ================= --}}
<div class="bg-blue-50 border border-blue-100 rounded-2xl p-6 mb-10">
    <h3 class="text-lg font-semibold text-blue-800 mb-3">
        Keterangan Perhitungan
    </h3>

    <div class="text-sm text-blue-900 space-y-2">
        <p>
            Pinjaman sebesar 
            <strong>Rp {{ number_format($totalPrincipal, 0, ',', '.') }}</strong>
            dengan bunga 
            <strong>{{ $loan->interest_rate }}%</strong>
            selama 
            <strong>{{ $loan->tenor_months }} bulan</strong>.
        </p>

        <p>
            Total bunga yang dikenakan adalah 
            <strong>Rp {{ number_format($totalInterest, 0, ',', '.') }}</strong>.
        </p>

        <p>
            Sehingga total yang harus dibayarkan menjadi 
            <strong>Rp {{ number_format($totalPayable, 0, ',', '.') }}</strong>.
        </p>
    </div>
</div>

{{-- ================= PROGRESS PEMBAYARAN ================= --}}
<div class="bg-white rounded-2xl shadow p-6 mb-10">
    <div class="flex justify-between text-sm text-gray-600 mb-2">
        <span>Progress Pembayaran</span>
        <span>{{ number_format($progress, 1) }}%</span>
    </div>

    <div class="w-full bg-gray-200 rounded-full h-3">
        <div class="bg-green-500 h-3 rounded-full transition-all duration-500"
             style="width: {{ min($progress, 100) }}%">
        </div>
    </div>

    <div class="mt-4 text-sm text-gray-600">
        Sudah dibayar:
        <strong>Rp {{ number_format($totalPaid, 0, ',', '.') }}</strong>
        | Denda:
        <strong class="text-red-600">
            Rp {{ number_format($totalPenalty, 0, ',', '.') }}
        </strong>
    </div>
</div>

{{-- ================= TABEL ANGSURAN ================= --}}
<div class="bg-white rounded-2xl shadow overflow-hidden">
    <div class="p-6 border-b">
        <h2 class="text-lg font-semibold text-gray-700">
            Daftar Angsuran
        </h2>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                <tr>
                    <th class="p-4 text-left">#</th>
                    <th class="p-4 text-left">Jatuh Tempo</th>
                    <th class="p-4 text-left">Pokok</th>
                    <th class="p-4 text-left">Bunga</th>
                    <th class="p-4 text-left">Total</th>
                    <th class="p-4 text-left">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($loan->installments as $i)
                    <tr class="hover:bg-gray-50 transition">
                        <td class="p-4 font-semibold">
                            {{ $i->installment_number }}
                        </td>

                        <td class="p-4">
                            {{ $i->due_date?->format('d M Y') }}
                        </td>

                        <td class="p-4">
                            Rp {{ number_format($i->principal_amount, 0, ',', '.') }}
                        </td>

                        <td class="p-4 text-orange-600">
                            Rp {{ number_format($i->interest_amount, 0, ',', '.') }}
                        </td>

                        <td class="p-4 font-semibold">
                            Rp {{ number_format($i->total_amount, 0, ',', '.') }}
                        </td>

                        <td class="p-4">
                            @if($i->isPaid())
                                <span class="px-3 py-1 text-xs bg-green-100 text-green-700 rounded-full">
                                    Lunas
                                </span>
                            @elseif($i->isOverdue())
                                <span class="px-3 py-1 text-xs bg-red-100 text-red-700 rounded-full">
                                    Menunggak
                                </span>
                            @else
                                <span class="px-3 py-1 text-xs bg-yellow-100 text-yellow-700 rounded-full">
                                    Belum Bayar
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="p-6 text-center text-gray-500">
                            Tidak ada data angsuran.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

</div>
@endsection