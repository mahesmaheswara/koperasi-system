<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Verifikasi Email</title>
<style>
body{margin:0;padding:0;background:#f0f4f8;font-family:'Segoe UI',Arial,sans-serif}
.wrap{max-width:560px;margin:40px auto;background:#fff;border-radius:12px;border:1px solid #e2e8f0;overflow:hidden}
.header{background:#1a56db;padding:32px 40px;text-align:center}
.header-mark{width:52px;height:52px;background:rgba(255,255,255,.2);border-radius:12px;display:inline-flex;align-items:center;justify-content:center;font-size:20px;font-weight:700;color:#fff;letter-spacing:-1px;margin-bottom:14px}
.header h1{color:#fff;font-size:20px;font-weight:700;margin:0}
.header p{color:rgba(255,255,255,.8);font-size:13px;margin:6px 0 0}
.body{padding:36px 40px}
.body p{color:#475569;font-size:15px;line-height:1.7;margin:0 0 20px}
.btn{display:block;text-align:center;background:#1a56db;color:#fff;text-decoration:none;font-size:15px;font-weight:600;padding:14px 28px;border-radius:8px;margin:28px 0}
.note{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:14px 18px;font-size:13px;color:#64748b;margin-top:24px}
.footer{padding:20px 40px;border-top:1px solid #f1f5f9;text-align:center;font-size:12px;color:#94a3b8}
</style>
</head>
<body>
<div class="wrap">
  <div class="header">
    <div class="header-mark">KTL</div>
    <h1>Verifikasi Alamat Email</h1>
    <p>Koperasi Tirta Langgeng</p>
  </div>
  <div class="body">
    <p>Halo <strong>{{ $user->name }}</strong>,</p>
    <p>Terima kasih telah mendaftar sebagai anggota Koperasi Tirta Langgeng. Klik tombol di bawah untuk memverifikasi alamat email Anda:</p>
    <a href="{{ url('/auth/verify-email/' . $token) }}" class="btn">Verifikasi Email Saya</a>
    <p>Setelah verifikasi, akun Anda akan menunggu persetujuan dari admin koperasi. Anda akan mendapat email konfirmasi setelah disetujui.</p>
    <div class="note">
      <strong>Link kedaluwarsa dalam 24 jam.</strong> Jika Anda tidak mendaftar, abaikan email ini.
    </div>
  </div>
  <div class="footer">
    © {{ date('Y') }} Koperasi Tirta Langgeng &mdash; Email ini dikirim otomatis, mohon tidak membalas.
  </div>
</div>
</body>
</html>