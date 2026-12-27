'use strict';

function getCsrf() { return document.querySelector('meta[name="csrf-token"]')?.content || ''; }
function formatRp(v) { return 'Rp ' + (parseFloat(v)||0).toLocaleString('id-ID'); }

async function apiFetch(url, opts = {}) {
    const res = await fetch(url, {
        headers: { 'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':getCsrf(), ...opts.headers },
        ...opts,
    });
    return res.json();
}

function getPphRate() {
    return parseFloat(document.getElementById('pphRateInput')?.value || '10') || 10;
}

/* ============================================================
   CREATE PAGE
   ============================================================ */
const shuCreate = {
    updateAlokasi() {
        const modal    = parseFloat(document.getElementById('pct_modal')?.value)    || 0;
        const usaha    = parseFloat(document.getElementById('pct_usaha')?.value)    || 0;
        const cadangan = parseFloat(document.getElementById('pct_cadangan')?.value) || 0;
        const total    = round2(modal + usaha + cadangan);
        const sisa     = round2(100 - total);

        const totalEl = document.getElementById('pctTotal');
        const sisaEl  = document.getElementById('pctSisa');
        const warn    = document.getElementById('pctWarning');

        if (totalEl) totalEl.textContent = total + '%';
        if (sisaEl)  sisaEl.textContent  = Math.max(0, sisa) + '%';
        if (warn) {
            if (total > 100) {
                warn.style.display = 'block';
                warn.textContent   = `Total persentase ${total}% melebihi 100%!`;
            } else {
                warn.style.display = 'none';
            }
        }
    },

    async store() {
        const year     = document.getElementById('year')?.value;
        const start    = document.getElementById('period_start')?.value;
        const end      = document.getElementById('period_end')?.value;
        const ops      = document.getElementById('operational_cost')?.value;
        const modal    = document.getElementById('pct_modal')?.value;
        const usaha    = document.getElementById('pct_usaha')?.value;
        const cadangan = document.getElementById('pct_cadangan')?.value;
        const pphRate  = parseFloat(document.getElementById('pph_rate')?.value || '10') || 10;
        const notes    = document.getElementById('notes')?.value;

        if (!year || !start || !end || ops === '') {
            alert('Lengkapi semua field yang wajib diisi.'); return;
        }

        const total = parseFloat(modal||0) + parseFloat(usaha||0) + parseFloat(cadangan||0);
        if (total > 100) { alert(`Total persentase ${round2(total)}% melebihi 100%.`); return; }

        const btn = document.getElementById('btnStoreText');
        if (btn) btn.textContent = 'Menyimpan...';

        try {
            const res = await apiFetch(SHU_STORE_URL, {
                method: 'POST',
                body: JSON.stringify({
                    year, period_start:start, period_end:end,
                    operational_cost: parseFloat(ops),
                    pct_modal: parseFloat(modal), pct_usaha: parseFloat(usaha), pct_cadangan: parseFloat(cadangan),
                    pph_rate: pphRate,
                    notes,
                }),
            });
            if (res.success) window.location.href = res.redirect;
            else alert(res.message || 'Gagal menyimpan.');
        } catch(e) { alert('Terjadi kesalahan.'); }
        finally { if (btn) btn.textContent = 'Buat Periode SHU'; }
    },
};

/* ============================================================
   SHOW PAGE
   ============================================================ */
const shuShow = {

    async openPreview() {
        document.getElementById('modalPreview').classList.add('open');
        document.getElementById('previewBody').innerHTML = '<div style="text-align:center;padding:20px;color:var(--text-muted)">Menghitung simulasi...</div>';

        const pphRate = getPphRate();

        try {
            const res = await apiFetch(`${SHU_ROUTES.preview}?pph_rate=${pphRate}`);
            if (!res.success) {
                document.getElementById('previewBody').innerHTML = `<p style="color:var(--danger)">${res.message}</p>`;
                return;
            }
            const d = res.data;

            document.getElementById('previewBody').innerHTML = `
                <div class="payment-summary" style="margin-bottom:14px;">
                    <div class="payment-summary-row"><span>Total Pendapatan</span><span class="rp-value">${formatRp(d.total_income)}</span></div>
                    <div class="payment-summary-row"><span>Biaya Operasional</span><span class="rp-value" style="color:var(--danger)">${formatRp(d.operational_cost)}</span></div>
                    <div class="payment-summary-row total"><span>Total SHU Bersih</span><span class="rp-value" style="color:var(--success)">${formatRp(d.total_shu)}</span></div>
                    <div class="payment-summary-row"><span>Dana Jasa Modal (${d.pct_modal}%)</span><span class="rp-value">${formatRp(d.dana_modal)}</span></div>
                    <div class="payment-summary-row"><span>Dana Jasa Usaha (${d.pct_usaha}%)</span><span class="rp-value">${formatRp(d.dana_usaha)}</span></div>
                    <div class="payment-summary-row"><span>Dana Cadangan (${d.pct_cadangan}%)</span><span class="rp-value">${formatRp(d.dana_cadangan)}</span></div>
                    <div class="payment-summary-row" style="color:var(--danger)"><span>Total PPh SHU (${d.pph_rate}%)</span><span class="rp-value">- ${formatRp(d.total_pph)}</span></div>
                    <div class="payment-summary-row total" style="color:var(--success)"><span>Total SHU Bersih ke Anggota</span><span class="rp-value">${formatRp(d.total_shu_net)}</span></div>
                </div>
                <div style="font-size:.75rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:8px;">
                    Estimasi per Anggota (${d.total_members} anggota)
                </div>
                <table style="width:100%;border-collapse:collapse;font-size:.78rem;">
                    <thead style="background:var(--surface-2);">
                        <tr>
                            <th style="padding:6px 10px;text-align:left">Nama</th>
                            <th style="padding:6px 10px;text-align:right">Simpanan</th>
                            <th style="padding:6px 10px;text-align:right">SHU Kotor</th>
                            <th style="padding:6px 10px;text-align:right;color:var(--danger)">PPh ${d.pph_rate}%</th>
                            <th style="padding:6px 10px;text-align:right;font-weight:700;color:var(--success)">SHU Bersih</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${d.items.map(i => `
                            <tr style="border-top:1px solid var(--border-light)">
                                <td style="padding:5px 10px;font-weight:600">${i.name}</td>
                                <td style="padding:5px 10px;text-align:right;font-family:monospace">${formatRp(i.simpanan_total)}</td>
                                <td style="padding:5px 10px;text-align:right;font-family:monospace">${formatRp(i.shu_total)}</td>
                                <td style="padding:5px 10px;text-align:right;font-family:monospace;color:var(--danger)">- ${formatRp(i.pph_amount)}</td>
                                <td style="padding:5px 10px;text-align:right;font-family:monospace;font-weight:700;color:var(--success)">${formatRp(i.shu_net)}</td>
                            </tr>`).join('')}
                    </tbody>
                    <tfoot>
                        <tr style="border-top:2px solid var(--border);background:var(--surface-2)">
                            <td style="padding:7px 10px;font-weight:700" colspan="2">Total</td>
                            <td style="padding:7px 10px;text-align:right;font-weight:700">${formatRp(d.total_shu_dibagi)}</td>
                            <td style="padding:7px 10px;text-align:right;font-weight:700;color:var(--danger)">- ${formatRp(d.total_pph)}</td>
                            <td style="padding:7px 10px;text-align:right;font-weight:800;color:var(--success)">${formatRp(d.total_shu_net)}</td>
                        </tr>
                    </tfoot>
                </table>`;

        } catch(e) { console.error(e); }
    },

    async calculate() {
        const pphRate = getPphRate();
        if (!confirm(`Kalkulasi SHU dengan PPh ${pphRate}% akan disimpan ke database. Lanjutkan?`)) return;

        try {
            const res = await apiFetch(SHU_ROUTES.calculate, {
                method: 'POST',
                body: JSON.stringify({ pph_rate: pphRate }),
            });
            if (res.success) { alert(res.message); location.reload(); }
            else alert(res.message || 'Gagal kalkulasi.');
        } catch(e) { alert('Terjadi kesalahan.'); }
    },

    openDistribute() {
        // Update info PPh di modal distribute
        const pphRate = getPphRate();
        const pphEl   = document.getElementById('distPphInfo');
        if (pphEl) pphEl.textContent = `PPh ${pphRate}% sudah dipotong — yang dibayarkan ke anggota adalah SHU bersih.`;
        document.getElementById('modalDistribute').classList.add('open');
    },

    async distribute() {
        const method  = document.getElementById('distMethod')?.value;
        const btn     = document.getElementById('btnDistribute');
        const txt     = document.getElementById('btnDistributeText');
        btn.disabled  = true; txt.textContent = 'Memproses...';

        try {
            const res = await apiFetch(SHU_ROUTES.distribute, {
                method: 'POST',
                body: JSON.stringify({ method }),
            });
            if (res.success) {
                document.getElementById('modalDistribute').classList.remove('open');
                alert(res.message);
                location.reload();
            } else alert(res.message || 'Gagal distribusi.');
        } catch(e) { alert('Terjadi kesalahan.'); }
        finally { btn.disabled = false; txt.textContent = 'Distribusikan Sekarang'; }
    },

    openAddIncome() {
        document.getElementById('incomeDesc').value   = '';
        document.getElementById('incomeAmount').value = '';
        document.getElementById('modalAddIncome').classList.add('open');
    },

    async addIncome() {
        const desc   = document.getElementById('incomeDesc')?.value;
        const amount = parseFloat(document.getElementById('incomeAmount')?.value) || 0;
        if (!desc || !amount) { alert('Lengkapi semua field.'); return; }

        const btn = document.getElementById('btnAddIncomeText');
        if (btn) btn.textContent = 'Menyimpan...';

        try {
            const res = await apiFetch(SHU_ROUTES.addIncome, { method:'POST', body: JSON.stringify({ description:desc, amount }) });
            if (res.success) { document.getElementById('modalAddIncome').classList.remove('open'); location.reload(); }
            else alert(res.message || 'Gagal.');
        } catch(e) { alert('Terjadi kesalahan.'); }
        finally { if (btn) btn.textContent = 'Tambah'; }
    },

    async deleteIncome(id) {
        if (!confirm('Hapus pendapatan ini?')) return;
        try {
            const res = await apiFetch(SHU_ROUTES.deleteIncome(id), { method:'DELETE', body: JSON.stringify({}) });
            if (res.success) location.reload();
            else alert(res.message);
        } catch(e) { alert('Terjadi kesalahan.'); }
    },
};

/* ── Close modals on backdrop ──────────────────────────────── */
document.addEventListener('click', e => {
    ['modalPreview','modalDistribute','modalAddIncome'].forEach(id => {
        if (e.target.id === id) document.getElementById(id)?.classList.remove('open');
    });
});

function round2(v) { return Math.round(v * 100) / 100; }

window.shuCreate = shuCreate;
window.shuShow   = shuShow;