@php use App\Support\Rp; @endphp
<div class="data-table-wrapper"><table class="data-table compact">
    <thead><tr>
        <th>Tanggal</th>@if($showLoan)<th>Pinjaman</th>@endif<th>Jenis</th><th>Metode</th>
        <th class="num">Nominal</th><th>Dialokasikan ke</th><th>Diproses oleh</th>
    </tr></thead>
    <tbody>
    @forelse($rows as $p)
        <tr>
            <td>{{ $p['date']?->format('d M Y H:i') }}</td>
            @if($showLoan)<td>#{{ $p['loan_id'] }}</td>@endif
            <td><span class="badge {{ $p['type']==='early_settlement' ? 'badge-primary' : 'badge-info' }}">{{ $payLabel[$p['type']] ?? $p['type'] }}</span></td>
            <td>{{ $p['method'] ? ucfirst($p['method']) : '-' }}</td>
            <td class="num"><b>{{ Rp::num($p['amount']) }}</b></td>
            <td class="alloc">
                @forelse($p['allocations'] as $a)
                    <span class="chip">Ke-{{ $a['no'] }}: jasa {{ Rp::num($a['interest']) }} + pokok {{ Rp::num($a['principal']) }}</span>
                @empty <span style="color:var(--text-muted)">-</span> @endforelse
            </td>
            <td>{{ $p['by'] ?? '-' }}</td>
        </tr>
    @empty
        <tr class="empty-row"><td colspan="{{ $showLoan ? 7 : 6 }}">Belum ada pembayaran.</td></tr>
    @endforelse
    </tbody>
</table></div>
