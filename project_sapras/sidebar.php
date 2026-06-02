<?php
// ============================================================
// FILE   : sidebar.php — PROJECT SAPRAS
// FUNGSI : Komponen sidebar navigasi — di-include semua halaman
// Cara pakai: require_once 'sidebar.php';
//             Lalu di <body> tambahkan class="has-sidebar"
//             Dan bungkus konten dengan <div class="main-wrapper">
// ============================================================

// Deteksi halaman aktif
$halamanSekarang = basename($_SERVER['PHP_SELF']);
$userNama = $_SESSION['user_nama'] ?? 'Pengguna';
$userRole = $_SESSION['user_role'] ?? 'petugas';

// Data statistik untuk sidebar (hanya query kalau $koneksi tersedia)
$sidebarTotalAset = $sidebarRusak = 0;
if (isset($koneksi)) {
    $r1 = $koneksi->query("SELECT COUNT(*) c FROM aset");
    if ($r1) $sidebarTotalAset = $r1->fetch_assoc()['c'];
    $r2 = $koneksi->query("SELECT COUNT(*) c FROM aset WHERE kondisi != 'Baik'");
    if ($r2) $sidebarRusak = $r2->fetch_assoc()['c'];
}

$menu = [
    [
        'label' => 'MENU UTAMA',
        'items' => [
            ['href'=>'index.php',            'icon'=>'grid',    'label'=>'Dashboard',        'file'=>'index.php'],
            ['href'=>'grafik.php',           'icon'=>'bar',     'label'=>'Grafik & Statistik','file'=>'grafik.php'],
        ]
    ],
    [
        'label' => 'LAPORAN',
        'items' => [
            ['href'=>'laporan_pdf.php',      'icon'=>'pdf',     'label'=>'Laporan PDF',       'file'=>'laporan_pdf.php'],
            ['href'=>'export_csv.php',       'icon'=>'csv',     'label'=>'Export CSV',        'file'=>'export_csv.php'],
        ]
    ],
    [
        'label' => 'PENGAWASAN',
        'items' => [
            ['href'=>'monitoring_login.php', 'icon'=>'clock',   'label'=>'Monitoring Login',  'file'=>'monitoring_login.php'],
        ]
    ],
];

// SVG icons
function sidebarIcon(string $name): string {
    $icons = [
        'grid'  => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'bar'   => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'pdf'   => '<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        'csv'   => '<path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'user'  => '<path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'logout'=> '<path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
    ];
    $path = $icons[$name] ?? '';
    return '<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">'.$path.'</svg>';
}
?>

<!-- ===== SIDEBAR ===== -->
<aside class="sidebar" id="sidebar">

    <!-- Brand -->
    <div class="sidebar-brand">
        <div class="sidebar-brand-logo">
            <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect width="64" height="64" rx="14" fill="rgba(255,255,255,0.12)"/>
                <path d="M32 10L8 24v4h4v22h10V36h10v14h10V28h4v-4L32 10z" fill="#60a5fa"/>
                <path d="M26 36h12v14H26z" fill="rgba(255,255,255,0.25)"/>
                <circle cx="32" cy="20" r="4" fill="#fff"/>
            </svg>
        </div>
        <div class="sidebar-brand-info">
            <span class="sidebar-brand-name">SAPRAS</span>
            <span class="sidebar-brand-sub">Sarana &amp; Prasarana</span>
        </div>
        <button class="sidebar-close-btn" onclick="tutupSidebar()" title="Tutup menu">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
    </div>

    <!-- User info -->
    <div class="sidebar-user">
        <div class="sidebar-user-avatar">
            <?= strtoupper(substr($userNama, 0, 1)) ?>
        </div>
        <div class="sidebar-user-info">
            <span class="sidebar-user-nama"><?= htmlspecialchars($userNama) ?></span>
            <span class="sidebar-user-role <?= $userRole === 'admin' ? 'role-admin' : 'role-petugas' ?>">
                <?= $userRole === 'admin' ? '👑 Admin' : '👤 Petugas' ?>
            </span>
        </div>
    </div>

    <!-- Stats ringkas -->
    <div class="sidebar-stats">
        <div class="sidebar-stat">
            <span class="sidebar-stat-num"><?= $sidebarTotalAset ?></span>
            <span class="sidebar-stat-lbl">Total Aset</span>
        </div>
        <div class="sidebar-stat <?= $sidebarRusak > 0 ? 'sidebar-stat--warn' : '' ?>">
            <span class="sidebar-stat-num"><?= $sidebarRusak ?></span>
            <span class="sidebar-stat-lbl">Perlu Perhatian</span>
        </div>
    </div>

    <!-- Menu -->
    <nav class="sidebar-nav">
        <?php foreach ($menu as $group): ?>
        <div class="sidebar-group">
            <div class="sidebar-group-label"><?= $group['label'] ?></div>
            <?php foreach ($group['items'] as $item):
                $aktif = ($halamanSekarang === $item['file']);
            ?>
            <a href="<?= $item['href'] ?>"
               class="sidebar-item <?= $aktif ? 'sidebar-item--active' : '' ?>"
               <?= $item['file'] === 'export_csv.php' ? '' : '' ?>>
                <?= sidebarIcon($item['icon']) ?>
                <span><?= $item['label'] ?></span>
                <?php if ($aktif): ?>
                <span class="sidebar-item-dot"></span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
    </nav>

    <!-- Logout -->
    <div class="sidebar-footer">
        <a href="logout.php" class="sidebar-logout"
           onclick="return confirm('Yakin ingin keluar dari sistem?')">
            <?= sidebarIcon('logout') ?>
            <span>Keluar</span>
        </a>
    </div>

</aside>

<!-- Overlay untuk mobile -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="tutupSidebar()"></div>
