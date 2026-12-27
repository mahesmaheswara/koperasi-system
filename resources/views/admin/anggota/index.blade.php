@extends('layouts.app')

@section('title', 'Manajemen Anggota')
@section('page-title', 'Manajemen Anggota')
@section('breadcrumb', 'Daftar seluruh anggota koperasi')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/anggota.css') }}">
<style>
.tab-btn {
    padding: 6px 14px;
    border: 1px solid var(--border-color, #e5e7eb);
    border-radius: 6px;
    background: #fff;
    font-size: .8rem;
    font-weight: 500;
    color: var(--text-muted, #6b7280);
    cursor: pointer;
    transition: all .15s;
}
.tab-btn:hover { border-color: var(--primary, #6366f1); color: var(--primary, #6366f1); }
.tab-btn.active { background: var(--primary, #6366f1); border-color: var(--primary, #6366f1); color: #fff; }
.modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 1000; align-items: center; justify-content: center; }
.modal-overlay.open { display: flex; }
.modal-box { background: #fff; border-radius: 12px; padding: 28px 32px; width: 440px; max-width: 92vw; box-shadow: 0 20px 60px rgba(0,0,0,.2); }
.modal-title { font-size: 1rem; font-weight: 700; margin-bottom: 16px; color: var(--text-primary, #111); }
.modal-field { margin-bottom: 12px; }
.modal-label { font-size: .8rem; font-weight: 600; display: block; margin-bottom: 5px; }
.modal-input { width: 100%; border: 1px solid #e5e7eb; border-radius: 6px; padding: 8px 10px; font-size: .85rem; box-sizing: border-box; }
.modal-input:focus { outline: none; border-color: var(--primary, #6366f1); }
.modal-error { color: #ef4444; font-size: .75rem; margin-top: 3px; display: none; }
.modal-footer { display: flex; justify-content: flex-end; gap: 8px; margin-top: 18px; }
.alert-pending { background: #fffbeb; border: 1px solid #f59e0b; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; display: flex; align-items: center; gap: 10px; }
</style>
@endpush

@section('content')
@php
    $pendingCount = \App\Models\User::where('role', 'member')
        ->where('status', 'pending')
        ->whereNotNull('email_verified_at')
        ->count();
@endphp
<div class="dashboard-page">

    {{-- Pending Banner --}}
    @if($pendingCount > 0)
    <div class="alert-pending">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span style="font-size:.85rem;color:#92400e;font-weight:500;">
            Ada <strong>{{ $pendingCount }}</strong> anggota menunggu persetujuan.
            <a href="javascript:void(0)" onclick="anggota.filterTab('pending')" style="color:#b45309;text-decoration:underline;cursor:pointer;">Lihat sekarang</a>
        </span>
    </div>
    @endif

    {{-- Page Header --}}
    <div class="page-header">
        <div>
            <div class="page-header-title">Daftar Anggota</div>
            <div class="page-header-sub">Kelola data seluruh anggota koperasi</div>
        </div>
        <button class="btn btn-primary" onclick="anggota.openTambah()">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Tambah Anggota
        </button>
    </div>

    {{-- Tab Filter --}}
    <div style="display:flex;gap:6px;margin-bottom:14px;flex-wrap:wrap;align-items:center;">
        <button class="tab-btn active" id="tab-semua"   onclick="anggota.filterTab('')">Semua</button>
        <button class="tab-btn"        id="tab-aktif"   onclick="anggota.filterTab('aktif')">Aktif</button>
        <button class="tab-btn"        id="tab-pending" onclick="anggota.filterTab('pending')">
            Pending
            @if($pendingCount > 0)
            <span style="display:inline-block;background:#f59e0b;color:#fff;border-radius:99px;padding:0 6px;font-size:.65rem;font-weight:700;line-height:1.6;margin-left:4px;">{{ $pendingCount }}</span>
            @endif
        </button>
        <button class="tab-btn"        id="tab-ditolak" onclick="anggota.filterTab('ditolak')">Ditolak</button>
    </div>

    {{-- Toolbar --}}
    <div class="anggota-toolbar">
        <div class="search-input-wrap">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" class="search-input" id="searchInput" placeholder="Cari nama atau email..." oninput="anggota.search(this.value)">
        </div>
        <a href="{{ route('admin.anggota.export') }}" class="btn btn-outline">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Export CSV
        </a>
        @if($pendingCount > 0)
        <a href="{{ route('admin.anggota.export', ['status' => 'pending']) }}" class="btn btn-outline">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Export Pending
        </a>
        @endif
    </div>

    {{-- Tabel --}}
    <div class="anggota-table-wrap animate-fadeinup">
        <table class="anggota-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Anggota</th>
                    <th>Saldo Simpanan</th>
                    <th>Pinjaman</th>
                    <th>Credit Score</th>
                    <th>Status</th>
                    <th>Bergabung</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody id="anggotaTableBody">
                @for($i = 0; $i < 5; $i++)
                <tr>
                    <td colspan="8"><div class="skeleton" style="height:36px;border-radius:6px;">&nbsp;</div></td>
                </tr>
                @endfor
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <div style="display:flex;align-items:center;justify-content:space-between;margin-top:12px;font-size:.8rem;color:var(--text-muted);">
        <span id="tableInfo">Memuat...</span>
        <div style="display:flex;gap:6px;">
            <button class="pagination-btn" id="prevBtn" onclick="anggota.prevPage()" disabled>
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
            </button>
            <span id="pageInfo" style="padding:0 8px;line-height:28px;"></span>
            <button class="pagination-btn" id="nextBtn" onclick="anggota.nextPage()" disabled>
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
        </div>
    </div>

</div>

{{-- Modal Tambah --}}
@include('admin.anggota.partials.modal-tambah')

{{-- Modal Edit --}}
@include('admin.anggota.partials.modal-edit')

{{-- Modal Reject --}}
<div id="modalReject" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-title">Tolak Pendaftaran Anggota</div>
        <p id="rejectUserName" style="font-size:.85rem;color:var(--text-muted);margin-bottom:14px;"></p>
        <div class="modal-field">
            <label class="modal-label">Alasan Penolakan <span style="color:#ef4444">*</span></label>
            <textarea id="rejectReason" rows="3" placeholder="Tulis alasan penolakan..." class="modal-input" style="resize:vertical;"></textarea>
            <p id="rejectError" class="modal-error"></p>
        </div>
        <input type="hidden" id="rejectUserId">
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeReject()">Batal</button>
            <button class="btn btn-danger" id="btnSubmitReject" onclick="submitReject()">
                <span id="btnRejectText">Tolak</span>
            </button>
        </div>
    </div>
</div>

{{-- Modal Reset Password --}}
<div id="modalResetPw" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-title">Reset Password Anggota</div>
        <p id="resetPwUserName" style="font-size:.85rem;color:var(--text-muted);margin-bottom:14px;"></p>
        <div class="modal-field">
            <label class="modal-label">Password Baru <span style="color:#ef4444">*</span></label>
            <input type="password" id="newPassword" placeholder="Min. 8 karakter" class="modal-input">
        </div>
        <div class="modal-field">
            <label class="modal-label">Konfirmasi Password <span style="color:#ef4444">*</span></label>
            <input type="password" id="newPasswordConfirm" placeholder="Ulangi password baru" class="modal-input">
            <p id="resetPwError" class="modal-error"></p>
        </div>
        <input type="hidden" id="resetPwUserId">
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeResetPw()">Batal</button>
            <button class="btn btn-primary" id="btnSubmitResetPw" onclick="submitResetPw()">
                <span id="btnResetPwText">Reset Password</span>
            </button>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    window.ROUTES = {
        list:         '{{ route("admin.anggota.api.list") }}',
        store:        '{{ route("admin.anggota.store") }}',
        update:       (id) => `/admin/anggota/${id}`,
        destroy:      (id) => `/admin/anggota/${id}`,
        show:         (id) => `/admin/anggota/${id}`,
        approve:      (id) => `/admin/anggota/${id}/approve`,
        reject:       (id) => `/admin/anggota/${id}/reject`,
        resetPw:      (id) => `/admin/anggota/${id}/reset-password`,
        toggleActive: (id) => `/admin/anggota/${id}/toggle-active`,
    };
</script>
<script src="{{ asset('js/pages/anggota.js') }}"></script>
<script>
function _getCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

async function _postJson(url, body = {}) {
    const res = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': _getCsrf(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(body),
    });
    return res.json();
}

/* ── APPROVE ─────────────────────────────────────────────────── */
async function approveUser(id, name) {
    if (!confirm(`Setujui pendaftaran anggota "${name}"?`)) return;
    try {
        const res = await _postJson(ROUTES.approve(id));
        if (res.success) {
            location.reload();
        } else {
            alert(res.message || 'Gagal menyetujui.');
        }
    } catch(e) {
        alert('Terjadi kesalahan saat menyetujui.');
    }
}

/* ── REJECT ──────────────────────────────────────────────────── */
function openReject(id, name) {
    document.getElementById('rejectUserId').value       = id;
    document.getElementById('rejectUserName').textContent = `Anggota: ${name}`;
    document.getElementById('rejectReason').value       = '';
    document.getElementById('rejectError').style.display = 'none';
    document.getElementById('modalReject').classList.add('open');
}

function closeReject() {
    document.getElementById('modalReject').classList.remove('open');
}

async function submitReject() {
    const id     = document.getElementById('rejectUserId').value;
    const reason = document.getElementById('rejectReason').value.trim();
    const errEl  = document.getElementById('rejectError');

    if (!reason) {
        errEl.textContent    = 'Alasan penolakan wajib diisi.';
        errEl.style.display  = 'block';
        return;
    }
    errEl.style.display = 'none';

    const btn  = document.getElementById('btnSubmitReject');
    const text = document.getElementById('btnRejectText');
    btn.disabled = true; text.textContent = 'Menolak...';

    try {
        const res = await _postJson(ROUTES.reject(id), { reason });
        if (res.success) {
            closeReject();
            location.reload();
        } else {
            alert(res.message || 'Gagal menolak.');
        }
    } catch(e) {
        alert('Terjadi kesalahan saat menolak.');
    } finally {
        btn.disabled = false; text.textContent = 'Tolak';
    }
}

/* ── RESET PASSWORD ──────────────────────────────────────────── */
function openResetPw(id, name) {
    document.getElementById('resetPwUserId').value        = id;
    document.getElementById('resetPwUserName').textContent = `Anggota: ${name}`;
    document.getElementById('newPassword').value          = '';
    document.getElementById('newPasswordConfirm').value   = '';
    document.getElementById('resetPwError').style.display = 'none';
    document.getElementById('modalResetPw').classList.add('open');
}

function closeResetPw() {
    document.getElementById('modalResetPw').classList.remove('open');
}

async function submitResetPw() {
    const id              = document.getElementById('resetPwUserId').value;
    const password        = document.getElementById('newPassword').value;
    const passwordConfirm = document.getElementById('newPasswordConfirm').value;
    const errEl           = document.getElementById('resetPwError');

    if (!password || password.length < 8) {
        errEl.textContent = 'Password minimal 8 karakter.'; errEl.style.display = 'block'; return;
    }
    if (password !== passwordConfirm) {
        errEl.textContent = 'Konfirmasi password tidak cocok.'; errEl.style.display = 'block'; return;
    }
    errEl.style.display = 'none';

    const btn  = document.getElementById('btnSubmitResetPw');
    const text = document.getElementById('btnResetPwText');
    btn.disabled = true; text.textContent = 'Mereset...';

    try {
        const res = await _postJson(ROUTES.resetPw(id), {
            password,
            password_confirmation: passwordConfirm,
        });
        if (res.success) {
            closeResetPw();
            alert(res.message || 'Password berhasil direset.');
        } else {
            errEl.textContent = res.message || 'Gagal reset password.';
            errEl.style.display = 'block';
        }
    } catch(e) {
        alert('Terjadi kesalahan saat reset password.');
    } finally {
        btn.disabled = false; text.textContent = 'Reset Password';
    }
}

/* ── TOGGLE SUSPEND ──────────────────────────────────────────── */
async function toggleSuspend(id, name, isActive) {
    const action = isActive ? 'suspend' : 'aktifkan kembali';
    if (!confirm(`Yakin ingin ${action} anggota "${name}"?`)) return;
    try {
        const res = await _postJson(ROUTES.toggleActive(id));
        if (res.success) {
            anggota.refresh();
        } else {
            alert(res.message || 'Gagal mengubah status.');
        }
    } catch(e) {
        alert('Terjadi kesalahan.');
    }
}

/* ── Close modal reject/resetpw on backdrop click ────────────── */
document.addEventListener('click', e => {
    if (e.target.id === 'modalReject')  closeReject();
    if (e.target.id === 'modalResetPw') closeResetPw();
});
</script>
@endpush
