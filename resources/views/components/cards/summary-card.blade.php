{{-- summary-cards.blade.php --}}
<div class="dashboard-section">
    <div class="summary-cards-grid" id="summaryCardsGrid">

        <div class="summary-card animate-fadeinup delay-1" data-type="simpanan" data-card="total_simpanan" onclick="dashboard.toggleInsight('total_simpanan')">
            <div class="summary-card-label">Total Simpanan</div>
            <div class="summary-card-value rp-value skeleton" id="card-total_simpanan">&nbsp;</div>
        </div>

        <div class="summary-card animate-fadeinup delay-2" data-type="pinjaman" data-card="total_pinjaman" onclick="dashboard.toggleInsight('total_pinjaman')">
            <div class="summary-card-label">Pinjaman Outstanding</div>
            <div class="summary-card-value rp-value skeleton" id="card-total_pinjaman">&nbsp;</div>
        </div>

        <div class="summary-card animate-fadeinup delay-3" data-type="simpanan-berjangka" data-card="total_anggota" onclick="dashboard.toggleInsight('total_anggota')">
            <div class="summary-card-label">Total Anggota</div>
            <div class="summary-card-value skeleton" id="card-total_anggota">&nbsp;</div>
        </div>

        <div class="summary-card animate-fadeinup delay-4" data-type="pengeluaran" data-card="bagi_hasil_bulan_ini" onclick="dashboard.toggleInsight('bagi_hasil_bulan_ini')">
            <div class="summary-card-label">Bagi Hasil Bulan Ini</div>
            <div class="summary-card-value rp-value skeleton" id="card-bagi_hasil_bulan_ini">&nbsp;</div>
        </div>

        <div class="summary-card animate-fadeinup delay-5" data-type="pemasukan" data-card="npl_ratio" onclick="dashboard.toggleInsight('npl_ratio')">
            <div class="summary-card-label">NPL Ratio</div>
            <div class="summary-card-value skeleton" id="card-npl_ratio">&nbsp;</div>
        </div>

        <div class="summary-card animate-fadeinup delay-6" data-type="keuntungan" data-card="total_overdue" onclick="dashboard.toggleInsight('total_overdue')">
            <div class="summary-card-label">Total Overdue</div>
            <div class="summary-card-value rp-value skeleton" id="card-total_overdue">&nbsp;</div>
        </div>

    </div>
</div>