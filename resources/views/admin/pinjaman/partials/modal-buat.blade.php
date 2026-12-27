{{-- modal-buat.blade.php --}}
<div class="modal-backdrop" id="modalBuat">
    <div class="modal" style="max-width:520px;">
        <div class="modal-header">
            <span class="modal-title">Buat Pinjaman Baru</span>
            <button class="modal-close" onclick="pinjaman.closeBuat()">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label class="form-label">Anggota <span>*</span></label>
                <select class="form-control" id="buatUserId">
                    <option value="">-- Pilih Anggota --</option>
                </select>
                <div class="form-error" id="err-buat-user_id"></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group">
                    <label class="form-label">Pokok Pinjaman <span>*</span></label>
                    <input type="number" class="form-control" id="buatPrincipal" placeholder="Contoh: 5000000" min="100000" step="1000">
                    <div class="form-hint">Min. Rp 100.000 · kelipatan Rp 1.000</div>
                    <div class="form-error" id="err-buat-principal"></div>
                </div>
                <div class="form-group">
                    <label class="form-label">Bunga/Bulan (%) <span>*</span></label>
                    <input type="number" class="form-control" id="buatRate" placeholder="0.5" step="0.1" min="0" max="100" value="0.5">
                    <div class="form-error" id="err-buat-interest_rate"></div>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Tenor (Bulan) <span>*</span></label>
                <input type="number" class="form-control" id="buatTenor" placeholder="Contoh: 12" min="1" max="60">
                <div class="form-error" id="err-buat-tenor_months"></div>
            </div>

            {{-- Simulasi --}}
            <div class="payment-summary" id="simulasiBox" style="display:none;">
                <div style="font-size:.75rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.05em;margin-bottom:8px;">Simulasi</div>
                <div class="payment-summary-row"><span>Total Bunga</span><span id="simBunga" class="rp-value">—</span></div>
                <div class="payment-summary-row"><span>Angsuran</span><span id="simAngsuran" class="rp-value">—</span></div>
                <div class="payment-summary-row total"><span>Total Bayar</span><span id="simTotal" class="rp-value">—</span></div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="pinjaman.closeBuat()">Batal</button>
            <button class="btn btn-primary" id="btnSimpanBuat" onclick="pinjaman.store()">
                <span id="btnSimpanBuatText">Buat Pinjaman</span>
            </button>
        </div>
    </div>
</div>