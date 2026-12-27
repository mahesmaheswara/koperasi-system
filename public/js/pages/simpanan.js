'use strict';

const _state = { page: 1, search: '', status: '', timer: null };

function getCsrf() { return document.querySelector('meta[name="csrf-token"]')?.content || ''; }
function formatRp(v) { return 'Rp ' + (parseFloat(v)||0).toLocaleString('id-ID'); }

async function apiFetch(url, opts = {}) {
    const res = await fetch(url, {
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': getCsrf(), ...opts.headers },
        ...opts,
    });
    return res.json();
}

/* ── Load stat cards ─────────────────────────────────────────── */
async function loadSummary() {
    if (!document.getElementById('stat-total_all')) return;
    try {
        const { data } = await apiFetch(SIMPANAN_ROUTES.summary);
        const map = {
            'total_all':      [formatRp(data.total_all),      `${data.total_accounts} anggota aktif`],
            'total_pokok':    [formatRp(data.total_pokok),    'Simpanan pokok'],
            'total_wajib':    [formatRp(data.total_wajib),    'Simpanan wajib'],
            'total_sukarela': [formatRp(data.total_sukarela), `Bagi hasil ${data.profit_summary?.rate || '-'}`],
        };
        Object.entries(map).forEach(([k, [val, sub]]) => {
            const el = document.getElementById(`stat-${k}`);
            const subEl = document.getElementById(`stat-sub-${k}`);
            if (el) { el.textContent = val; el.classList.remove('skeleton'); }
            if (subEl) { subEl.textContent = sub; subEl.classList.remove('skeleton'); }
        });
    } catch(e) { console.error('[Summary]', e); }
}

/* ── Load table ──────────────────────────────────────────────── */
async function loadTable() {
    const params = new URLSearchParams({ page: _state.page, per_page: 10, search: _state.search, status: _state.status });
    try {
        const res = await apiFetch(`${SIMPANAN_ROUTES.list}?${params}`);
        renderTable(res.data, res.total, res.current_page, res.last_page, res.per_page);
    } catch(e) { console.error(e); }
}

function renderTable(rows, total, current, last, perPage) {
    const tbody = document.getElementById('simpananTableBody');
    if (!rows?.length) {
        tbody.innerHTML = `<tr><td colspan="8"><div class="empty-state"><p>Tidak ada data simpanan.</p></div></td></tr>`;
    } else {
        let no = (current-1)*perPage+1;
        tbody.innerHTML = rows.map(r => `
            <tr>
                <td style="color:var(--text-muted)">${no++}</td>
                <td>
                    <div class="member-info">
                        <div class="member-avatar">${r.name.substring(0,2).toUpperCase()}</div>
                        <div>
                            <div class="member-name">${r.name}</div>
                            <div class="member-email">${r.email}</div>
                        </div>
                    </div>
                </td>
                <td class="rp-value" style="color:var(--color-pokok)">${formatRp(r.pokok)}</td>
                <td class="rp-value" style="color:var(--color-wajib)">${formatRp(r.wajib)}</td>
                <td class="rp-value" style="color:var(--color-sukarela)">${formatRp(r.sukarela)}</td>
                <td class="rp-value" style="font-weight:700">${formatRp(r.total)}</td>
                <td><span class="badge ${r.is_active?'badge-success':'badge-danger'}">${r.is_active?'Aktif':'Non-aktif'}</span></td>
                <td>
                    <div class="action-group">
                        <a href="${SIMPANAN_ROUTES.show(r.id)}" class="btn btn-outline btn-sm">Detail</a>
                        <button class="btn btn-primary btn-sm" onclick="simpanan.openDeposit(${r.id},'${r.name.replace(/'/g,"\\'")}',${r.pokok},${r.wajib},${r.sukarela})">Setor</button>
                    </div>
                </td>
            </tr>`).join('');
    }
    const from = total===0?0:(current-1)*perPage+1;
    const to   = Math.min(current*perPage, total);
    document.getElementById('tableInfo').textContent = `Menampilkan ${from}–${to} dari ${total} anggota`;
    document.getElementById('pageInfo').textContent  = `${current} / ${last}`;
    document.getElementById('prevBtn').disabled = current<=1;
    document.getElementById('nextBtn').disabled = current>=last;
}

/* ── Modal deposit dari index ────────────────────────────────── */
let _activeUserId = null;
let _activeBalances = {};

function openDeposit(userId, name, pokok, wajib, sukarela) {
    _activeUserId  = userId;
    _activeBalances = { pokok, wajib, sukarela };
    updateBalanceInfo('deposit');
    document.getElementById('depositAmount').value = '';
    document.getElementById('depositDesc').value   = '';
    document.getElementById('modalDeposit').classList.add('open');
}

function updateBalanceInfo() {
    const b = _activeBalances;
    if (!b) return;
    document.getElementById('info-pokok').textContent    = formatRp(b.pokok);
    document.getElementById('info-wajib').textContent    = formatRp(b.wajib);
    document.getElementById('info-sukarela').textContent = formatRp(b.sukarela);
    document.getElementById('info-total').textContent    = formatRp((b.pokok||0)+(b.wajib||0)+(b.sukarela||0));
}

async function doDeposit() {
    const type   = document.getElementById('depositType').value;
    const amount = document.getElementById('depositAmount').value;
    const desc   = document.getElementById('depositDesc').value;
    if (!amount) return;

    const url = _activeUserId ? SIMPANAN_ROUTES.deposit(_activeUserId) : (typeof SHOW_SIMPANAN_ROUTES !== 'undefined' ? SHOW_SIMPANAN_ROUTES.deposit : null);
    if (!url) return;

    document.getElementById('btnDeposit').disabled = true;
    document.getElementById('btnDepositText').textContent = 'Menyimpan...';

    try {
        const res = await apiFetch(url, { method:'POST', body: JSON.stringify({ type, amount: parseFloat(amount), description: desc }) });
        if (res.success) {
            document.getElementById('modalDeposit').classList.remove('open');
            if (typeof loadTable === 'function') loadTable();
            if (typeof location !== 'undefined' && typeof SHOW_SIMPANAN_ROUTES !== 'undefined') location.reload();
        } else {
            const err = document.getElementById('err-deposit-amount');
            if (err) { err.textContent = res.message; err.style.display='block'; }
        }
    } catch(e) { console.error(e); }
    finally {
        document.getElementById('btnDeposit').disabled = false;
        document.getElementById('btnDepositText').textContent = 'Setor';
    }
}

async function doTarik() {
    const type   = document.getElementById('tarikType').value;
    const amount = document.getElementById('tarikAmount').value;
    const desc   = document.getElementById('tarikDesc').value;
    if (!amount) return;

    const url = _activeUserId ? SIMPANAN_ROUTES.withdraw(_activeUserId) : (typeof SHOW_SIMPANAN_ROUTES !== 'undefined' ? SHOW_SIMPANAN_ROUTES.withdraw : null);
    if (!url) return;

    document.getElementById('btnTarik').disabled = true;
    document.getElementById('btnTarikText').textContent = 'Memproses...';

    try {
        const res = await apiFetch(url, { method:'POST', body: JSON.stringify({ type, amount: parseFloat(amount), description: desc }) });
        if (res.success) {
            document.getElementById('modalTarik').classList.remove('open');
            if (typeof loadTable === 'function') loadTable();
            if (typeof SHOW_SIMPANAN_ROUTES !== 'undefined') location.reload();
        } else {
            const err = document.getElementById('err-tarik-amount');
            if (err) { err.textContent = res.message; err.style.display='block'; }
        }
    } catch(e) { console.error(e); }
    finally {
        document.getElementById('btnTarik').disabled = false;
        document.getElementById('btnTarikText').textContent = 'Tarik';
    }
}

async function doAdjust() {
    const type      = document.getElementById('adjustType').value;
    const direction = document.getElementById('adjustDirection').value;
    const amount    = document.getElementById('adjustAmount').value;
    const desc      = document.getElementById('adjustDesc').value;

    if (!amount || !desc) return;

    const url = _activeUserId ? SIMPANAN_ROUTES.adjust(_activeUserId) : (typeof SHOW_SIMPANAN_ROUTES !== 'undefined' ? SHOW_SIMPANAN_ROUTES.adjust : null);
    if (!url) return;

    document.getElementById('btnAdjust').disabled = true;
    document.getElementById('btnAdjustText').textContent = 'Menyimpan...';

    try {
        const res = await apiFetch(url, { method:'POST', body: JSON.stringify({ type, direction, amount: parseFloat(amount), description: desc }) });
        if (res.success) {
            document.getElementById('modalAdjust').classList.remove('open');
            if (typeof loadTable === 'function') loadTable();
            if (typeof SHOW_SIMPANAN_ROUTES !== 'undefined') location.reload();
        } else {
            const err = document.getElementById('err-adjust-amount');
            if (err) { err.textContent = res.message; err.style.display='block'; }
        }
    } catch(e) { console.error(e); }
    finally {
        document.getElementById('btnAdjust').disabled = false;
        document.getElementById('btnAdjustText').textContent = 'Simpan Koreksi';
    }
}

/* ── Rate page functions ─────────────────────────────────────── */
const ratePage = {
    async saveRate() {
        const rate  = document.getElementById('newRatePercent')?.value;
        const start = document.getElementById('newRateStart')?.value;
        const notes = document.getElementById('newRateNotes')?.value;
        if (!rate || !start) return;

        document.getElementById('btnSaveRateText').textContent = 'Menyimpan...';
        try {
            const res = await apiFetch(RATE_ROUTES.store, { method:'POST', body: JSON.stringify({ rate_percent: parseFloat(rate), period_start: start, notes }) });
            if (res.success) location.reload();
            else alert(res.message);
        } catch(e) { console.error(e); }
        finally { document.getElementById('btnSaveRateText').textContent = 'Simpan Rate Baru'; }
    },

    async preview() {
        const period = document.getElementById('distributePeriod')?.value;
        if (!period) return;

        document.getElementById('btnPreviewText').textContent = 'Memuat...';
        try {
            const res = await apiFetch(RATE_ROUTES.preview, { method:'POST', body: JSON.stringify({ period_start: period + '-01' }) });
            if (!res.success) { alert(res.message); return; }
            const d = res.data;

            document.getElementById('previewPeriod').textContent    = d.period_label;
            document.getElementById('previewRate').textContent      = d.rate_percent + '%/thn';
            document.getElementById('previewAccounts').textContent  = d.total_accounts + ' akun';
            document.getElementById('previewPrincipal').textContent = formatRp(d.items?.reduce((s,i)=>s+i.principal_amount,0)||0);
            document.getElementById('previewProfit').textContent    = formatRp(d.total_profit);
            document.getElementById('previewBox').style.display     = 'block';

            const tbody = document.getElementById('previewItemsBody');
            if (tbody && d.items) {
                tbody.innerHTML = d.items.map(i => `
                    <tr>
                        <td>${i.name}</td>
                        <td class="rp-value">${formatRp(i.principal_amount)}</td>
                        <td class="rp-value profit-amount">${formatRp(i.profit_amount)}</td>
                        <td>${i.already_done ? '<span class="badge badge-warning">Sudah</span>' : '<span class="badge badge-secondary">Belum</span>'}</td>
                    </tr>`).join('');
                document.getElementById('previewItems').style.display = 'block';
            }

            document.getElementById('btnDistribute').style.display = 'block';
            document.getElementById('btnDistributeText').textContent = `Distribute Bagi Hasil ${d.period_label}`;
        } catch(e) { console.error(e); }
        finally { document.getElementById('btnPreviewText').textContent = 'Preview'; }
    },

    async distribute() {
        const period = document.getElementById('distributePeriod')?.value;
        if (!period || !confirm('Yakin ingin mendistribusikan bagi hasil? Tindakan ini tidak dapat dibatalkan.')) return;

        document.getElementById('btnDistributeText').textContent = 'Memproses...';
        document.getElementById('btnDistribute').disabled = true;
        try {
            const res = await apiFetch(RATE_ROUTES.distribute, { method:'POST', body: JSON.stringify({ period_start: period + '-01' }) });
            if (res.success) {
                _showBagiHasilSuccessPopup(res.data, res.message);
            } else {
                // Tampilkan error yang jelas
                const errBox = document.getElementById('distributeError');
                if (errBox) {
                    errBox.textContent = res.message || 'Gagal mendistribusikan bagi hasil.';
                    errBox.style.display = 'block';
                } else {
                    alert(res.message || 'Gagal.');
                }
            }
        } catch(e) {
            console.error(e);
            alert('Terjadi kesalahan koneksi.');
        } finally {
            document.getElementById('btnDistributeText').textContent = 'Distribute Bagi Hasil';
            document.getElementById('btnDistribute').disabled = false;
        }
    },
};

function _showBagiHasilSuccessPopup(data, message) {
    const existing = document.getElementById('modalBagiHasilSuccess');
    if (existing) existing.remove();

    const distributed = data?.distributed ?? 0;
    const totalDist   = data?.total_distributed ?? 0;
    const period      = data?.period_label ?? '';
    const rateUsed    = data?.rate_percent ?? 0;
    const skipped     = data?.skipped ?? 0;

    const modal = document.createElement('div');
    modal.id = 'modalBagiHasilSuccess';
    modal.className = 'modal-backdrop open';
    modal.style.zIndex = '9999';
    modal.innerHTML = `
        <div class="modal" style="max-width:460px;">
            <div class="modal-header">
                <span class="modal-title">✅ Bagi Hasil Berhasil Didistribusikan</span>
            </div>
            <div class="modal-body">
                <div style="background:var(--success-light,#d1fae5);border:1px solid #6ee7b7;border-radius:var(--radius-sm,8px);padding:16px;margin-bottom:16px;">
                    <div style="font-size:.875rem;font-weight:700;color:#065f46;margin-bottom:10px;">Ringkasan Distribusi</div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:.8rem;">
                        <div><span style="color:var(--text-muted)">Periode:</span></div>
                        <div style="font-weight:600">${period}</div>
                        <div><span style="color:var(--text-muted)">Rate digunakan:</span></div>
                        <div style="font-weight:600">${rateUsed}%/tahun</div>
                        <div><span style="color:var(--text-muted)">Anggota diproses:</span></div>
                        <div style="font-weight:600;color:#059669">${distributed} akun</div>
                        ${skipped > 0 ? `<div><span style="color:var(--text-muted)">Dilewati:</span></div><div style="font-weight:600;color:var(--warning)">${skipped} akun (sudah pernah)</div>` : ''}
                        <div><span style="color:var(--text-muted)">Total bagi hasil:</span></div>
                        <div style="font-weight:700;color:#059669;font-size:.9rem">Rp ${(totalDist||0).toLocaleString('id-ID')}</div>
                    </div>
                </div>
                <div style="font-size:.78rem;color:var(--text-muted)">
                    Bagi hasil telah masuk ke saldo sukarela masing-masing anggota.
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary" onclick="document.getElementById('modalBagiHasilSuccess').remove(); location.reload();">
                    OK, Kembali ke Halaman
                </button>
            </div>
        </div>`;

    document.body.appendChild(modal);
}

/* ── Search & filter ─────────────────────────────────────────── */
function search(val)       { clearTimeout(_state.timer); _state.timer = setTimeout(() => { _state.search = val; _state.page = 1; loadTable(); }, 400); }
function filterStatus(val) { _state.status = val; _state.page = 1; loadTable(); }
function prevPage()        { if (_state.page > 1) { _state.page--; loadTable(); } }
function nextPage()        { _state.page++; loadTable(); }

/* ── Close on backdrop ───────────────────────────────────────── */
document.addEventListener('click', e => {
    ['modalDeposit','modalTarik','modalAdjust'].forEach(id => {
        if (e.target.id === id) document.getElementById(id).classList.remove('open');
    });
});

window.simpanan = { search, filterStatus, prevPage, nextPage, openDeposit };
window.ratePage = ratePage;
window.updateBalanceInfo = updateBalanceInfo;
window.doDeposit = doDeposit;
window.doTarik   = doTarik;
window.doAdjust  = doAdjust;

document.addEventListener('DOMContentLoaded', () => {
    // Hanya jalankan loadSummary/loadTable di halaman index (bukan show)
    if (typeof SIMPANAN_ROUTES !== 'undefined' && SIMPANAN_ROUTES.summary) {
        loadSummary();
        loadTable();
    }
});