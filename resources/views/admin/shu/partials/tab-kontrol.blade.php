@php use App\Support\Rp; $c = $insight['controls']; $lg = $insight['ledger']; @endphp
<div class="shu-grid">
    <div class="card">
        <div class="card-header"><span class="card-title">Kontrol & rekonsiliasi</span>
            <span class="badge {{ $c['fail'] ? 'badge-danger' : ($c['warn'] ? 'badge-warning' : 'badge-success') }}">
                {{ $c['fail'] ? $c['fail'].' gagal' : ($c['warn'] ? $c['warn'].' peringatan' : 'Semua lolos') }}</span></div>
        <div class="card-body">
            <ul class="ctl">
                @foreach($c['items'] as $x)
                    <li class="ctl-{{ $x['status'] }}">
                        <span class="ci">{{ ['ok' => '✓', 'fail' => '✕', 'warn' => '!', 'na' => '–'][$x['status']] }}</span>
                        <div><div class="ct">{{ $x['label'] }}</div><div class="cd">{{ $x['detail'] }}</div></div>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><span class="card-title">Jejak audit</span></div>
        <div class="card-body">
            <ul class="aud">
                @forelse($insight['audit'] as $a)
                    <li><span class="ad"></span><div>
                        <div class="ct">{{ $a['what'] }}@if($a['by']) <span class="by">oleh {{ $a['by'] }}</span>@endif</div>
                        <div class="cd">{{ $a['at']->format('d M Y H:i') }}@if($a['detail']) · {{ $a['detail'] }}@endif</div>
                    </div></li>
                @empty
                    <li class="empty-box">Belum ada jejak.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

@if($lg['active'])
<div class="card" style="margin-top:16px">
    <div class="card-header"><span class="card-title">Rekonsiliasi buku besar</span>
        <span class="badge {{ $lg['closed'] ? 'badge-success' : 'badge-warning' }}">{{ $lg['closed'] ? 'Tahun ditutup' : 'Belum ditutup' }}</span></div>
    <div class="card-body">
        <div class="kpi-row" style="margin:0">
            <div class="kpi"><span>Laba bersih buku besar</span><b>{{ Rp::fmt($lg['laba']) }}</b></div>
            <div class="kpi"><span>Pos SHU anggota (buku besar)</span><b>{{ Rp::fmt($lg['pool']) }}</b></div>
            <div class="kpi"><span>SHU dibayar (jurnal)</span><b>{{ Rp::fmt($lg['paid']['gross']) }}</b><small>{{ $lg['paid']['journals'] }} jurnal · PPh {{ Rp::fmt($lg['paid']['pph']) }}</small></div>
            <div class="kpi"><span>Sisa hutang SHU</span><b>{{ Rp::fmt($lg['outstanding']) }}</b><small>belum dibayarkan ke anggota</small></div>
        </div>
    </div>
</div>
@endif
