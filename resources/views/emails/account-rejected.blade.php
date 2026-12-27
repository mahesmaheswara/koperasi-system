{{-- resources/views/emails/account-rejected.blade.php --}}
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Pendaftaran Ditolak</title>
<style>
body{margin:0;padding:0;background:#f0f4f8;font-family:'Segoe UI',Arial,sans-serif}
.wrap{max-width:560px;margin:40px auto;background:#fff;border-radius:12px;border:1px solid #e2e8f0;overflow:hidden}
.header{background:#ef4444;padding:28px 40px;text-align:center}
.header h1{color:#fff;font-size:18px;font-weight:700;margin:0}
.body{padding:32px 40px}
.body p{color:#475569;font-size:15px;line-height:1.7;margin:0 0 16px}
.reason-box{background:#fff5f5;border:1px solid #fecaca;border-radius:8px;padding:16px 18px;font-size:14px;color:#b91c1c;margin:20px 0}
.footer{padding:18px 40px;border-top:1px solid #f1f5f9;text-align:center;font-size:12px;color:#94a3b8}
</style>
</head>
<body>
<div class="wrap">
  <div class="header"><h1>Pendaftaran Ditolak</h1></div>
  <div class="body">
    <p>Halo <strong>{{ $user->name }}</strong>,</p>
    <p>Mohon maaf, pendaftaran Anda sebagai anggota Koperasi Tirta Langgeng belum dapat disetujui dengan alasan berikut:</p>
    <div class="reason-box">{{ $reason }}</div>
    <p>Jika Anda memiliki pertanyaan atau ingin mengajukan kembali, silakan hubungi pengurus koperasi secara langsung.</p>
  </div>
  <div class="footer">© {{ date('Y') }} Koperasi Tirta Langgeng</div>
</div>
</body>
</html>