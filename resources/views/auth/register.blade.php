<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Daftar Akun — Koperasi Tirta Langgeng</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--primary:#1a56db;--primary-dark:#1244b0;--primary-light:#e8effd;--bg:#f0f4f8;--surface:#fff;--border:#e2e8f0;--text-primary:#0f172a;--text-secondary:#64748b;--text-muted:#94a3b8;--danger:#ef4444;--danger-light:#fee2e2;--radius:12px;--radius-sm:8px}
html,body{min-height:100%}
body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--bg);color:var(--text-primary);padding:32px 16px;-webkit-font-smoothing:antialiased}
.wrap{max-width:460px;margin:0 auto}
.brand{text-align:center;margin-bottom:28px}
.brand-mark{width:48px;height:48px;border-radius:12px;background:var(--primary);display:flex;align-items:center;justify-content:center;margin:0 auto 14px;font-size:14px;font-weight:700;color:#fff}
.brand-title{font-size:20px;font-weight:700;margin-bottom:4px}
.brand-sub{font-size:13px;color:var(--text-secondary)}
.card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:28px;box-shadow:0 1px 3px rgba(0,0,0,.06);margin-bottom:12px}
.form-group{margin-bottom:16px}
.form-label{display:block;font-size:12px;font-weight:600;color:var(--text-secondary);margin-bottom:6px;text-transform:uppercase;letter-spacing:.04em}
.form-control{width:100%;padding:10px 14px;border:1px solid var(--border);border-radius:var(--radius-sm);font-family:'Plus Jakarta Sans',sans-serif;font-size:14px;color:var(--text-primary);background:var(--surface);transition:border-color .15s,box-shadow .15s;outline:none}
.form-control:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(26,86,219,.12)}
.form-control.is-invalid{border-color:var(--danger)}
.form-control::placeholder{color:var(--text-muted)}
.error-msg{margin-top:5px;font-size:12px;color:var(--danger)}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.btn{width:100%;padding:11px;background:var(--primary);color:#fff;border:none;border-radius:var(--radius-sm);font-family:'Plus Jakarta Sans',sans-serif;font-size:14px;font-weight:600;cursor:pointer;transition:background .15s;margin-top:4px}
.btn:hover{background:var(--primary-dark)}
.btn:disabled{opacity:.6;cursor:not-allowed}
.steps{display:flex;gap:8px;margin-bottom:24px}
.step{flex:1;height:4px;border-radius:100px;background:var(--border)}
.step.done{background:var(--primary)}
.step-label{font-size:11px;color:var(--text-muted);text-align:center;margin-top:-18px;padding-top:10px}
.info-box{display:flex;gap:10px;background:var(--primary-light);border:1px solid #c7d7f9;border-radius:var(--radius-sm);padding:12px 14px;font-size:13px;color:#1244b0;margin-bottom:16px}
.login-link{text-align:center;font-size:13px;color:var(--text-secondary);margin-top:12px}
.login-link a{color:var(--primary);text-decoration:none;font-weight:600}
.section-title{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);margin-bottom:14px;padding-bottom:8px;border-bottom:1px solid var(--border)}
</style>
</head>
<body>
<div class="wrap">
  <div class="brand">
    <div class="brand-mark">KTL</div>
    <div class="brand-title">Daftar sebagai Anggota</div>
    <div class="brand-sub">Koperasi Tirta Langgeng</div>
  </div>

  <div class="card">
    <div class="info-box">
      <span>ℹ</span>
      <span>Setelah mendaftar, Anda perlu memverifikasi email dan menunggu persetujuan admin sebelum dapat masuk.</span>
    </div>

    <form method="POST" action="{{ route('register') }}" id="regForm">
      @csrf

      <div class="section-title">Informasi Akun</div>

      <div class="form-group">
        <label class="form-label">Nama Lengkap *</label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
          value="{{ old('name') }}" placeholder="Masukkan nama lengkap" required autofocus>
        @error('name')<div class="error-msg">{{ $message }}</div>@enderror
      </div>

      <div class="form-group">
        <label class="form-label">Alamat Email *</label>
        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
          value="{{ old('email') }}" placeholder="nama@email.com" required>
        @error('email')<div class="error-msg">{{ $message }}</div>@enderror
      </div>

      <div class="row2">
        <div class="form-group">
          <label class="form-label">Kata Sandi *</label>
          <input type="password" name="password" class="form-control @error('password') is-invalid @enderror"
            placeholder="Min. 8 karakter" required>
          @error('password')<div class="error-msg">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
          <label class="form-label">Konfirmasi *</label>
          <input type="password" name="password_confirmation" class="form-control"
            placeholder="Ulangi kata sandi" required>
        </div>
      </div>

      <div class="section-title" style="margin-top:8px">Data Kontak</div>

      <div class="form-group">
        <label class="form-label">No. HP</label>
        <input type="text" name="no_hp" class="form-control"
          value="{{ old('no_hp') }}" placeholder="08xx-xxxx-xxxx">
      </div>

      <button type="submit" class="btn" id="submitBtn">Daftar Sekarang</button>
    </form>
  </div>

  <div class="login-link">
    Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a>
  </div>
  <div class="login-link" style="margin-top:8px">
    <a href="{{ route('landing') }}" style="color:var(--text-muted)">← Kembali ke halaman utama</a>
  </div>
</div>

<script>
document.getElementById('regForm').addEventListener('submit', function(){
  const btn = document.getElementById('submitBtn');
  btn.disabled = true; btn.textContent = 'Memproses...';
});
</script>
</body>
</html>