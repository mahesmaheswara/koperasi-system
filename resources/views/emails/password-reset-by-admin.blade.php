<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Password Direset</title>
<style>
body{margin:0;padding:0;background:#f0f4f8;font-family:'Segoe UI',Arial,sans-serif}
.wrap{max-width:560px;margin:40px auto;background:#fff;border-radius:12px;border:1px solid #e2e8f0;overflow:hidden}
.header{background:#0f172a;padding:28px 40px}
.header h1{color:#fff;font-size:18px;font-weight:700;margin:0}
.body{padding:32px 40px}
.body p{color:#475569;font-size:15px;line-height:1.7;margin:0 0 16px}
.pw-box{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px 20px;text-align:center;margin:20px 0}
.pw-box span{font-family:monospace;font-size:22px;font-weight:700;color:#1a56db;letter-spacing:2px}
.warning{background:#fef9c3;border:1px solid #fde047;border-radius:8px;padding:12px 16px;font-size:13px;color:#713f12;margin:20px 0}
.btn{display:block;text-align:center;background:#1a56db;color:#fff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 24px;border-radius:8px;margin:20px 0 0}
.footer{padding:18px 40px;border-top:1px solid #f1f5f9;text-align:center;font-size:12px;color:#94a3b8}
</style>
</head>
<body>
<div class="wrap">
  <div class="header"><h1>Password Anda Telah Direset</h1></div>
  <div class="body">
    <p>Halo <strong>{{ $user->name }}</strong>,</p>
    <p>Admin koperasi telah mereset password akun Anda. Gunakan password berikut untuk masuk:</p>
    <div class="pw-box"><span>{{ $newPassword }}</span></div>
    <div class="warning">⚠️ Segera ganti password ini setelah masuk melalui menu <strong>Profil → Ganti Password</strong>.</div>
    <a href="{{ url('/login') }}" class="btn">Masuk Sekarang →</a>
  </div>
  <div class="footer">© {{ date('Y') }} Koperasi Tirta Langgeng</div>
</div>
</body>
</html>