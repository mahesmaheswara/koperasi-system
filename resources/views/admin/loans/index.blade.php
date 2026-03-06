@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6">

    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Loan Management</h1>

        <div class="flex space-x-2">
            <a href="{{ route('admin.loans.create') }}"
               class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                + Create Loan
            </a>

            <a href="{{ route('admin.loans.index') }}"
               class="px-4 py-2 bg-gray-200 rounded-lg hover:bg-gray-300">
                Refresh
            </a>
        </div>
    </div>

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <table class="min-w-full border-collapse">
            <thead class="bg-gray-100">
                <tr>
                    <th class="text-left p-3">#</th>
                    <th class="text-left p-3">Member</th>
                    <th class="text-left p-3">Principal</th>
                    <th class="text-left p-3">Remaining</th>
                    <th class="text-left p-3">Tenor</th>
                    <th class="text-left p-3">Status</th>
                    <th class="text-right p-3">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($loans as $loan)
                    <tr class="border-t hover:bg-gray-50">
                        <td class="p-3">{{ $loan->id }}</td>

                        <td class="p-3">
                            {{ $loan->user?->name ?? '-' }}
                        </td>

                        <td class="p-3">
                            Rp {{ number_format($loan->principal, 0, ',', '.') }}
                        </td>

                        <td class="p-3">
                            Rp {{ number_format($loan->remaining_principal, 0, ',', '.') }}
                        </td>

                        <td class="p-3">
                            {{ $loan->tenor_months }} bulan
                        </td>

                        <td class="p-3">
                            @php
                                $statusColor = match($loan->status) {
                                    'pending' => 'bg-yellow-100 text-yellow-800',
                                    'active' => 'bg-blue-100 text-blue-800',
                                    'completed' => 'bg-green-100 text-green-800',
                                    'overdue' => 'bg-red-100 text-red-800',
                                    default => 'bg-gray-100 text-gray-700',
                                };
                            @endphp

                            <span class="px-2 py-1 rounded text-sm {{ $statusColor }}">
                                {{ ucfirst($loan->status) }}
                            </span>
                        </td>

                        <td class="p-3 text-right space-x-2">

                            <a href="{{ route('admin.loans.show', $loan) }}"
                               class="px-3 py-1 bg-indigo-500 text-white rounded hover:bg-indigo-600 text-sm">
                                View
                            </a>

                            @if($loan->status === 'pending')
                                <form action="{{ route('loans.approve', $loan) }}"
                                      method="POST"
                                      class="inline">
                                    @csrf
                                    <button type="submit"
                                            class="px-3 py-1 bg-green-500 text-white rounded hover:bg-green-600 text-sm">
                                        Approve
                                    </button>
                                </form>
                            @endif

                            <form action="{{ route('admin.loans.destroy', $loan) }}"
                                  method="POST"
                                  class="inline"
                                  onsubmit="return confirm('Are you sure you want to delete this loan?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="px-3 py-1 bg-red-500 text-white rounded hover:bg-red-600 text-sm">
                                    Delete
                                </button>
                            </form>

                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-6 text-center text-gray-500">
                            No loan data available.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $loans->links() }}
    </div>

</div>
@endsection