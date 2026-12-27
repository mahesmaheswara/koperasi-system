{{-- modal-bayar.blade.php — Pembayaran Angsuran --}}
<div class="modal-backdrop" id="modalBayar">
    <div class="modal" style="max-width:480px;">
        <div class="modal-header">
            <span class="modal-title">Catat Pembayaran</span>
            <button class="modal-close" onclick="showPinjaman.closeBayar()">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">

            {{-- Info sisa tagihan --}}
            <div class="payment-summary" id="bayarSummaryInfo">
                <div style="font-size:.72rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.05em;margin-bottom:8px;">Info Tagihan</div>
                <div class="payment-summary-row"><span>Sisa Pokok</span><span class="rp-value" id="bayarSisaPokok">—</span></div>
                <div class="payment-summary-row"><span>Sisa Bunga</span><span class="rp-value" id="bayarSisaBunga">—</span></div>
                <div class="payment-summary-row total"><span>Total Sisa Tagihan</span><span class="rp-value" id="bayarSisaTotal">—</span></div>
            </div>

            {{-- Angsuran berikutnya --}}
            <div class="payment-summary" id="nextInstallmentInfo" style="margin-top:10px;">
                <div style="font-size:.72rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.05em;margin-bottom:8px;">Angsuran Berikutnya</div>
                <div class="payment-summary-row"><span>No. Angsuran</span><span id="nextInstNo">—</span></div>
                <div class="payment-summary-row"><span>Jatuh Tempo</span><span id="nextInstDue">—</span></div>
                <div class="payment-summary-row total"><span>Tagihan Angsuran Ini</span><span class="rp-value" id="nextInstRemaining">—</span></div>
            </div>

            <div class="form-group" style="margin-top:14px;">
                <label class="form-label">Nominal Pembayaran <span>*</span></label>
                <input type="number" class="form-control" id="bayarAmount"
                       placeholder="Masukkan nominal..." min="1" step="1"
                       oninput="showPinjaman.previewBayar(this.value)">
                <div class="form-hint" id="bayarHint">
                    Bisa bayar lebih dari 1 angsuran sekaligus — sisa akan dialokasikan ke angsuran berikutnya.
                </div>
                <div class="form-error" id="err-bayar-amount"></div>
            </div>

            {{-- Preview berapa angsuran yang akan terbayar --}}
            <div id="bayarPreviewBox" style="display:none;background:var(--success-light);border:1px solid #6ee7b7;border-radius:var(--radius-sm);padding:10px 14px;font-size:.8rem;color:#065f46;margin-top:4px;">
                <span id="bayarPreviewText"></span>
            </div>

            <div class="form-group" style="margin-top:12px;">
                <label class="form-label">Metode Pembayaran <span>*</span></label>
                <select class="form-control" id="bayarMethod">
                    <option value="cash">Tunai</option>
                    <option value="transfer">Transfer Bank</option>
                    <option value="debit">Debit</option>
                    <option value="potong_gaji">Potong Gaji</option>
                </select>
            </div>

        </div>
        <div class="modal-footer" style="justify-content:space-between;">
            {{-- Tombol Lunaskan Sekaligus di kiri --}}
            @if(isset($pinjaman) && ($pinjaman->isActive() || $pinjaman->isOverdue()))
            <button class="btn btn-outline" style="color:var(--primary);border-color:var(--primary);"
                    onclick="showPinjaman.closeBayar(); showPinjaman.openLunaskan()">
                Lunaskan Sekaligus →
            </button>
            @endif
            <div style="display:flex;gap:8px;">
                <button class="btn btn-outline" onclick="showPinjaman.closeBayar()">Batal</button>
                <button class="btn btn-primary" id="btnSimpanBayar" onclick="showPinjaman.storeBayar()">
                    <span id="btnSimpanBayarText">Simpan</span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Lunaskan Sekaligus --}}
<div class="modal-backdrop" id="modalLunaskan">
    <div class="modal" style="max-width:500px;">
        <div class="modal-header">
            <span class="modal-title">Lunaskan Pinjaman Sekaligus</span>
            <button class="modal-close" onclick="showPinjaman.closeLunaskan()">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">

            {{-- Loading state --}}
            <div id="lunaskanLoading" style="text-align:center;padding:20px;color:var(--text-muted);font-size:.825rem;">
                Menghitung total pelunasan...
            </div>

            {{-- Preview hasil --}}
            <div id="lunaskanPreview" style="display:none;">
                <div style="background:var(--warning-light);border:1px solid #fcd34d;border-radius:var(--radius-sm);padding:12px 14px;margin-bottom:14px;font-size:.8rem;">
                    <div style="font-weight:700;color:#92400e;margin-bottom:2px;">Konfirmasi Pelunasan</div>
                    <div style="color:#a16207;">Semua angsuran yang belum terbayar akan dilunaskan sekaligus. Tindakan ini tidak dapat dibatalkan.</div>
                </div>

                <div class="payment-summary">
                    <div class="payment-summary-row"><span>Sisa Pokok</span><span class="rp-value" id="lunasPokok">—</span></div>
                    <div class="payment-summary-row"><span>Sisa Bunga</span><span class="rp-value" id="lunasBunga">—</span></div>
                    <div class="payment-summary-row" id="lunasDiskonRow" style="display:none;"><span>Diskon Jasa (pelunasan dipercepat)</span><span class="rp-value" id="lunasDiskon" style="color:var(--success);">—</span></div>
                    <div class="payment-summary-row" id="lunasPenaltyRow" style="display:none;"><span>Total Denda</span><span class="rp-value" id="lunasPenalty" style="color:var(--danger);">—</span></div>
                    <div class="payment-summary-row" id="lunasRoundingRow" style="display:none;"><span>Pembulatan</span><span class="rp-value" id="lunasRounding">—</span></div>
                    <div class="payment-summary-row total">
                        <span>Total yang Harus Dibayar</span>
                        <span class="rp-value" id="lunasTotal" style="font-size:1.1rem;color:var(--primary);">—</span>
                    </div>
                </div>

                <div style="margin-top:12px;">
                    <div style="font-size:.75rem;font-weight:600;color:var(--text-muted);margin-bottom:6px;">Angsuran yang akan dilunaskan (<span id="lunasCount">0</span> angsuran):</div>
                    <div id="lunasInstallmentList" style="max-height:160px;overflow-y:auto;border:1px solid var(--border);border-radius:var(--radius-sm);"></div>
                </div>
            </div>

        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="showPinjaman.closeLunaskan()">Batal</button>
            <button class="btn btn-primary" id="btnKonfirmasiLunas" onclick="showPinjaman.execLunaskan()" style="display:none;">
                <span id="btnKonfirmasiLunasText">Konfirmasi Pelunasan</span>
            </button>
        </div>
    </div>
</div>