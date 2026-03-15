{{-- modal-deposit.blade.php --}}
<div class="modal-backdrop" id="modalDeposit">
    <div class="modal" style="max-width:460px;">
        <div class="modal-header">
            <span class="modal-title">Setor Simpanan</span>
            <button class="modal-close" onclick="document.getElementById('modalDeposit').classList.remove('open')">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label class="form-label">Jenis Simpanan <span>*</span></label>
                <select class="form-control" id="depositType" onchange="updateBalanceInfo('deposit')">
                    <option value="pokok">Pokok</option>
                    <option value="wajib">Wajib</option>
                    <option value="sukarela" selected>Sukarela</option>
                </select>
            </div>
            <div class="payment-summary" id="depositBalanceInfo">
                <div class="payment-summary-row"><span>Saldo Pokok</span><span class="rp-value" id="info-pokok">-</span></div>
                <div class="payment-summary-row"><span>Saldo Wajib</span><span class="rp-value" id="info-wajib">-</span></div>
                <div class="payment-summary-row"><span>Saldo Sukarela</span><span class="rp-value" id="info-sukarela">-</span></div>
                <div class="payment-summary-row total"><span>Total</span><span class="rp-value" id="info-total">-</span></div>
            </div>
            <div class="form-group">
                <label class="form-label">Nominal Setor <span>*</span></label>
                <input type="number" class="form-control" id="depositAmount" placeholder="Masukkan nominal..." min="1">
                <div class="form-error" id="err-deposit-amount"></div>
            </div>
            <div class="form-group">
                <label class="form-label">Keterangan</label>
                <input type="text" class="form-control" id="depositDesc" placeholder="misal: setoran rutin Maret">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="document.getElementById('modalDeposit').classList.remove('open')">Batal</button>
            <button class="btn btn-primary" id="btnDeposit" onclick="doDeposit()">
                <span id="btnDepositText">Setor</span>
            </button>
        </div>
    </div>
</div>