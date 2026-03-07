<aside id="sidebar" class="sidebar">

    <!-- Header Sidebar -->
    <div class="sidebar-header" id="sidebarToggle">

        <div class="logo-circle"></div>

        <div class="logo-text">
            <span>Koperasi Tirta</span>
            <span>Langgeng</span>
        </div>

    </div>

    <!-- Menu -->
    <nav class="sidebar-menu">

        <a href="{{ route('dashboard') }}" class="menu-item">
            <i class="icon">🏠</i>
            <span class="menu-text">Homepage</span>
        </a>

        <a href="{{ route('anggota.index') }}" class="menu-item">
            <i class="icon">👤</i>
            <span class="menu-text">Anggota</span>
        </a>

        <a href="{{ route('simpanan.index') }}" class="menu-item">
            <i class="icon">💰</i>
            <span class="menu-text">Simpanan</span>
        </a>

        <a href="{{ route('pinjaman.index') }}" class="menu-item">
            <i class="icon">📄</i>
            <span class="menu-text">Pinjaman</span>
        </a>

    </nav>

</aside>