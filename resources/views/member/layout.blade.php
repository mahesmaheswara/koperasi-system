<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal Anggota') — Koperasi Tirta Langgeng</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/layout/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/layout/navbar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components/cards.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components/tables.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pages/member.css') }}">

    @stack('styles')
</head>
<body>

<div class="app-wrapper">

    {{-- Sidebar --}}
    <aside class="sidebar" id="sidebar">

        <div class="sidebar-header" id="sidebarToggle" title="Collapse Sidebar">
            <div class="sidebar-logo">KTL</div>
            <div class="sidebar-brand">
                <span class="sidebar-brand-name">Koperasi Tirta</span>
                <span class="sidebar-brand-sub">Langgeng</span>
            </div>
            <svg class="sidebar-toggle-icon" xmlns="http://www.w3.org/2000/svg" width="14" height="14"
                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                 stroke-linecap="round" stroke-linejoin="round">
                <polyline points="15 18 9 12 15 6"></polyline>
            </svg>
        </div>

        <nav class="sidebar-nav">

            <div class="sidebar-section-label">Menu</div>

            <a href="{{ route('member.dashboard') }}"
               class="nav-item {{ request()->routeIs('member.dashboard') ? 'active' : '' }}">
                <span class="nav-item-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="7" height="7"></rect>
                        <rect x="14" y="3" width="7" height="7"></rect>
                        <rect x="14" y="14" width="7" height="7"></rect>
                        <rect x="3" y="14" width="7" height="7"></rect>
                    </svg>
                </span>
                <span class="nav-item-label">Dashboard</span>
            </a>

            <a href="{{ route('member.simpanan') }}"
               class="nav-item {{ request()->routeIs('member.simpanan') ? 'active' : '' }}">
                <span class="nav-item-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                        <line x1="2" y1="10" x2="22" y2="10"></line>
                    </svg>
                </span>
                <span class="nav-item-label">Simpanan</span>
            </a>

            <a href="{{ route('member.pinjaman') }}"
               class="nav-item {{ request()->routeIs('member.pinjaman*') ? 'active' : '' }}">
                <span class="nav-item-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="1" x2="12" y2="23"></line>
                        <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                    </svg>
                </span>
                <span class="nav-item-label">Pinjaman</span>
            </a>

            <a href="{{ route('member.profile') }}"
               class="nav-item {{ request()->routeIs('member.profile') ? 'active' : '' }}">
                <span class="nav-item-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </span>
                <span class="nav-item-label">Profil Saya</span>
            </a>

            @if(auth()->user()->role === 'admin')
            <div class="sidebar-section-label" style="margin-top:8px">Admin</div>
            <a href="{{ route('admin.dashboard') }}" class="nav-item">
                <span class="nav-item-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                </span>
                <span class="nav-item-label">Admin Panel</span>
            </a>
            @endif

        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-user-mini">
                <div class="sb-avatar" style="overflow:hidden;padding:0">
                    <img src="{{ Auth::user()->getAvatarUrl() }}"
                        alt="{{ Auth::user()->name }}"
                        style="width:100%;height:100%;object-fit:cover;border-radius:50%">
                </div>
                <div style="overflow:hidden;flex:1;">
                    <div style="font-size:.75rem;font-weight:600;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                        {{ auth()->user()->name ?? 'Anggota' }}
                    </div>
                    <div style="font-size:.65rem;color:var(--text-muted);">Anggota</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" style="margin-top:10px">
                @csrf
                <button type="submit" class="member-logout-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                    Keluar
                </button>
            </form>
        </div>

    </aside>

    {{-- Overlay mobile --}}
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    {{-- Main --}}
    <div class="main-content" id="mainContent">

        {{-- Navbar --}}
        <header class="navbar">

            <button class="navbar-hamburger navbar-hamburger--always" id="navbarSidebarBtn" aria-label="Toggle sidebar">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="3" y1="6"  x2="21" y2="6"></line>
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
            </button>

            <div class="navbar-title">
                <div class="navbar-page-title">@yield('page-title', 'Dashboard')</div>
                <div class="navbar-breadcrumb">Portal Anggota — Koperasi Tirta Langgeng</div>
            </div>

            <div class="navbar-right">
                <div class="navbar-user" id="userMenu" style="position:relative;">
                    <div class="navbar-user-info">
                        <div class="navbar-user-name">{{ auth()->user()->name ?? 'Anggota' }}</div>
                        <div class="navbar-user-role">Anggota</div>
                    </div>
                    <div class="sb-avatar" style="overflow:hidden;padding:0">
                        <img src="{{ Auth::user()->getAvatarUrl() }}"
                            alt="{{ Auth::user()->name }}"
                            style="width:100%;height:100%;object-fit:cover;border-radius:50%">
                    </div>

                    <div id="userDropdown" style="
                        display:none;
                        position:absolute;
                        top:calc(100% + 8px);
                        right:0;
                        background:var(--surface);
                        border:1px solid var(--border);
                        border-radius:var(--radius);
                        box-shadow:var(--shadow-lg);
                        min-width:160px;
                        z-index:200;
                        overflow:hidden;
                    ">
                        <a href="{{ route('member.profile') }}" style="
                            display:flex;align-items:center;gap:8px;
                            padding:10px 16px;
                            font-size:.825rem;color:var(--text-secondary);
                            font-family:inherit;font-weight:500;
                            text-decoration:none;
                            transition:background var(--transition);
                        " onmouseover="this.style.background='var(--surface-2)'"
                           onmouseout="this.style.background='transparent'">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            Profil Saya
                        </a>
                        <div style="height:1px;background:var(--border-light)"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" style="
                                width:100%;padding:10px 16px;text-align:left;
                                border:none;background:none;cursor:pointer;
                                font-size:.825rem;color:var(--danger);
                                font-family:inherit;font-weight:500;
                                display:flex;align-items:center;gap:8px;
                            ">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                                     stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                    <polyline points="16 17 21 12 16 7"></polyline>
                                    <line x1="21" y1="12" x2="9" y2="12"></line>
                                </svg>
                                Logout
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        </header>

        {{-- Page Content --}}
        <main class="member-page">
            @yield('content')
        </main>

    </div>

</div>

<script src="{{ asset('js/app.js') }}"></script>
<script src="{{ asset('js/components/sidebar.js') }}"></script>
<script src="{{ asset('js/components/dropdown.js') }}"></script>

<script>
function getCsrf() { return document.querySelector('meta[name="csrf-token"]')?.content ?? ''; }
async function apiFetch(url, opts = {}) {
    const res = await fetch(url, {
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': getCsrf(),
            ...opts.headers,
        },
        ...opts,
    });
    return res.json();
}
function formatRp(v) { return 'Rp ' + Number(parseFloat(v) || 0).toLocaleString('id-ID'); }
</script>

@stack('scripts')

</body>
</html>
