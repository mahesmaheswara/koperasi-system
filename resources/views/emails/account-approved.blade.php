<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Akun Disetujui</title>
<style>
body{margin:0;padding:0;background:#f0f4f8;font-family:'Segoe UI',Arial,sans-serif}
.wrap{max-width:560px;margin:40px auto;background:#fff;border-radius:12px;border:1px solid #e2e8f0;overflow:hidden}
.header{background:#10b981;padding:32px 40px;text-align:center}
.header-icon{font-size:36px;margin-bottom:12px}
.header h1{color:#fff;font-size:20px;font-weight:700;margin:0}
.header p{color:rgba(255,255,255,.85);font-size:13px;margin:6px 0 0}
.body{padding:36px 40px}
.body p{color:#475569;font-size:15px;line-height:1.7;margin:0 0 18px}
.check-item{display:flex;gap:10px;align-items:flex-start;margin-bottom:12px;font-size:14px;color:#475569}
.check-icon{color:#10b981;font-size:16px;flex-shrink:0;margin-top:1px}
.btn{display:block;text-align:center;background:#10b981;color:#fff;text-decoration:none;font-size:15px;font-weight:600;padding:14px 28px;border-radius:8px;margin:28px 0 0}
.footer{padding:18px 40px;border-top:1px solid #f1f5f9;text-align:center;font-size:12px;color:#94a3b8}
</style>
</head>
<body>
<div class="wrap">
  <div class="header">
    <div class="header-icon">✅</div>
    <h1>Akun Anda Disetujui!</h1>
    <p>Selamat bergabung di Koperasi Tirta Langgeng</p>
  </div>
  <div class="body">
    <p>Halo <strong>{{ $user->name }}</strong>,</p>
    <p>Selamat! Admin koperasi telah menyetujui akun Anda. Anda sekarang dapat masuk dan menikmati layanan koperasi berikut:</p>
    <div class="check-item"><span class="check-icon">✓</span><span>Pantau saldo simpanan pokok, wajib, dan sukarela</span></div>
    <div class="check-item"><span class="check-icon">✓</span><span>Lihat status dan jadwal angsuran pinjaman</span></div>
    <div class="check-item"><span class="check-icon">✓</span><span>Cek riwayat transaksi secara real-time</span></div>
    <div class="check-item"><span class="check-icon">✓</span><span>Terima bagi hasil (SHU) langsung ke rekening simpanan</span></div>
    <a href="{{ url('/login') }}" class="btn">Masuk ke Akun Saya →</a>
  </div>
  <div class="footer">© {{ date('Y') }} Koperasi Tirta Langgeng</div>
</div>
</body>
</html>