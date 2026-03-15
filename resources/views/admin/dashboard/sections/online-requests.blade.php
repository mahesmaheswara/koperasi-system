{{-- online-requests.blade.php --}}
<div class="dashboard-section">
    <div class="section-label">Pengajuan Online & Monitoring</div>

    <div class="requests-grid">

        {{-- 1. Penarikan Simpanan (tetap) --}}
        <div class="card animate-fadeinup">
            <div class="card-header">
                <span class="card-title">Penarikan Simpanan</span>
                <span class="card-badge zero" id="badge-penarikan">0</span>
            </div>
            <div class="card-body">
                <div class="data-table-wrapper">
                    <table class="data-table">
                        <thead><tr><th>Waktu</th><th>No Anggota</th><th>Nama</th><th>Nominal</th></tr></thead>
                        <tbody id="table-penarikan">
                            <tr class="empty-row"><td colspan="4">Tidak ada data</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">
                <span class="table-pagination">
                    <span class="pagination-info" id="info-penarikan">0–0 of 0</span>
                </span>
            </div>
        </div>

        {{-- 2. Pengajuan Pinjaman — clickable approve/reject --}}
        <div class="card animate-fadeinup delay-1">
            <div class="card-header">
                <span class="card-title">Pengajuan Pinjaman</span>
                <span class="card-badge zero" id="badge-pengajuan">0</span>
            </div>
            <div class="card-body">
                <div class="data-table-wrapper">
                    <table class="data-table">
                        <thead><tr><th>Waktu</th><th>Anggota</th><th>Nominal</th><th>Aksi</th></tr></thead>
                        <tbody id="table-pengajuan">
                            <tr class="empty-row"><td colspan="4">Tidak ada data</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">
                <span class="table-pagination">
                    <span class="pagination-info" id="info-pengajuan">0–0 of 0</span>
                    <button class="pagination-btn" id="prev-pengajuan" onclick="dashboard.prevPage('pengajuan')" disabled>
                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                    </button>
                    <button class="pagination-btn" id="next-pengajuan" onclick="dashboard.nextPage('pengajuan')" disabled>
                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                    </button>
                </span>
            </div>
        </div>

        {{-- 3. Angsuran Jatuh Tempo Minggu Ini (ganti duplikat) --}}
        <div class="card animate-fadeinup delay-2">
            <div class="card-header">
                <span class="card-title">Angsuran Jatuh Tempo Minggu Ini</span>
                <span class="card-badge zero" id="badge-due">0</span>
            </div>
            <div class="card-body">
                <div class="data-table-wrapper">
                    <table class="data-table">
                        <thead><tr><th>Anggota</th><th>Angsuran ke-</th><th>Jatuh Tempo</th><th>Sisa</th><th>Status</th></tr></thead>
                        <tbody id="table-due">
                            <tr class="empty-row"><td colspan="5">Tidak ada data</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">
                <span class="table-pagination">
                    <span class="pagination-info" id="info-due">0–0 of 0</span>
                    <button class="pagination-btn" id="prev-due" onclick="dashboard.prevPage('due')" disabled>
                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                    </button>
                    <button class="pagination-btn" id="next-due" onclick="dashboard.nextPage('due')" disabled>
                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                    </button>
                </span>
            </div>
        </div>

        {{-- 4. Anggota Belum Setor Wajib --}}
        <div class="card animate-fadeinup delay-3">
            <div class="card-header">
                <span class="card-title">Anggota Belum Setoran Wajib Bulan Ini</span>
                <div style="display:flex;gap:6px;">
                    <span class="card-badge" id="badge-setoran">0</span>
                    <button class="btn-icon" title="Download">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="data-table-wrapper">
                    <table class="data-table">
                        <thead><tr><th>No Anggota</th><th>Nama</th><th>Saldo Wajib</th></tr></thead>
                        <tbody id="table-setoran">
                            <tr class="empty-row"><td colspan="3">Memuat...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">
                <span class="pagination-info" id="info-setoran" style="font-size:.75rem;color:var(--text-muted);">-</span>
            </div>
        </div>

    </div>
</div>

{{-- Modal approve/reject inline --}}
<div class="modal-backdrop" id="modalApproveReject">
    <div class="modal" style="max-width:420px;">
        <div class="modal-header">
            <span class="modal-title" id="approveRejectTitle">Konfirmasi</span>
            <button class="modal-close" onclick="document.getElementById('modalApproveReject').classList.remove('open')">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <div id="approveRejectBody" style="font-size:.875rem;color:var(--text-secondary);line-height:1.6;"></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="document.getElementById('modalApproveReject').classList.remove('open')">Batal</button>
            <button class="btn" id="btnApproveRejectConfirm">Konfirmasi</button>
        </div>
    </div>
</div>