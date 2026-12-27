/* SHU: tab, filter/urut anggota, simulator skenario. */
(function () {
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
    const rp   = n => 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID');
    const esc  = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    /* ---------- Tab ---------- */
    function openTab(name) {
        const b = document.querySelector(`.stab[data-tab="${name}"]`);
        if (!b) return;
        document.querySelectorAll('.stab').forEach(x => x.classList.toggle('active', x === b));
        document.querySelectorAll('.stab-panel').forEach(p => p.classList.toggle('active', p.id === 'stab-' + name));
        try { history.replaceState(null, '', '#' + name); } catch (e) {}
    }
    document.querySelectorAll('.stab').forEach(b => b.addEventListener('click', () => openTab(b.dataset.tab)));
    if (location.hash) openTab(location.hash.slice(1));

    /* ---------- Tabel anggota ---------- */
    const table = document.getElementById('mTable');
    if (table) {
        const body = table.tBodies[0];
        const rows = [...body.querySelectorAll('tr[data-rank]')];
        const q = document.getElementById('mSearch'), sort = document.getElementById('mSort'), st = document.getElementById('mStatus');
        const info = document.getElementById('mInfo');

        function apply() {
            const term = q.value.trim().toLowerCase(), status = st.value, key = sort.value;
            let vis = rows.filter(r => (!term || r.dataset.name.includes(term)) && (!status || r.dataset.status === status));
            vis.sort((a, b) => {
                if (key === 'name') return a.dataset.title.localeCompare(b.dataset.title);
                if (key === 'rank') return a.dataset.rank - b.dataset.rank;
                return b.dataset[key] - a.dataset[key];
            });
            rows.forEach(r => r.style.display = 'none');
            vis.forEach(r => { r.style.display = ''; body.appendChild(r); });
            info.textContent = `${vis.length} dari ${rows.length} anggota`;
        }
        [q, sort, st].forEach(el => el.addEventListener('input', apply));
        apply();
    }

    /* ---------- Simulator ---------- */
    const ids = ['income_interest', 'income_other', 'operational_cost', 'pph_rate', 'pct_modal', 'pct_usaha', 'pct_cadangan'];
    const el  = k => document.getElementById('sim_' + k);
    if (el('income_interest')) {
        const initial = Object.fromEntries(ids.map(k => [k, el(k).value]));

        function pctSum() {
            const s = ['pct_modal', 'pct_usaha', 'pct_cadangan'].reduce((a, k) => a + (parseFloat(el(k).value) || 0), 0);
            const out = document.getElementById('simPctSum');
            out.textContent = s.toFixed(2).replace(/\.?0+$/, '') + '%';
            out.className = Math.abs(s - 100) < 0.005 ? 'good' : 'bad';
            return s;
        }
        ['pct_modal', 'pct_usaha', 'pct_cadangan'].forEach(k => el(k).addEventListener('input', pctSum));
        pctSum();

        document.querySelectorAll('[data-preset]').forEach(b => b.addEventListener('click', () => {
            const [m, u, c] = b.dataset.preset.split(',');
            el('pct_modal').value = m; el('pct_usaha').value = u; el('pct_cadangan').value = c; pctSum();
        }));
        document.getElementById('simReset').addEventListener('click', () => {
            ids.forEach(k => el(k).value = initial[k]); pctSum();
            document.getElementById('simResult').innerHTML = '';
        });

        document.getElementById('simRun').addEventListener('click', async () => {
            const box = document.getElementById('simResult'), btn = document.getElementById('simRun');
            const payload = Object.fromEntries(ids.map(k => [k, el(k).value === '' ? null : Number(el(k).value)]));
            btn.disabled = true; box.innerHTML = '<div class="empty-box">Menghitung...</div>';
            try {
                const res = await fetch(SHU_INSIGHT.simulate, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify(payload),
                });
                const j = await res.json();
                if (!res.ok || !j.success) throw new Error(j.message || Object.values(j.errors || {}).flat().join(' ') || 'Gagal menghitung');
                box.innerHTML = render(j.data);
            } catch (e) {
                box.innerHTML = `<div class="empty-box" style="color:var(--danger)">${esc(e.message)}</div>`;
            } finally { btn.disabled = false; }
        });

        function render(d) {
            const warn = d.valid ? '' : `<div class="empty-box" style="color:#b45309;margin-bottom:12px">Jumlah persentase pos ${d.pct_sum}% (harus 100%). Hasil di bawah tetap dihitung apa adanya.</div>`;
            const diff = d.saved_sum_net === null ? '' :
                `<small>${d.sum_net - d.saved_sum_net >= 0 ? '+' : '-'}${rp(Math.abs(d.sum_net - d.saved_sum_net))} vs tersimpan</small>`;
            const list = (arr, cls) => arr.length ? arr.map(i =>
                `<tr><td>${esc(i.name)}</td><td class="n">${rp(i.saved_net)}</td><td class="n">${rp(i.shu_net)}</td><td class="n ${cls}">${i.delta_net > 0 ? '+' : '-'}${rp(Math.abs(i.delta_net))}</td></tr>`).join('')
                : '<tr><td colspan="4" style="color:var(--text-muted)">Tidak ada perubahan.</td></tr>';
            return warn + `
              <div class="kpi-row">
                <div class="kpi"><span>SHU kotor</span><b>${rp(d.total_shu)}</b><small>pendapatan ${rp(d.total_income)}</small></div>
                <div class="kpi"><span>Dana untuk anggota</span><b>${rp(d.member_pool)}</b><small>modal ${rp(d.dana_modal)} · usaha ${rp(d.dana_usaha)}</small></div>
                <div class="kpi"><span>Cadangan</span><b>${rp(d.dana_cadangan)}</b></div>
                <div class="kpi"><span>Bruto dibagi</span><b>${rp(d.sum_gross)}</b><small>PPh ${rp(d.sum_pph)}</small></div>
                <div class="kpi"><span>Bersih ke anggota</span><b>${rp(d.sum_net)}</b>${diff}</div>
                <div class="kpi"><span>Penerima</span><b>${d.receiving}</b><small>rata-rata ${rp(d.avg_gross)}</small></div>
              </div>
              <div class="shu-grid">
                <div><h4 style="margin:0 0 8px;font-size:.82rem">10 penerima terbesar</h4>
                  <table class="mini"><tr><th>Anggota</th><th class="n">Simpanan</th><th class="n">Bruto</th><th class="n">Bersih</th></tr>
                  ${d.top.map(i => `<tr><td>${esc(i.name)}</td><td class="n">${rp(i.simpanan_total)}</td><td class="n">${rp(i.shu_total)}</td><td class="n"><b>${rp(i.shu_net)}</b></td></tr>`).join('')}</table></div>
                <div>
                  <h4 style="margin:0 0 8px;font-size:.82rem">Paling naik dibanding tersimpan</h4>
                  <table class="mini"><tr><th>Anggota</th><th class="n">Lama</th><th class="n">Baru</th><th class="n">Selisih</th></tr>${list(d.gainers, 'up')}</table>
                  <h4 style="margin:14px 0 8px;font-size:.82rem">Paling turun</h4>
                  <table class="mini"><tr><th>Anggota</th><th class="n">Lama</th><th class="n">Baru</th><th class="n">Selisih</th></tr>${list(d.losers, 'down')}</table>
                </div>
              </div>`;
        }
    }
})();
