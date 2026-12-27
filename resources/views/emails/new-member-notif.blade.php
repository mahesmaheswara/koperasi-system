{{-- ============================================================
     File: resources/views/emails/new-member-notif.blade.php
     ============================================================ --}}
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Pendaftaran Baru</title>
<style>
body{margin:0;padding:0;background:#f0f4f8;font-family:'Segoe UI',Arial,sans-serif}
.wrap{max-width:560px;margin:40px auto;background:#fff;border-radius:12px;border:1px solid #e2e8f0;overflow:hidden}
.header{background:#0f172a;padding:28px 40px}
.header h1{color:#fff;font-size:18px;font-weight:700;margin:0}
.header p{color:#94a3b8;font-size:13px;margin:4px 0 0}
.body{padding:32px 40px}
.body p{color:#475569;font-size:15px;line-height:1.7;margin:0 0 16px}
.info-box{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:18px}
.info-row{display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid #f1f5f9;font-size:14px}
.info-row:last-child{border-bottom:none}
.info-row span:first-child{color:#64748b}
.info-row span:last-child{color:#0f172a;font-weight:600}
.btn{display:block;text-align:center;background:#1a56db;color:#fff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 24px;border-radius:8px;margin:24px 0 0}
.footer{padding:18px 40px;border-top:1px solid #f1f5f9;text-align:center;font-size:12px;color:#94a3b8}
</style>
</head>
<body>
<div class="wrap">
  <div class="header">
    <h1>Pendaftaran Anggota Baru</h1>
    <p>Halo {{ $admin->name }}, ada pendaftaran baru yang menunggu persetujuan.</p>
  </div>
  <div class="body">
    <div class="info-box">
      <div class="info-row"><span>Nama</span><span>{{ $member->name }}</span></div>
      <div class="info-row"><span>Email</span><span>{{ $member->email }}</span></div>
      <div class="info-row"><span>No. HP</span><span>{{ $member->no_hp ?? '-' }}</span></div>
      <div class="info-row"><span>Daftar</span><span>{{ $member->created_at->format('d M Y, H:i') }}</span></div>
      <div class="info-row"><span>Status Email</span><span>{{ $member->hasVerifiedEmail() ? 'Terverifikasi' : 'Belum diverifikasi' }}</span></div>
    </div>
    <a href="{{ url('/admin/akun') }}" class="btn">Buka Panel Persetujuan →</a>
  </div>
  <div class="footer">© {{ date('Y') }} Koperasi Tirta Langgeng</div>
</div>
</body>
</html>