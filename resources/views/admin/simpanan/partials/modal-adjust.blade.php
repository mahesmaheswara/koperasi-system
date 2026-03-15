{{-- modal-adjust.blade.php --}}
<div class="modal-backdrop" id="modalAdjust">
    <div class="modal" style="max-width:460px;">
        <div class="modal-header">
            <span class="modal-title">Adjustment Saldo</span>
            <button class="modal-close" onclick="document.getElementById('modalAdjust').classList.remove('open')">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <div style="background:var(--warning-light);border:1px solid #fcd34d;border-radius:var(--radius-sm);padding:10px 14px;margin-bottom:14px;font-size:.8rem;">
                <div style="font-weight:700;color:#92400e;margin-bottom:2px;">Fitur Admin Only</div>
                <div style="color:#a16207;">Adjustment akan dicatat sebagai transaksi koreksi dan tidak bisa dibatalkan.</div>
            </div>
            <div class="form-group">
                <label class="form-label">Jenis Simpanan <span>*</span></label>
                <select class="form-control" id="adjustType">
                    <option value="pokok">Pokok</option>
                    <option value="wajib">Wajib</option>
                    <option value="sukarela" selected>Sukarela</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Jenis Koreksi <span>*</span></label>
                <select class="form-control" id="adjustDirection">
                    <option value="add">Tambah saldo (+)</option>
                    <option value="subtract">Kurangi saldo (-)</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Nominal Koreksi <span>*</span></label>
                <input type="number" class="form-control" id="adjustAmount" placeholder="Masukkan nominal..." min="1">
                <div class="form-error" id="err-adjust-amount"></div>
            </div>
            <div class="form-group">
                <label class="form-label">Alasan Koreksi <span>*</span></label>
                <input type="text" class="form-control" id="adjustDesc" placeholder="wajib diisi: alasan adjustment">
                <div class="form-error" id="err-adjust-desc"></div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="document.getElementById('modalAdjust').classList.remove('open')">Batal</button>
            <button class="btn btn-primary" id="btnAdjust" onclick="doAdjust()">
                <span id="btnAdjustText">Simpan Koreksi</span>
            </button>
        </div>
    </div>
</div>