<form method="POST" action="{{ route('admin.loans.payment.store', $loan->id) }}">
    @csrf

    <div class="mb-4">
        <label class="block text-sm font-medium mb-1">Pilih Angsuran</label>
        <select name="installment_id" class="w-full border rounded-lg p-2">
            @foreach($loan->installments->where('status','!=','paid') as $i)
                <option value="{{ $i->id }}">
                    Angsuran #{{ $i->installment_number }} 
                    - Rp {{ number_format($i->total_amount,0,',','.') }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="mb-4">
        <label class="block text-sm font-medium mb-1">Nominal Bayar</label>
        <input type="number" name="amount"
               class="w-full border rounded-lg p-2"
               required>
    </div>

    <button type="submit"
            class="px-4 py-2 bg-green-600 text-white rounded-lg">
        Simpan Pembayaran
    </button>
</form>