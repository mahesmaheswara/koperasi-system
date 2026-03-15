<header class="navbar">

    {{-- Hamburger — SELALU tampil, toggle sidebar di semua ukuran layar --}}
    <button class="navbar-hamburger navbar-hamburger--always" id="navbarSidebarBtn" aria-label="Toggle sidebar">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <line x1="3" y1="6"  x2="21" y2="6"></line>
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
        </svg>
    </button>

    {{-- Page Title --}}
    <div class="navbar-title">
        <div class="navbar-page-title">@yield('page-title', 'Dashboard')</div>
        <div class="navbar-breadcrumb">@yield('breadcrumb', 'Koperasi Tirta Langgeng')</div>
    </div>

    {{-- Right Section --}}
    <div class="navbar-right">

        {{-- Year Filter --}}
        <div class="navbar-year-filter">
            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8"  y1="2" x2="8"  y2="6"></line>
                <line x1="3"  y1="10" x2="21" y2="10"></line>
            </svg>
            <select id="yearFilter" onchange="typeof dashboard !== 'undefined' && dashboard.changeYear(this.value)">
                @foreach($years ?? [date('Y')] as $y)
                    <option value="{{ $y }}" {{ $y == ($active_year ?? date('Y')) ? 'selected' : '' }}>
                        {{ $y }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="navbar-divider"></div>

        {{-- Notification --}}
        <button class="navbar-btn" title="Notifikasi" id="notifBtn">
            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
            </svg>
            <span class="badge-dot" id="notifDot" style="display:none"></span>
        </button>

        <div class="navbar-divider"></div>

        {{-- User Info --}}
        <div class="navbar-user" id="userMenu" style="position:relative;">
            <div class="navbar-user-info">
                <div class="navbar-user-name">{{ auth()->user()->name ?? 'Admin' }}</div>
                <div class="navbar-user-role">{{ ucfirst(auth()->user()->role ?? 'admin') }}</div>
            </div>
            <div class="navbar-user-avatar">
                {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
            </div>

            {{-- Dropdown logout --}}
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
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" style="
                        width:100%;
                        padding:10px 16px;
                        text-align:left;
                        border:none;
                        background:none;
                        cursor:pointer;
                        font-size:.825rem;
                        color:var(--danger);
                        font-family:inherit;
                        font-weight:500;
                        display:flex;
                        align-items:center;
                        gap:8px;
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