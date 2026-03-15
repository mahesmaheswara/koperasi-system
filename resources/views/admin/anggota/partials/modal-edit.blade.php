{{-- Modal Edit Anggota --}}
<div class="modal-backdrop" id="modalEdit">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Edit Data Anggota</span>
            <button class="modal-close" onclick="anggota.closeEdit()">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="editId">
            <div class="form-group">
                <label class="form-label">Nama Lengkap <span>*</span></label>
                <input type="text" class="form-control" id="editName" placeholder="Masukkan nama lengkap">
                <div class="form-error" id="err-edit-name"></div>
            </div>
            <div class="form-group">
                <label class="form-label">Email <span>*</span></label>
                <input type="email" class="form-control" id="editEmail" placeholder="Masukkan email">
                <div class="form-error" id="err-edit-email"></div>
            </div>
            <div class="form-group">
                <label class="form-label">Password Baru</label>
                <input type="password" class="form-control" id="editPassword" placeholder="Kosongkan jika tidak diubah">
                <div class="form-hint">Kosongkan jika tidak ingin mengubah password.</div>
                <div class="form-error" id="err-edit-password"></div>
            </div>
            <div class="form-group">
                <label class="form-label">Status Anggota</label>
                <div class="toggle-wrap">
                    <label class="toggle">
                        <input type="checkbox" id="editIsActive" checked>
                        <span class="toggle-slider"></span>
                    </label>
                    <span id="editStatusLabel">Aktif</span>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="anggota.closeEdit()">Batal</button>
            <button class="btn btn-primary" id="btnSimpanEdit" onclick="anggota.update()">
                <span id="btnSimpanEditText">Perbarui</span>
            </button>
        </div>
    </div>
</div>