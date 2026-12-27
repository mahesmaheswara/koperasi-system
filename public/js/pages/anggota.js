(function() {
'use strict';

/* ── State ───────────────────────────────────────────────────── */
const _state = { page: 1, search: '', status: '', searchTimer: null };

/* ── Helpers ─────────────────────────────────────────────────── */
function getCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

function formatRp(val) {
    return 'Rp ' + (parseFloat(val) || 0).toLocaleString('id-ID');
}

function statusBadge(r) {
    if (r.status === 'pending')  return `<span class="badge badge-warning">Menunggu</span>`;
    if (r.status === 'rejected') return `<span class="badge badge-danger">Ditolak</span>`;
    return r.is_active
        ? `<span class="badge badge-success">Aktif</span>`
        : `<span class="badge badge-secondary">Non-aktif</span>`;
}

function creditBadge(status, score) {
    const map = { good: 'credit-good', warning: 'credit-warning', blocked: 'credit-blocked' };
    const cls = map[status] || 'credit-good';
    return `<span class="credit-badge ${cls}">${score}</span>`;
}

function avatarInitials(name) {
    return name.trim().substring(0, 2).toUpperCase();
}

function setLoading(btnId, textId, loading, label = 'Simpan') {
    const btn  = document.getElementById(btnId);
    const text = document.getElementById(textId);
    if (!btn || !text) return;
    btn.disabled = loading;
    text.textContent = loading ? 'Menyimpan...' : label;
}

function clearErrors(prefix) {
    document.querySelectorAll(`[id^="err-${prefix}"]`).forEach(el => {
        el.style.display = 'none';
        el.textContent = '';
    });
    document.querySelectorAll(`[id^="${prefix}"].form-control`).forEach(el => {
        el.classList.remove('is-invalid');
    });
}

function showError(fieldId, errId, msg) {
    const field = document.getElementById(fieldId);
    const err   = document.getElementById(errId);
    if (field) field.classList.add('is-invalid');
    if (err) { err.textContent = msg; err.style.display = 'block'; }
}

/* ── API Fetch ───────────────────────────────────────────────── */
async function apiFetch(url, opts = {}) {
    const res = await fetch(url, {
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': getCsrf(),
            ...opts.headers,
        },
        ...opts,
    });
    return res.json();
}

/* ── LOAD TABLE ──────────────────────────────────────────────── */
async function loadTable() {
    const params = new URLSearchParams({
        page:     _state.page,
        per_page: 10,
        search:   _state.search,
        status:   _state.status,
    });

    try {
        const res = await apiFetch(`${ROUTES.list}?${params}`);
        if (!res.success) throw new Error(res.message);
        renderTable(res.data, res.total, res.current_page, res.last_page, res.per_page);
    } catch(e) {
        console.error('[Anggota List]', e);
        document.getElementById('anggotaTableBody').innerHTML =
            `<tr><td colspan="8" style="text-align:center;padding:32px;color:var(--text-muted)">Gagal memuat data.</td></tr>`;
    }
}

function renderTable(rows, total, current, last, perPage) {
    const tbody = document.getElementById('anggotaTableBody');

    if (!rows || rows.length === 0) {
        tbody.innerHTML = `
            <tr><td colspan="8">
                <div class="empty-state">
                    <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <p>Tidak ada anggota ditemukan.</p>
                </div>
            </td></tr>`;
    } else {
        let no = (current - 1) * perPage + 1;
        tbody.innerHTML = rows.map(r => {
            const en = r.name.replace(/'/g, "\\'").replace(/"/g, '&quot;');
            let actionBtns;

            if (r.status === 'pending') {
                actionBtns = `
                    <div class="action-group">
                        <button class="btn btn-success btn-sm" onclick="approveUser(${r.id},'${en}')" title="Setujui">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            Setujui
                        </button>
                        <button class="btn btn-danger btn-sm" onclick="openReject(${r.id},'${en}')" title="Tolak">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                            Tolak
                        </button>
                    </div>`;
            } else {
                actionBtns = `
                    <div class="action-group">
                        <a href="${ROUTES.show(r.id)}" class="btn btn-outline btn-sm" title="Detail">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </a>
                        <button class="btn btn-outline btn-sm" onclick="anggota.openEdit(${r.id},'${en}','${r.email}',${r.is_active})" title="Edit">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </button>
                        <button class="btn btn-outline btn-sm" onclick="openResetPw(${r.id},'${en}')" title="Reset Password">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </button>
                        <button class="btn ${r.is_active ? 'btn-warning' : 'btn-success'} btn-sm"
                                onclick="toggleSuspend(${r.id},'${en}',${r.is_active})"
                                title="${r.is_active ? 'Suspend' : 'Aktifkan'}">
                            ${r.is_active
                                ? `<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>`
                                : `<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>`
                            }
                        </button>
                    </div>`;
            }

            return `
            <tr>
                <td style="color:var(--text-muted)">${no++}</td>
                <td>
                    <div class="member-info">
                        <div class="member-avatar">${avatarInitials(r.name)}</div>
                        <div>
                            <div class="member-name">${r.name}</div>
                            <div class="member-email">${r.email}</div>
                        </div>
                    </div>
                </td>
                <td class="rp-value">${formatRp(r.saldo)}</td>
                <td>
                    <span style="font-weight:600;color:var(--text-primary)">${r.loans_count}</span>
                    <span style="color:var(--text-muted);font-size:.75rem"> (${r.active_loans} aktif)</span>
                </td>
                <td>${creditBadge(r.credit_status, r.credit_score)}</td>
                <td>${statusBadge(r)}</td>
                <td>${r.created_at}</td>
                <td>${actionBtns}</td>
            </tr>`;
        }).join('');
    }

    // Pagination info
    const from = total === 0 ? 0 : (current - 1) * perPage + 1;
    const to   = Math.min(current * perPage, total);
    document.getElementById('tableInfo').textContent  = `Menampilkan ${from}–${to} dari ${total} anggota`;
    document.getElementById('pageInfo').textContent   = `${current} / ${last}`;
    document.getElementById('prevBtn').disabled = current <= 1;
    document.getElementById('nextBtn').disabled = current >= last;
}

/* ── MODAL TAMBAH ────────────────────────────────────────────── */
function openTambah() {
    clearErrors('tambah');
    ['tambahName','tambahEmail','tambahPassword'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });
    document.getElementById('modalTambah').classList.add('open');
}

function closeTambah() {
    document.getElementById('modalTambah').classList.remove('open');
}

async function store() {
    clearErrors('tambah');
    const name     = document.getElementById('tambahName').value.trim();
    const email    = document.getElementById('tambahEmail').value.trim();
    const password = document.getElementById('tambahPassword').value;

    let valid = true;
    if (!name)     { showError('tambahName', 'err-tambah-name', 'Nama wajib diisi.'); valid = false; }
    if (!email)    { showError('tambahEmail', 'err-tambah-email', 'Email wajib diisi.'); valid = false; }
    if (!password) { showError('tambahPassword', 'err-tambah-password', 'Password wajib diisi.'); valid = false; }
    if (!valid) return;

    setLoading('btnSimpanTambah', 'btnSimpanTambahText', true);

    try {
        const res = await apiFetch(ROUTES.store, {
            method: 'POST',
            body: JSON.stringify({ name, email, password }),
        });

        if (res.success) {
            closeTambah();
            loadTable();
        } else if (res.errors) {
            if (res.errors.email)    showError('tambahEmail',    'err-tambah-email',    res.errors.email[0]);
            if (res.errors.password) showError('tambahPassword', 'err-tambah-password', res.errors.password[0]);
            if (res.errors.name)     showError('tambahName',     'err-tambah-name',     res.errors.name[0]);
        }
    } catch(e) {
        console.error('[Store Anggota]', e);
    } finally {
        setLoading('btnSimpanTambah', 'btnSimpanTambahText', false);
    }
}

/* ── MODAL EDIT ──────────────────────────────────────────────── */
function openEdit(id, name, email, isActive) {
    clearErrors('edit');
    document.getElementById('editId').value       = id;
    document.getElementById('editName').value     = name;
    document.getElementById('editEmail').value    = email;
    document.getElementById('editPassword').value = '';
    const toggle = document.getElementById('editIsActive');
    toggle.checked = isActive;
    document.getElementById('editStatusLabel').textContent = isActive ? 'Aktif' : 'Non-aktif';
    toggle.onchange = () => {
        document.getElementById('editStatusLabel').textContent = toggle.checked ? 'Aktif' : 'Non-aktif';
    };
    document.getElementById('modalEdit').classList.add('open');
}

function closeEdit() {
    document.getElementById('modalEdit').classList.remove('open');
}

async function update() {
    clearErrors('edit');
    const id       = document.getElementById('editId').value;
    const name     = document.getElementById('editName').value.trim();
    const email    = document.getElementById('editEmail').value.trim();
    const password = document.getElementById('editPassword').value;
    const isActive = document.getElementById('editIsActive').checked;

    let valid = true;
    if (!name)  { showError('editName',  'err-edit-name',  'Nama wajib diisi.'); valid = false; }
    if (!email) { showError('editEmail', 'err-edit-email', 'Email wajib diisi.'); valid = false; }
    if (!valid) return;

    setLoading('btnSimpanEdit', 'btnSimpanEditText', true, 'Perbarui');

    try {
        const body = { name, email, is_active: isActive, _method: 'PUT' };
        if (password) body.password = password;

        const res = await apiFetch(ROUTES.update(id), {
            method: 'POST',
            body: JSON.stringify(body),
        });

        if (res.success) { closeEdit(); loadTable(); }
        else if (res.errors) {
            if (res.errors.email)    showError('editEmail',    'err-edit-email',    res.errors.email[0]);
            if (res.errors.password) showError('editPassword', 'err-edit-password', res.errors.password[0]);
            if (res.errors.name)     showError('editName',     'err-edit-name',     res.errors.name[0]);
        }
    } catch(e) {
        console.error('[Update Anggota]', e);
    } finally {
        setLoading('btnSimpanEdit', 'btnSimpanEditText', false, 'Perbarui');
    }
}

/* ── DESTROY ─────────────────────────────────────────────────── */
async function destroy(id, name, isActive) {
    const action = isActive ? 'menonaktifkan' : 'mengaktifkan';
    if (!confirm(`Yakin ingin ${action} anggota "${name}"?`)) return;

    try {
        const res = await apiFetch(ROUTES.destroy(id), {
            method: 'POST',
            body: JSON.stringify({ _method: 'DELETE' }),
        });
        if (res.success) loadTable();
    } catch(e) {
        console.error('[Destroy Anggota]', e);
    }
}

/* ── SEARCH & FILTER ─────────────────────────────────────────── */
function search(val) {
    clearTimeout(_state.searchTimer);
    _state.searchTimer = setTimeout(() => {
        _state.search = val;
        _state.page   = 1;
        loadTable();
    }, 400);
}

function filter(val) {
    _state.status = val;
    _state.page   = 1;
    loadTable();
}

function filterTab(val) {
    _state.status = val;
    _state.page   = 1;
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    const key   = val === '' ? 'semua' : val;
    const tabEl = document.getElementById(`tab-${key}`);
    if (tabEl) tabEl.classList.add('active');
    loadTable();
}

function prevPage() { if (_state.page > 1) { _state.page--; loadTable(); } }
function nextPage() { _state.page++; loadTable(); }

function refresh() { loadTable(); }

/* ── EXPORT CSV ──────────────────────────────────────────────── */
function exportCsv() {
    alert('Fitur export CSV akan segera tersedia.');
}

/* ── Public API ──────────────────────────────────────────────── */
window.anggota = { openTambah, closeTambah, store, openEdit, closeEdit, update, destroy, search, filter, filterTab, refresh, prevPage, nextPage, exportCsv };

/* ── Close modal on backdrop click ──────────────────────────── */
document.addEventListener('click', e => {
    if (e.target.id === 'modalTambah') closeTambah();
    if (e.target.id === 'modalEdit')   closeEdit();
});

/* ── Init ────────────────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', loadTable);

})(); // end IIFE
