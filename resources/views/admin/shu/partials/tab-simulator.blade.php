@php $f = $insight['flow']; @endphp
<div class="card">
    <div class="card-header"><span class="card-title">Simulator skenario SHU</span>
        <span class="badge badge-info">Tidak menyimpan apa pun</span></div>
    <div class="card-body">
        <p class="flow-note" style="margin:0 0 12px">Ubah pendapatan, biaya, persentase pos, atau PPh, lalu lihat dampaknya ke dana anggota dan SHU tiap orang. Perhitungan memakai rumus yang sama dengan kalkulasi asli.</p>
        <div class="sim-grid">
            <label>Pendapatan jasa<input type="number" id="sim_income_interest" class="form-control" min="0" step="1000" value="{{ $f['jasa'] }}"></label>
            <label>Pendapatan lain<input type="number" id="sim_income_other" class="form-control" min="0" step="1000" value="{{ $f['lain'] }}"></label>
            <label>Biaya operasional<input type="number" id="sim_operational_cost" class="form-control" min="0" step="1000" value="{{ $f['cost'] }}"></label>
            <label>PPh SHU (%)<input type="number" id="sim_pph_rate" class="form-control" min="0" max="30" step="0.5" value="{{ $pphRate ?? 10 }}"></label>
            <label>Jasa modal (%)<input type="number" id="sim_pct_modal" class="form-control" min="0" max="100" step="0.5" value="{{ (float) $period->pct_modal }}"></label>
            <label>Jasa usaha (%)<input type="number" id="sim_pct_usaha" class="form-control" min="0" max="100" step="0.5" value="{{ (float) $period->pct_usaha }}"></label>
            <label>Cadangan (%)<input type="number" id="sim_pct_cadangan" class="form-control" min="0" max="100" step="0.5" value="{{ (float) $period->pct_cadangan }}"></label>
            <div class="sim-sum"><span>Jumlah pos</span><b id="simPctSum">-</b></div>
        </div>
        <div class="sim-actions">
            <button class="btn btn-outline btn-sm" data-preset="40,40,20">Preset 40/40/20</button>
            <button class="btn btn-outline btn-sm" data-preset="50,30,20">50/30/20</button>
            <button class="btn btn-outline btn-sm" data-preset="0,40,25">Mode buku besar (0/40/25)</button>
            <button class="btn btn-outline btn-sm" id="simReset">Kembalikan ke data tersimpan</button>
            <button class="btn btn-primary btn-sm" id="simRun">Jalankan simulasi</button>
        </div>
        <div id="simResult" class="sim-result"></div>
    </div>
</div>
