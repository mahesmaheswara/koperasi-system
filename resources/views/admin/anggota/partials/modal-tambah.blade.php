{{-- Modal Tambah Anggota --}}
<div class="modal-backdrop" id="modalTambah">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Tambah Anggota Baru</span>
            <button class="modal-close" onclick="anggota.closeTambah()">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label class="form-label">Nama Lengkap <span>*</span></label>
                <input type="text" class="form-control" id="tambahName" placeholder="Masukkan nama lengkap">
                <div class="form-error" id="err-tambah-name"></div>
            </div>
            <div class="form-group">
                <label class="form-label">Email <span>*</span></label>
                <input type="email" class="form-control" id="tambahEmail" placeholder="Masukkan email">
                <div class="form-error" id="err-tambah-email"></div>
            </div>
            <div class="form-group">
                <label class="form-label">Password <span>*</span></label>
                <input type="password" class="form-control" id="tambahPassword" placeholder="Minimal 8 karakter">
                <div class="form-hint">Password akan digunakan untuk login anggota.</div>
                <div class="form-error" id="err-tambah-password"></div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="anggota.closeTambah()">Batal</button>
            <button class="btn btn-primary" id="btnSimpanTambah" onclick="anggota.store()">
                <span id="btnSimpanTambahText">Simpan</span>
            </button>
        </div>
    </div>
</div>