<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk — Koperasi Tirta Langgeng</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --primary:#1a56db;--primary-dark:#1244b0;--primary-light:#e8effd;
  --success-light:#eaf3de;--success-dark:#27500a;--success-mid:#3b6d11;
  --bg:#f0f4f8;--surface:#fff;--border:#e2e8f0;--border-light:#f1f5f9;
  --text-primary:#0f172a;--text-secondary:#64748b;--text-muted:#94a3b8;
  --danger:#ef4444;--danger-light:#fee2e2;
  --radius:12px;--radius-sm:8px;
}

html,body{height:100%}
body{
  font-family:'Plus Jakarta Sans',sans-serif;
  background:var(--bg);color:var(--text-primary);
  display:flex;align-items:center;justify-content:center;
  min-height:100vh;padding:24px;
  -webkit-font-smoothing:antialiased;
}

.wrap{width:100%;max-width:400px}

.brand{text-align:center;margin-bottom:28px}
.brand-mark{
  width:48px;height:48px;border-radius:12px;
  background:var(--primary);
  display:flex;align-items:center;justify-content:center;
  margin:0 auto 14px;
  font-size:14px;font-weight:700;color:#fff;letter-spacing:-.5px;
}
.brand-title{font-size:20px;font-weight:700;color:var(--text-primary);margin-bottom:4px}
.brand-sub{font-size:13px;color:var(--text-secondary)}

.card{
  background:var(--surface);
  border:1px solid var(--border);
  border-radius:var(--radius);
  padding:28px;
  box-shadow:0 1px 3px rgba(0,0,0,.06);
  margin-bottom:12px;
}

.form-group{margin-bottom:16px}
.form-group:last-of-type{margin-bottom:20px}

.form-label{
  display:block;font-size:12px;font-weight:600;
  color:var(--text-secondary);margin-bottom:6px;
  text-transform:uppercase;letter-spacing:.04em;
}
.label-row{display:flex;align-items:center;justify-content:space-between;margin-bottom:6px}
.label-row .form-label{margin-bottom:0}

.form-control{
  width:100%;padding:10px 14px;
  border:1px solid var(--border);border-radius:var(--radius-sm);
  font-family:'Plus Jakarta Sans',sans-serif;font-size:14px;
  color:var(--text-primary);background:var(--surface);
  transition:border-color .15s,box-shadow .15s;outline:none;
  appearance:none;-webkit-appearance:none;
}
.form-control:hover{border-color:#cbd5e1}
.form-control:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(26,86,219,.12)}
.form-control.is-invalid{border-color:var(--danger)}
.form-control::placeholder{color:var(--text-muted)}

.input-wrap{position:relative}
.input-wrap .form-control{padding-right:40px}
.toggle-pw{
  position:absolute;right:12px;top:50%;transform:translateY(-50%);
  background:none;border:none;cursor:pointer;padding:0;
  color:var(--text-muted);display:flex;align-items:center;
  transition:color .15s;
}
.toggle-pw:hover{color:var(--text-secondary)}
.toggle-pw svg{width:16px;height:16px}

.error-msg{
  margin-top:6px;font-size:12px;color:var(--danger);
  display:flex;align-items:center;gap:4px;
}

.check-row{display:flex;align-items:center;gap:8px;margin-bottom:20px}
.check-row input[type=checkbox]{
  width:15px;height:15px;border-radius:4px;
  accent-color:var(--primary);cursor:pointer;flex-shrink:0;
}
.check-row label{font-size:13px;color:var(--text-secondary);cursor:pointer}

.forgot{font-size:12px;color:var(--primary);text-decoration:none;font-weight:500;transition:color .15s}
.forgot:hover{color:var(--primary-dark)}

.btn-submit{
  width:100%;padding:11px;
  background:var(--primary);color:#fff;
  border:none;border-radius:var(--radius-sm);
  font-family:'Plus Jakarta Sans',sans-serif;
  font-size:14px;font-weight:600;
  cursor:pointer;transition:background .15s,transform .1s;
  letter-spacing:.01em;
}
.btn-submit:hover{background:var(--primary-dark)}
.btn-submit:active{transform:scale(.99)}
.btn-submit:disabled{opacity:.6;cursor:not-allowed;transform:none}

.info-card{
  background:var(--surface);border:1px solid var(--border);
  border-radius:var(--radius);padding:16px 20px;
  box-shadow:0 1px 3px rgba(0,0,0,.04);
  margin-bottom:12px;
}
.info-label{font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);margin-bottom:10px}
.info-item{
  display:flex;align-items:center;justify-content:space-between;
  padding:8px 10px;border-radius:var(--radius-sm);margin-bottom:6px;
}
.info-item:last-child{margin-bottom:0}
.info-item.admin{background:var(--primary-light)}
.info-item.member{background:var(--success-light)}
.info-role{font-size:12px;font-weight:600;display:flex;align-items:center;gap:5px}
.info-item.admin .info-role{color:#0c447c}
.info-item.member .info-role{color:var(--success-dark)}
.info-email{font-size:11px;font-family:monospace}
.info-item.admin .info-email{color:#185fa5}
.info-item.member .info-email{color:var(--success-mid)}

.back-link{
  text-align:center;margin-top:16px;
  font-size:12px;color:var(--text-secondary);
}
.back-link a{color:var(--primary);text-decoration:none;font-weight:500}
.back-link a:hover{color:var(--primary-dark)}

.alert-error{
  background:var(--danger-light);border:1px solid #fecaca;
  border-radius:var(--radius-sm);padding:10px 14px;
  font-size:13px;color:#b91c1c;margin-bottom:16px;
  display:flex;align-items:flex-start;gap:8px;
}
</style>
</head>
<body>

<div class="wrap">

  {{-- Brand --}}
  <div class="brand">
    <div class="brand-mark">KTL</div>
    <div class="brand-title">Selamat datang kembali</div>
    <div class="brand-sub">Koperasi Tirta Langgeng &mdash; Portal Anggota</div>
  </div>

  {{-- Login Card --}}
  <div class="card">

    {{-- Session Error --}}
    @if (session('status'))
      <div class="alert-error">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" id="loginForm">
      @csrf

      {{-- Email --}}
      <div class="form-group">
        <label class="form-label" for="email">Alamat email</label>
        <input
          type="email" id="email" name="email"
          class="form-control @error('email') is-invalid @enderror"
          value="{{ old('email') }}"
          placeholder="nama@email.com"
          autocomplete="email" autofocus required
        >
        @error('email')
          <div class="error-msg">
            <svg viewBox="0 0 16 16" fill="currentColor"><path d="M8 1a7 7 0 110 14A7 7 0 018 1zm0 3.5a.75.75 0 00-.75.75v3.5a.75.75 0 001.5 0v-3.5A.75.75 0 008 4.5zm0 7a1 1 0 110-2 1 1 0 010 2z"/></svg>
            {{ $message }}
          </div>
        @enderror
      </div>

      {{-- Password --}}
      <div class="form-group">
        <div class="label-row">
          <label class="form-label" for="password">Kata sandi</label>
          @if (Route::has('password.request'))
            <a class="forgot" href="{{ route('password.request') }}">Lupa kata sandi?</a>
          @endif
        </div>
        <div class="input-wrap">
          <input
            type="password" id="password" name="password"
            class="form-control @error('password') is-invalid @enderror"
            placeholder="Masukkan kata sandi"
            autocomplete="current-password" required
          >
          <button type="button" class="toggle-pw" onclick="togglePw()" aria-label="Tampilkan kata sandi">
            <svg id="eye-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
        @error('password')
          <div class="error-msg">
            <svg viewBox="0 0 16 16" fill="currentColor"><path d="M8 1a7 7 0 110 14A7 7 0 018 1zm0 3.5a.75.75 0 00-.75.75v3.5a.75.75 0 001.5 0v-3.5A.75.75 0 008 4.5zm0 7a1 1 0 110-2 1 1 0 010 2z"/></svg>
            {{ $message }}
          </div>
        @enderror
      </div>

      {{-- Remember --}}
      <div class="check-row">
        <input type="checkbox" id="remember" name="remember" {{ old('remember') ? 'checked' : '' }}>
        <label for="remember">Ingat saya di perangkat ini</label>
      </div>

      <button type="submit" class="btn-submit" id="submitBtn">
        Masuk ke Akun
      </button>
    </form>

  </div>

  {{-- Info akses --}}
  <div class="info-card">
    <div class="info-label">Info akses</div>
    <div class="info-item admin">
      <span class="info-role">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
        Admin
      </span>
      <span class="info-email">admin@koperasi.com</span>
    </div>
    <div class="info-item member">
      <span class="info-role">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        Anggota
      </span>
      <span class="info-email">email anggota</span>
    </div>
  </div>

  <div class="back-link">
    <a href="{{ route('landing') }}">← Kembali ke laporan keuangan</a>
  </div>

</div>

<script>
function togglePw(){
  const pw  = document.getElementById('password');
  const ico = document.getElementById('eye-icon');
  const show = pw.type === 'password';
  pw.type = show ? 'text' : 'password';
  ico.innerHTML = show
    ? '<path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/>'
    : '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
}

document.getElementById('loginForm').addEventListener('submit', function(){
  const btn = document.getElementById('submitBtn');
  btn.disabled = true;
  btn.textContent = 'Memproses...';
});
</script>
</body>
</html>