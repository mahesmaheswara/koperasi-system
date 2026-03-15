/**
 * app.js — Global utilities
 */
'use strict';

// CSRF token setup for all fetch calls
document.addEventListener('DOMContentLoaded', function () {

    // Close dropdowns on outside click
    document.addEventListener('click', function (e) {
        if (!e.target.closest('#userMenu')) {
            document.getElementById('userDropdown')?.style &&
            (document.getElementById('userDropdown').style.display = 'none');
        }
    });

    // User dropdown toggle
    document.getElementById('userMenu')?.addEventListener('click', function (e) {
        e.stopPropagation();
        const dd = document.getElementById('userDropdown');
        if (dd) dd.style.display = dd.style.display === 'block' ? 'none' : 'block';
    });

});