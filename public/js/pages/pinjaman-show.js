'use strict';

function getCsrf() { return document.querySelector('meta[name="csrf-token"]')?.content || ''; }
function formatRp(v) { return 'Rp ' + (parseInt(v, 10) || 0).toLocaleString('id-ID'); }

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

/* ── Installment state ───────────────────────────────────────── */
const _instState = { page: 1, filter: '' };
const _payState  = { page: 1 };

/* ============================================================
   INSTALLMENT TABLE
   ============================================================ */
async function loadInstallments(page = 1) {
    _instState.page = page;
    const params = new URLSearchParams({
        page, per_page: 12,
        status: _instState.filter,
    });

    try {
        const res = await apiFetch(`${SHOW_ROUTES.installments}?${params}`);
        if (!res.success) return;
        renderInstallments(res.data);
        updateInstPag(res.current_page, res.last_page, res.total);
    } catch (e) { console.error('[Installments]', e); }
}

const instStatusBadge = {
    paid:    '<span class="badge badge-success">Lunas</span>',
    unpaid:  '<span class="badge badge-secondary">Belum Bayar</span>',
    partial: '<span class="badge badge-warning">Partial</span>',
    overdue: '<span class="badge badge-danger">Overdue</span>',
};

function renderInstallments(rows) {
    const tbody = document.getElementById('installmentTableBody');
    if (!tbody) return;

    if (!rows?.length) {
        tbody.innerHTML = `<tr class="empty-row"><td colspan="7">Tidak ada data angsuran.</td></tr>`;
        return;
    }

    tbody.innerHTML = rows.map(r => `
        <tr class="${r.status === 'overdue' ? 'row-danger' : r.status === 'paid' ? 'row-muted' : ''}">
            <td style="text-align:center;font-weight:600">${r.installment_number}</td>
            <td>${r.due_date}</td>
            <td class="rp-value">${formatRp(r.principal_amount)}</td>
            <td class="rp-value">${formatRp(r.interest_amount)}</td>
            <td class="rp-value">${formatRp(r.total_amount)}</td>
            <td class="rp-value">${r.paid_at ? formatRp(r.paid_amount || 0) : '—'}</td>
            <td>${instStatusBadge[r.status] || r.status}</td>
        </tr>`).join('');
}

function filterInstallment(el, status) {
    document.querySelectorAll('.inst-filter-tab').forEach(t => t.classList.remove('active'));
    el.classList.add('active');
    _instState.filter = status;
    _instState.page = 1;
    loadInstallments(1);
}

function updateInstPag(current, last, total) {
    const info = document.getElementById('instPagInfo');
    if (info) info.textContent = `${total} angsuran`;
    const prev = document.getElementById('instPrevBtn');
    const next = document.getElementById('instNextBtn');
    if (prev) prev.disabled = current <= 1;
    if (next) next.disabled = current >= last;
}

/* ============================================================
   PAYMENT HISTORY TABLE
   ============================================================ */
async function loadPayments(page = 1) {
    _payState.page = page;
    try {
        const res = await apiFetch(`${SHOW_ROUTES.payments}?page=${page}&per_page=10`);
        if (!res.success) return;

        const tbody = document.getElementById('paymentTableBody');
        if (!tbody) return;

        if (!res.data?.length) {
            tbody.innerHTML = `<tr class="empty-row"><td colspan="4">Belum ada riwayat pembayaran.</td></tr>`;
            return;
        }

        const typeLbl = {
            installment:       'Angsuran',
            early_settlement:  'Pelunasan',
            penalty:           'Denda',
        };

        tbody.innerHTML = res.data.map(p => `
            <tr>
                <td>${p.paid_at || p.payment_date}</td>
                <td>${typeLbl[p.payment_type] || p.payment_type}</td>
                <td class="rp-value">${formatRp(p.amount)}</td>
                <td>${p.processed_by || 'Admin'}</td>
            </tr>`).join('');

    } catch (e) { console.error('[Payments]', e); }
}

/* ============================================================
   MODAL BAYAR — Open & preview
   ============================================================ */
const showPinjaman = {

    openBayar() {
        // Isi info sisa tagihan dari LOAN_DATA (pass dari blade)
        const d = window.LOAN_DATA || {};
        setEl('bayarSisaPokok',   formatRp(d.remainingPrincipal || 0));
        setEl('bayarSisaBunga',   formatRp(d.remainingInterest  || 0));
        setEl('bayarSisaTotal',   formatRp(d.remainingTotal     || 0));

        // Reset form
        const amountEl = document.getElementById('bayarAmount');
        if (amountEl) { amountEl.value = ''; amountEl.max = d.remainingTotal || ''; }
        document.getElementById('err-bayar-amount').textContent = '';
        document.getElementById('bayarPreviewBox').style.display = 'none';

        // Load angsuran berikutnya
        this._loadNextInstallment();

        document.getElementById('modalBayar').classList.add('open');
    },

    closeBayar() {
        document.getElementById('modalBayar').classList.remove('open');
    },

    async _loadNextInstallment() {
        try {
            const res = await apiFetch(`${SHOW_ROUTES.installments}?status=unpaid,partial,overdue&per_page=1&page=1`);
            if (!res.success || !res.data?.length) {
                setEl('nextInstNo', '—');
                setEl('nextInstDue', '—');
                setEl('nextInstRemaining', '—');
                return;
            }
            const next = res.data[0];
            setEl('nextInstNo',        `Ke-${next.installment_number}`);
            setEl('nextInstDue',       next.due_date || '—');
            setEl('nextInstRemaining', formatRp(next.remaining || next.total_amount));
        } catch (e) { /* silent */ }
    },

    previewBayar(val) {
        const amount = parseInt(val, 10) || 0;
        if (!amount) { document.getElementById('bayarPreviewBox').style.display = 'none'; return; }

        const d = window.LOAN_DATA || {};
        const err = document.getElementById('err-bayar-amount');
        err.textContent = '';

        if (amount > (d.remainingTotal || 0)) {
            err.textContent = `Melebihi sisa tagihan (${formatRp(d.remainingTotal)})`;
            document.getElementById('bayarPreviewBox').style.display = 'none';
            return;
        }

        // Estimasi berapa angsuran yang terbayar
        const preview = document.getElementById('bayarPreviewBox');
        const text    = document.getElementById('bayarPreviewText');
        preview.style.display = 'block';
        text.textContent = `Nominal dialokasikan ke angsuran tertua lebih dulu: jasa dulu, lalu pokok.`;
    },

    async storeBayar() {
        const amount = parseInt(document.getElementById('bayarAmount')?.value, 10) || 0;
        const method = document.getElementById('bayarMethod')?.value || 'cash';
        const err    = document.getElementById('err-bayar-amount');
        err.textContent = '';

        if (!amount || amount <= 0) {
            err.textContent = 'Nominal wajib diisi.';
            return;
        }

        const btn = document.getElementById('btnSimpanBayar');
        const txt = document.getElementById('btnSimpanBayarText');
        btn.disabled = true;
        txt.textContent = 'Menyimpan...';

        try {
            const res = await apiFetch(SHOW_ROUTES.payment, {
                method: 'POST',
                body: JSON.stringify({ amount, payment_method: method }),
            });

            if (res.success) {
                this.closeBayar();
                // Update LOAN_DATA di client
                if (res.data) {
                    window.LOAN_DATA.remainingPrincipal = res.data.remaining_principal;
                    window.LOAN_DATA.remainingInterest  = res.data.remaining_interest;
                    window.LOAN_DATA.remainingTotal     = res.data.remaining_total;
                    window.LOAN_DATA.status             = res.data.status;
                }
                // Reload data
                await Promise.all([loadInstallments(1), loadPayments(1)]);
                _updateStatusBadge(res.data?.status);
                _showToast('Pembayaran berhasil dicatat.');

                // Kalau sudah lunas, redirect ke halaman show dengan refresh
                if (res.data?.status === 'completed') {
                    setTimeout(() => location.reload(), 1200);
                }
            } else {
                err.textContent = res.message || 'Gagal menyimpan.';
            }
        } catch (e) { err.textContent = 'Terjadi kesalahan.'; }
        finally { btn.disabled = false; txt.textContent = 'Simpan'; }
    },

    /* ── Pelunasan Sekaligus ─────────────────────────────────── */

    async openLunaskan() {
        document.getElementById('lunaskanLoading').style.display  = 'block';
        document.getElementById('lunaskanPreview').style.display  = 'none';
        document.getElementById('btnKonfirmasiLunas').style.display = 'none';
        document.getElementById('modalLunaskan').classList.add('open');

        try {
            const res = await apiFetch(SHOW_ROUTES.settlePreview);
            if (!res.success) { alert(res.message); return; }

            const d = res.data;
            setEl('lunasPokok',  formatRp(d.remaining_principal));
            setEl('lunasBunga',  formatRp(d.remaining_interest));
            setEl('lunasTotal',  formatRp(d.grand_total));
            setEl('lunasCount',  d.unpaid_count);
            window._lunasExpected = d.grand_total;   // dikirim balik saat konfirmasi

            const diskonRow = document.getElementById('lunasDiskonRow');
            if (d.discount > 0) { diskonRow.style.display = ''; setEl('lunasDiskon', '− ' + formatRp(d.discount)); }
            else { diskonRow.style.display = 'none'; }

            const roundRow = document.getElementById('lunasRoundingRow');
            if (d.rounding > 0) { roundRow.style.display = ''; setEl('lunasRounding', '+ ' + formatRp(d.rounding)); }
            else { roundRow.style.display = 'none'; }

            const penaltyRow = document.getElementById('lunasPenaltyRow');
            if (d.total_penalty > 0) {
                penaltyRow.style.display = '';
                setEl('lunasPenalty', formatRp(d.total_penalty));
            } else {
                penaltyRow.style.display = 'none';
            }

            // Render list angsuran yang akan dilunaskan
            const list = document.getElementById('lunasInstallmentList');
            if (list && d.unpaid_installments?.length) {
                const statusCss = { unpaid:'color:var(--text-muted)', overdue:'color:var(--danger);font-weight:600', partial:'color:var(--warning)' };
                list.innerHTML = `<table style="width:100%;font-size:.75rem;border-collapse:collapse;">
                    <thead><tr style="background:var(--surface-2);">
                        <th style="padding:6px 10px;text-align:left">No</th>
                        <th style="padding:6px 10px;text-align:left">Jatuh Tempo</th>
                        <th style="padding:6px 10px;text-align:right">Sisa</th>
                        <th style="padding:6px 10px;text-align:center">Status</th>
                    </tr></thead>
                    <tbody>${d.unpaid_installments.map(i => `
                        <tr style="border-top:1px solid var(--border-light)">
                            <td style="padding:5px 10px">${i.no}</td>
                            <td style="padding:5px 10px">${i.due_date}</td>
                            <td style="padding:5px 10px;text-align:right;font-family:monospace">${formatRp(i.remaining)}</td>
                            <td style="padding:5px 10px;text-align:center;${statusCss[i.status]||''}">${i.status}</td>
                        </tr>`).join('')}
                    </tbody></table>`;
            }

            document.getElementById('lunaskanLoading').style.display  = 'none';
            document.getElementById('lunaskanPreview').style.display  = 'block';
            document.getElementById('btnKonfirmasiLunas').style.display = '';

        } catch (e) {
            console.error(e);
            document.getElementById('lunaskanLoading').textContent = 'Gagal memuat data.';
        }
    },

    closeLunaskan() {
        document.getElementById('modalLunaskan').classList.remove('open');
    },

    async execLunaskan() {
        if (!confirm('Yakin ingin melunaskan semua sisa angsuran sekaligus? Tindakan ini tidak dapat dibatalkan.')) return;

        const btn = document.getElementById('btnKonfirmasiLunas');
        const txt = document.getElementById('btnKonfirmasiLunasText');
        btn.disabled = true;
        txt.textContent = 'Memproses...';

        try {
            const res = await apiFetch(SHOW_ROUTES.settle, { method: 'POST', body: JSON.stringify({ expected_total: window._lunasExpected ?? null }) });

            if (res.success) {
                this.closeLunaskan();
                _showToast(`Pinjaman berhasil dilunaskan! Total: ${formatRp(res.data.total_paid)}`);
                setTimeout(() => location.reload(), 1500);
            } else {
                alert(res.message || 'Gagal melunaskan pinjaman.');
            }
        } catch (e) { alert('Terjadi kesalahan.'); }
        finally { btn.disabled = false; txt.textContent = 'Konfirmasi Pelunasan'; }
    },

};

/* ── Approve / Reject ────────────────────────────────────────── */
async function approveReject(action) {
    const isApprove = action === 'approve';
    const label     = isApprove ? 'menyetujui' : 'menolak';

    if (!confirm(`Yakin ingin ${label} pinjaman ini?`)) return;

    // Disable buttons sementara
    document.querySelectorAll('.approval-bar button').forEach(b => {
        b.disabled = true;
        b.textContent = 'Memproses...';
    });

    const url = isApprove ? SHOW_ROUTES.approve : SHOW_ROUTES.reject;

    try {
        const res = await apiFetch(url, { method: 'POST', body: JSON.stringify({}) });

        if (res.success) {
            if (isApprove) {
                // Tampilkan popup "Pinjaman Cair"
                _showPinjamanCairPopup(res.data);
            } else {
                _showToast('Pinjaman berhasil ditolak.');
                setTimeout(() => location.reload(), 1000);
            }
        } else {
            alert(res.message || 'Gagal.');
            document.querySelectorAll('.approval-bar button').forEach(b => b.disabled = false);
        }
    } catch (e) {
        alert('Terjadi kesalahan koneksi.');
        document.querySelectorAll('.approval-bar button').forEach(b => b.disabled = false);
    }
}

function _showPinjamanCairPopup(data) {
    // Buat modal popup pinjaman cair
    const existing = document.getElementById('modalPinjamanCair');
    if (existing) existing.remove();

    const approvedAt = data?.approved_at || new Date().toLocaleDateString('id-ID', {day:'numeric',month:'long',year:'numeric'});

    const modal = document.createElement('div');
    modal.id = 'modalPinjamanCair';
    modal.className = 'modal-backdrop open';
    modal.style.zIndex = '9999';
    modal.innerHTML = `
        <div class="modal" style="max-width:420px;text-align:center;">
            <div class="modal-body" style="padding:32px 24px;">
                <div style="width:64px;height:64px;background:#d1fae5;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
                <div style="font-size:1.1rem;font-weight:700;color:var(--text-primary);margin-bottom:8px;">Pinjaman Berhasil Disetujui!</div>
                <div style="font-size:.85rem;color:var(--text-secondary);line-height:1.6;margin-bottom:16px;">
                    Jadwal angsuran telah dibuat otomatis.<br>
                    Pinjaman siap dicairkan kepada anggota.<br>
                    <span style="font-size:.78rem;color:var(--text-muted);">Disetujui: ${approvedAt}</span>
                </div>
                <div style="display:flex;gap:10px;justify-content:center;">
                    <button class="btn btn-outline" onclick="location.reload()" style="min-width:120px;">
                        Lihat Detail
                    </button>
                    <button class="btn btn-primary" onclick="this.closest('#modalPinjamanCair').remove(); location.reload();" style="min-width:120px;">
                        OK, Mengerti
                    </button>
                </div>
            </div>
        </div>`;

    document.body.appendChild(modal);
}

/* ── Helpers ─────────────────────────────────────────────────── */
function setEl(id, val) { const el = document.getElementById(id); if (el) el.textContent = val; }

function _updateStatusBadge(status) {
    const el = document.getElementById('loanStatusBadge');
    if (!el || !status) return;
    const map = { active:'badge-success', overdue:'badge-danger', completed:'badge-primary', pending:'badge-secondary' };
    el.className = `badge ${map[status] || 'badge-secondary'}`;
    el.textContent = { active:'Aktif', overdue:'Overdue', completed:'Lunas', pending:'Pending', defaulted:'Macet' }[status] || status;
}

function _showToast(msg) {
    let toast = document.getElementById('toastMsg');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'toastMsg';
        toast.style.cssText = 'position:fixed;bottom:24px;right:24px;background:var(--success);color:#fff;padding:12px 20px;border-radius:8px;font-size:.875rem;font-weight:600;z-index:9999;box-shadow:0 4px 12px rgba(0,0,0,.15);transition:opacity .3s';
        document.body.appendChild(toast);
    }
    toast.textContent = msg;
    toast.style.opacity = '1';
    setTimeout(() => { toast.style.opacity = '0'; }, 3000);
}

/* ── Close modals on backdrop ────────────────────────────────── */
document.addEventListener('click', e => {
    if (e.target.id === 'modalBayar')    showPinjaman.closeBayar();
    if (e.target.id === 'modalLunaskan') showPinjaman.closeLunaskan();
});

window.showPinjaman = showPinjaman;
window.approveReject = approveReject;
window.filterInstallment = filterInstallment;

document.addEventListener('DOMContentLoaded', () => {
    loadInstallments(1);
    loadPayments(1);
});