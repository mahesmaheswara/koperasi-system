@php
    use App\Support\Rp;
    $f = $insight['flow']; $st = $insight['stats']; $c = $insight['controls']; $lg = $insight['ledger']; $cmp = $insight['compare'];
    $coop = config('koperasi.name', 'Koperasi Karyawan Tirto Langgeng');
@endphp
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Laporan RAT {{ $period->year }} — SHU</title>
<style>
  :root{--ink:#111827;--mut:#6b7280;--line:#d1d5db;--soft:#f3f4f6;--acc:#1e3a8a}
  *{box-sizing:border-box} body{font:12px/1.5 "Segoe UI",Arial,sans-serif;color:var(--ink);margin:0;background:#e5e7eb}
  .page{width:210mm;min-height:297mm;margin:12px auto;padding:16mm 15mm;background:#fff;box-shadow:0 2px 10px rgba(0,0,0,.15)}
  header{border-bottom:2px solid var(--acc);padding-bottom:10px;margin-bottom:14px;display:flex;justify-content:space-between;align-items:flex-end}
  h1{font-size:18px;margin:0;color:var(--acc)} h2{font-size:13px;margin:18px 0 6px;color:var(--acc);border-bottom:1px solid var(--line);padding-bottom:3px}
  .sub{color:var(--mut)} table{width:100%;border-collapse:collapse;margin:4px 0 8px}
  th,td{padding:4px 6px;border-bottom:1px solid var(--line);text-align:left;vertical-align:top}
  th{background:var(--soft);font-size:10px;text-transform:uppercase;letter-spacing:.04em}
  .n{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap} tr.tot td{font-weight:700;border-top:1.5px solid var(--ink)}
  .cards{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin:8px 0}
  .card{border:1px solid var(--line);border-radius:6px;padding:8px}.card span{display:block;font-size:9px;text-transform:uppercase;color:var(--mut)}
  .card b{font-size:13px}.ok{color:#047857}.bad{color:#b91c1c}.warn{color:#b45309}
  .sign{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-top:40px;text-align:center}
  .sign div{padding-top:60px}.sign hr{border:0;border-top:1px solid var(--ink);margin:0 10px 4px}
  .toolbar{position:sticky;top:0;background:#111827;color:#fff;padding:8px 16px;display:flex;gap:10px;align-items:center;justify-content:space-between}
  .toolbar button,.toolbar a{background:#fff;color:#111827;border:0;border-radius:5px;padding:6px 12px;cursor:pointer;text-decoration:none;font-weight:600}
  .brk{page-break-before:always}
  @page{size:A4;margin:0} @media print{body{background:#fff}.page{margin:0;box-shadow:none;width:auto;min-height:auto}.toolbar{display:none}}
</style>
</head>
<body>
<div class="toolbar"><span>Laporan RAT {{ $period->year }} — pratinjau cetak</span>
    <span><a href="{{ route('admin.shu.show', $period) }}">Kembali</a> <button onclick="window.print()">Cetak / Simpan PDF</button></span></div>

<div class="page">
<header>
    <div><h1>Laporan Sisa Hasil Usaha (SHU)</h1><div class="sub">{{ $coop }} · Rapat Anggota Tahunan · Tahun buku {{ $period->year }}</div></div>
    <div class="sub" style="text-align:right">Status: <b>{{ ['draft'=>'Draft','calculated'=>'Terkalkulasi','distributed'=>'Sudah dibagikan'][$period->status] }}</b><br>Dicetak {{ now()->format('d M Y H:i') }}</div>
</header>

<h2>1. Ringkasan</h2>
<div class="cards">
    <div class="card"><span>Total pendapatan</span><b>{{ Rp::fmt($f['total_income']) }}</b></div>
    <div class="card"><span>Biaya & beban</span><b>{{ Rp::fmt($f['cost']) }}</b></div>
    <div class="card"><span>SHU kotor</span><b>{{ Rp::fmt($f['shu']) }}</b></div>
    <div class="card"><span>Dana untuk anggota</span><b>{{ Rp::fmt($f['member_pool']) }}</b></div>
    <div class="card"><span>Penerima</span><b>{{ $st['receiving'] }} / {{ $st['members'] }}</b></div>
    <div class="card"><span>PPh SHU ({{ $pphRate }}%)</span><b>{{ Rp::fmt($st['sum_pph']) }}</b></div>
    <div class="card"><span>SHU bersih anggota</span><b>{{ Rp::fmt($st['sum_net']) }}</b></div>
    <div class="card"><span>Sudah dibayar</span><b>{{ $st['paid_count'] }} anggota</b></div>
</div>

<h2>2. Perhitungan SHU</h2>
<table>
    <tr><td>Pendapatan jasa pinjaman</td><td class="n">{{ Rp::fmt($f['jasa']) }}</td></tr>
    @foreach($f['other_incomes'] as $oi)<tr><td>&nbsp;&nbsp;{{ $oi['label'] }}</td><td class="n">{{ Rp::fmt($oi['amount']) }}</td></tr>@endforeach
    @if(empty($f['other_incomes']) && $f['lain'] > 0)<tr><td>Pendapatan lain</td><td class="n">{{ Rp::fmt($f['lain']) }}</td></tr>@endif
    <tr class="tot"><td>Total pendapatan</td><td class="n">{{ Rp::fmt($f['total_income']) }}</td></tr>
    <tr><td>Biaya operasional & beban</td><td class="n">({{ Rp::fmt($f['cost']) }})</td></tr>
    <tr class="tot"><td>SHU kotor</td><td class="n">{{ Rp::fmt($f['shu']) }}</td></tr>
</table>

<h2>3. Pembagian ke pos</h2>
<table>
    <tr><th>Pos</th><th class="n">%</th><th class="n">Jumlah</th></tr>
    @foreach($f['pos'] as $x)<tr><td>{{ $x['label'] }}</td><td class="n">{{ $x['pct'] }}%</td><td class="n">{{ Rp::fmt($x['amount']) }}</td></tr>@endforeach
    @if($f['unallocated'] != 0)<tr><td>Belum teralokasi</td><td class="n"></td><td class="n">{{ Rp::fmt($f['unallocated']) }}</td></tr>@endif
    <tr class="tot"><td>Jumlah</td><td class="n">{{ $f['pct_sum'] }}%</td><td class="n">{{ Rp::fmt($f['shu']) }}</td></tr>
</table>

@if($cmp['has'])
<h2>4. Perbandingan dengan tahun {{ $cmp['year'] }}</h2>
<table>
    <tr><th></th><th class="n">{{ $period->year }}</th><th class="n">{{ $cmp['year'] }}</th><th class="n">Perubahan</th></tr>
    @foreach($cmp['rows'] as $r)@php $cnt = $r['label'] === 'Anggota penerima'; @endphp
    <tr><td>{{ $r['label'] }}</td><td class="n">{{ $cnt ? $r['now'] : Rp::fmt($r['now']) }}</td><td class="n">{{ $cnt ? $r['before'] : Rp::fmt($r['before']) }}</td>
        <td class="n">{{ $r['pct'] === null ? '-' : ($r['delta'] > 0 ? '+' : '') . number_format($r['pct'], 1, ',', '.') . '%' }}</td></tr>@endforeach
</table>
@endif

<h2>5. Statistik penerima</h2>
<table>
    <tr><td>Rata-rata SHU bruto</td><td class="n">{{ Rp::fmt($st['avg_gross']) }}</td><td>Median</td><td class="n">{{ Rp::fmt($st['median_gross']) }}</td></tr>
    <tr><td>Tertinggi</td><td class="n">{{ Rp::fmt($st['max_gross']) }}</td><td>Terendah</td><td class="n">{{ Rp::fmt($st['min_gross']) }}</td></tr>
    <tr><td>Porsi 10% penerima teratas</td><td class="n">{{ $st['top10_share'] }}%</td><td>Indeks Gini</td><td class="n">{{ number_format($st['gini'], 3, ',', '.') }}</td></tr>
    <tr><td>Sisa pembulatan</td><td class="n">{{ Rp::fmt($st['rounding']) }}</td><td>Anggota bobot nol</td><td class="n">{{ $st['zero'] }}</td></tr>
</table>

@if($phu)
<div class="brk"></div>
<h2>6. Laba rugi (PHU) {{ $period->year }}</h2>
<table>
    @foreach(['pendapatan' => 'Pendapatan', 'pajak' => 'Pajak', 'beban' => 'Beban usaha', 'rat' => 'Biaya RAT'] as $k => $title)
        <tr><th colspan="2">{{ $title }}</th></tr>
        @foreach($phu[$k]['lines'] as $l)@if($l['amount'] != 0)<tr><td>{{ $l['label'] }}</td><td class="n">{{ Rp::fmt($l['amount']) }}</td></tr>@endif @endforeach
        <tr class="tot"><td>Jumlah {{ strtolower($title) }}</td><td class="n">{{ Rp::fmt($phu[$k]['total']) }}</td></tr>
    @endforeach
    <tr class="tot"><td>Laba bersih (buku besar)</td><td class="n">{{ Rp::fmt($phu['laba_bersih_buku']) }}</td></tr>
</table>
@endif

@if($neraca)
<h2>7. Neraca per 31 Desember {{ $period->year }}</h2>
<table>
    <tr><th>Aktiva</th><th class="n"></th></tr>
    @foreach($neraca['aktiva'] as $sec)
        <tr><td colspan="2"><b>{{ $sec['title'] }}</b></td></tr>
        @foreach($sec['lines'] as $l)@if($l['amount'] != 0)<tr><td>&nbsp;&nbsp;{{ $l['label'] }}</td><td class="n">{{ Rp::fmt($l['amount']) }}</td></tr>@endif @endforeach
        <tr><td>&nbsp;&nbsp;<i>Subtotal</i></td><td class="n">{{ Rp::fmt($sec['subtotal']) }}</td></tr>
    @endforeach
    <tr class="tot"><td>Total aktiva</td><td class="n">{{ Rp::fmt($neraca['total_aktiva']) }}</td></tr>
    <tr><th>Pasiva</th><th class="n"></th></tr>
    @foreach($neraca['pasiva'] as $sec)
        <tr><td colspan="2"><b>{{ $sec['title'] }}</b></td></tr>
        @foreach($sec['lines'] as $l)@if($l['amount'] != 0)<tr><td>&nbsp;&nbsp;{{ $l['label'] }}</td><td class="n">{{ Rp::fmt($l['amount']) }}</td></tr>@endif @endforeach
        <tr><td>&nbsp;&nbsp;<i>Subtotal</i></td><td class="n">{{ Rp::fmt($sec['subtotal']) }}</td></tr>
    @endforeach
    <tr class="tot"><td>Total pasiva</td><td class="n">{{ Rp::fmt($neraca['total_pasiva']) }}</td></tr>
</table>
<div class="{{ $neraca['balanced'] ? 'ok' : 'bad' }}">{{ $neraca['balanced'] ? 'Neraca seimbang.' : 'Neraca tidak seimbang, selisih ' . Rp::fmt($neraca['selisih']) }}</div>
@endif

<div class="brk"></div>
<h2>8. Daftar penerima SHU</h2>
<table>
    <tr><th>#</th><th>Anggota</th><th class="n">Simpanan</th><th class="n">Bruto</th><th class="n">PPh</th><th class="n">Bersih</th><th>Status</th></tr>
    @foreach($insight['members'] as $r)
        <tr><td>{{ $r['rank'] }}</td><td>{{ $r['name'] }}</td><td class="n">{{ Rp::num($r['simpanan']) }}</td><td class="n">{{ Rp::num($r['gross']) }}</td>
            <td class="n">{{ Rp::num($r['pph']) }}</td><td class="n">{{ Rp::num($r['net']) }}</td><td>{{ $r['gross'] <= 0 ? 'Nol' : ($r['status'] === 'paid' ? 'Dibayar' : 'Belum') }}</td></tr>
    @endforeach
    <tr class="tot"><td colspan="3">Total</td><td class="n">{{ Rp::fmt($st['sum_gross']) }}</td><td class="n">{{ Rp::fmt($st['sum_pph']) }}</td><td class="n">{{ Rp::fmt($st['sum_net']) }}</td><td></td></tr>
</table>

<h2>9. Kontrol & rekonsiliasi</h2>
<table>
    @foreach($c['items'] as $x)
        <tr><td style="width:34px" class="{{ ['ok'=>'ok','fail'=>'bad','warn'=>'warn','na'=>''][$x['status']] }}"><b>{{ ['ok'=>'OK','fail'=>'GAGAL','warn'=>'CEK','na'=>'-'][$x['status']] }}</b></td>
            <td>{{ $x['label'] }}<div class="sub">{{ $x['detail'] }}</div></td></tr>
    @endforeach
</table>

<h2>10. Jejak audit</h2>
<table>
    @foreach($insight['audit'] as $a)
        <tr><td style="width:110px">{{ $a['at']->format('d M Y H:i') }}</td><td>{{ $a['what'] }}@if($a['by']) — {{ $a['by'] }}@endif<div class="sub">{{ $a['detail'] }}</div></td></tr>
    @endforeach
</table>

<div class="sign">
    <div><hr>Ketua</div><div><hr>Sekretaris</div><div><hr>Bendahara</div>
</div>
</div>
</body>
</html>
