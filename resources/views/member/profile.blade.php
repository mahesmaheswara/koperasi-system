@extends('member.layout')
@section('title', 'Profil Saya')
@section('page-title', 'Profil Saya')

@section('content')

{{-- Profile Banner --}}
<div class="member-profile-banner animate-fadeinup" style="margin-bottom:20px">
    <div class="member-profile-avatar">
        {{ strtoupper(substr($user->name, 0, 1)) }}
    </div>
    <div>
        <div class="member-profile-name">{{ $user->name }}</div>
        <div class="member-profile-meta">
            {{ $user->email }}
            @if($user->tanggal_bergabung)
            &nbsp;·&nbsp; Bergabung: {{ $user->tanggal_bergabung->format('d M Y') }}
            @endif
            @if($user->no_hp)
            &nbsp;·&nbsp; {{ $user->no_hp }}
            @endif
        </div>
    </div>
</div>

<div class="member-grid-2">

    {{-- Form Update Profil --}}
    <div class="card animate-fadeinup delay-1">
        <div class="card-header">
            <span class="card-title">Informasi Pribadi</span>
        </div>
        <div class="card-body" style="padding:20px">

            <div id="profileAlert" class="js-alert"></div>

            <div class="form-group">
                <label class="form-label" for="p_name">
                    Nama Lengkap <span>*</span>
                </label>
                <input type="text" class="form-control" id="p_name"
                       value="{{ $user->name }}" placeholder="Nama lengkap">
            </div>

            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="text" class="form-control"
                       value="{{ $user->email }}" disabled
                       style="background:var(--surface-2);color:var(--text-muted);cursor:not-allowed">
                <div class="form-hint">Email tidak dapat diubah.</div>
            </div>

            <div class="form-group">
                <label class="form-label" for="p_nohp">No. HP / WhatsApp</label>
                <input type="text" class="form-control" id="p_nohp"
                       value="{{ $user->no_hp }}" placeholder="08xxxxxxxxxx">
            </div>

            <div class="form-group">
                <label class="form-label" for="p_alamat">Alamat</label>
                <textarea class="form-control" id="p_alamat" rows="3"
                          placeholder="Alamat lengkap">{{ $user->alamat }}</textarea>
            </div>

            <div class="form-group">
                <label class="form-label" for="p_tgl">Tanggal Lahir</label>
                <input type="date" class="form-control" id="p_tgl"
                       value="{{ $user->tanggal_lahir?->format('Y-m-d') }}">
            </div>

            <div class="form-group" style="margin-bottom:0">
                <label class="form-label">Bergabung Sejak</label>
                <input type="text" class="form-control"
                       value="{{ $user->tanggal_bergabung?->format('d M Y') ?? '-' }}" disabled
                       style="background:var(--surface-2);color:var(--text-muted);cursor:not-allowed">
            </div>

            <div style="margin-top:18px;padding-top:16px;border-top:1px solid var(--border-light)">
                <button class="btn btn-primary" id="btnSaveProfile" onclick="saveProfile()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                        <polyline points="17 21 17 13 7 13 7 21"></polyline>
                        <polyline points="7 3 7 8 15 8"></polyline>
                    </svg>
                    Simpan Perubahan
                </button>
            </div>
        </div>
    </div>

    {{-- Ganti Password --}}
    <div class="card animate-fadeinup delay-2">
        <div class="card-header">
            <span class="card-title">Ganti Password</span>
        </div>
        <div class="card-body" style="padding:20px">

            <div id="passAlert" class="js-alert"></div>

            <div class="form-group">
                <label class="form-label" for="p_old">
                    Password Lama <span>*</span>
                </label>
                <input type="password" class="form-control" id="p_old"
                       placeholder="Masukkan password lama">
            </div>

            <div class="form-group">
                <label class="form-label" for="p_new">
                    Password Baru <span>*</span>
                </label>
                <input type="password" class="form-control" id="p_new"
                       placeholder="Minimal 8 karakter">
                <div class="form-hint">Minimal 8 karakter.</div>
            </div>

            <div class="form-group">
                <label class="form-label" for="p_confirm">
                    Konfirmasi Password Baru <span>*</span>
                </label>
                <input type="password" class="form-control" id="p_confirm"
                       placeholder="Ulangi password baru">
            </div>

            <div style="margin-top:18px;padding-top:16px;border-top:1px solid var(--border-light)">
                <button class="btn btn-primary" id="btnSavePass" onclick="savePassword()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    Ubah Password
                </button>
            </div>
        </div>
    </div>

    {{-- Avatar Upload Section --}}
    <div class="card" style="margin-bottom:20px">
        <div class="card-header"><span class="card-title">Foto Profil</span></div>
        <div class="card-body" style="display:flex;align-items:center;gap:24px">
            <div style="position:relative">
                <img src="{{ Auth::user()->getAvatarUrl() }}"
                    alt="Avatar"
                    id="avatarPreview"
                    style="width:96px;height:96px;border-radius:50%;object-fit:cover;border:3px solid var(--border)">
                <label for="avatarInput"
                    style="position:absolute;bottom:0;right:0;width:28px;height:28px;
                            background:var(--primary);border-radius:50%;cursor:pointer;
                            display:flex;align-items:center;justify-content:center;
                            border:2px solid white;font-size:14px"
                    title="Ganti foto">
                    ✏️
                    <input type="file" id="avatarInput" accept="image/*"
                        style="display:none" onchange="previewAndUpload(this)">
                </label>
            </div>
            <div>
                <div style="font-weight:600;font-size:15px">{{ Auth::user()->name }}</div>
                <div style="font-size:13px;color:var(--text-muted);margin-top:2px">{{ Auth::user()->email }}</div>
                <div style="font-size:12px;color:var(--text-muted);margin-top:8px">
                    JPG, PNG, WebP. Maks 2MB.
                </div>
                <div id="avatarMsg" style="font-size:12px;margin-top:6px"></div>
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
function showAlert(elId, msg, ok) {
    const el = document.getElementById(elId);
    el.textContent = msg;
    el.className = 'js-alert show ' + (ok ? 'ok' : 'err');
    setTimeout(() => { el.className = 'js-alert'; }, 6000);
}

function setLoading(btnId, loading) {
    const btn = document.getElementById(btnId);
    if (!btn) return;
    btn.disabled = loading;
    btn.style.opacity = loading ? '.6' : '1';
}

async function saveProfile() {
    setLoading('btnSaveProfile', true);
    try {
        const res = await apiFetch('{{ route('member.profile.update') }}', {
            method: 'PUT',
            body: JSON.stringify({
                name:          document.getElementById('p_name').value,
                no_hp:         document.getElementById('p_nohp').value,
                alamat:        document.getElementById('p_alamat').value,
                tanggal_lahir: document.getElementById('p_tgl').value,
            }),
        });
        showAlert('profileAlert', res.message, res.success);
    } catch (e) {
        showAlert('profileAlert', 'Terjadi kesalahan. Coba lagi.', false);
    } finally {
        setLoading('btnSaveProfile', false);
    }
}

async function savePassword() {
    const p_new     = document.getElementById('p_new').value;
    const p_confirm = document.getElementById('p_confirm').value;

    if (!document.getElementById('p_old').value) {
        showAlert('passAlert', 'Password lama wajib diisi.', false);
        return;
    }
    if (p_new.length < 8) {
        showAlert('passAlert', 'Password baru minimal 8 karakter.', false);
        return;
    }
    if (p_new !== p_confirm) {
        showAlert('passAlert', 'Konfirmasi password tidak cocok.', false);
        return;
    }

    setLoading('btnSavePass', true);
    try {
        const res = await apiFetch('{{ route('member.profile.password') }}', {
            method: 'PUT',
            body: JSON.stringify({
                password_lama:              document.getElementById('p_old').value,
                password_baru:              p_new,
                password_baru_confirmation: p_confirm,
            }),
        });
        showAlert('passAlert', res.message, res.success);
        if (res.success) {
            document.getElementById('p_old').value     = '';
            document.getElementById('p_new').value     = '';
            document.getElementById('p_confirm').value = '';
        }
    } catch (e) {
        showAlert('passAlert', 'Terjadi kesalahan. Coba lagi.', false);
    } finally {
        setLoading('btnSavePass', false);
    }

    function previewAndUpload(input) {
        const file = input.files[0];
        if (!file) return;

        // Preview lokal dulu
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('avatarPreview').src = e.target.result;
        };
        reader.readAsDataURL(file);

        // Upload ke server
        const formData = new FormData();
        formData.append('avatar', file);
        formData.append('_token', getCsrf());

        const msg = document.getElementById('avatarMsg');
        msg.style.color = 'var(--text-muted)';
        msg.textContent = 'Mengupload...';

        fetch('{{ route("member.profile.avatar") }}', {
            method: 'POST',
            body: formData,
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                msg.style.color = 'var(--success)';
                msg.textContent = '✓ ' + res.message;
                // Update semua avatar di halaman
                document.querySelectorAll('.sb-avatar img, #avatarPreview').forEach(img => {
                    img.src = res.avatar_url + '?t=' + Date.now();
                });
            } else {
                msg.style.color = 'var(--danger)';
                msg.textContent = '✗ ' + (res.message || 'Gagal upload.');
                // Kembalikan avatar lama
                document.getElementById('avatarPreview').src = '{{ Auth::user()->getAvatarUrl() }}';
            }
        })
        .catch(() => {
            msg.style.color = 'var(--danger)';
            msg.textContent = '✗ Terjadi kesalahan.';
        });
    }
}
</script>
@endpush

@endsection
