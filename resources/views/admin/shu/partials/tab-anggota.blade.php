@php use App\Support\Rp; $rows = $insight['members']; $st = $insight['stats']; @endphp
<div class="card">
    <div class="card-header">
        <span class="card-title">Analisis SHU per anggota</span>
        <span class="badge badge-secondary" id="distTotal">{{ count($rows) }} anggota</span>
    </div>
    <div class="card-body">
        <div class="toolbar">
            <input type="search" id="mSearch" class="form-control" placeholder="Cari nama atau email..." style="max-width:260px">
            <select id="mSort" class="form-control" style="max-width:200px">
                <option value="rank">Urut: peringkat SHU</option><option value="name">Urut: nama</option>
                <option value="simpanan">Urut: simpanan</option><option value="pinjaman">Urut: jasa terbayar</option>
                <option value="net">Urut: SHU bersih</option>
            </select>
            <select id="mStatus" class="form-control" style="max-width:170px">
                <option value="">Semua status</option><option value="paid">Dibayar</option><option value="pending">Belum dibayar</option><option value="zero">SHU nol</option>
            </select>
            <span class="toolbar-info" id="mInfo"></span>
        </div>
        <div class="data-table-wrapper">
            <table class="data-table compact" id="mTable">
                <thead><tr>
                    <th>#</th><th>Anggota</th><th class="num">Simpanan</th><th class="num">Jasa terbayar</th>
                    <th class="num">Bobot modal</th><th class="num">Bobot usaha</th>
                    <th class="num">SHU modal</th><th class="num">SHU usaha</th><th class="num">Bruto</th>
                    <th class="num">PPh</th><th class="num">Bersih</th><th class="num">Porsi</th><th>Status</th><th></th>
                </tr></thead>
                <tbody>
                @forelse($rows as $r)
                    <tr data-name="{{ strtolower($r['name'].' '.$r['email']) }}" data-rank="{{ $r['rank'] }}" data-simpanan="{{ $r['simpanan'] }}"
                        data-pinjaman="{{ $r['pinjaman'] }}" data-net="{{ $r['net'] }}" data-title="{{ strtolower($r['name']) }}"
                        data-status="{{ $r['gross'] <= 0 ? 'zero' : ($r['status'] === 'paid' ? 'paid' : 'pending') }}">
                        <td>{{ $r['rank'] }}</td>
                        <td><a href="/admin/anggota/{{ $r['user_id'] }}#shu" class="lnk">{{ $r['name'] }}</a><div class="sub">{{ $r['email'] }}</div></td>
                        <td class="num">{{ Rp::num($r['simpanan']) }}</td><td class="num">{{ Rp::num($r['pinjaman']) }}</td>
                        <td class="num">{{ rtrim(rtrim(number_format($r['bobot_modal'], 4, ',', '.'), '0'), ',') }}%</td>
                        <td class="num">{{ rtrim(rtrim(number_format($r['bobot_usaha'], 4, ',', '.'), '0'), ',') }}%</td>
                        <td class="num">{{ Rp::num($r['shu_modal']) }}</td><td class="num">{{ Rp::num($r['shu_usaha']) }}</td>
                        <td class="num"><b>{{ Rp::num($r['gross']) }}</b></td>
                        <td class="num neg">{{ Rp::num($r['pph']) }}</td>
                        <td class="num pos"><b>{{ Rp::num($r['net']) }}</b></td>
                        <td class="num">{{ number_format($r['share'], 2, ',', '.') }}%</td>
                        <td>
                            @if($r['gross'] <= 0)<span class="badge badge-secondary">Nol</span>
                            @elseif($r['status'] === 'paid')<span class="badge badge-success" title="{{ $r['paid_method'] }} {{ $r['paid_at']?->format('d M Y') }}">Dibayar</span>
                            @else<span class="badge badge-warning">Belum</span>@endif
                        </td>
                        <td>@if($period->isDistributed() && $r['gross'] > 0)<a href="{{ route('admin.shu.slip', [$period, $r['id']]) }}" target="_blank" class="btn btn-outline btn-sm">Slip</a>@endif</td>
                    </tr>
                @empty
                    <tr class="empty-row"><td colspan="14">Belum ada data distribusi. Kalkulasi terlebih dahulu.</td></tr>
                @endforelse
                </tbody>
                @if(count($rows))
                <tfoot><tr>
                    <td colspan="8"><b>Total</b></td><td class="num"><b>{{ Rp::fmt($st['sum_gross']) }}</b></td>
                    <td class="num neg"><b>{{ Rp::fmt($st['sum_pph']) }}</b></td><td class="num pos"><b>{{ Rp::fmt($st['sum_net']) }}</b></td><td colspan="3"></td>
                </tr></tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
