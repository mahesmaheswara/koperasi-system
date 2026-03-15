{{-- ============================================================
     financial-overview.blade.php
     Card biru total dana + donut chart statistik dana koperasi
     Sesuai wireframe: card biru kiri, pie chart kanan
     ============================================================ --}}

<div class="dashboard-section">
    <div class="financial-overview">
        <div class="financial-overview-inner" style="display:grid;grid-template-columns:auto 1fr;">

            {{-- Kiri: Big Balance Card --}}
            <div class="financial-balance-card" style="min-width:280px;max-width:360px;">

                {{-- Card icon (mastercard style) --}}
                <div style="display:flex;align-items:center;gap:6px;margin-bottom:auto;">
                    <div style="width:32px;height:32px;background:rgba(255,255,255,.9);border-radius:50%;"></div>
                    <div style="width:32px;height:32px;background:rgba(255,255,255,.5);border-radius:50%;margin-left:-16px;"></div>
                </div>

                {{-- Refresh button --}}
                <button class="financial-refresh-btn" onclick="dashboard.loadFinancial()" title="Refresh">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="23 4 23 10 17 10"></polyline>
                        <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                    </svg>
                    <span style="writing-mode:vertical-rl;transform:rotate(180deg);font-size:.6rem;letter-spacing:.1em;">Refresh</span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </button>

                {{-- Balance --}}
                <div style="margin-top:auto;">
                    <div class="financial-balance-label">Total</div>
                    <div class="financial-balance-amount" id="totalDana">
                        <span class="skeleton" style="display:block;height:36px;width:200px;background:rgba(255,255,255,.2);border-radius:8px;">&nbsp;</span>
                    </div>
                </div>

            </div>

            {{-- Kanan: Statistik Dana --}}
            <div class="financial-stats">

                <div>
                    <div class="financial-stats-title">Statistik Dana</div>
                    <div class="financial-stats-sub">Jumlah Dana Koperasi</div>
                </div>

                <div style="display:flex;align-items:center;gap:32px;flex-wrap:wrap;">

                    {{-- Stat items --}}
                    <div class="stat-list" style="flex:1;min-width:160px;">
                        <div class="stat-item">
                            <div class="stat-dot" style="background:#1a56db;"></div>
                            <span class="stat-name">Pinjaman Anggota</span>
                            <span class="stat-pct" id="pctPinjaman">—%</span>
                        </div>
                        <div class="stat-item">
                            <div class="stat-dot" style="background:#10b981;"></div>
                            <span class="stat-name">Simpanan Anggota</span>
                            <span class="stat-pct" id="pctSimpanan">—%</span>
                        </div>
                    </div>

                    {{-- Donut chart --}}
                    <div class="donut-container" style="width:120px;height:120px;flex-shrink:0;">
                        <canvas id="donutChart" width="120" height="120"></canvas>
                    </div>

                </div>

            </div>

        </div>
    </div>
</div>