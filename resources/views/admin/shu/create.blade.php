@extends('layouts.app')
@section('title', 'Buat Periode SHU')
@section('page-title', 'Buat Periode SHU')
@section('breadcrumb', 'Inisialisasi periode SHU baru')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/shu.css') }}">
@endpush

@section('content')
<div class="dashboard-page">

    <div style="margin-bottom:16px;">
        <a href="{{ route('admin.shu.index') }}" class="btn btn-outline btn-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
            Kembali
        </a>
    </div>

    <div style="display:grid;grid-template-columns:1.4fr 1fr;gap:16px;align-items:start;">

        {{-- Form --}}
        <div class="card animate-fadeinup">
            <div class="card-header"><span class="card-title">Inisialisasi Periode SHU Baru</span></div>
            <div style="padding:20px;">

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Tahun SHU <span>*</span></label>
                        <input type="number" class="form-control" id="year" value="{{ $currentYear }}" min="2020" max="2099">
                        <div class="form-error" id="err-year"></div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Periode Mulai <span>*</span></label>
                        <input type="date" class="form-control" id="period_start" value="{{ $currentYear }}-01-01">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Periode Selesai <span>*</span></label>
                        <input type="date" class="form-control" id="period_end" value="{{ $currentYear }}-12-31">
                    </div>
                </div>

                <div style="background:var(--color-background-info);border:1px solid var(--color-border-info);border-radius:var(--radius-sm);padding:12px 16px;margin-bottom:16px;font-size:.825rem;">
                    <div style="font-weight:700;color:var(--color-text-info);margin-bottom:4px;">Pendapatan Bunga (Auto)</div>
                    <div style="font-size:1.1rem;font-weight:800;color:var(--color-text-info)" id="incomeInterestDisplay">
                        Rp {{ number_format($incomeInterest, 0, ',', '.') }}
                    </div>
                    <div style="color:var(--color-text-secondary);margin-top:4px;font-size:.78rem;">
                        Dihitung otomatis dari bunga pinjaman yang terbayar tahun {{ $currentYear }}.
                        Pendapatan lain dapat ditambahkan setelah periode dibuat.
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Biaya Operasional <span>*</span></label>
                    <input type="number" class="form-control" id="operational_cost" placeholder="Rp 0" min="0">
                    <div class="form-hint">Gaji pengurus, sewa kantor, listrik, dll.</div>
                    <div class="form-error" id="err-ops"></div>
                </div>

                <div style="border-top:1px solid var(--border);padding-top:16px;margin-top:4px;">
                    <label class="form-label" style="margin-bottom:10px;display:block;">
                        Alokasi SHU (%) <span>*</span>
                        <span style="font-size:.75rem;color:var(--text-muted);font-weight:400;margin-left:6px;">Total harus ≤ 100%</span>
                    </label>
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;">
                        <div class="form-group">
                            <label class="form-label" style="color:var(--color-pokok)">Jasa Modal (%)</label>
                            <input type="number" class="form-control" id="pct_modal" value="40" min="0" max="100" step="0.01" oninput="shuCreate.updateAlokasi()">
                            <div class="form-hint">Berbasis simpanan</div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" style="color:var(--color-wajib)">Jasa Usaha (%)</label>
                            <input type="number" class="form-control" id="pct_usaha" value="40" min="0" max="100" step="0.01" oninput="shuCreate.updateAlokasi()">
                            <div class="form-hint">Berbasis pinjaman</div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" style="color:#7c3aed">Cadangan (%)</label>
                            <input type="number" class="form-control" id="pct_cadangan" value="20" min="0" max="100" step="0.01" oninput="shuCreate.updateAlokasi()">
                            <div class="form-hint">Disimpan koperasi</div>
                        </div>
                    </div>
                    <div id="pctWarning" style="display:none;color:var(--danger);font-size:.8rem;margin-top:4px;"></div>
                    <div style="font-size:.8rem;color:var(--text-muted);margin-top:4px;">
                        Total: <strong id="pctTotal">100%</strong>
                        &nbsp;Sisa (tidak dibagi): <strong id="pctSisa">0%</strong>
                    </div>
                </div>

                <div class="form-group" style="margin-top:12px;">
                    <label class="form-label">Catatan (opsional)</label>
                    <input type="text" class="form-control" id="notes" placeholder="misal: SHU RAT 2026">
                </div>

                <button class="btn btn-primary" style="width:100%;margin-top:8px;" onclick="shuCreate.store()">
                    <span id="btnStoreText">Buat Periode SHU</span>
                </button>
            </div>
        </div>

        {{-- Info panduan --}}
        <div style="display:flex;flex-direction:column;gap:12px;">
            <div class="card animate-fadeinup delay-1">
                <div class="card-header"><span class="card-title">Panduan Alokasi SHU</span></div>
                <div style="padding:14px;font-size:.825rem;line-height:1.7;color:var(--text-secondary);">
                    <p><strong>Jasa Modal</strong> — dibagikan berdasarkan <em>bobot simpanan</em> anggota. Makin besar simpanan, makin besar SHU yang diterima.</p>
                    <br>
                    <p><strong>Jasa Usaha</strong> — dibagikan berdasarkan <em>bobot pinjaman yang terbayar</em>. Anggota yang aktif meminjam dan melunasi mendapat porsi lebih besar.</p>
                    <br>
                    <p><strong>Cadangan</strong> — tidak dibagikan ke anggota, disimpan sebagai dana cadangan koperasi untuk memperkuat modal.</p>
                    <br>
                    <p style="color:var(--text-muted);">Standar Permen Koperasi: 40% Modal + 40% Usaha + 20% Cadangan. Namun admin bebas menentukan persentase sesuai hasil RAT.</p>
                </div>
            </div>

            <div class="card animate-fadeinup delay-2">
                <div class="card-header"><span class="card-title">Alur Kerja SHU</span></div>
                <div style="padding:14px;">
                    @foreach(['Buat Periode — isi data awal', 'Tambah Pendapatan Lain (opsional)', 'Preview Kalkulasi — cek simulasi', 'Kalkulasi Final — simpan ke DB', 'Distribusi — pilih metode bayar'] as $i => $step)
                    <div style="display:flex;align-items:flex-start;gap:10px;margin-bottom:10px;">
                        <div style="width:22px;height:22px;border-radius:50%;background:var(--color-background-info);color:var(--color-text-info);font-size:.72rem;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;">{{ $i+1 }}</div>
                        <div style="font-size:.8rem;color:var(--text-secondary);padding-top:3px;">{{ $step }}</div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
const SHU_STORE_URL = '{{ route("admin.shu.store") }}';
const SHU_INDEX_URL = '{{ route("admin.shu.index") }}';
</script>
<script src="{{ asset('js/pages/shu.js') }}"></script>
@endpush