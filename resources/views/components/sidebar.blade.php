<aside class="sidebar" id="sidebar">

    {{-- Header: Logo + Nama Koperasi (klik untuk collapse) --}}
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

    {{-- Navigation --}}
    <nav class="sidebar-nav">
        @php
            $pendingCount = \App\Models\User::where('role','member')
                ->where('status','pending')
                ->whereNotNull('email_verified_at')
                ->count();
        @endphp

        <div class="sidebar-section-label">Menu</div>

        {{-- Dashboard --}}
        <a href="{{ route('admin.dashboard') }}"
           class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <span class="nav-item-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7"></rect>
                    <rect x="14" y="3" width="7" height="7"></rect>
                    <rect x="14" y="14" width="7" height="7"></rect>
                    <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
            </span>
            <span class="nav-item-label">Homepage</span>
        </a>

        {{-- Anggota --}}
        <a href="{{ route('admin.anggota.index') }}"
           class="nav-item {{ request()->routeIs('admin.anggota*') ? 'active' : '' }}">
            <span class="nav-item-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
            </span>
            <span class="nav-item-label">Anggota</span>
            @if($pendingCount > 0)
            <span style="margin-left:auto;background:#f59e0b;color:#fff;border-radius:99px;padding:1px 7px;font-size:.65rem;font-weight:700;line-height:1.6;flex-shrink:0;">{{ $pendingCount }}</span>
            @endif
        </a>

        {{-- Simpanan --}}
        <a href="{{ route('admin.simpanan.index') }}"
           class="nav-item {{ request()->routeIs('admin.simpanan*') ? 'active' : '' }}">
            <span class="nav-item-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                    <line x1="2" y1="10" x2="22" y2="10"></line>
                </svg>
            </span>
            <span class="nav-item-label">Simpanan</span>
        </a>

        {{-- Pinjaman --}}
        <a href="{{ route('admin.pinjaman.index') }}"
           class="nav-item {{ request()->routeIs('admin.pinjaman*') ? 'active' : '' }}">
            <span class="nav-item-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="1" x2="12" y2="23"></line>
                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                </svg>
            </span>
            <span class="nav-item-label">Pinjaman</span>
        </a>

        {{-- SHU --}}
        <a href="{{ route('admin.shu.index') }}"
           class="nav-item {{ request()->routeIs('admin.shu*') ? 'active' : '' }}">
            <span class="nav-item-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2L2 7l10 5 10-5-10-5z"></path>
                    <path d="M2 17l10 5 10-5"></path>
                    <path d="M2 12l10 5 10-5"></path>
                </svg>
            </span>
            <span class="nav-item-label">SHU</span>
        </a>

        {{-- Pembukuan --}}
        <a href="{{ route('admin.pembukuan.index') }}"
           class="nav-item {{ request()->routeIs('admin.pembukuan*') ? 'active' : '' }}">
            <span class="nav-item-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                    <line x1="9" y1="7" x2="16" y2="7"></line>
                    <line x1="9" y1="11" x2="16" y2="11"></line>
                </svg>
            </span>
            <span class="nav-item-label">Pembukuan</span>
        </a>

    </nav>

    {{-- Footer: user info --}}
    <div class="sidebar-footer">
        <div class="sidebar-user-mini">
            <div class="sidebar-user-avatar">
                {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
            </div>
            <div style="overflow:hidden;">
                <div style="font-size:.75rem;font-weight:600;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                    {{ auth()->user()->name ?? 'Admin' }}
                </div>
                <div style="font-size:.65rem;color:var(--text-muted);">
                    {{ ucfirst(auth()->user()->role ?? 'admin') }}
                </div>
            </div>
        </div>
    </div>

</aside>