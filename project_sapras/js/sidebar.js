'use strict';
// ============================================================
// sidebar.js — PROJECT SAPRAS
// ============================================================

function toggleSidebar() {
    const sidebar  = document.getElementById('sidebar');
    const overlay  = document.getElementById('sidebarOverlay');
    if (!sidebar) return;
    sidebar.classList.toggle('sidebar--open');
    if (overlay) overlay.classList.toggle('overlay--show');
}

function tutupSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (sidebar) sidebar.classList.remove('sidebar--open');
    if (overlay) overlay.classList.remove('overlay--show');
}

// Tutup sidebar kalau layar diperbesar ke desktop
window.addEventListener('resize', function () {
    if (window.innerWidth > 768) tutupSidebar();
});
