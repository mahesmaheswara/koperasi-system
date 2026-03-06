<div class="bg-white shadow rounded-lg overflow-hidden mb-8">

    <div class="px-4 py-3 border-b font-semibold">
        Installments
    </div>

    <table class="min-w-full">
        <thead class="bg-gray-100">
            <tr>
                <th class="text-left p-3">#</th>
                <th class="text-left p-3">Due Date</th>
                <th class="text-left p-3">Amount</th>
                <th class="text-left p-3">Penalty</th>
                <th class="text-left p-3">Paid</th>
                <th class="text-left p-3">Remaining</th>
                <th class="text-left p-3">Status</th>
                <th class="text-right p-3">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($loan->installments as $installment)

                @php
                    $paid = $installment->payments->sum('amount');
                    $remaining = $installment->getRemainingTotal();
                @endphp

                <tr class="border-t hover:bg-gray-50">

                    <td class="p-3">
                        {{ $loop->iteration }}
                    </td>

                    <td class="p-3">
                        {{ $installment->due_date->format('d M Y') }}
                    </td>

                    <td class="p-3">
                        Rp {{ number_format($installment->amount, 0, ',', '.') }}
                    </td>

                    <td class="p-3">
                        Rp {{ number_format($installment->penalty_amount ?? 0, 0, ',', '.') }}
                    </td>

                    <td class="p-3">
                        Rp {{ number_format($paid, 0, ',', '.') }}
                    </td>

                    <td class="p-3">
                        Rp {{ number_format($remaining, 0, ',', '.') }}
                    </td>

                    <td class="p-3 capitalize">
                        <span class="px-2 py-1 rounded text-sm
                            @if($installment->status === 'pending') bg-gray-100 text-gray-700
                            @elseif($installment->status === 'overdue') bg-red-100 text-red-800
                            @elseif($installment->status === 'paid') bg-green-100 text-green-800
                            @else bg-blue-100 text-blue-800
                            @endif
                        ">
                            {{ $installment->status }}
                        </span>
                    </td>

                    <td class="p-3 text-right">

                        @if(!$installment->isPaid() && $loan->status === 'active')

                            <form action="{{ route('admin.installments.pay', $installment->id) }}"
                                  method="POST"
                                  class="flex justify-end gap-2">
                                @csrf

                                <input type="number"
                                       name="amount"
                                       step="0.01"
                                       min="1"
                                       max="{{ $remaining }}"
                                       placeholder="Amount"
                                       class="border rounded px-2 py-1 w-28"
                                       required>

                                <select name="payment_method"
                                        class="border rounded px-2 py-1">
                                    <option value="cash">Cash</option>
                                    <option value="transfer">Transfer</option>
                                </select>

                                <button type="submit"
                                        class="px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700">
                                    Pay
                                </button>
                            </form>

                        @endif

                    </td>

                </tr>

            @empty
                <tr>
                    <td colspan="8" class="p-6 text-center text-gray-500">
                        No installment data available.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

</div>