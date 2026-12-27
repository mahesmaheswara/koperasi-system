    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">

        {{-- Rincian Pendapatan --}}
        <div class="card animate-fadeinup delay-2">
            <div class="card-header">
                <span class="card-title">Rincian Pendapatan</span>
                @if(!$period->isDistributed())
                <button class="btn btn-outline btn-sm" onclick="shuShow.openAddIncome()">+ Pendapatan Lain</button>
                @endif
            </div>
            <div class="card-body">
                <div class="payment-summary">
                    <div class="payment-summary-row">
                        <span>Bunga Pinjaman (auto)</span>
                        <span class="rp-value">Rp {{ number_format($period->income_interest, 0, ',', '.') }}</span>
                    </div>
                    @foreach($period->otherIncomes as $inc)
                    <div class="payment-summary-row" id="inc-row-{{ $inc->id }}">
                        <span>{{ $inc->description }}</span>
                        <span style="display:flex;align-items:center;gap:8px;">
                            <span class="rp-value">Rp {{ number_format($inc->amount, 0, ',', '.') }}</span>
                            @if(!$period->isDistributed())
                            <button onclick="shuShow.deleteIncome({{ $inc->id }})" style="color:var(--danger);background:none;border:none;cursor:pointer;font-size:.8rem;">✕</button>
                            @endif
                        </span>
                    </div>
                    @endforeach
                    <div class="payment-summary-row total">
                        <span>Total Pendapatan</span>
                        <span class="rp-value" id="totalPendapatan">Rp {{ number_format($period->income_interest + $period->income_other, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Alokasi SHU --}}
        <div class="card animate-fadeinup delay-2">
            <div class="card-header"><span class="card-title">Alokasi SHU</span></div>
            <div class="card-body">
                <div class="payment-summary">
                    <div class="payment-summary-row"><span>Dana Jasa Modal ({{ $period->pct_modal }}%)</span><span class="rp-value" style="color:var(--color-pokok)">Rp {{ number_format($period->dana_modal, 0, ',', '.') }}</span></div>
                    <div class="payment-summary-row"><span>Dana Jasa Usaha ({{ $period->pct_usaha }}%)</span><span class="rp-value" style="color:var(--color-wajib)">Rp {{ number_format($period->dana_usaha, 0, ',', '.') }}</span></div>
                    <div class="payment-summary-row"><span>Dana Cadangan ({{ $period->pct_cadangan }}%)</span><span class="rp-value" style="color:#7c3aed">Rp {{ number_format($period->dana_cadangan, 0, ',', '.') }}</span></div>

                    @if($period->isCalculated() || $period->isDistributed())
                    <div class="payment-summary-row" style="color:var(--danger)">
                        <span>PPh SHU ({{ $pphRate }}%)</span>
                        <span class="rp-value">- Rp {{ number_format($totalPph, 0, ',', '.') }}</span>
                    </div>
                    <div class="payment-summary-row total">
                        <span>SHU Bersih ke Anggota</span>
                        <span class="rp-value" style="color:var(--success)">Rp {{ number_format($totalShuNet, 0, ',', '.') }}</span>
                    </div>
                    @else
                    <div class="payment-summary-row total">
                        <span>Total SHU Dibagikan</span>
                        <span class="rp-value">Rp {{ number_format($period->dana_modal + $period->dana_usaha, 0, ',', '.') }}</span>
                    </div>
                    @endif
                </div>
                <div style="margin-top:10px;font-size:.78rem;color:var(--text-muted);">
                    Basis kalkulasi: {{ number_format($period->total_simpanan_anggota, 0, ',', '.') }} simpanan ·
                    {{ number_format($period->total_pinjaman_anggota, 0, ',', '.') }} pinjaman terbayar
                </div>
            </div>
        </div>

    </div>

