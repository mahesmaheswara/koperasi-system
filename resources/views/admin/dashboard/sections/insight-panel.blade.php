{{-- insight-panel.blade.php --}}
<div class="insight-panel" id="insightPanel">
    <div class="insight-panel-header">
        <div class="insight-panel-title" id="insightPanelTitle">Detail</div>
        <button class="insight-panel-close" onclick="dashboard.closeInsight()" title="Tutup">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>
    </div>
    <div class="insight-panel-body">
        <div>
            <canvas id="insightChart" height="160"></canvas>
        </div>
        <div id="insightStats" style="display:flex;flex-direction:column;gap:12px;">
            {{-- Diisi oleh JS --}}
        </div>
    </div>
</div>