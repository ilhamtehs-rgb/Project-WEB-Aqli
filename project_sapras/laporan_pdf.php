<?php
// ============================================================
// FILE   : laporan_pdf.php — PROJECT SAPRAS
// FUNGSI : Halaman khusus Laporan & Export PDF/CSV
// ============================================================
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
require_once 'config/database.php';

$userNama = $_SESSION['user_nama'] ?? '-';
$userRole = $_SESSION['user_role'] ?? '-';

// Filter
$fKat = isset($_GET['kategori']) ? $koneksi->real_escape_string($_GET['kategori']) : '';
$fKnd = isset($_GET['kondisi'])  ? $koneksi->real_escape_string($_GET['kondisi'])  : '';

$where = "WHERE 1=1";
if ($fKat) $where .= " AND kategori='$fKat'";
if ($fKnd) $where .= " AND kondisi='$fKnd'";

$q    = $koneksi->query("SELECT * FROM aset $where ORDER BY kategori, nama_aset");
$data = [];
while ($r = $q->fetch_assoc()) $data[] = $r;

$totalUnit = array_sum(array_column($data, 'jumlah'));
$totalBaik = count(array_filter($data, fn($a) => $a['kondisi'] === 'Baik'));
$totalRR   = count(array_filter($data, fn($a) => $a['kondisi'] === 'Rusak Ringan'));
$totalRB   = count(array_filter($data, fn($a) => $a['kondisi'] === 'Rusak Berat'));

$listKategori = ['Furnitur','Elektronik','Alat Tulis & Kantor',
                 'Peralatan Olahraga','Peralatan Laboratorium',
                 'Peralatan Kebersihan','Lainnya'];

$bulanInd = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April',
             '05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus',
             '09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan PDF — Project SAPRAS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <style>
        /* Tambahan khusus halaman laporan */
        .lap-page { padding: 32px 0 60px; }

        .lap-hero {
            background: linear-gradient(135deg, var(--navy-900), var(--navy-700));
            border-radius: 16px;
            padding: 28px 32px;
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 28px;
            box-shadow: 0 4px 20px rgba(0,0,0,.2);
        }
        .lap-hero-icon { font-size: 3rem; flex-shrink: 0; }
        .lap-hero-info { flex: 1; }
        .lap-hero-title { font-size: 1.5rem; font-weight: 800; color: #fff; margin-bottom: 4px; }
        .lap-hero-sub   { font-size: .85rem; color: var(--navy-200); }
        .lap-hero-btn   {
            padding: 10px 22px; background: var(--orange, #f6a623);
            color: #fff; border: none; border-radius: 10px;
            font-family: inherit; font-size: .9rem; font-weight: 700;
            cursor: pointer; transition: all .2s; text-decoration: none;
            display: inline-flex; align-items: center; gap: 8px;
        }
        .lap-hero-btn { background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.3); }
        .lap-hero-btn:hover { background: rgba(255,255,255,.35); transform: translateY(-1px); color: #fff; }

        /* Filter form */
        .filter-card {
            background: #fff; border: 1px solid var(--slate-200);
            border-radius: 14px; padding: 20px 24px;
            margin-bottom: 24px; box-shadow: var(--shadow-sm);
        }
        .filter-card-title {
            font-size: .82rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: .6px; color: var(--slate-500); margin-bottom: 14px;
            display: flex; align-items: center; gap: 8px;
        }
        .filter-row { display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end; }
        .filter-group { display: flex; flex-direction: column; gap: 5px; }
        .filter-group label { font-size: .78rem; font-weight: 600; color: var(--slate-600); }
        .filter-group select {
            padding: 8px 12px; border-radius: 8px;
            border: 1.5px solid var(--slate-200); background: var(--slate-50);
            font-family: inherit; font-size: .85rem; color: var(--slate-700);
            cursor: pointer; min-width: 160px; outline: none;
        }
        .filter-group select:focus { border-color: var(--navy-400); }
        .btn-filter-apply {
            padding: 9px 20px; background: var(--navy-500); color: #fff;
            border: none; border-radius: 8px; font-family: inherit;
            font-size: .85rem; font-weight: 600; cursor: pointer; transition: all .2s;
            display: inline-flex; align-items: center; gap: 6px;
        }
        .btn-filter-apply:hover { background: var(--navy-600); }
        .btn-filter-reset {
            padding: 9px 16px; background: transparent; color: var(--slate-500);
            border: 1.5px solid var(--slate-200); border-radius: 8px;
            font-family: inherit; font-size: .85rem; cursor: pointer; transition: all .2s;
            text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
        }
        .btn-filter-reset:hover { border-color: var(--slate-400); color: var(--slate-700); }

        /* Stat cards laporan */
        .lap-stats { display: grid; grid-template-columns: repeat(5,1fr); gap: 12px; margin-bottom: 24px; }
        .lap-stat {
            background: #fff; border: 1px solid var(--slate-200);
            border-radius: 12px; padding: 14px 16px; text-align: center;
            box-shadow: var(--shadow-sm);
        }
        .lap-stat .num { font-size: 1.7rem; font-weight: 800; color: var(--navy-800); }
        .lap-stat .lbl { font-size: .72rem; color: var(--slate-500); text-transform: uppercase; letter-spacing: .5px; margin-top: 2px; }
        .lap-stat.green .num { color: var(--baik-600); }
        .lap-stat.yellow .num { color: var(--rr-600); }
        .lap-stat.red .num   { color: var(--rb-600); }

        /* Tombol export */
        .export-bar {
            display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; align-items: center;
        }
        .export-bar-label { font-size: .85rem; font-weight: 600; color: var(--slate-600); margin-right: 4px; }
        .btn-export {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 10px 20px; border-radius: 10px; font-family: inherit;
            font-size: .88rem; font-weight: 700; cursor: pointer; transition: all .2s;
            text-decoration: none; border: none;
        }
        .btn-export-pdf {
            background: #dc2626; color: #fff;
        }
        .btn-export-pdf:hover { background: #b91c1c; transform: translateY(-1px); color: #fff; }
        .btn-export-csv {
            background: var(--baik-600); color: #fff;
        }
        .btn-export-csv:hover { background: var(--baik-700); transform: translateY(-1px); color: #fff; }
        .btn-export-print {
            background: var(--navy-500); color: #fff;
        }
        .btn-export-print:hover { background: var(--navy-600); transform: translateY(-1px); color: #fff; }

        /* Tabel preview */
        .preview-table-wrap {
            background: #fff; border: 1px solid var(--slate-200);
            border-radius: 14px; overflow: hidden; box-shadow: var(--shadow-md);
        }
        .preview-table-header {
            padding: 16px 20px; border-bottom: 1px solid var(--slate-100);
            display: flex; align-items: center; justify-content: space-between;
        }
        .preview-table-title { font-size: .95rem; font-weight: 700; color: var(--slate-800); }
        .preview-count { font-size: .8rem; color: var(--slate-500); }
        .prev-table { width: 100%; border-collapse: collapse; font-size: .84rem; }
        .prev-table th {
            background: var(--navy-900); color: var(--navy-200);
            padding: 10px 12px; text-align: left; font-size: .74rem;
            font-weight: 700; text-transform: uppercase; letter-spacing: .5px;
        }
        .prev-table td { padding: 9px 12px; border-bottom: 1px solid var(--slate-100); vertical-align: middle; }
        .prev-table tbody tr:last-child td { border-bottom: none; }
        .prev-table tbody tr:hover td { background: var(--navy-50); }
        .prev-table tbody tr:nth-child(even) td { background: var(--slate-50); }
        .prev-table tbody tr:nth-child(even):hover td { background: var(--navy-50); }

        @media (max-width: 768px) {
            .lap-stats { grid-template-columns: repeat(3,1fr); }
            .lap-hero  { flex-direction: column; text-align: center; }
        }
        @media (max-width: 480px) {
            .lap-stats { grid-template-columns: repeat(2,1fr); }
        }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="has-sidebar">

<?php require_once 'sidebar.php'; ?>

<div class="main-wrapper">

<!-- TOPBAR -->
<header class="topbar no-print">
    <div class="topbar-left">
        <button class="topbar-menu-btn" onclick="toggleSidebar()" title="Menu">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <div class="topbar-breadcrumb">
            <a href="index.php">Dashboard</a>
            <span>›</span>
            <span>Laporan PDF</span>
        </div>
    </div>
    <div class="topbar-right">
        <span class="topbar-date">📅 <?= date('d F Y') ?></span>
    </div>
</header>

<main class="page-content lap-page">

    <!-- Hero -->
    <div class="lap-hero no-print">
        <div class="lap-hero-icon">🖨️</div>
        <div class="lap-hero-info">
            <div class="lap-hero-title">Laporan Inventaris Aset</div>
            <div class="lap-hero-sub">
                Dicetak oleh <strong><?= htmlspecialchars($userNama) ?></strong> —
                <?= date('d') . ' ' . $bulanInd[date('m')] . ' ' . date('Y') . ', ' . date('H:i') ?> WIB
                <?php if ($fKat || $fKnd): ?>
                &nbsp;|&nbsp;
                <?php if ($fKat) echo "Kategori: <strong>$fKat</strong> "; ?>
                <?php if ($fKnd) echo "Kondisi: <strong>$fKnd</strong>"; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- FILTER -->
    <div class="filter-card no-print">
        <div class="filter-card-title">🔽 Filter Laporan</div>
        <form method="GET" action="laporan_pdf.php">
            <div class="filter-row">
                <div class="filter-group">
                    <label>Kategori</label>
                    <select name="kategori">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($listKategori as $k): ?>
                        <option value="<?= $k ?>" <?= $fKat===$k?'selected':'' ?>><?= $k ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Kondisi</label>
                    <select name="kondisi">
                        <option value="">Semua Kondisi</option>
                        <option value="Baik"         <?= $fKnd==='Baik'?'selected':'' ?>>Baik</option>
                        <option value="Rusak Ringan" <?= $fKnd==='Rusak Ringan'?'selected':'' ?>>Rusak Ringan</option>
                        <option value="Rusak Berat"  <?= $fKnd==='Rusak Berat'?'selected':'' ?>>Rusak Berat</option>
                    </select>
                </div>
                <button type="submit" class="btn-filter-apply">🔍 Terapkan Filter</button>
                <?php if ($fKat || $fKnd): ?>
                <a href="laporan_pdf.php" class="btn-filter-reset">✕ Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- STATISTIK -->
    <div class="lap-stats">
        <div class="lap-stat">
            <div class="num"><?= count($data) ?></div>
            <div class="lbl">Jenis Aset</div>
        </div>
        <div class="lap-stat">
            <div class="num"><?= number_format($totalUnit) ?></div>
            <div class="lbl">Total Unit</div>
        </div>
        <div class="lap-stat green">
            <div class="num"><?= $totalBaik ?></div>
            <div class="lbl">Kondisi Baik</div>
        </div>
        <div class="lap-stat yellow">
            <div class="num"><?= $totalRR ?></div>
            <div class="lbl">Rusak Ringan</div>
        </div>
        <div class="lap-stat red">
            <div class="num"><?= $totalRB ?></div>
            <div class="lbl">Rusak Berat</div>
        </div>
    </div>

    <!-- TOMBOL EXPORT -->
    <div class="export-bar no-print">
        <span class="export-bar-label">Export sebagai:</span>
        <button class="btn-export btn-export-print" onclick="window.print()">
            🖨️ Cetak / Simpan PDF
        </button>
        <a href="export_csv.php<?= ($fKat||$fKnd)?'?'.http_build_query(['kategori'=>$fKat,'kondisi'=>$fKnd]):'' ?>"
           class="btn-export btn-export-csv">
            📊 Download CSV
        </a>
        <a href="index.php" class="btn-filter-reset">← Kembali</a>
    </div>

    <!-- TABEL PREVIEW -->
    <div class="preview-table-wrap">
        <div class="preview-table-header no-print">
            <span class="preview-table-title">📋 Data Inventaris Aset</span>
            <span class="preview-count"><?= count($data) ?> data ditemukan</span>
        </div>
        <!-- Header Cetak (hanya muncul saat print) -->
        <div style="display:none;" class="print-only">
            <div style="padding:16px 20px;border-bottom:2px solid #1e3a5f;margin-bottom:8px">
                <div style="font-size:15px;font-weight:700;color:#1e3a5f">Project SAPRAS — Laporan Inventaris Aset</div>
                <div style="font-size:10px;color:#64748b;margin-top:2px">
                    Dicetak: <?= date('d F Y, H:i') ?> WIB &nbsp;|&nbsp;
                    Oleh: <?= htmlspecialchars($userNama) ?>
                    <?php if ($fKat) echo " &nbsp;|&nbsp; Kategori: $fKat"; ?>
                    <?php if ($fKnd) echo " &nbsp;|&nbsp; Kondisi: $fKnd"; ?>
                </div>
            </div>
        </div>
        <div style="overflow-x:auto">
        <table class="prev-table">
            <thead>
                <tr>
                    <th style="width:36px">No</th>
                    <th style="width:120px">Kode Aset</th>
                    <th>Nama Aset</th>
                    <th style="width:130px">Kategori</th>
                    <th style="width:46px;text-align:center">Jml</th>
                    <th style="width:110px;text-align:center">Kondisi</th>
                    <th style="width:130px">Lokasi</th>
                    <th style="width:90px;text-align:center">Tgl Masuk</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($data)): ?>
            <tr><td colspan="9" style="text-align:center;padding:40px;color:#94a3b8">Tidak ada data aset.</td></tr>
            <?php else: $no=1; foreach ($data as $a):
                $bc = ['Baik'=>'b-baik','Rusak Ringan'=>'b-rr','Rusak Berat'=>'b-rb'][$a['kondisi']] ?? '';
                $tglObj = new DateTime($a['tanggal_masuk']);
                $tgl = $tglObj->format('d') . '/' . $tglObj->format('m') . '/' . $tglObj->format('Y');
            ?>
            <tr>
                <td style="text-align:center"><?= $no++ ?></td>
                <td><code class="kode-aset"><?= htmlspecialchars($a['kode_aset']) ?></code></td>
                <td style="font-weight:600"><?= htmlspecialchars($a['nama_aset']) ?></td>
                <td><span class="kategori-tag"><?= htmlspecialchars($a['kategori']) ?></span></td>
                <td style="text-align:center"><span class="jumlah-chip"><?= number_format($a['jumlah']) ?></span></td>
                <td style="text-align:center"><span class="badge badge--<?= $a['kondisi']==='Baik'?'baik':($a['kondisi']==='Rusak Ringan'?'rr':'rb') ?>"><?= $a['kondisi'] ?></span></td>
                <td><?= htmlspecialchars($a['lokasi_ruangan']) ?></td>
                <td style="text-align:center;font-size:.8rem;color:#64748b"><?= $tgl ?></td>
                <td style="font-size:.8rem;color:#64748b"><?= htmlspecialchars($a['keterangan'] ?? '') ?></td>
            </tr>
            <?php endforeach; endif; ?>
            <tr style="background:#f8fafc;font-weight:700">
                <td colspan="4" style="padding:10px 12px">TOTAL</td>
                <td style="text-align:center"><?= number_format($totalUnit) ?></td>
                <td colspan="4"></td>
            </tr>
            </tbody>
        </table>
        </div>
        <!-- Area tanda tangan (hanya cetak) -->
        <div class="print-only" style="display:none;padding:24px 20px">
            <div style="display:flex;justify-content:flex-end">
                <div style="text-align:center">
                    <div style="font-size:10px;color:#64748b"><?= date('d F Y') ?></div>
                    <div style="width:180px;border-top:1px solid #1e3a5f;margin:50px auto 4px"></div>
                    <div style="font-size:11px;font-weight:600"><?= htmlspecialchars($userNama) ?></div>
                    <div style="font-size:10px;color:#64748b"><?= ucfirst($userRole) ?></div>
                </div>
            </div>
        </div>
    </div>

</main>

<footer class="site-footer no-print">
    <div class="footer-inner container">
        <p class="footer-copy">&copy; <?= date('Y') ?> <strong>Project SAPRAS</strong></p>
        <p class="footer-meta">v2.0</p>
    </div>
</footer>

</div><!-- /.main-wrapper -->

<script src="js/sidebar.js"></script>
<style>
@media print {
    .no-print { display: none !important; }
    .print-only { display: block !important; }
    .sidebar, .topbar, .site-footer, .main-wrapper > footer { display: none !important; }
    .main-wrapper { margin-left: 0 !important; }
    .lap-page { padding: 0 !important; }
    body { background: #fff !important; }
    .preview-table-wrap { box-shadow: none !important; border: 1px solid #ccc !important; }
    .prev-table thead tr { background: #1e3a5f !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>
</body>
</html>
