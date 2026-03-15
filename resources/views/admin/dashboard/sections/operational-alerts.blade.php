{{-- operational-alerts.blade.php --}}
<div style="display:flex;flex-direction:column;gap:14px;">

    {{-- Pinjaman Belum Terbayar Bulan Ini --}}
    <div class="card animate-fadeinup">
        <div class="card-header">
            <span class="card-title">Pinjaman Belum Terbayar Bulan Ini</span>
            <div style="display:flex;gap:6px;">
                <span class="card-badge" id="badge-overdue">0</span>
                <button class="btn-icon" title="Download">
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr><th>No Anggota</th><th>Nama</th><th>Tgl Jatuh Tempo</th><th>Tagihan</th></tr>
                    </thead>
                    <tbody id="table-overdue">
                        <tr class="empty-row"><td colspan="4">Tidak ada data</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer">
            <span id="info-overdue" style="font-size:.75rem;color:var(--text-muted);">0–0 of 0</span>
        </div>
    </div>

    {{-- Peringatan Operasional — semua clickable --}}
    <div class="card animate-fadeinup delay-1">
        <div class="card-header">
            <span class="card-title">Peringatan Operasional</span>
            <span class="badge badge-warning" id="badge-alerts">memuat...</span>
        </div>
        <div class="card-body" style="padding:12px;">
            <div class="alerts-list" id="alertsList">
                <div class="skeleton" style="height:52px;border-radius:8px;"></div>
                <div class="skeleton" style="height:52px;border-radius:8px;margin-top:8px;"></div>
            </div>
        </div>
    </div>

</div>