@extends('layouts.app')

@section('title', 'Detail Anggota — ' . $anggota->name)
@section('page-title', 'Detail Anggota')
@section('breadcrumb', 'Profil keuangan lengkap anggota')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/anggota.css') }}">
<link rel="stylesheet" href="{{ asset('css/pages/anggota-detail.css') }}">
@endpush

@php
    use App\Support\Rp;

    $d     = $data['debt'];
    $sv    = $data['savings'];
    $loanBadge = ['pending'=>['Menunggu','badge-warning'],'active'=>['Aktif','badge-info'],'overdue'=>['Menunggak','badge-danger'],
                  'completed'=>['Lunas','badge-success'],'defaulted'=>['Macet','badge-danger'],'rejected'=>['Ditolak','badge-secondary']];
    $instBadge = ['paid'=>['Lunas','badge-success'],'partial'=>['Sebagian','badge-warning'],'unpaid'=>['Belum','badge-secondary'],'overdue'=>['Terlambat','badge-danger']];
    $typeLabel = ['pokok'=>'Simpanan Pokok','wajib'=>'Simpanan Wajib','sukarela'=>'Simpanan Sukarela'];
    $txLabel   = ['deposit'=>'Setoran','withdrawal'=>'Penarikan','adjustment'=>'Penyesuaian'];
    $payLabel  = ['installment'=>'Angsuran','early_settlement'=>'Pelunasan dipercepat'];
    $dot       = ['loan'=>'dot-blue','approve'=>'dot-green','reject'=>'dot-red','done'=>'dot-green','pay'=>'dot-indigo','settle'=>'dot-purple','saving'=>'dot-amber','profit'=>'dot-teal','shu'=>'dot-teal'];
    $score     = $anggota->creditScore;
@endphp

@section('content')
<div class="dashboard-page anggota-show-page">

    <div style="margin-bottom:16px;">
        <a href="{{ route('admin.anggota.index') }}" class="btn btn-outline btn-sm">&larr; Kembali ke Daftar</a>
    </div>

    {{-- Profil --}}
    <div class="profile-card animate-fadeinup">
        <div class="profile-avatar-lg">{{ strtoupper(substr($anggota->name, 0, 2)) }}</div>
        <div style="flex:1;min-width:0;">
            <div class="profile-name">{{ $anggota->name }}</div>
            <div class="profile-email">{{ $anggota->email }}</div>
            <div class="profile-badges">
                <span class="badge {{ $anggota->is_active ? 'badge-success' : 'badge-danger' }}">{{ $anggota->is_active ? 'Aktif' : 'Non-aktif' }}</span>
                <span class="badge badge-secondary">Bergabung {{ $anggota->created_at?->format('d M Y') }}</span>
                @if($d['overdue_count'] > 0)
                    <span class="badge badge-danger">{{ $d['overdue_count'] }} angsuran menunggak</span>
                @endif
                @if($score)
                    <span class="badge badge-info">Credit score {{ $score->score }} · {{ ucfirst($score->status) }}</span>
                @endif
            </div>
        </div>
        <div class="profile-actions">
            <button class="btn btn-outline btn-sm" id="btnEditDetail"
                data-id="{{ $anggota->id }}" data-name="{{ $anggota->name }}" data-email="{{ $anggota->email }}"
                data-active="{{ $anggota->is_active ? 1 : 0 }}">Edit</button>
            <button class="btn btn-outline btn-sm" onclick="window.print()">Cetak</button>
        </div>
    </div>

    {{-- Ringkasan utang / pelunasan --}}
    <div class="kpi-grid animate-fadeinup delay-1">
        <div class="stat-card kpi-danger">
            <div class="stat-card-label">Sisa Utang</div>
            <div class="stat-card-value">{{ Rp::fmt($d['remaining_total']) }}</div>
            <div class="stat-card-sub">Pokok {{ Rp::fmt($d['remaining_principal']) }} · Jasa {{ Rp::fmt($d['remaining_interest']) }}</div>
        </div>
        <div class="stat-card kpi-ok">
            <div class="stat-card-label">Total Sudah Dibayar</div>
            <div class="stat-card-value">{{ Rp::fmt($d['paid_total']) }}</div>
            <div class="stat-card-sub">Pokok {{ Rp::fmt($d['paid_principal']) }} · Jasa {{ Rp::fmt($d['paid_interest']) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Total Dipinjam</div>
            <div class="stat-card-value">{{ Rp::fmt($d['borrowed']) }}</div>
            <div class="stat-card-sub">{{ $d['count']['all'] }} pengajuan · {{ $d['count']['completed'] }} lunas · {{ $d['count']['active'] + $d['count']['overdue'] }} berjalan</div>
        </div>
        <div class="stat-card {{ $d['overdue_amount'] > 0 ? 'kpi-danger' : '' }}">
            <div class="stat-card-label">Tunggakan</div>
            <div class="stat-card-value">{{ Rp::fmt($d['overdue_amount']) }}</div>
            <div class="stat-card-sub">
                @if($d['overdue_count'] > 0) {{ $d['overdue_count'] }} angsuran · terlama {{ $d['max_late_days'] }} hari
                @else Tidak ada tunggakan @endif
                @if($d['penalty_total'] > 0) · denda {{ Rp::fmt($d['penalty_total']) }} @endif
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Pelunasan Dipercepat</div>
            <div class="stat-card-value">{{ Rp::fmt($d['settled_total']) }}</div>
            <div class="stat-card-sub">Diskon jasa diterima {{ Rp::fmt($d['discount_total']) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Angsuran Berikutnya</div>
            @if($d['next_due'])
                <div class="stat-card-value">{{ Rp::fmt($d['next_due']['amount']) }}</div>
                <div class="stat-card-sub">Pinjaman #{{ $d['next_due']['loan_id'] }} · ke-{{ $d['next_due']['no'] }} · {{ $d['next_due']['due']->format('d M Y') }}</div>
            @else
                <div class="stat-card-value">-</div><div class="stat-card-sub">Tidak ada tagihan berjalan</div>
            @endif
        </div>
        <div class="stat-card kpi-ok">
            <div class="stat-card-label">Total Simpanan</div>
            <div class="stat-card-value">{{ Rp::fmt($sv['total']) }}</div>
            <div class="stat-card-sub">Bagi hasil diterima {{ Rp::fmt($sv['profit_total']) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">SHU Diterima</div>
            <div class="stat-card-value">{{ Rp::fmt($data['shuTotal']) }}</div>
            <div class="stat-card-sub">{{ $data['shu']->where('status','paid')->count() }} periode dibayar</div>
        </div>
    </div>

    {{-- Tab --}}
    <div class="detail-tabs" role="tablist">
        <button class="dtab active" data-tab="pinjaman">Pinjaman <span class="dtab-n">{{ $d['count']['all'] }}</span></button>
        <button class="dtab" data-tab="pembayaran">Pembayaran <span class="dtab-n">{{ $data['payments']->count() }}</span></button>
        <button class="dtab" data-tab="simpanan">Simpanan</button>
        <button class="dtab" data-tab="shu">SHU & Bagi Hasil</button>
        <button class="dtab" data-tab="aktivitas">Aktivitas <span class="dtab-n">{{ count($data['timeline']) }}</span></button>
        <button class="dtab" data-tab="risiko">Risiko</button>
    </div>

    {{-- ============ PINJAMAN ============ --}}
    <section class="tab-panel active" id="tab-pinjaman">
        @forelse($data['loans'] as $l)
            @php [$ll, $lc] = $loanBadge[$l['status']] ?? [$l['status'], 'badge-secondary']; @endphp
            <div class="loan-card">
                <div class="loan-head" data-toggle="loan-{{ $l['id'] }}">
                    <div>
                        <div class="loan-title">Pinjaman #{{ $l['id'] }} <span class="badge {{ $lc }}">{{ $ll }}</span></div>
                        <div class="loan-meta">
                            Diajukan {{ $l['created_at']?->format('d M Y') }}
                            @if($l['approved_at']) · disetujui {{ $l['approved_at']->format('d M Y') }}{{ $l['approved_by'] ? ' oleh '.$l['approved_by'] : '' }} @endif
                            @if($l['completed_at']) · lunas {{ $l['completed_at']->format('d M Y') }} @endif
                        </div>
                    </div>
                    <div class="loan-fig">
                        <div><span>Pokok</span><b>{{ Rp::fmt($l['principal']) }}</b></div>
                        <div><span>Jasa {{ rtrim(rtrim(number_format($l['rate'],2,',','.'),'0'),',') }}%</span><b>{{ Rp::fmt($l['total_interest']) }}</b></div>
                        <div><span>Tenor</span><b>{{ $l['tenor'] }} bln</b></div>
                        <div><span>Terbayar</span><b>{{ Rp::fmt($l['paid']) }}</b></div>
                        <div><span>Sisa</span><b>{{ Rp::fmt($l['remaining_principal'] + $l['remaining_interest']) }}</b></div>
                    </div>
                </div>
                <div class="progress"><i style="width:{{ $l['progress'] }}%"></i></div>
                <div class="progress-cap">{{ $l['progress'] }}% terbayar · {{ $l['installments_paid'] }}/{{ $l['tenor'] }} angsuran lunas
                    @if($l['rounding'] > 0) · penyesuaian pembulatan {{ Rp::fmt($l['rounding']) }} di angsuran pertama @endif
                    @if($l['discount'] > 0) · diskon pelunasan {{ Rp::fmt($l['discount']) }} @endif
                </div>

                <div class="loan-body" id="loan-{{ $l['id'] }}" hidden>
                    <h4>Jadwal angsuran</h4>
                    <div class="data-table-wrapper"><table class="data-table compact">
                        <thead><tr><th>Ke</th><th>Jatuh tempo</th><th class="num">Pokok</th><th class="num">Jasa</th><th class="num">Tagihan</th>
                            <th class="num">Dibayar</th><th class="num">Denda</th><th class="num">Sisa</th><th>Status</th><th>Lunas pada</th></tr></thead>
                        <tbody>
                        @foreach($l['schedule'] as $s)
                            @php [$sl,$sc] = $instBadge[$s['status']] ?? [$s['status'],'badge-secondary']; @endphp
                            <tr>
                                <td>{{ $s['no'] }}</td>
                                <td>{{ $s['due']?->format('d M Y') }}@if($s['late_days']) <small class="late">+{{ $s['late_days'] }} hr</small>@endif</td>
                                <td class="num">{{ Rp::num($s['principal']) }}</td><td class="num">{{ Rp::num($s['interest']) }}</td>
                                <td class="num"><b>{{ Rp::num($s['total']) }}</b></td>
                                <td class="num">{{ Rp::num($s['paid_principal'] + $s['paid_interest']) }}</td>
                                <td class="num">{{ Rp::num($s['penalty']) }}</td>
                                <td class="num">{{ Rp::num($s['remaining']) }}</td>
                                <td><span class="badge {{ $sc }}">{{ $sl }}</span></td>
                                <td>{{ $s['paid_at']?->format('d M Y') ?? '-' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table></div>

                    <h4>Riwayat pembayaran pinjaman ini</h4>
                    @include('admin.anggota.partials.payments-table', ['rows' => $l['payments'], 'payLabel' => $payLabel, 'showLoan' => false])
                    <div style="margin-top:10px;"><a class="btn btn-outline btn-sm" href="{{ route('admin.pinjaman.show', $l['id']) }}">Buka halaman pinjaman &rarr;</a></div>
                </div>
                <button class="loan-more" data-toggle="loan-{{ $l['id'] }}">Lihat jadwal & pembayaran</button>
            </div>
        @empty
            <div class="empty-box">Anggota ini belum pernah mengajukan pinjaman.</div>
        @endforelse
    </section>

    {{-- ============ PEMBAYARAN ============ --}}
    <section class="tab-panel" id="tab-pembayaran">
        <div class="card-block">
            <div class="card-title">Semua pembayaran & pelunasan</div>
            @include('admin.anggota.partials.payments-table', ['rows' => $data['payments'], 'payLabel' => $payLabel, 'showLoan' => true])
        </div>
    </section>

    {{-- ============ SIMPANAN ============ --}}
    <section class="tab-panel" id="tab-simpanan">
        <div class="kpi-grid three">
            @foreach($sv['by_type'] as $t => $x)
                <div class="stat-card">
                    <div class="stat-card-label">{{ $typeLabel[$t] }}</div>
                    <div class="stat-card-value">{{ Rp::fmt($x['balance']) }}</div>
                    <div class="stat-card-sub">Setor {{ Rp::fmt($x['deposit']) }} · Tarik {{ Rp::fmt($x['withdraw']) }}
                        @if($x['monthly']) · deal {{ Rp::fmt($x['monthly']) }}/bln @endif · {{ $x['tx_count'] }} transaksi</div>
                </div>
            @endforeach
        </div>
        <div class="card-block">
            <div class="card-title">Riwayat transaksi simpanan <small>(50 terbaru)</small></div>
            <div class="data-table-wrapper"><table class="data-table compact">
                <thead><tr><th>Tanggal</th><th>Jenis simpanan</th><th>Transaksi</th><th class="num">Nominal</th><th>Keterangan</th></tr></thead>
                <tbody>
                @forelse($data['savingTx'] as $t)
                    <tr><td>{{ $t['date']->format('d M Y H:i') }}</td><td>{{ $typeLabel[$t['kind']] ?? '-' }}</td>
                        <td>{{ $txLabel[$t['type']] ?? $t['type'] }}</td>
                        <td class="num {{ $t['type']==='withdrawal' ? 'neg' : 'pos' }}">{{ $t['type']==='withdrawal' ? '-' : '+' }}{{ Rp::num($t['amount']) }}</td>
                        <td>{{ $t['description'] ?: '-' }}</td></tr>
                @empty
                    <tr class="empty-row"><td colspan="5">Belum ada transaksi simpanan.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </section>

    {{-- ============ SHU ============ --}}
    <section class="tab-panel" id="tab-shu">
        <div class="card-block">
            <div class="card-title">SHU per periode</div>
            <div class="data-table-wrapper"><table class="data-table compact">
                <thead><tr><th>Tahun</th><th class="num">SHU modal</th><th class="num">SHU usaha</th><th class="num">Total</th><th class="num">PPh</th><th class="num">Diterima</th><th>Status</th><th>Dibayar</th></tr></thead>
                <tbody>
                @forelse($data['shu'] as $x)
                    <tr><td>{{ $x->period?->year ?? '-' }}</td>
                        <td class="num">{{ Rp::num($x->shu_modal) }}</td><td class="num">{{ Rp::num($x->shu_usaha) }}</td>
                        <td class="num">{{ Rp::num($x->shu_total) }}</td><td class="num">{{ Rp::num($x->pph_amount) }}</td>
                        <td class="num"><b>{{ Rp::num($x->shu_net) }}</b></td>
                        <td><span class="badge {{ $x->status==='paid' ? 'badge-success' : 'badge-warning' }}">{{ $x->status==='paid' ? 'Dibayar' : 'Belum dibayar' }}</span></td>
                        <td>{{ $x->paid_at?->format('d M Y') ?? '-' }}</td></tr>
                @empty
                    <tr class="empty-row"><td colspan="8">Belum ada pembagian SHU.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
        <div class="stat-card" style="margin-top:12px;">
            <div class="stat-card-label">Bagi hasil simpanan sukarela</div>
            <div class="stat-card-value">{{ Rp::fmt($sv['profit_total']) }}</div>
            <div class="stat-card-sub">{{ $sv['profit_count'] }} periode sudah didistribusikan — rinciannya ada di tab Aktivitas</div>
        </div>
    </section>

    {{-- ============ AKTIVITAS ============ --}}
    <section class="tab-panel" id="tab-aktivitas">
        <div class="card-block">
            <div class="card-title">Linimasa aktivitas <small>(terbaru dulu, maks {{ \App\Services\Member\MemberProfileService::TIMELINE_LIMIT }})</small></div>
            <ul class="timeline">
            @forelse($data['timeline'] as $e)
                <li>
                    <span class="tl-dot {{ $dot[$e['kind']] ?? 'dot-blue' }}"></span>
                    <div class="tl-main">
                        <div class="tl-title">{{ $e['title'] }}</div>
                        <div class="tl-sub">{{ $e['at']->format('d M Y H:i') }}@if($e['detail']) · {{ $e['detail'] }}@endif @if($e['by']) · oleh {{ $e['by'] }}@endif</div>
                    </div>
                    @if($e['amount'] !== null)
                        <div class="tl-amt {{ $e['sign'] === -1 ? 'out' : ($e['sign'] === 1 ? 'in' : '') }}">{{ Rp::fmt($e['amount']) }}</div>
                    @endif
                </li>
            @empty
                <li class="empty-box">Belum ada aktivitas.</li>
            @endforelse
            </ul>
        </div>
    </section>

    {{-- ============ RISIKO ============ --}}
    <section class="tab-panel" id="tab-risiko">
        <div class="card-block">
            <div class="card-title">Credit score</div>
            @if($score)
                <p><b style="font-size:1.4rem">{{ $score->score }}</b> &nbsp;<span class="badge badge-info">{{ ucfirst($score->status) }}</span>
                   <small style="color:var(--text-muted)"> diperbarui {{ $score->last_updated_at ? \Illuminate\Support\Carbon::parse($score->last_updated_at)->format('d M Y') : '-' }}</small></p>
            @else
                <p style="color:var(--text-muted)">Belum ada skor kredit.</p>
            @endif
        </div>
        <div class="card-block" style="margin-top:12px;">
            <div class="card-title">Catatan risiko / fraud log</div>
            <div class="data-table-wrapper"><table class="data-table compact">
                <thead><tr><th>Tanggal</th><th>Level</th><th>Keterangan</th></tr></thead>
                <tbody>
                @forelse($fraud as $f)
                    <tr><td>{{ $f->created_at?->format('d M Y H:i') }}</td><td><span class="badge badge-warning">{{ $f->level }}</span></td><td>{{ $f->description }}</td></tr>
                @empty
                    <tr class="empty-row"><td colspan="3">Tidak ada catatan risiko.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </section>
</div>

@include('admin.anggota.partials.modal-edit')
@endsection

@push('scripts')
<script>
    const ANGGOTA_ID = {{ $anggota->id }};
    const ROUTES_SHOW = { update: '/admin/anggota/{{ $anggota->id }}' };
</script>
<script src="{{ asset('js/pages/anggota-show.js') }}"></script>
@endpush
