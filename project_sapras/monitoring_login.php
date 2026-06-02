<?php
// ============================================================
// FILE   : monitoring_login.php — PROJECT SAPRAS
// FUNGSI : Monitoring riwayat login semua pengguna
// ============================================================
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
require_once 'config/database.php';

$userNama = $_SESSION['user_nama'] ?? '-';
$userRole = $_SESSION['user_role'] ?? '-';

// Filter
$fUser   = isset($_GET['username']) ? $koneksi->real_escape_string($_GET['username']) : '';
$fStatus = isset($_GET['status'])   ? $koneksi->real_escape_string($_GET['status'])   : '';
$fTgl    = isset($_GET['tanggal'])  ? $koneksi->real_escape_string($_GET['tanggal'])  : '';

$where = "WHERE 1=1";
if ($fUser)   $where .= " AND l.username LIKE '%$fUser%'";
if ($fStatus) $where .= " AND l.status = '$fStatus'";
if ($fTgl)    $where .= " AND DATE(l.waktu) = '$fTgl'";

$qLog = $koneksi->query(
    "SELECT l.*, u.nama as nama_lengkap
     FROM login_log l
     LEFT JOIN users u ON l.user_id = u.id
     $where
     ORDER BY l.waktu DESC
     LIMIT 200"
);
$logs = [];
while ($r = $qLog->fetch_assoc()) $logs[] = $r;

// Statistik
$qStat = $koneksi->query("SELECT
    COUNT(*) as total,
    SUM(status='berhasil') as berhasil,
    SUM(status='gagal') as gagal,
    COUNT(DISTINCT username) as unique_user
    FROM login_log");
$stat = $qStat->fetch_assoc();

// Ambil daftar username untuk filter
$qUsers = $koneksi->query("SELECT DISTINCT username FROM login_log ORDER BY username");
$listUsername = [];
while ($r = $qUsers->fetch_assoc()) $listUsername[] = $r['username'];

$bulanInd = ['01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun',
             '07'=>'Jul','08'=>'Agt','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Login — Project SAPRAS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <style>
        .mon-page { padding: 32px 0 60px; }

        /* Hero */
        .mon-hero {
            background: linear-gradient(135deg, #0f2d4a, #1e5a80);
            border-radius: 16px; padding: 26px 32px;
            display: flex; align-items: center; gap: 20px;
            margin-bottom: 28px; box-shadow: 0 4px 20px rgba(0,0,0,.2);
        }
        .mon-hero-icon { font-size: 2.8rem; flex-shrink: 0; }
        .mon-hero-title { font-size: 1.4rem; font-weight: 800; color: #fff; margin-bottom: 4px; }
        .mon-hero-sub   { font-size: .82rem; color: rgba(255,255,255,.6); }

        /* Stat cards */
        .mon-stats { display: grid; grid-template-columns: repeat(4,1fr); gap: 14px; margin-bottom: 24px; }
        .mon-stat {
            background: #fff; border: 1px solid #e2e8f0;
            border-radius: 12px; padding: 16px 18px;
            border-left: 4px solid #1e3a5f;
            box-shadow: 0 1px 4px rgba(0,0,0,.06);
        }
        .mon-stat.green  { border-left-color: #16a34a; }
        .mon-stat.red    { border-left-color: #dc2626; }
        .mon-stat.purple { border-left-color: #7c3aed; }
        .mon-stat .num { font-size: 2rem; font-weight: 800; color: #1e3a5f; line-height: 1; }
        .mon-stat.green .num  { color: #16a34a; }
        .mon-stat.red .num    { color: #dc2626; }
        .mon-stat.purple .num { color: #7c3aed; }
        .mon-stat .lbl { font-size: .72rem; color: #64748b; text-transform: uppercase; letter-spacing: .5px; margin-top: 4px; }

        /* Filter */
        .filter-card {
            background: #fff; border: 1px solid #e2e8f0;
            border-radius: 12px; padding: 18px 22px;
            margin-bottom: 20px; box-shadow: 0 1px 4px rgba(0,0,0,.06);
        }
        .filter-title {
            font-size: .78rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: .6px; color: #64748b; margin-bottom: 12px;
        }
        .filter-row { display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end; }
        .filter-group { display: flex; flex-direction: column; gap: 4px; }
        .filter-group label { font-size: .76rem; font-weight: 600; color: #475569; }
        .filter-group select,
        .filter-group input[type="date"],
        .filter-group input[type="text"] {
            padding: 7px 11px; border-radius: 8px;
            border: 1.5px solid #e2e8f0; background: #f8fafc;
            font-family: inherit; font-size: .84rem; color: #334155;
            outline: none; min-width: 140px;
        }
        .filter-group select:focus,
        .filter-group input:focus { border-color: #1e3a5f; }
        .btn-filter {
            padding: 8px 18px; background: #1e3a5f; color: #fff;
            border: none; border-radius: 8px; font-family: inherit;
            font-size: .84rem; font-weight: 600; cursor: pointer;
            display: inline-flex; align-items: center; gap: 6px;
            transition: background .2s;
        }
        .btn-filter:hover { background: #152d4a; }
        .btn-reset-filter {
            padding: 8px 14px; background: transparent; color: #64748b;
            border: 1.5px solid #e2e8f0; border-radius: 8px;
            font-family: inherit; font-size: .84rem; cursor: pointer;
            text-decoration: none; display: inline-flex; align-items: center; gap: 5px;
        }
        .btn-reset-filter:hover { border-color: #94a3b8; color: #334155; }

        /* Tabel log */
        .log-table-wrap {
            background: #fff; border: 1px solid #e2e8f0;
            border-radius: 14px; overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,.07);
        }
        .log-table-header {
            padding: 14px 20px; border-bottom: 1px solid #f1f5f9;
            display: flex; align-items: center; justify-content: space-between;
        }
        .log-table-title { font-size: .9rem; font-weight: 700; color: #1e293b; }
        .log-count { font-size: .78rem; color: #94a3b8; }

        .log-table { width: 100%; border-collapse: collapse; font-size: .84rem; }
        .log-table th {
            background: #0f2d4a; color: #93c5fd;
            padding: 10px 12px; text-align: left;
            font-size: .73rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: .5px;
            white-space: nowrap;
        }
        .log-table td {
            padding: 10px 12px; border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        .log-table tbody tr:last-child td { border-bottom: none; }
        .log-table tbody tr:hover td { background: #f8fafc; }

        /* Badge status */
        .status-berhasil {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 3px 10px; border-radius: 20px; font-size: .75rem; font-weight: 700;
            background: #dcfce7; color: #15803d;
        }
        .status-gagal {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 3px 10px; border-radius: 20px; font-size: .75rem; font-weight: 700;
            background: #fee2e2; color: #b91c1c;
        }
        .status-berhasil::before { content: '●'; font-size: .55rem; color: #16a34a; }
        .status-gagal::before    { content: '●'; font-size: .55rem; color: #dc2626; }

        /* Role badge */
        .role-admin   { background: #ede9fe; color: #6d28d9; padding: 2px 8px; border-radius: 6px; font-size: .73rem; font-weight: 700; }
        .role-petugas { background: #dbeafe; color: #1d4ed8; padding: 2px 8px; border-radius: 6px; font-size: .73rem; font-weight: 700; }
        .role-unknown { background: #f1f5f9; color: #64748b; padding: 2px 8px; border-radius: 6px; font-size: .73rem; font-weight: 700; }

        /* IP chip */
        .ip-chip {
            font-family: 'JetBrains Mono', monospace; font-size: .75rem;
            background: #f1f5f9; color: #475569;
            padding: 2px 7px; border-radius: 5px;
        }

        /* Waktu */
        .waktu-tgl  { font-weight: 600; color: #1e293b; font-size: .82rem; }
        .waktu-jam  { font-size: .75rem; color: #94a3b8; margin-top: 1px; }

        /* User info */
        .user-nama  { font-weight: 600; color: #1e293b; }
        .user-uname { font-size: .75rem; color: #94a3b8; margin-top: 1px; }

        /* Empty state */
        .empty-log {
            text-align: center; padding: 60px 20px; color: #94a3b8;
        }
        .empty-log-icon { font-size: 2.5rem; margin-bottom: 10px; }

        /* Responsive */
        @media (max-width: 768px) {
            .mon-stats { grid-template-columns: repeat(2,1fr); }
            .mon-hero  { flex-direction: column; }
        }
    </style>
</head>
<body class="has-sidebar">

<?php require_once 'sidebar.php'; ?>

<div class="main-wrapper">

<!-- TOPBAR -->
<header class="topbar">
    <div class="topbar-left">
        <button class="topbar-menu-btn" onclick="toggleSidebar()" title="Menu">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <div class="topbar-breadcrumb">
            <a href="index.php">Dashboard</a>
            <span>›</span>
            <span>Monitoring Login</span>
        </div>
    </div>
    <div class="topbar-right">
        <span class="topbar-date">📅 <?= date('d F Y') ?></span>
    </div>
</header>

<main class="page-content mon-page">

    <!-- Hero -->
    <div class="mon-hero">
        <div class="mon-hero-icon">🕐</div>
        <div>
            <div class="mon-hero-title">Monitoring Login Pengguna</div>
            <div class="mon-hero-sub">
                Riwayat semua aktivitas login ke sistem — diperbarui otomatis setiap ada login.
                Menampilkan maks. 200 data terbaru.
            </div>
        </div>
    </div>

    <!-- Statistik -->
    <div class="mon-stats">
        <div class="mon-stat">
            <div class="num"><?= number_format($stat['total']) ?></div>
            <div class="lbl">Total Percobaan Login</div>
        </div>
        <div class="mon-stat green">
            <div class="num"><?= number_format($stat['berhasil']) ?></div>
            <div class="lbl">Login Berhasil</div>
        </div>
        <div class="mon-stat red">
            <div class="num"><?= number_format($stat['gagal']) ?></div>
            <div class="lbl">Login Gagal</div>
        </div>
        <div class="mon-stat purple">
            <div class="num"><?= number_format($stat['unique_user']) ?></div>
            <div class="lbl">Pengguna Aktif</div>
        </div>
    </div>

    <!-- Filter -->
    <div class="filter-card">
        <div class="filter-title">🔽 Filter Riwayat</div>
        <form method="GET" action="monitoring_login.php">
            <div class="filter-row">
                <div class="filter-group">
                    <label>Username</label>
                    <select name="username">
                        <option value="">Semua User</option>
                        <?php foreach ($listUsername as $u): ?>
                        <option value="<?= htmlspecialchars($u) ?>" <?= $fUser===$u?'selected':'' ?>>
                            <?= htmlspecialchars($u) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="">Semua Status</option>
                        <option value="berhasil" <?= $fStatus==='berhasil'?'selected':'' ?>>✅ Berhasil</option>
                        <option value="gagal"    <?= $fStatus==='gagal'   ?'selected':'' ?>>❌ Gagal</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Tanggal</label>
                    <input type="date" name="tanggal"
                           value="<?= htmlspecialchars($fTgl) ?>"
                           max="<?= date('Y-m-d') ?>">
                </div>
                <button type="submit" class="btn-filter">🔍 Filter</button>
                <?php if ($fUser || $fStatus || $fTgl): ?>
                <a href="monitoring_login.php" class="btn-reset-filter">✕ Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Tabel Log -->
    <div class="log-table-wrap">
        <div class="log-table-header">
            <span class="log-table-title">📋 Riwayat Login</span>
            <span class="log-count"><?= count($logs) ?> data ditampilkan</span>
        </div>
        <div style="overflow-x:auto">
        <table class="log-table">
            <thead>
                <tr>
                    <th style="width:40px">No</th>
                    <th style="width:140px">Waktu</th>
                    <th>Pengguna</th>
                    <th style="width:90px">Role</th>
                    <th style="width:120px">Status</th>
                    <th style="width:130px">IP Address</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($logs)): ?>
            <tr>
                <td colspan="7">
                    <div class="empty-log">
                        <div class="empty-log-icon">🔍</div>
                        <p>Belum ada riwayat login<?= ($fUser||$fStatus||$fTgl)?' yang sesuai filter':'' ?>.</p>
                    </div>
                </td>
            </tr>
            <?php else: $no=1; foreach ($logs as $log):
                $waktu  = new DateTime($log['waktu']);
                $tglFmt = $waktu->format('d') . ' ' . $bulanInd[$waktu->format('m')] . ' ' . $waktu->format('Y');
                $jamFmt = $waktu->format('H:i:s') . ' WIB';
                $roleClass = match($log['role']) {
                    'admin'   => 'role-admin',
                    'petugas' => 'role-petugas',
                    default   => 'role-unknown'
                };
            ?>
            <tr>
                <td style="text-align:center;color:#94a3b8;font-size:.8rem"><?= $no++ ?></td>
                <td>
                    <div class="waktu-tgl"><?= $tglFmt ?></div>
                    <div class="waktu-jam"><?= $jamFmt ?></div>
                </td>
                <td>
                    <div class="user-nama"><?= htmlspecialchars($log['nama'] ?: '-') ?></div>
                    <div class="user-uname">@<?= htmlspecialchars($log['username']) ?></div>
                </td>
                <td>
                    <span class="<?= $roleClass ?>">
                        <?= $log['role'] === 'admin' ? '👑 Admin' : ($log['role'] === 'petugas' ? '👤 Petugas' : '❓ -') ?>
                    </span>
                </td>
                <td>
                    <?php if ($log['status'] === 'berhasil'): ?>
                    <span class="status-berhasil">Berhasil</span>
                    <?php else: ?>
                    <span class="status-gagal">Gagal</span>
                    <?php endif; ?>
                </td>
                <td><span class="ip-chip"><?= htmlspecialchars($log['ip_address']) ?></span></td>
                <td style="font-size:.78rem;color:#94a3b8">
                    <?= htmlspecialchars($log['keterangan'] ?? ($log['status']==='berhasil' ? 'Login berhasil masuk ke sistem' : '-')) ?>
                </td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>
    </div>

</main>

<footer class="site-footer">
    <div class="footer-inner container">
        <p class="footer-copy">&copy; <?= date('Y') ?> <strong>Project SAPRAS</strong></p>
        <p class="footer-meta">v2.0</p>
    </div>
</footer>

</div><!-- /.main-wrapper -->

<script src="js/sidebar.js"></script>
</body>
</html>
