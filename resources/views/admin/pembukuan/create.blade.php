@extends('layouts.app')
@section('title', 'Catat Jurnal')
@section('page-title', 'Pembukuan')
@section('breadcrumb', 'Catat kas masuk, kas keluar, atau jurnal umum')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/shu.css') }}">
<link rel="stylesheet" href="{{ asset('css/pages/pembukuan.css') }}">
@endpush

@section('content')
<div class="dashboard-page">
    @include('admin.pembukuan._head', ['active' => 'jurnal'])

    <form method="POST" action="{{ route('admin.pembukuan.store') }}" class="card animate-fadeinup" id="jurnalForm">
        @csrf
        <div class="card-header"><span class="card-title">Catat Transaksi</span></div>
        <div class="card-body">
            <div class="pb-filters">
                <div class="form-group"><label class="form-label" for="type">Jenis</label>
                    <select name="type" id="type" class="form-control">
                        @foreach($types as $k => $v)<option value="{{ $k }}" @selected(old('type', 'BKK') === $k)>{{ $v }}</option>@endforeach
                    </select></div>
                <div class="form-group"><label class="form-label" for="date">Tanggal</label>
                    <input type="date" name="date" id="date" class="form-control" value="{{ old('date', now()->toDateString()) }}" required></div>
                <div class="form-group" style="flex:1;min-width:260px"><label class="form-label" for="description">Keterangan</label>
                    <input type="text" name="description" id="description" class="form-control" maxlength="255" value="{{ old('description') }}" placeholder="mis. Pembelian ATK bulan Maret" required></div>
            </div>

            {{-- Kas masuk / keluar --}}
            <div id="simple">
                <div class="pb-filters">
                    <div class="form-group"><label class="form-label" for="cash">Kas / Bank</label>
                        <select name="cash" id="cash" class="form-control"><option value="kas">Kas</option><option value="bank">Bank</option></select></div>
                    <div class="form-group" style="min-width:300px"><label class="form-label" for="account">Akun lawan</label>
                        <select name="account" id="account" class="form-control"><option value="">- pilih akun -</option>
                            @foreach($accounts->whereNotIn('key', ['kas', 'bank']) as $a)
                                <option value="{{ $a->code }}" @selected(old('account') === $a->code)>{{ $a->code }} - {{ $a->name }}</option>
                            @endforeach
                        </select></div>
                    <div class="form-group"><label class="form-label" for="amount">Nominal (Rp)</label>
                        <input type="number" name="amount" id="amount" class="form-control" min="1" step="1" value="{{ old('amount') }}" placeholder="0"></div>
                </div>
                <div class="form-hint" id="simpleHint"></div>
            </div>

            {{-- Jurnal umum / saldo awal --}}
            <div id="multi" style="display:none">
                <table class="pb-table" id="lines">
                    <thead><tr><th style="width:46%">Akun</th><th class="num">Debit</th><th class="num">Kredit</th><th></th></tr></thead>
                    <tbody>
                    @php $old = old('lines', [[], []]); @endphp
                    @foreach($old as $i => $l)
                        <tr>
                            <td><select name="lines[{{ $i }}][account]" class="form-control"><option value="">- pilih akun -</option>
                                @foreach($accounts as $a)<option value="{{ $a->code }}" @selected(($l['account'] ?? '') === $a->code)>{{ $a->code }} - {{ $a->name }}</option>@endforeach
                            </select></td>
                            <td><input type="number" min="0" step="1" name="lines[{{ $i }}][debit]" class="form-control num js-d" value="{{ $l['debit'] ?? '' }}"></td>
                            <td><input type="number" min="0" step="1" name="lines[{{ $i }}][credit]" class="form-control num js-c" value="{{ $l['credit'] ?? '' }}"></td>
                            <td><button type="button" class="btn btn-outline btn-sm js-del">&times;</button></td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot><tr class="sub"><td><button type="button" class="btn btn-outline btn-sm" id="addRow">+ Baris</button></td>
                        <td class="num" id="sumD">0</td><td class="num" id="sumC">0</td><td id="diff" class="pb-muted"></td></tr></tfoot>
                </table>
                <div class="form-hint">Total debit harus sama dengan total kredit. Nominal rupiah bulat, tanpa desimal.</div>
            </div>
        </div>
        <div style="padding:0 20px 20px;display:flex;gap:10px">
            <button class="btn btn-primary">Simpan Jurnal</button>
            <a href="{{ route('admin.pembukuan.jurnal') }}" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const type = document.getElementById('type');
    const simple = document.getElementById('simple');
    const multi = document.getElementById('multi');
    const hint = document.getElementById('simpleHint');
    const tbody = document.querySelector('#lines tbody');

    function toggle() {
        const t = type.value, isSimple = (t === 'BKM' || t === 'BKK');
        simple.style.display = isSimple ? '' : 'none';
        multi.style.display = isSimple ? 'none' : '';
        hint.textContent = t === 'BKM' ? 'Kas/Bank bertambah (debit); akun lawan dikredit.' : (t === 'BKK' ? 'Kas/Bank berkurang (kredit); akun lawan didebit.' : '');
    }
    function totals() {
        let d = 0, c = 0;
        tbody.querySelectorAll('.js-d').forEach(i => d += parseInt(i.value || 0, 10));
        tbody.querySelectorAll('.js-c').forEach(i => c += parseInt(i.value || 0, 10));
        document.getElementById('sumD').textContent = d.toLocaleString('id-ID');
        document.getElementById('sumC').textContent = c.toLocaleString('id-ID');
        document.getElementById('diff').textContent = d === c ? (d > 0 ? 'seimbang' : '') : 'selisih ' + Math.abs(d - c).toLocaleString('id-ID');
    }
    document.getElementById('addRow').addEventListener('click', () => {
        const rows = tbody.querySelectorAll('tr');
        const clone = rows[0].cloneNode(true), n = rows.length;
        clone.querySelectorAll('select,input').forEach(el => { el.name = el.name.replace(/lines\[\d+\]/, 'lines[' + n + ']'); el.value = ''; });
        tbody.appendChild(clone);
    });
    tbody.addEventListener('click', e => { if (e.target.classList.contains('js-del') && tbody.querySelectorAll('tr').length > 2) { e.target.closest('tr').remove(); totals(); } });
    tbody.addEventListener('input', totals);
    type.addEventListener('change', toggle);
    toggle(); totals();
})();
</script>
@endpush
