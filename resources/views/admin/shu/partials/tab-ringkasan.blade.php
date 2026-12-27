@php
    use App\Support\Rp;
    $f = $insight['flow']; $st = $insight['stats']; $cmp = $insight['compare'];
    $tot = max($f['total_income'], 1);
@endphp

{{-- Alur dana + pos --}}
<div class="shu-grid">
    <div class="card">
        <div class="card-header"><span class="card-title">Alur dana {{ $period->year }}</span></div>
        <div class="card-body">
            <div class="flow">
                <div class="flow-row"><span class="fl">Pendapatan jasa pinjaman</span><span class="fb"><i class="t-green" style="width:{{ round($f['jasa']/$tot*100) }}%"></i></span><span class="fv">{{ Rp::fmt($f['jasa']) }}</span></div>
                @foreach($f['other_incomes'] as $oi)
                    <div class="flow-row sub"><span class="fl">{{ $oi['label'] }}</span><span class="fb"><i class="t-green" style="width:{{ round($oi['amount']/$tot*100) }}%"></i></span><span class="fv">{{ Rp::fmt($oi['amount']) }}</span></div>
                @endforeach
                @if($f['lain'] > 0 && empty($f['other_incomes']))
                    <div class="flow-row"><span class="fl">Pendapatan lain</span><span class="fb"><i class="t-green" style="width:{{ round($f['lain']/$tot*100) }}%"></i></span><span class="fv">{{ Rp::fmt($f['lain']) }}</span></div>
                @endif
                <div class="flow-row total"><span class="fl">Total pendapatan</span><span class="fb"><i class="t-blue" style="width:100%"></i></span><span class="fv">{{ Rp::fmt($f['total_income']) }}</span></div>
                <div class="flow-row neg"><span class="fl">Biaya operasional & beban</span><span class="fb"><i class="t-red" style="width:{{ min(100, round($f['cost']/$tot*100)) }}%"></i></span><span class="fv">- {{ Rp::fmt($f['cost']) }}</span></div>
                <div class="flow-row total"><span class="fl">SHU kotor</span><span class="fb"><i class="t-green" style="width:{{ max(0, min(100, round($f['shu']/$tot*100))) }}%"></i></span><span class="fv">{{ Rp::fmt($f['shu']) }}</span></div>
            </div>
            <div class="flow-note">Biaya {{ $f['cost_ratio'] }}% dari pendapatan · margin SHU {{ $f['margin'] }}%</div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><span class="card-title">Pembagian SHU ke pos-pos</span>
            <span class="badge {{ abs($f['pct_sum']-100) < 0.005 ? 'badge-success' : 'badge-danger' }}">{{ $f['pct_sum'] }}%</span></div>
        <div class="card-body">
            <div class="stack">
                @foreach($f['pos'] as $x)
                    @if($x['pct'] > 0)<i class="t-{{ $x['tone'] }}" style="width:{{ $x['pct'] }}%" title="{{ $x['label'] }} {{ $x['pct'] }}%"></i>@endif
                @endforeach
            </div>
            <table class="mini">
                @foreach($f['pos'] as $x)
                    <tr><td><span class="dot t-{{ $x['tone'] }}"></span>{{ $x['label'] }}</td><td class="n">{{ $x['pct'] }}%</td><td class="n"><b>{{ Rp::fmt($x['amount']) }}</b></td></tr>
                @endforeach
                @if($f['unallocated'] != 0)
                    <tr class="warnrow"><td>Belum teralokasi (pembulatan / persentase)</td><td></td><td class="n">{{ Rp::fmt($f['unallocated']) }}</td></tr>
                @endif
                <tr class="tot"><td>Dana untuk anggota</td><td></td><td class="n">{{ Rp::fmt($f['member_pool']) }}</td></tr>
            </table>
            @if($f['mode'] === 'pools')<div class="flow-note">Pos mengikuti pembagian laba buku besar (PHU) dan setara dengan jurnal penutupan tahun.</div>@endif
        </div>
    </div>
</div>

{{-- Statistik penerima --}}
@if($st['members'] > 0)
<div class="kpi-row">
    <div class="kpi"><span>Penerima SHU</span><b>{{ $st['receiving'] }}</b><small>dari {{ $st['members'] }} anggota @if($st['zero']) · {{ $st['zero'] }} bobot nol @endif</small></div>
    <div class="kpi"><span>Rata-rata bruto</span><b>{{ Rp::fmt($st['avg_gross']) }}</b><small>Median {{ Rp::fmt($st['median_gross']) }}</small></div>
    <div class="kpi"><span>Tertinggi</span><b>{{ Rp::fmt($st['max_gross']) }}</b><small>Terendah {{ Rp::fmt($st['min_gross']) }}</small></div>
    <div class="kpi"><span>Konsentrasi 10% teratas</span><b>{{ $st['top10_share'] }}%</b><small>{{ $st['top10_count'] }} anggota · Gini {{ number_format($st['gini'], 3, ',', '.') }}</small></div>
    <div class="kpi"><span>Sisa pembulatan</span><b>{{ Rp::fmt($st['rounding']) }}</b><small>tetap di koperasi</small></div>
    <div class="kpi"><span>Status pembayaran</span><b>{{ $st['paid_count'] }}/{{ $st['members'] }}</b>
        <small>{{ Rp::fmt($st['paid_net']) }} dibayar · {{ Rp::fmt($st['pending_net']) }} tertunda</small></div>
</div>

<div class="shu-grid">
    <div class="card">
        <div class="card-header"><span class="card-title">Sebaran SHU bersih per anggota</span></div>
        <div class="card-body">
            @foreach($insight['histogram'] as $h)
                <div class="hist-row"><span class="hl">{{ $h['label'] }}</span><span class="hb"><i style="width:{{ $h['pct'] }}%"></i></span><span class="hv">{{ $h['count'] }}</span></div>
            @endforeach
            <div class="flow-note">Pembayaran: {{ $st['paid_pct'] }}% anggota sudah menerima.</div>
            <div class="progress"><i style="width:{{ $st['paid_pct'] }}%"></i></div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><span class="card-title">Banding tahun {{ $cmp['has'] ? $cmp['year'] : 'lalu' }}</span></div>
        <div class="card-body">
            @if($cmp['has'])
                <table class="mini cmp">
                    <tr><th></th><th class="n">{{ $period->year }}</th><th class="n">{{ $cmp['year'] }}</th><th class="n">Perubahan</th></tr>
                    @foreach($cmp['rows'] as $r)
                        @php $isCount = $r['label'] === 'Anggota penerima'; @endphp
                        <tr><td>{{ $r['label'] }}</td>
                            <td class="n">{{ $isCount ? $r['now'] : Rp::fmt($r['now']) }}</td>
                            <td class="n">{{ $isCount ? $r['before'] : Rp::fmt($r['before']) }}</td>
                            <td class="n {{ $r['delta'] > 0 ? 'up' : ($r['delta'] < 0 ? 'down' : '') }}">{{ $r['pct'] === null ? '-' : ($r['delta'] > 0 ? '+' : '') . number_format($r['pct'], 1, ',', '.') . '%' }}</td></tr>
                    @endforeach
                </table>
            @else
                <div class="empty-box">Belum ada periode SHU {{ $period->year - 1 }} sebagai pembanding.</div>
            @endif
        </div>
    </div>
</div>
@else
<div class="empty-box" style="margin-bottom:16px">Statistik penerima muncul setelah SHU dikalkulasi.</div>
@endif

{{-- Rincian pendapatan & alokasi (asli) --}}
@include('admin.shu.partials.rincian-asli')
