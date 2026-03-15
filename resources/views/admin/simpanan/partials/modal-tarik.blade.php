{{-- modal-tarik.blade.php --}}
<div class="modal-backdrop" id="modalTarik">
    <div class="modal" style="max-width:460px;">
        <div class="modal-header">
            <span class="modal-title">Tarik Simpanan</span>
            <button class="modal-close" onclick="document.getElementById('modalTarik').classList.remove('open')">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label class="form-label">Jenis Simpanan <span>*</span></label>
                <select class="form-control" id="tarikType" onchange="updateTarikInfo()">
                    <option value="wajib">Wajib</option>
                    <option value="sukarela" selected>Sukarela</option>
                </select>
                <div class="form-hint" style="color:var(--danger);">Simpanan Pokok tidak dapat ditarik.</div>
            </div>
            <div class="payment-summary">
                <div class="payment-summary-row total">
                    <span>Saldo tersedia</span>
                    <span class="rp-value" id="tarik-available">-</span>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Nominal Penarikan <span>*</span></label>
                <input type="number" class="form-control" id="tarikAmount" placeholder="Masukkan nominal..." min="1">
                <div class="form-error" id="err-tarik-amount"></div>
            </div>
            <div class="form-group">
                <label class="form-label">Keterangan</label>
                <input type="text" class="form-control" id="tarikDesc" placeholder="misal: keperluan mendesak">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="document.getElementById('modalTarik').classList.remove('open')">Batal</button>
            <button class="btn btn-danger" id="btnTarik" onclick="doTarik()">
                <span id="btnTarikText">Tarik</span>
            </button>
        </div>
    </div>
</div>