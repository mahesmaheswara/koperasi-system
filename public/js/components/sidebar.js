/**
 * sidebar.js — Collapsible sidebar
 * Toggle via: (1) hamburger di navbar, (2) klik header sidebar
 */
'use strict';

(function () {

    const STORAGE_KEY = 'sidebar_collapsed';

    function setSidebarState(collapsed) {
        const sidebar = document.getElementById('sidebar');
        const main    = document.getElementById('mainContent');

        if (!sidebar) return;

        sidebar.classList.toggle('collapsed', collapsed);
        main?.classList.toggle('expanded', collapsed);
        localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
    }

    function toggleSidebar() {
        const sidebar    = document.getElementById('sidebar');
        const isCollapsed = sidebar?.classList.contains('collapsed');
        setSidebarState(!isCollapsed);
    }

    function init() {
        const sidebar   = document.getElementById('sidebar');
        const overlay   = document.getElementById('sidebarOverlay');
        const headerBtn = document.getElementById('sidebarToggle');   // klik logo di sidebar
        const navbarBtn = document.getElementById('navbarSidebarBtn'); // hamburger di navbar

        if (!sidebar) return;

        // Restore state dari localStorage
        const wasCollapsed = localStorage.getItem(STORAGE_KEY) === '1';
        if (wasCollapsed) setSidebarState(true);

        // Hamburger di navbar — toggle sidebar (desktop & mobile)
        navbarBtn?.addEventListener('click', () => {
            // Mobile: slide in/out
            if (window.innerWidth <= 768) {
                sidebar.classList.toggle('mobile-open');
                const isOpen = sidebar.classList.contains('mobile-open');
                if (overlay) overlay.style.display = isOpen ? 'block' : 'none';
            } else {
                // Desktop: collapse/expand
                toggleSidebar();
            }
        });

        // Klik logo/header di sidebar — hanya collapse (bukan expand, karena kalau collapsed tidak terlihat)
        headerBtn?.addEventListener('click', () => {
            if (window.innerWidth > 768) {
                setSidebarState(true); // collapse saja
            }
        });

        // Close on overlay click (mobile)
        overlay?.addEventListener('click', () => {
            sidebar.classList.remove('mobile-open');
            if (overlay) overlay.style.display = 'none';
        });
    }

    document.addEventListener('DOMContentLoaded', init);

})();