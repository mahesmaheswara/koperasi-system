@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6 max-w-3xl">

    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Create Loan</h1>

        <a href="{{ route('admin.loans.index') }}"
           class="px-4 py-2 bg-gray-200 rounded-lg hover:bg-gray-300">
            Back
        </a>
    </div>

    <div class="bg-white shadow rounded-lg p-6">

        <form action="{{ route('admin.loans.store') }}" method="POST" class="space-y-6">
            @csrf

            {{-- MEMBER --}}
            <div>
                <label class="block mb-1 font-medium">Member</label>
                <select name="user_id"
                        class="w-full border rounded px-3 py-2 @error('user_id') border-red-500 @enderror"
                        required>
                    <option value="">-- Select Member --</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}"
                            {{ old('user_id') == $user->id ? 'selected' : '' }}>
                            {{ $user->name }}
                        </option>
                    @endforeach
                </select>
                @error('user_id')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- PRINCIPAL --}}
            <div>
                <label class="block mb-1 font-medium">Principal Amount</label>
                <input type="number"
                       name="principal"
                       step="0.01"
                       min="1"
                       value="{{ old('principal') }}"
                       class="w-full border rounded px-3 py-2 @error('principal') border-red-500 @enderror"
                       required>
                @error('principal')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- TENOR --}}
            <div>
                <label class="block mb-1 font-medium">Tenor (Months)</label>
                <input type="number"
                       name="tenor_months"
                       min="1"
                       value="{{ old('tenor_months') }}"
                       class="w-full border rounded px-3 py-2 @error('tenor_months') border-red-500 @enderror"
                       required>
                @error('tenor_months')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- INTEREST RATE --}}
            <div>
                <label class="block mb-1 font-medium">Interest Rate (%)</label>
                <input type="number"
                       name="interest_rate"
                       step="0.01"
                       min="0"
                       value="{{ old('interest_rate') }}"
                       class="w-full border rounded px-3 py-2 @error('interest_rate') border-red-500 @enderror"
                       required>
                @error('interest_rate')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- SUBMIT --}}
            <div class="pt-4">
                <button type="submit"
                        class="px-6 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700">
                    Create Loan
                </button>
            </div>

        </form>

    </div>

</div>
@endsection