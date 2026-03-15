'use strict';

function getCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

function formatRp(val) {
    return 'Rp ' + (parseFloat(val) || 0).toLocaleString('id-ID');
}

const statusMap = {
    pending:   `<span class="badge badge-secondary">Pending</span>`,
    active:    `<span class="badge badge-success">Aktif</span>`,
    overdue:   `<span class="badge badge-danger">Overdue</span>`,
    completed: `<span class="badge badge-primary">Selesai</span>`,
    defaulted: `<span class="badge badge-danger">Macet</span>`,
};

const txTypeMap = {
    deposit:    `<span class="badge badge-success">Setor</span>`,
    withdrawal: `<span class="badge badge-warning">Tarik</span>`,
    adjustment: `<span class="badge badge-secondary">Adjust</span>`,
};

async function apiFetch(url) {
    const res = await fetch(url, {
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': getCsrf() }
    });
    return res.json();
}

/* ============================================================
   LOAN TABLE
   ============================================================ */
const showLoans = (() => {
    let page = 1, status = '';

    async function load() {
        try {
            const params = new URLSearchParams({ page, per_page: 10, status });
            const res    = await apiFetch(`${ROUTES_SHOW.loans}?${params}`);
            if (!res.success) {
                const tbody = document.getElementById('loanTableBody');
                if (tbody) tbody.innerHTML = `<tr class="empty-row"><td colspan="7">${res.message || 'Gagal memuat data.'}</td></tr>`;
                return;
            }
            renderLoans(res.data, res.total, res.current_page, res.last_page);
        } catch(e) {
            console.error('[ShowLoans]', e);
            const tbody = document.getElementById('loanTableBody');
            if (tbody) tbody.innerHTML = `<tr class="empty-row"><td colspan="7">Terjadi kesalahan: ${e.message}</td></tr>`;
        }
    }

    function renderLoans(rows, total, current, last) {
        const tbody = document.getElementById('loanTableBody');
        if (!rows || rows.length === 0) {
            tbody.innerHTML = `<tr class="empty-row"><td colspan="7">Tidak ada data pinjaman.</td></tr>`;
        } else {
            let no = (current - 1) * 10 + 1;
            tbody.innerHTML = rows.map(r => `
                <tr>
                    <td style="color:var(--text-muted)">${no++}</td>
                    <td>${r.created_at}</td>
                    <td class="rp-value">${formatRp(r.principal)}</td>
                    <td>${r.interest}</td>
                    <td>${r.tenor}</td>
                    <td class="rp-value">${formatRp(r.remaining)}</td>
                    <td>${statusMap[r.status] || r.status}</td>
                </tr>`).join('');
        }

        const from = total === 0 ? 0 : (current - 1) * 10 + 1;
        const to   = Math.min(current * 10, total);
        document.getElementById('loanTableInfo').textContent = `${from}–${to} dari ${total}`;
        document.getElementById('loanPrevBtn').disabled = current <= 1;
        document.getElementById('loanNextBtn').disabled = current >= last;
    }

    function filterTab(el, val) {
        document.querySelectorAll('#loanFilterTabs .filter-tab').forEach(t => t.classList.remove('active'));
        el.classList.add('active');
        status = val;
        page   = 1;
        load();
    }

    function prevPage() { if (page > 1) { page--; load(); } }
    function nextPage() { page++; load(); }

    return { load, filterTab, prevPage, nextPage };
})();

/* ============================================================
   SAVING TABLE
   ============================================================ */
const showSavings = (() => {
    let page = 1;

    async function load() {
        try {
            const params = new URLSearchParams({ page, per_page: 10 });
            const res    = await apiFetch(`${ROUTES_SHOW.savings}?${params}`);
            if (!res.success) {
                const tbody = document.getElementById('savingTableBody');
                if (tbody) tbody.innerHTML = `<tr class="empty-row"><td colspan="4">${res.message || 'Gagal memuat data.'}</td></tr>`;
                return;
            }
            renderSavings(res.data, res.total, res.current_page, res.last_page);
        } catch(e) {
            console.error('[ShowSavings]', e);
            const tbody = document.getElementById('savingTableBody');
            if (tbody) tbody.innerHTML = `<tr class="empty-row"><td colspan="4">Terjadi kesalahan: ${e.message}</td></tr>`;
        }
    }

    function renderSavings(rows, total, current, last) {
        const tbody = document.getElementById('savingTableBody');
        if (!rows || rows.length === 0) {
            tbody.innerHTML = `<tr class="empty-row"><td colspan="4">Tidak ada transaksi simpanan.</td></tr>`;
        } else {
            tbody.innerHTML = rows.map(r => `
                <tr>
                    <td>${r.created_at}</td>
                    <td>${txTypeMap[r.type] || r.type}</td>
                    <td class="rp-value">${formatRp(r.amount)}</td>
                    <td style="color:var(--text-secondary)">${r.description}</td>
                </tr>`).join('');
        }

        const from = total === 0 ? 0 : (current - 1) * 10 + 1;
        const to   = Math.min(current * 10, total);
        document.getElementById('savingTableInfo').textContent = `${from}–${to} dari ${total}`;
        document.getElementById('savingPrevBtn').disabled = current <= 1;
        document.getElementById('savingNextBtn').disabled = current >= last;
    }

    function prevPage() { if (page > 1) { page--; load(); } }
    function nextPage() { page++; load(); }

    return { load, prevPage, nextPage };
})();

/* ============================================================
   EDIT MODAL (dari halaman show)
   ============================================================ */
function showEditFromDetail(id, name, email, isActive) {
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

async function updateFromShow() {
    const id       = document.getElementById('editId').value;
    const name     = document.getElementById('editName').value.trim();
    const email    = document.getElementById('editEmail').value.trim();
    const password = document.getElementById('editPassword').value;
    const isActive = document.getElementById('editIsActive').checked;

    if (!name || !email) return;

    const body = { name, email, is_active: isActive, _method: 'PUT' };
    if (password) body.password = password;

    try {
        const res = await fetch(ROUTES_SHOW.update, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': getCsrf(),
            },
            body: JSON.stringify(body),
        });
        const data = await res.json();
        if (data.success) location.reload();
    } catch(e) {
        console.error('[UpdateFromShow]', e);
    }
}

// Override tombol simpan edit di halaman show
document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('btnSimpanEdit');
    if (btn) btn.onclick = updateFromShow;

    document.addEventListener('click', e => {
        if (e.target.id === 'modalEdit') closeEdit();
    });

    showLoans.load();
    showSavings.load();
});

window.showLoans   = showLoans;
window.showSavings = showSavings;
window.showEditFromDetail = showEditFromDetail;
window.closeEdit   = closeEdit;