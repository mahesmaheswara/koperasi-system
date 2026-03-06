<div class="bg-white shadow rounded-lg overflow-hidden mb-8">

    <div class="px-4 py-3 border-b font-semibold">
        Payment History
    </div>

    <table class="min-w-full">
        <thead class="bg-gray-100">
            <tr>
                <th class="text-left p-3">#</th>
                <th class="text-left p-3">Date</th>
                <th class="text-left p-3">Installment</th>
                <th class="text-left p-3">Amount</th>
                <th class="text-left p-3">Method</th>
                <th class="text-left p-3">Recorded By</th>
            </tr>
        </thead>
        <tbody>

            @php
                $payments = $loan->payments()->latest()->get();
            @endphp

            @forelse($payments as $payment)

                <tr class="border-t hover:bg-gray-50">

                    <td class="p-3">
                        {{ $loop->iteration }}
                    </td>

                    <td class="p-3">
                        {{ $payment->created_at->format('d M Y H:i') }}
                    </td>

                    <td class="p-3">
                        #{{ $payment->loan_installment_id }}
                    </td>

                    <td class="p-3">
                        Rp {{ number_format($payment->amount, 0, ',', '.') }}
                    </td>

                    <td class="p-3 capitalize">
                        {{ $payment->payment_method }}
                    </td>

                    <td class="p-3">
                        {{ $payment->createdBy->name ?? '-' }}
                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="6" class="p-6 text-center text-gray-500">
                        No payment history available.
                    </td>
                </tr>

            @endforelse

        </tbody>
    </table>

</div>