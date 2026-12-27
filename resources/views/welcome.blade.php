<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Koperasi Tirta Langgeng — Laporan Keuangan</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --primary:#1a56db;--primary-light:#e8effd;
  --success:#10b981;--success-light:#d1fae5;
  --warning:#f59e0b;--warning-light:#fef3c7;
  --danger:#ef4444;--danger-light:#fee2e2;
  --info:#0ea5e9;
  --bg:#f0f4f8;--surface:#ffffff;--surface-2:#f8fafc;
  --border:#e2e8f0;--border-light:#f1f5f9;
  --text-primary:#0f172a;--text-secondary:#64748b;--text-muted:#94a3b8;
  --radius:12px;--radius-sm:8px;--radius-lg:16px;
  --shadow-sm:0 1px 3px rgba(0,0,0,.06);
  --shadow:0 4px 16px rgba(0,0,0,.06);
}

html{font-size:15px;scroll-behavior:smooth}
body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--bg);color:var(--text-primary);-webkit-font-smoothing:antialiased}

/* NAV */
.topnav{
  background:var(--surface);border-bottom:1px solid var(--border);
  padding:0 clamp(16px,4vw,48px);
  display:flex;align-items:center;justify-content:space-between;height:60px;
  position:sticky;top:0;z-index:50;
}
.brand{display:flex;align-items:center;gap:10px;text-decoration:none}
.brand-mark{
  width:34px;height:34px;border-radius:8px;background:var(--primary);
  display:flex;align-items:center;justify-content:center;
  font-size:12px;font-weight:700;color:#fff;letter-spacing:-.5px;
}
.brand-name{font-size:15px;font-weight:700;color:var(--text-primary)}
.brand-sub{font-size:10px;color:var(--text-muted);font-weight:400}
.nav-right{display:flex;align-items:center;gap:10px}
.btn-login{
  padding:8px 18px;border-radius:8px;background:var(--primary);
  color:#fff;font-size:13px;font-weight:600;text-decoration:none;
  transition:background .15s;
}
.btn-login:hover{background:var(--primary-dark,#1244b0)}

/* PAGE */
.page{max-width:960px;margin:0 auto;padding:28px clamp(16px,4vw,48px) 60px}

/* HEADER */
.page-header{margin-bottom:24px;display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:12px}
.page-title{font-size:22px;font-weight:700;color:var(--text-primary);letter-spacing:-.5px}
.page-sub{font-size:13px;color:var(--text-secondary);margin-top:3px}
.live-badge{display:flex;align-items:center;gap:6px;font-size:12px;color:var(--text-secondary)}
.live-dot{width:7px;height:7px;border-radius:50%;background:var(--success);animation:blink 2s infinite}
@keyframes blink{0%,100%{opacity:1}50%{opacity:.3}}

/* KPI GRID */
.section-eyebrow{font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);margin-bottom:10px}
.kpi-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:24px}
.kpi{
  background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);
  padding:18px 20px;box-shadow:var(--shadow-sm);position:relative;overflow:hidden;
}
.kpi::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:var(--kpi-color,var(--primary))}
.kpi-label{font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);margin-bottom:10px}
.kpi-val{font-size:22px;font-weight:700;color:var(--text-primary);letter-spacing:-1px;line-height:1}
.kpi-sub{font-size:12px;color:var(--text-secondary);margin-top:6px}
.kpi.blue{--kpi-color:var(--primary)} .kpi.green{--kpi-color:var(--success)}
.kpi.amber{--kpi-color:var(--warning)} .kpi.purple{--kpi-color:#8b5cf6}

/* TWO COL */
.two-col{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:24px}
.card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);padding:20px 22px;box-shadow:var(--shadow-sm)}
.card-title{font-size:13px;font-weight:700;color:var(--text-primary);margin-bottom:16px}

/* BARS */
.bar-item{margin-bottom:12px}
.bar-item:last-child{margin-bottom:0}
.bar-meta{display:flex;justify-content:space-between;font-size:12px;margin-bottom:5px}
.bar-meta span:first-child{color:var(--text-secondary)}
.bar-meta span:last-child{font-weight:600;color:var(--text-primary)}
.bar-track{height:6px;background:var(--border-light);border-radius:100px;overflow:hidden}
.bar-fill{height:100%;border-radius:100px;transition:width 1s ease}

/* STAT ROWS */
.stat-row{display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid var(--border-light);font-size:13px}
.stat-row:last-child{border-bottom:none}
.stat-row-lbl{color:var(--text-secondary)}
.stat-row-val{font-weight:600;color:var(--text-primary)}
.stat-row-val.green{color:var(--success)}
.stat-row-val.blue{color:var(--primary)}
.stat-row-val.amber{color:var(--warning)}
.stat-row-val.danger{color:var(--danger)}

/* NPL METER */
.npl-meter{margin:10px 0 6px}
.npl-track{height:8px;background:var(--border-light);border-radius:100px;overflow:hidden}
.npl-fill{height:100%;border-radius:100px;transition:width 1s ease}
.npl-zones{display:flex;justify-content:space-between;font-size:10px;color:var(--text-muted);margin-top:4px}

/* CHART */
.chart-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);padding:20px 22px;box-shadow:var(--shadow-sm);margin-bottom:24px}

/* FOOTER */
.page-footer{text-align:center;font-size:12px;color:var(--text-muted);padding-top:24px;border-top:1px solid var(--border)}
.page-footer a{color:var(--primary);text-decoration:none;font-weight:600}

/* LOADING */
.skeleton{background:linear-gradient(90deg,var(--border-light) 25%,var(--border) 50%,var(--border-light) 75%);background-size:200%;animation:shimmer 1.5s infinite;border-radius:6px;display:inline-block;height:1em;width:80%}
@keyframes shimmer{0%{background-position:200%}100%{background-position:-200%}}

@media(max-width:600px){
  .two-col{grid-template-columns:1fr}
  .kpi-grid{grid-template-columns:1fr 1fr}
}
</style>
</head>
<body>

<nav class="topnav">
  <a href="{{ route('landing') }}" class="brand">
    <div class="brand-mark">KTL</div>
    <div>
      <div class="brand-name">Tirta Langgeng</div>
      <div class="brand-sub">Koperasi Digital</div>
    </div>
  </a>
  <div class="nav-right">
    <a href="{{ route('login') }}" class="btn-login">Masuk →</a>
  </div>
</nav>

<div class="page">

  <div class="page-header">
    <div>
      <div class="page-title">Laporan Keuangan</div>
      <div class="page-sub">Data keuangan koperasi yang dapat diakses publik</div>
    </div>
    <div class="live-badge">
      <span class="live-dot"></span>
      <span id="updated-at">Memuat...</span>
    </div>
  </div>

  {{-- KPI --}}
  <div class="section-eyebrow">Ringkasan Aset</div>
  <div class="kpi-grid">
    <div class="kpi blue">
      <div class="kpi-label">Total Simpanan</div>
      <div class="kpi-val" id="kpi-simpanan"><span class="skeleton"></span></div>
      <div class="kpi-sub">Pokok + Wajib + Sukarela</div>
    </div>
    <div class="kpi green">
      <div class="kpi-label">Anggota Aktif</div>
      <div class="kpi-val" id="kpi-anggota"><span class="skeleton"></span></div>
      <div class="kpi-sub">Terdaftar & aktif</div>
    </div>
    <div class="kpi amber">
      <div class="kpi-label">Pinjaman Outstanding</div>
      <div class="kpi-val" id="kpi-pinjaman"><span class="skeleton"></span></div>
      <div class="kpi-sub">Aktif & overdue</div>
    </div>
    <div class="kpi purple">
      <div class="kpi-label">Bagi Hasil Terakhir</div>
      <div class="kpi-val" id="kpi-bagi"><span class="skeleton"></span></div>
      <div class="kpi-sub" id="kpi-bagi-label">—</div>
    </div>
  </div>

  {{-- TWO COL --}}
  <div class="two-col">
    <div class="card">
      <div class="card-title">Komposisi Simpanan</div>
      <div class="bar-item">
        <div class="bar-meta"><span>Simpanan Pokok</span><span id="lbl-pokok">—</span></div>
        <div class="bar-track"><div class="bar-fill" id="fill-pokok" style="background:var(--primary);width:0%"></div></div>
      </div>
      <div class="bar-item">
        <div class="bar-meta"><span>Simpanan Wajib</span><span id="lbl-wajib">—</span></div>
        <div class="bar-track"><div class="bar-fill" id="fill-wajib" style="background:var(--info);width:0%"></div></div>
      </div>
      <div class="bar-item">
        <div class="bar-meta"><span>Simpanan Sukarela</span><span id="lbl-sukarela">—</span></div>
        <div class="bar-track"><div class="bar-fill" id="fill-sukarela" style="background:#8b5cf6;width:0%"></div></div>
      </div>
    </div>

    <div class="card">
      <div class="card-title">Kesehatan Portofolio</div>
      <div class="stat-row">
        <span class="stat-row-lbl">NPL Ratio</span>
        <span class="stat-row-val" id="stat-npl">—</span>
      </div>
      <div class="npl-meter">
        <div class="npl-track"><div class="npl-fill" id="npl-fill" style="width:0%"></div></div>
        <div class="npl-zones"><span>Sehat &lt;5%</span><span>Waspada 5–10%</span><span>Tinggi &gt;10%</span></div>
      </div>
      <div class="stat-row">
        <span class="stat-row-lbl">Status</span>
        <span class="stat-row-val green" id="stat-status">—</span>
      </div>
      <div class="stat-row">
        <span class="stat-row-lbl">Rasio Pinjaman/Simpanan</span>
        <span class="stat-row-val blue" id="stat-rasio">—</span>
      </div>
      <div class="stat-row">
        <span class="stat-row-lbl">Rata-rata Simpanan/Anggota</span>
        <span class="stat-row-val" id="stat-avg">—</span>
      </div>
    </div>
  </div>

  {{-- CHART --}}
  <div class="chart-card">
    <div class="card-title">Tren Pinjaman Dicairkan — 6 Bulan Terakhir</div>
    <div style="position:relative;height:220px;width:100%">
      <canvas id="loanChart" role="img" aria-label="Grafik batang tren pinjaman dicairkan 6 bulan terakhir">Data tren pinjaman.</canvas>
    </div>
  </div>

  <div class="page-footer">
    Data bersumber langsung dari sistem koperasi &mdash; diperbarui setiap halaman dibuka. &nbsp;
    <a href="{{ route('login') }}">Login sebagai anggota →</a>
  </div>

</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js"></script>
<script>
const API_URL = '{{ route("public.stats") }}';
let chartInst = null;

function fmt(n){
  n = parseFloat(n)||0;
  if(n>=1e9) return 'Rp '+(n/1e9).toFixed(2)+' M';
  if(n>=1e6) return 'Rp '+(n/1e6).toFixed(1)+' jt';
  if(n>=1e3) return 'Rp '+Math.round(n/1e3)+' rb';
  return 'Rp '+Math.round(n).toLocaleString('id-ID');
}

function setEl(id, val){
  const el = document.getElementById(id);
  if(el) el.innerHTML = val;
}

function setW(id, w){
  const el = document.getElementById(id);
  if(el) el.style.width = Math.min(100, Math.max(0, w))+'%';
}

function renderChart(trend){
  const ctx = document.getElementById('loanChart');
  if(!ctx||!trend||!trend.length) return;
  if(chartInst) chartInst.destroy();
  chartInst = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: trend.map(t => t.label),
      datasets:[{
        label: 'Dicairkan',
        data: trend.map(t => Math.round(t.value)),
        backgroundColor: '#1a56db',
        borderRadius: 5,
        borderSkipped: false,
      }]
    },
    options:{
      responsive:true, maintainAspectRatio:false,
      plugins:{
        legend:{display:false},
        tooltip:{callbacks:{label: c => ' '+fmt(c.raw)}}
      },
      scales:{
        x:{grid:{display:false}, ticks:{font:{size:11},color:'#64748b',autoSkip:false}},
        y:{grid:{color:'rgba(0,0,0,.04)'}, ticks:{font:{size:11},color:'#64748b',callback:v=>fmt(v)}}
      }
    }
  });
}

function render(d){
  setEl('kpi-simpanan', fmt(d.total_simpanan));
  setEl('kpi-pinjaman', fmt(d.total_pinjaman));
  setEl('kpi-anggota',  d.total_anggota+' anggota');
  setEl('kpi-bagi',     fmt(d.last_bagi_hasil));
  setEl('kpi-bagi-label', d.last_bagi_hasil_label||'—');
  setEl('updated-at',   'Diperbarui: '+d.updated_at);

  const total = (d.simpanan_pokok+d.simpanan_wajib+d.simpanan_sukarela)||1;
  setEl('lbl-pokok',    fmt(d.simpanan_pokok));
  setEl('lbl-wajib',    fmt(d.simpanan_wajib));
  setEl('lbl-sukarela', fmt(d.simpanan_sukarela));
  setW('fill-pokok',    d.simpanan_pokok/total*100);
  setW('fill-wajib',    d.simpanan_wajib/total*100);
  setW('fill-sukarela', d.simpanan_sukarela/total*100);

  const npl = parseFloat(d.npl_ratio)||0;
  const nplEl = document.getElementById('stat-npl');
  if(nplEl){
    nplEl.textContent = npl.toFixed(2)+'%';
    nplEl.className = 'stat-row-val '+(npl<5?'green':npl<10?'amber':'danger');
  }
  setW('npl-fill', npl*4);
  const fill = document.getElementById('npl-fill');
  if(fill) fill.style.background = npl<5?'#10b981':npl<10?'#f59e0b':'#ef4444';

  const statusEl = document.getElementById('stat-status');
  if(statusEl){
    statusEl.textContent = npl<5?'Sehat ✓':npl<10?'Waspada':'Perlu Perhatian';
    statusEl.className = 'stat-row-val '+(npl<5?'green':npl<10?'amber':'danger');
  }

  const rasio = d.total_simpanan>0
    ? Math.round(d.total_pinjaman/d.total_simpanan*100)+'%' : '0%';
  setEl('stat-rasio', rasio);

  const avg = d.total_anggota>0
    ? fmt(d.total_simpanan/d.total_anggota) : 'Rp 0';
  setEl('stat-avg', avg);

  renderChart(d.loan_trend||[]);
}

fetch(API_URL)
  .then(r => r.json())
  .then(json => { if(json.success) render(json.data); })
  .catch(e => console.error('Stats error:', e));
</script>
</body>
</html>