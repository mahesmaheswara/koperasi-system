@php
    use App\Support\Rp;

    $k  = $cc['kpi'] ?? [];
    $h  = $cc['health'];
    $col = $cc['collection'] ?? [];
    $td = $cc['today'] ?? [];
    $mix = $cc['mix'] ?? [];

    // Angka ringkas: 1,2 jt / 3,4 M
    $cp = function ($n) {
        $n = (int) $n; $a = abs($n); $s = $n < 0 ? '-' : '';
        if ($a >= 1_000_000_000) return $s.'Rp '.rtrim(rtrim(number_format($a/1_000_000_000, 2, ',', '.'), '0'), ',').' M';
        if ($a >= 1_000_000)     return $s.'Rp '.rtrim(rtrim(number_format($a/1_000_000, 1, ',', '.'), '0'), ',').' jt';
        if ($a >= 1_000)         return $s.'Rp '.number_format($a/1_000, 0, ',', '.').' rb';
        return $s.'Rp '.$a;
    };
    $pct = fn($v) => $v === null ? '-' : rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ',') . '%';

    $actions = $cc['actions'];
    $nDanger = count(array_filter($actions, fn($a) => $a['sev'] === 'danger'));
    $hour = (int) now()->format('H');
    $greet = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 19 ? 'Selamat sore' : 'Selamat malam'));
    $score = (int) ($h['score'] ?? 0);
    $ringColor = $score >= 90 ? '#10b981' : ($score >= 70 ? '#f59e0b' : '#ef4444');
    $circ = 2 * M_PI * 34;
    $sevLabel = ['danger' => 'Mendesak', 'warn' => 'Perlu dicek', 'info' => 'Info'];
    $kindIcon = ['pay'=>'↘','settle'=>'✓','dep'=>'＋','wd'=>'－','loan'=>'↗','approve'=>'✔','member'=>'☺','journal'=>'☰'];
    $kindTone = ['pay'=>'green','settle'=>'purple','dep'=>'blue','wd'=>'amber','loan'=>'slate','approve'=>'green','member'=>'blue','journal'=>'slate'];
@endphp

{{-- ═══ HERO ═══ --}}
<section class="cc-hero">
    <div class="cc-hero-main">
        <div class="cc-eyebrow">{{ $greet }}, {{ auth()->user()->name ?? 'Admin' }}</div>
        <h2 class="cc-title">Pusat Kendali Koperasi</h2>
        <div class="cc-sub">
            {{ $cc['as_of']->copy()->locale('id')->translatedFormat('l, d F Y') }} · diperbarui <span id="ccUpdated">{{ $cc['as_of']->format('H:i') }}</span>
            @if(count($actions) === 0) · <b class="ok">tidak ada yang perlu ditindak</b>
            @else · <b class="{{ $nDanger ? 'bad' : 'warn' }}">{{ count($actions) }} hal perlu ditindak</b>@endif
        </div>
        <div class="cc-quick">
            <a class="cc-btn primary" href="/admin/pinjaman">＋ Pinjaman baru</a>
            <a class="cc-btn" href="/admin/simpanan">Setor / tarik simpanan</a>
            <a class="cc-btn" href="/admin/pinjaman?status=overdue">Penagihan</a>
            <a class="cc-btn" href="{{ route('admin.pembukuan.create') }}">Jurnal manual</a>
            <a class="cc-btn" href="{{ route('admin.shu.index') }}">SHU & RAT</a>
            <a class="cc-btn" href="{{ route('admin.pembukuan.neraca') }}">Neraca</a>
            <button class="cc-btn ghost" id="ccRefresh" type="button" title="Muat ulang data pusat kendali">⟳ Perbarui</button>
        </div>
    </div>
    <a class="cc-health" href="#cc-health" title="Lihat rincian kesehatan sistem">
        <svg viewBox="0 0 80 80" width="92" height="92" aria-hidden="true">
            <circle cx="40" cy="40" r="34" fill="none" stroke="var(--border)" stroke-width="7"/>
            <circle cx="40" cy="40" r="34" fill="none" stroke="{{ $ringColor }}" stroke-width="7" stroke-linecap="round"
                    stroke-dasharray="{{ round($circ * $score / 100, 1) }} {{ round($circ, 1) }}" transform="rotate(-90 40 40)"/>
            <text x="40" y="45" text-anchor="middle" font-size="19" font-weight="800" fill="var(--text-primary)">{{ $score }}</text>
        </svg>
        <div><div class="cc-health-t">Kesehatan sistem</div>
            <div class="cc-health-s">{{ $h['ok'] }} lolos · {{ $h['warn'] }} cek · {{ $h['fail'] }} gagal</div></div>
    </a>
</section>

{{-- ═══ KPI ═══ --}}
@if($k)
<section class="cc-kpis">
    @if($k['ledger'])
    <a class="cc-kpi" href="{{ route('admin.pembukuan.neraca') }}"><span>Kas & bank</span><b>{{ $cp($k['cash']) }}</b><small>menurut buku besar</small></a>
    @endif
    <a class="cc-kpi" href="/admin/simpanan"><span>Total simpanan</span><b>{{ $cp($k['savings_total']) }}</b>
        <small>Pokok {{ $cp($k['savings_type']['pokok']) }} · Wajib {{ $cp($k['savings_type']['wajib']) }} · Sukarela {{ $cp($k['savings_type']['sukarela']) }}</small></a>
    <a class="cc-kpi" href="/admin/pinjaman?status=active"><span>Piutang pinjaman</span><b>{{ $cp($k['outstanding']) }}</b>
        <small>{{ $k['loans_live'] }} pinjaman · pokok {{ $cp($k['outstanding_principal']) }}</small></a>
    @if($k['ledger'])
    <a class="cc-kpi {{ $k['profit'] < 0 ? 'neg' : '' }}" href="{{ route('admin.pembukuan.laba-rugi') }}"><span>Laba tahun {{ $cc['year'] }}</span><b>{{ $cp($k['profit']) }}</b><small>laba bersih buku besar</small></a>
    @endif
    <a class="cc-kpi" href="/admin/pinjaman"><span>Penerimaan angsuran bulan ini</span><b>{{ $cp($k['collected_month']) }}</b>
        <small>@if($k['collected_delta'] !== null)<em class="{{ $k['collected_delta'] >= 0 ? 'up' : 'down' }}">{{ $k['collected_delta'] >= 0 ? '▲' : '▼' }} {{ $pct(abs($k['collected_delta'])) }}</em> vs bulan lalu ({{ $cp($k['collected_prev']) }})@else bulan lalu belum ada data @endif</small></a>
    <div class="cc-kpi"><span>Tingkat penagihan bulan ini</span><b>{{ $pct($k['collection_rate']) }}</b>
        <div class="cc-bar"><i style="width:{{ min(100, (float) ($k['collection_rate'] ?? 0)) }}%"></i></div>
        <small>{{ $cp($k['got_month']) }} dari tagihan {{ $cp($k['bill_month']) }}</small></div>
    <a class="cc-kpi {{ $k['overdue_ratio'] > 5 ? 'neg' : '' }}" href="/admin/pinjaman?status=overdue"><span>Rasio tunggakan</span><b>{{ $pct($k['overdue_ratio']) }}</b>
        <small>{{ $cp($k['overdue_amount']) }} dari piutang berjalan</small></a>
    <a class="cc-kpi" href="/admin/anggota"><span>Anggota aktif</span><b>{{ $k['members']['active'] }} <i>/ {{ $k['members']['total'] }}</i></b>
        <small>{{ $k['members']['new'] }} baru bulan ini</small></a>
</section>
@endif

{{-- ═══ PERLU TINDAKAN + KESEHATAN ═══ --}}
<section class="cc-two">
    <div class="cc-card">
        <header><h3>Perlu tindakan <em class="cc-count {{ $nDanger ? 'bad' : '' }}">{{ count($actions) }}</em></h3>
            <div class="cc-seg" id="ccSeg">
                <button class="on" data-f="all">Semua</button><button data-f="danger">Mendesak</button><button data-f="warn">Cek</button><button data-f="info">Info</button>
            </div></header>
        <ul class="cc-actions">
            @forelse($actions as $a)
                <li class="sev-{{ $a['sev'] }}" data-sev="{{ $a['sev'] }}">
                    <span class="cc-pill">{{ $sevLabel[$a['sev']] }}</span>
                    <div class="cc-act-main"><div class="cc-act-t">{{ $a['title'] }}@if($a['amount']) <b>{{ $cp($a['amount']) }}</b>@endif</div><div class="cc-act-d">{{ $a['detail'] }}</div></div>
                    <a class="cc-btn sm" href="{{ $a['url'] }}">{{ $a['cta'] }} →</a>
                </li>
            @empty
                <li class="cc-empty">✓ Semua beres. Tidak ada tunggakan, persetujuan, atau pekerjaan tertunda.</li>
            @endforelse
        </ul>
    </div>

    <div class="cc-card" id="cc-health">
        <header><h3>Kesehatan & kontrol sistem</h3>
            <span class="cc-count {{ $h['fail'] ? 'bad' : ($h['warn'] ? 'warn' : 'ok') }}">{{ $h['fail'] ? $h['fail'].' gagal' : ($h['warn'] ? $h['warn'].' cek' : 'Semua lolos') }}</span></header>
        <ul class="cc-checks">
            @foreach($h['items'] as $x)
                <li class="ck-{{ $x['status'] }}">
                    <span class="ck-i">{{ ['ok'=>'✓','fail'=>'✕','warn'=>'!','na'=>'–'][$x['status']] }}</span>
                    <div><div class="ck-t">@if($x['url'])<a href="{{ $x['url'] }}">{{ $x['label'] }}</a>@else{{ $x['label'] }}@endif</div><div class="ck-d">{{ $x['detail'] }}</div></div>
                </li>
            @endforeach
        </ul>
    </div>
</section>

{{-- ═══ PENAGIHAN ═══ --}}
@if($col)
<section class="cc-three">
    <div class="cc-card">
        <header><h3>Umur tunggakan</h3><span class="cc-count {{ $col['total'] ? 'bad' : 'ok' }}">{{ $cp($col['total']) }}</span></header>
        <div class="cc-pad">
            @foreach($col['buckets'] as $b)
                <div class="cc-row"><span class="rl">{{ $b['label'] }}</span>
                    <span class="rb"><i class="{{ $loop->index >= 2 ? 'hot' : '' }}" style="width:{{ $b['pct'] }}%"></i></span>
                    <span class="rv">{{ $cp($b['amount']) }}<small>{{ $b['count'] }} angs.</small></span></div>
            @endforeach
            <div class="cc-note">{{ $col['members'] }} anggota memiliki tunggakan. Semakin tua umurnya, semakin kecil peluang tertagih.</div>
        </div>
    </div>

    <div class="cc-card">
        <header><h3>Penunggak terbesar</h3></header>
        <table class="cc-table">
            @forelse($col['top'] as $r)
                <tr><td><a href="/admin/anggota/{{ $r['user_id'] }}">{{ $r['name'] }}</a><small>Pinjaman #{{ $r['loan_id'] }} · {{ $r['n'] }} angsuran</small></td>
                    <td class="n"><b>{{ $cp($r['amount']) }}</b><small class="late">{{ $r['late'] }} hari</small></td></tr>
            @empty
                <tr><td class="cc-empty">Tidak ada tunggakan.</td></tr>
            @endforelse
        </table>
    </div>

    <div class="cc-card">
        <header><h3>Jatuh tempo 7 hari</h3></header>
        <table class="cc-table">
            @forelse($col['due_week'] as $r)
                <tr><td><a href="/admin/anggota/{{ $r['user_id'] }}">{{ $r['name'] }}</a><small>#{{ $r['loan_id'] }} · angsuran ke-{{ $r['no'] }}</small></td>
                    <td class="n"><b>{{ $cp($r['amount']) }}</b><small>{{ $r['in_days'] === 0 ? 'hari ini' : $r['in_days'].' hari lagi' }} · {{ $r['due']->copy()->locale('id')->translatedFormat('d M') }}</small></td></tr>
            @empty
                <tr><td class="cc-empty">Tidak ada jatuh tempo minggu ini.</td></tr>
            @endforelse
        </table>
    </div>
</section>
@endif

{{-- ═══ HARI INI + GRAFIK ═══ --}}
<section class="cc-card cc-today">
    <header><h3>Aktivitas hari ini</h3><span class="cc-sub">{{ now()->locale('id')->translatedFormat('d F Y') }}</span></header>
    <div class="cc-today-grid">
        <div><span>Angsuran masuk</span><b>{{ $cp($td['payments_sum'] ?? 0) }}</b><small>{{ $td['payments'] ?? 0 }} transaksi</small></div>
        <div><span>Setoran simpanan</span><b>{{ $cp($td['deposit'] ?? 0) }}</b><small>{{ $td['saving_tx'] ?? 0 }} transaksi simpanan</small></div>
        <div><span>Penarikan</span><b>{{ $cp($td['withdraw'] ?? 0) }}</b><small>keluar dari simpanan</small></div>
        <div><span>Pencairan pinjaman</span><b>{{ $cp($td['disbursed_sum'] ?? 0) }}</b><small>{{ $td['disbursed'] ?? 0 }} pinjaman</small></div>
        <div class="net"><span>Arus kas bersih</span><b class="{{ ($td['net'] ?? 0) < 0 ? 'bad' : 'ok' }}">{{ $cp($td['net'] ?? 0) }}</b><small>{{ $td['new_members'] ?? 0 }} anggota baru</small></div>
    </div>
</section>

<section class="cc-two even">
    @php
        $daily = $cc['daily'] ?? [];
        $dMax = max(1, ...array_map(fn($d) => max($d['payments'], $d['deposits']), $daily ?: [['payments'=>0,'deposits'=>0]]));
        $n = max(1, count($daily)); $gw = 560 / $n;
    @endphp
    <div class="cc-card">
        <header><h3>14 hari terakhir</h3>
            <span class="cc-legend"><i class="l1"></i>Angsuran <i class="l2"></i>Setoran</span></header>
        <div class="cc-pad">
            <svg viewBox="0 0 560 160" class="cc-svg" role="img" aria-label="Angsuran dan setoran 14 hari terakhir">
                @foreach([0.25, 0.5, 0.75, 1] as $g)<line x1="0" x2="560" y1="{{ 125 - 110*$g }}" y2="{{ 125 - 110*$g }}" stroke="var(--border-light)"/>@endforeach
                @foreach($daily as $i => $d)
                    @php $h1 = $d['payments'] / $dMax * 110; $h2 = $d['deposits'] / $dMax * 110; $x = $i * $gw; @endphp
                    <rect x="{{ round($x + $gw*0.12, 1) }}" y="{{ round(125 - $h1, 1) }}" width="{{ round($gw*0.36, 1) }}" height="{{ round($h1, 1) }}" rx="2" fill="#1a56db"><title>{{ $d['label'] }} — angsuran {{ Rp::fmt($d['payments']) }}</title></rect>
                    <rect x="{{ round($x + $gw*0.52, 1) }}" y="{{ round(125 - $h2, 1) }}" width="{{ round($gw*0.36, 1) }}" height="{{ round($h2, 1) }}" rx="2" fill="#10b981"><title>{{ $d['label'] }} — setoran {{ Rp::fmt($d['deposits']) }}</title></rect>
                    @if($i % 2 === 0)<text x="{{ round($x + $gw/2, 1) }}" y="148" text-anchor="middle" font-size="10" fill="var(--text-muted)">{{ $d['label'] }}</text>@endif
                @endforeach
            </svg>
            <div class="cc-note">Puncak harian: {{ $cp($dMax) }}. Arahkan kursor ke batang untuk nilai pasti.</div>
        </div>
    </div>

    @php
        $tr = $cc['trend'] ?? [];
        $tMax = max(1, ...array_map(fn($t) => max($t['collected'], $t['disbursed']), $tr ?: [['collected'=>0,'disbursed'=>0]]));
        $m = max(1, count($tr) - 1);
        $pt = fn($i, $v) => round(24 + $i * (520 / $m), 1) . ',' . round(130 - $v / $tMax * 110, 1);
        $lineA = implode(' ', array_map(fn($t, $i) => $pt($i, $t['collected']), $tr, array_keys($tr)));
        $lineB = implode(' ', array_map(fn($t, $i) => $pt($i, $t['disbursed']), $tr, array_keys($tr)));
    @endphp
    <div class="cc-card">
        <header><h3>Tren 12 bulan</h3>
            <span class="cc-legend"><i class="l1"></i>Angsuran masuk <i class="l3"></i>Pencairan</span></header>
        <div class="cc-pad">
            <svg viewBox="0 0 560 160" class="cc-svg" role="img" aria-label="Tren angsuran masuk dan pencairan 12 bulan">
                @foreach([0.25, 0.5, 0.75, 1] as $g)<line x1="24" x2="544" y1="{{ 130 - 110*$g }}" y2="{{ 130 - 110*$g }}" stroke="var(--border-light)"/>@endforeach
                @if($tr)
                    <polygon points="24,130 {{ $lineA }} 544,130" fill="rgba(26,86,219,.10)"/>
                    <polyline points="{{ $lineA }}" fill="none" stroke="#1a56db" stroke-width="2.2" stroke-linejoin="round"/>
                    <polyline points="{{ $lineB }}" fill="none" stroke="#f59e0b" stroke-width="2.2" stroke-dasharray="5 4" stroke-linejoin="round"/>
                    @foreach($tr as $i => $t)
                        @php [$cx, $cy] = explode(',', $pt($i, $t['collected'])); @endphp
                        <circle cx="{{ $cx }}" cy="{{ $cy }}" r="3.2" fill="#1a56db"><title>{{ $t['label'] }} — angsuran {{ Rp::fmt($t['collected']) }}, pencairan {{ Rp::fmt($t['disbursed']) }}, simpanan bersih {{ Rp::fmt($t['savings_net']) }}</title></circle>
                        @if($i % 2 === 0 || $i === count($tr)-1)<text x="{{ $cx }}" y="150" text-anchor="middle" font-size="10" fill="var(--text-muted)">{{ $t['label'] }}</text>@endif
                    @endforeach
                @endif
            </svg>
            <div class="cc-note">Puncak bulanan: {{ $cp($tMax) }}.</div>
        </div>
    </div>
</section>

{{-- ═══ KOMPOSISI ═══ --}}
@if($mix)
<section class="cc-three">
    <div class="cc-card">
        <header><h3>Portofolio pinjaman</h3></header>
        <div class="cc-pad">
            @php $mc = max(1, max(array_column($mix['loan_status'], 'count'))); $tone = ['pending'=>'amber','active'=>'blue','overdue'=>'red','completed'=>'green','defaulted'=>'dark','rejected'=>'slate']; @endphp
            @foreach($mix['loan_status'] as $s)
                <div class="cc-row"><span class="rl">{{ $s['label'] }}</span><span class="rb"><i class="t-{{ $tone[$s['key']] }}" style="width:{{ round($s['count']/$mc*100) }}%"></i></span>
                    <span class="rv">{{ $s['count'] }}<small>{{ $s['outstanding'] ? $cp($s['outstanding']).' sisa' : $cp($s['principal']) }}</small></span></div>
            @endforeach
        </div>
    </div>
    <div class="cc-card">
        <header><h3>Simpanan terbesar</h3></header>
        <table class="cc-table">
            @forelse($mix['top_savers'] as $r)
                <tr><td><span class="rk">{{ $loop->iteration }}</span><a href="/admin/anggota/{{ $r['id'] }}">{{ $r['name'] }}</a></td><td class="n"><b>{{ $cp($r['total']) }}</b></td></tr>
            @empty <tr><td class="cc-empty">Belum ada data.</td></tr> @endforelse
        </table>
    </div>
    <div class="cc-card">
        <header><h3>Pinjaman berjalan terbesar</h3></header>
        <table class="cc-table">
            @forelse($mix['top_borrowers'] as $r)
                <tr><td><span class="rk">{{ $loop->iteration }}</span><a href="/admin/anggota/{{ $r['id'] }}">{{ $r['name'] }}</a></td><td class="n"><b>{{ $cp($r['total']) }}</b></td></tr>
            @empty <tr><td class="cc-empty">Belum ada pinjaman berjalan.</td></tr> @endforelse
        </table>
    </div>
</section>
@endif

{{-- ═══ AKTIVITAS ═══ --}}
<section class="cc-card">
    <header><h3>Aktivitas terbaru</h3><span class="cc-sub">gabungan pembayaran, simpanan, pinjaman, anggota, jurnal</span></header>
    <ul class="cc-feed">
        @forelse($cc['activity'] as $e)
            <li>
                <span class="fd fd-{{ $kindTone[$e['kind']] ?? 'slate' }}">{{ $kindIcon[$e['kind']] ?? '•' }}</span>
                <div class="fd-main"><div class="fd-t">@if($e['url'])<a href="{{ $e['url'] }}">{{ $e['title'] }}</a>@else{{ $e['title'] }}@endif</div>
                    <div class="fd-s">{{ $e['who'] }}@if($e['by']) · oleh {{ $e['by'] }}@endif · {{ $e['at']->copy()->locale('id')->diffForHumans() }} <span class="fd-abs">({{ $e['at']->copy()->locale('id')->translatedFormat('d M H:i') }})</span></div></div>
                @if($e['amount'] !== null)<div class="fd-a {{ in_array($e['kind'], ['wd']) ? 'out' : '' }}">{{ Rp::fmt($e['amount']) }}</div>@endif
            </li>
        @empty
            <li class="cc-empty">Belum ada aktivitas.</li>
        @endforelse
    </ul>
</section>
