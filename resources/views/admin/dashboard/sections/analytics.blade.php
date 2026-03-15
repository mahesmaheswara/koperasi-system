{{-- analytics.blade.php — 2 mini line charts --}}
<div class="mini-charts">

    {{-- Pertumbuhan Pinjaman Bulanan --}}
    <div class="chart-card animate-fadeinup delay-2">
        <div class="chart-card-header">
            <span class="chart-card-title">Pertumbuhan Pinjaman Bulanan</span>
            <div class="chart-legend">
                <span class="legend-dot" style="background:#1a56db;"></span>
                Total Pinjaman
            </div>
        </div>
        <div class="chart-card-body">
            <div class="chart-container" style="height:140px;">
                <canvas id="loanGrowthChart"></canvas>
            </div>
        </div>
    </div>

    {{-- Pertumbuhan Simpanan Bulanan --}}
    <div class="chart-card animate-fadeinup delay-3">
        <div class="chart-card-header">
            <span class="chart-card-title">Pertumbuhan Simpanan Bulanan</span>
            <div class="chart-legend">
                <span class="legend-dot" style="background:#10b981;"></span>
                Total Simpanan
            </div>
        </div>
        <div class="chart-card-body">
            <div class="chart-container" style="height:140px;">
                <canvas id="savingsGrowthChart"></canvas>
            </div>
        </div>
    </div>

</div>