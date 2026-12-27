'use strict';

const _state = { page: 1, search: '', status: '', timer: null };

function getCsrf() { return document.querySelector('meta[name="csrf-token"]')?.content || ''; }

function formatRp(val) {
    return 'Rp ' + (parseFloat(val) || 0).toLocaleString('id-ID');
}

const statusHtml = {
    pending:   `<span class="loan-status status-pending">Pending</span>`,
    active:    `<span class="loan-status status-active">Aktif</span>`,
    overdue:   `<span class="loan-status status-overdue">Overdue</span>`,
    completed: `<span class="loan-status status-completed">Selesai</span>`,
    rejected:  `<span class="loan-status status-rejected">Ditolak</span>`,
    defaulted: `<span class="loan-status status-defaulted">Macet</span>`,
};

async function apiFetch(url, opts = {}) {
    const res = await fetch(url, {
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': getCsrf(), ...opts.headers },
        ...opts,
    });
    return res.json();
}

function setLoading(btnId, textId, loading, label = 'Simpan') {
    const btn = document.getElementById(btnId);
    const txt = document.getElementById(textId);
    if (btn) btn.disabled = loading;
    if (txt) txt.textContent = loading ? 'Memproses...' : label;
}

/* ── Load table ──────────────────────────────────────────────── */
async function loadTable() {
    const params = new URLSearchParams({ page: _state.page, per_page: 10, search: _state.search, status: _state.status });
    try {
        const res = await apiFetch(`${PINJAMAN_ROUTES.list}?${params}`);
        if (!res.success) throw new Error(res.message);
        renderTable(res.data, res.total, res.current_page, res.last_page, res.per_page);
    } catch(e) {
        console.error('[Pinjaman List]', e);
    }
}

function renderTable(rows, total, current, last, perPage) {
    const tbody = document.getElementById('pinjamanTableBody');
    if (!rows || rows.length === 0) {
        tbody.innerHTML = `<tr><td colspan="8"><div class="empty-state"><p>Tidak ada data pinjaman.</p></div></td></tr>`;
    } else {
        let no = (current - 1) * perPage + 1;
        tbody.innerHTML = rows.map(r => `
            <tr>
                <td style="color:var(--text-muted)">${no++}</td>
                <td>
                    <div class="member-info">
                        <div class="member-avatar">${r.anggota.substring(0,2).toUpperCase()}</div>
                        <div>
                            <div class="member-name">${r.anggota}</div>
                            <div class="member-email">${r.email}</div>
                        </div>
                    </div>
                </td>
                <td class="rp-value">${formatRp(r.principal)}</td>
                <td>${r.interest_rate}% / ${r.tenor}</td>
                <td class="rp-value" style="color:${r.remaining > 0 ? 'var(--danger)' : 'var(--success)'}">${formatRp(r.remaining)}</td>
                <td>${statusHtml[r.status] || r.status}</td>
                <td>${r.created_at}</td>
                <td>
                    <div class="action-group">
                        <a href="${PINJAMAN_ROUTES.show(r.id)}" class="btn btn-outline btn-sm" title="Detail">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </a>
                        ${r.status === 'pending' ? `
                        <button class="btn btn-outline btn-sm" onclick="pinjaman.approve(${r.id})" title="Setujui" style="color:var(--success)">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </button>
                        <button class="btn btn-danger btn-sm" onclick="pinjaman.reject(${r.id})" title="Tolak">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>` : ''}
                    </div>
                </td>
            </tr>`).join('');
    }

    const from = total === 0 ? 0 : (current - 1) * perPage + 1;
    const to   = Math.min(current * perPage, total);
    document.getElementById('tableInfo').textContent = `Menampilkan ${from}–${to} dari ${total} pinjaman`;
    document.getElementById('pageInfo').textContent  = `${current} / ${last}`;
    document.getElementById('prevBtn').disabled = current <= 1;
    document.getElementById('nextBtn').disabled = current >= last;
}

/* ── Modal Buat ──────────────────────────────────────────────── */
async function openBuat() {
    document.getElementById('buatUserId').innerHTML = '<option value="">Memuat anggota...</option>';
    document.getElementById('modalBuat').classList.add('open');

    try {
        const res = await apiFetch(PINJAMAN_ROUTES.members);
        if (res.success) {
            const opts = res.data.map(m => `<option value="${m.id}">${m.label}</option>`).join('');
            document.getElementById('buatUserId').innerHTML = '<option value="">-- Pilih Anggota --</option>' + opts;
        }
    } catch(e) { console.error(e); }

    // Simulasi live
    ['buatPrincipal','buatRate','buatTenor'].forEach(id => {
        document.getElementById(id)?.addEventListener('input', updateSimulasi);
    });
}

function closeBuat() { document.getElementById('modalBuat').classList.remove('open'); }

let _simTimer = null;
let _simSeq   = 0;

function updateSimulasi() {
    clearTimeout(_simTimer);
    _simTimer = setTimeout(runSimulasi, 250);
}

// Hitungan dilakukan di server (LoanScheduleCalculator) agar identik dengan jadwal yang dikunci saat approve.
async function runSimulasi() {
    const principal = parseInt(document.getElementById('buatPrincipal').value, 10) || 0;
    const rate      = parseFloat(document.getElementById('buatRate').value) || 0;
    const tenor     = parseInt(document.getElementById('buatTenor').value, 10) || 0;
    const box       = document.getElementById('simulasiBox');

    if (!principal || !tenor) { box.style.display = 'none'; return; }

    const seq = ++_simSeq;
    try {
        const qs  = new URLSearchParams({ principal, interest_rate: rate, tenor_months: tenor });
        const res = await apiFetch(`${PINJAMAN_ROUTES.simulate}?${qs}`);
        if (seq !== _simSeq) return;               // abaikan respons usang
        if (!res.success) { box.style.display = 'none'; return; }

        const d = res.data;
        box.style.display = 'block';
        document.getElementById('simBunga').textContent = formatRp(d.total_interest);
        document.getElementById('simTotal').textContent = formatRp(d.total_payable);
        document.getElementById('simAngsuran').textContent =
            (d.tenor_months > 1 && d.first_installment !== d.regular_installment)
                ? `${formatRp(d.first_installment)} (bln 1) · ${formatRp(d.regular_installment)} (bln 2–${d.tenor_months})`
                : formatRp(d.first_installment);
    } catch (e) { console.error(e); }
}

async function store() {
    const userId    = document.getElementById('buatUserId').value;
    const principal = document.getElementById('buatPrincipal').value;
    const rate      = document.getElementById('buatRate').value;
    const tenor     = document.getElementById('buatTenor').value;

    if (!userId || !principal || !tenor) return;

    setLoading('btnSimpanBuat', 'btnSimpanBuatText', true, 'Buat Pinjaman');
    try {
        const res = await apiFetch(PINJAMAN_ROUTES.store, {
            method: 'POST',
            body: JSON.stringify({ user_id: userId, principal, interest_rate: rate, tenor_months: tenor }),
        });
        if (res.success) { closeBuat(); loadTable(); }
        else if (res.errors) {
            ['user_id','principal','interest_rate','tenor_months'].forEach(k => {
                if (res.errors[k]) {
                    const el = document.getElementById(`err-buat-${k}`);
                    if (el) { el.textContent = res.errors[k][0]; el.style.display = 'block'; }
                }
            });
        }
    } catch(e) { console.error(e); }
    finally { setLoading('btnSimpanBuat', 'btnSimpanBuatText', false, 'Buat Pinjaman'); }
}

/* ── Approval from index table ───────────────────────────────── */
async function approve(id) {
    if (!confirm('Setujui pinjaman ini?')) return;
    try {
        const res = await apiFetch(PINJAMAN_ROUTES.approve(id), { method: 'POST' });
        if (res.success) loadTable();
        else alert(res.message);
    } catch(e) { console.error(e); }
}

async function reject(id) {
    if (!confirm('Tolak pinjaman ini?')) return;
    try {
        const res = await apiFetch(PINJAMAN_ROUTES.reject(id), { method: 'POST' });
        if (res.success) loadTable();
        else alert(res.message);
    } catch(e) { console.error(e); }
}

/* ── Search & filter ─────────────────────────────────────────── */
function search(val) {
    clearTimeout(_state.timer);
    _state.timer = setTimeout(() => { _state.search = val; _state.page = 1; loadTable(); }, 400);
}

function filter(val) { _state.status = val; _state.page = 1; loadTable(); }
function prevPage()  { if (_state.page > 1) { _state.page--; loadTable(); } }
function nextPage()  { _state.page++; loadTable(); }

/* ── Close on backdrop ───────────────────────────────────────── */
document.addEventListener('click', e => {
    if (e.target.id === 'modalBuat') closeBuat();
});

window.pinjaman = { openBuat, closeBuat, store, approve, reject, search, filter, prevPage, nextPage };

document.addEventListener('DOMContentLoaded', loadTable);