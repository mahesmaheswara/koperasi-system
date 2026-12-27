'use strict';

function getCsrf() { return document.querySelector('meta[name="csrf-token"]')?.content || ''; }
function formatRp(v) { return 'Rp ' + (parseFloat(v)||0).toLocaleString('id-ID'); }

const _txState = { page:1, savingType:'', txType:'' };

async function apiFetch(url, opts={}) {
    const res = await fetch(url, {
        headers: { 'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':getCsrf(),...opts.headers },
        ...opts,
    });
    return res.json();
}

const txTypeHtml = {
    deposit:    '<span class="tx-deposit">Deposit</span>',
    withdrawal: '<span class="tx-withdrawal">Tarik</span>',
    adjustment: '<span class="tx-adjustment">Koreksi</span>',
};

const savingTypeHtml = {
    pokok:    '<span class="type-badge type-badge-pokok">Pokok</span>',
    wajib:    '<span class="type-badge type-badge-wajib">Wajib</span>',
    sukarela: '<span class="type-badge type-badge-sukarela">Sukarela</span>',
};

/* ── Load transactions ───────────────────────────────────────── */
async function loadTx() {
    const params = new URLSearchParams({
        page: _txState.page,
        per_page: 15,
        saving_type: _txState.savingType,
        tx_type: _txState.txType,
    });
    try {
        const res = await apiFetch(`${SHOW_SIMPANAN_ROUTES.transactions}?${params}`);
        if (!res.success) return;
        renderTx(res.data, res.total, res.current_page, res.last_page);
    } catch(e) { console.error(e); }
}

function renderTx(rows, total, current, last) {
    const tbody = document.getElementById('txTableBody');
    if (!rows?.length) {
        tbody.innerHTML = `<tr class="empty-row"><td colspan="5">Tidak ada transaksi.</td></tr>`;
    } else {
        tbody.innerHTML = rows.map(r => `
            <tr>
                <td>${r.created_at}</td>
                <td>${savingTypeHtml[r.saving_type] || r.saving_type}</td>
                <td>${txTypeHtml[r.type] || r.type}</td>
                <td class="rp-value">${formatRp(r.amount)}</td>
                <td style="color:var(--text-muted);font-size:.78rem;">${r.description}</td>
            </tr>`).join('');
    }
    const from = total===0?0:(current-1)*15+1;
    const to   = Math.min(current*15, total);
    document.getElementById('txInfo').textContent = `${from}–${to} dari ${total}`;
    document.getElementById('txPrevBtn').disabled = current<=1;
    document.getElementById('txNextBtn').disabled = current>=last;
}

/* ── Load profit history ─────────────────────────────────────── */
async function loadProfitHistory() {
    try {
        const res = await apiFetch(SHOW_SIMPANAN_ROUTES.profitHistory);
        const tbody = document.getElementById('profitTableBody');
        if (!res.success || !res.data?.length) {
            tbody.innerHTML = `<tr class="empty-row"><td colspan="6">Belum ada riwayat bagi hasil.</td></tr>`;
            return;
        }
        tbody.innerHTML = res.data.map(p => `
            <tr>
                <td>${p.period}</td>
                <td class="rp-value">${formatRp(p.principal_amount)}</td>
                <td>${p.rate_percent}%/thn</td>
                <td class="profit-amount">${formatRp(p.profit_amount)}</td>
                <td>${p.distributed_at || '-'}</td>
                <td><span class="badge ${p.status==='distributed'?'badge-success':'badge-secondary'}">${p.status}</span></td>
            </tr>`).join('');
    } catch(e) { console.error(e); }
}

/* ── Filters ─────────────────────────────────────────────────── */
const showSimpanan = {
    filterTx(el, savingType, txType) {
        document.querySelectorAll('.tx-filter-tabs .filter-tab').forEach(t => t.classList.remove('active'));
        el.classList.add('active');
        _txState.savingType = savingType;
        _txState.page = 1;
        loadTx();
    },
    filterTxType(val) { _txState.txType = val; _txState.page = 1; loadTx(); },
    txPrev() { if (_txState.page > 1) { _txState.page--; loadTx(); } },
    txNext() { _txState.page++; loadTx(); },

    openDeposit() {
        // Gunakan saldo dari ANGGOTA_BALANCES yang di-pass dari blade
        if (typeof ANGGOTA_BALANCES !== 'undefined') {
            // Keduanya dideklarasikan dengan let di simpanan.js, jadi bukan properti window.
            _activeBalances = ANGGOTA_BALANCES;
            _activeUserId   = null; // URL sudah ada di SHOW_SIMPANAN_ROUTES
            updateBalanceInfo();
        }
        document.getElementById('depositAmount').value = '';
        document.getElementById('modalDeposit').classList.add('open');
    },
    openTarik() {
        updateTarikInfo();
        document.getElementById('tarikAmount').value = '';
        document.getElementById('modalTarik').classList.add('open');
    },
    openAdjust() {
        document.getElementById('adjustAmount').value = '';
        document.getElementById('adjustDesc').value   = '';
        document.getElementById('modalAdjust').classList.add('open');
    },
};

function updateTarikInfo() {
    const type = document.getElementById('tarikType')?.value || 'sukarela';
    const bal  = ANGGOTA_BALANCES?.[type] ?? 0;
    const el   = document.getElementById('tarik-available');
    if (el) el.textContent = formatRp(bal);
}

/* ── Override doDeposit/doTarik/doAdjust untuk show page ──────── */
// URL diambil dari SHOW_SIMPANAN_ROUTES, bukan dari SIMPANAN_ROUTES
// Fungsi doDeposit, doTarik, doAdjust sudah handle kedua case ini di simpanan.js

window.showSimpanan = showSimpanan;
window.updateTarikInfo = updateTarikInfo;

document.addEventListener('DOMContentLoaded', () => {
    loadTx();
    loadProfitHistory();

    document.getElementById('tarikType')?.addEventListener('change', updateTarikInfo);
});