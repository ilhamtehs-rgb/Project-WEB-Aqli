<?php
// ============================================================
// FILE   : grafik.php — PROJECT SAPRAS
// FUNGSI : Halaman Grafik & Statistik Inventaris
// ============================================================
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
require_once 'config/database.php';

$userNama = $_SESSION['user_nama'] ?? '-';
$userRole = $_SESSION['user_role'] ?? '-';

// ── Data untuk grafik ──────────────────────────────────────

// 1. Kondisi aset
$qKondisi = $koneksi->query("SELECT kondisi, COUNT(*) as jml, SUM(jumlah) as total_unit FROM aset GROUP BY kondisi");
$dataKondisi = ['Baik'=>0,'Rusak Ringan'=>0,'Rusak Berat'=>0];
$dataKondisiUnit = ['Baik'=>0,'Rusak Ringan'=>0,'Rusak Berat'=>0];
while ($r = $qKondisi->fetch_assoc()) {
    $dataKondisi[$r['kondisi']]     = (int)$r['jml'];
    $dataKondisiUnit[$r['kondisi']] = (int)$r['total_unit'];
}

// 2. Jumlah aset per kategori
$qKategori = $koneksi->query("SELECT kategori, COUNT(*) as jml, SUM(jumlah) as total_unit FROM aset GROUP BY kategori ORDER BY jml DESC");
$labelsKategori = $jumlahPerKategori = $unitPerKategori = [];
while ($r = $qKategori->fetch_assoc()) {
    $labelsKategori[]    = $r['kategori'];
    $jumlahPerKategori[] = (int)$r['jml'];
    $unitPerKategori[]   = (int)$r['total_unit'];
}

// 3. Aset masuk per bulan (12 bulan terakhir)
$qBulanan = $koneksi->query("
    SELECT DATE_FORMAT(tanggal_masuk,'%Y-%m') as bulan, COUNT(*) as jml
    FROM aset
    WHERE tanggal_masuk >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY bulan ORDER BY bulan ASC
");
$labelsBulan = $jumlahBulanan = [];
while ($r = $qBulanan->fetch_assoc()) {
    $dt = new DateTime($r['bulan'] . '-01');
    $bulanInd = ['01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun',
                 '07'=>'Jul','08'=>'Agt','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des'];
    $labelsBulan[]  = $bulanInd[$dt->format('m')] . ' ' . $dt->format('Y');
    $jumlahBulanan[] = (int)$r['jml'];
}

// 4. Top 5 aset berdasarkan jumlah unit terbanyak
$qTop = $koneksi->query("SELECT nama_aset, jumlah, kondisi, kategori FROM aset ORDER BY jumlah DESC LIMIT 5");
$topAset = [];
while ($r = $qTop->fetch_assoc()) $topAset[] = $r;

// 5. Ringkasan total
$qTotal = $koneksi->query("SELECT COUNT(*) as jenis, SUM(jumlah) as unit FROM aset");
$total  = $qTotal->fetch_assoc();
$totalJenis = (int)$total['jenis'];
$totalUnit  = (int)$total['unit'];

// 6. Login 7 hari terakhir
$qLogin = $koneksi->query("
    SELECT DATE(waktu) as tgl, COUNT(*) as jml,
           SUM(status='berhasil') as berhasil,
           SUM(status='gagal') as gagal
    FROM login_log
    WHERE waktu >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(waktu) ORDER BY tgl ASC
");
$labelsLogin = $loginBerhasil = $loginGagal = [];
while ($r = $qLogin->fetch_assoc()) {
    $dt = new DateTime($r['tgl']);
    $labelsLogin[]   = $dt->format('d/m');
    $loginBerhasil[] = (int)$r['berhasil'];
    $loginGagal[]    = (int)$r['gagal'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grafik & Statistik — Project SAPRAS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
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
                <span>Grafik &amp; Statistik</span>
            </div>
        </div>
        <div class="topbar-right">
            <span class="topbar-date">📅 <?= date('d F Y') ?></span>
        </div>
    </header>

    <!-- KONTEN -->
    <main class="page-content">

        <div class="page-title-bar">
            <div>
                <h1 class="page-title">📊 Grafik &amp; Statistik</h1>
                <p class="page-sub">Visualisasi data inventaris aset secara real-time</p>
            </div>
        </div>

        <!-- STAT CARDS -->
        <div class="grafik-stats">
            <div class="grafik-stat grafik-stat--navy">
                <div class="grafik-stat-icon">🗂</div>
                <div class="grafik-stat-num"><?= $totalJenis ?></div>
                <div class="grafik-stat-lbl">Jenis Aset</div>
            </div>
            <div class="grafik-stat grafik-stat--navy">
                <div class="grafik-stat-icon">📦</div>
                <div class="grafik-stat-num"><?= number_format($totalUnit) ?></div>
                <div class="grafik-stat-lbl">Total Unit</div>
            </div>
            <div class="grafik-stat grafik-stat--green">
                <div class="grafik-stat-icon">✅</div>
                <div class="grafik-stat-num"><?= $dataKondisi['Baik'] ?></div>
                <div class="grafik-stat-lbl">Kondisi Baik</div>
            </div>
            <div class="grafik-stat grafik-stat--yellow">
                <div class="grafik-stat-icon">⚠️</div>
                <div class="grafik-stat-num"><?= $dataKondisi['Rusak Ringan'] ?></div>
                <div class="grafik-stat-lbl">Rusak Ringan</div>
            </div>
            <div class="grafik-stat grafik-stat--red">
                <div class="grafik-stat-icon">🔴</div>
                <div class="grafik-stat-num"><?= $dataKondisi['Rusak Berat'] ?></div>
                <div class="grafik-stat-lbl">Rusak Berat</div>
            </div>
        </div>

        <!-- BARIS 1: Donut Kondisi + Bar Kategori -->
        <div class="grafik-row">

            <!-- Donut: kondisi -->
            <div class="grafik-card grafik-card--sm">
                <div class="grafik-card-header">
                    <div class="grafik-card-title">🍩 Distribusi Kondisi Aset</div>
                    <div class="grafik-card-sub">Berdasarkan jumlah jenis</div>
                </div>
                <div class="grafik-canvas-wrap">
                    <canvas id="chartKondisi"></canvas>
                </div>
                <div class="grafik-legend">
                    <div class="legend-row"><span class="legend-dot" style="background:#22c55e"></span>Baik <strong><?= $dataKondisi['Baik'] ?></strong></div>
                    <div class="legend-row"><span class="legend-dot" style="background:#f59e0b"></span>Rusak Ringan <strong><?= $dataKondisi['Rusak Ringan'] ?></strong></div>
                    <div class="legend-row"><span class="legend-dot" style="background:#ef4444"></span>Rusak Berat <strong><?= $dataKondisi['Rusak Berat'] ?></strong></div>
                </div>
            </div>

            <!-- Bar: aset per kategori -->
            <div class="grafik-card grafik-card--lg">
                <div class="grafik-card-header">
                    <div class="grafik-card-title">📊 Jumlah Aset per Kategori</div>
                    <div class="grafik-card-sub">Jumlah jenis aset di setiap kategori</div>
                </div>
                <div class="grafik-canvas-wrap">
                    <canvas id="chartKategori"></canvas>
                </div>
            </div>

        </div>

        <!-- BARIS 2: Line aset masuk + Bar login -->
        <div class="grafik-row">

            <!-- Line: aset masuk per bulan -->
            <div class="grafik-card">
                <div class="grafik-card-header">
                    <div class="grafik-card-title">📈 Aset Masuk per Bulan</div>
                    <div class="grafik-card-sub">12 bulan terakhir</div>
                </div>
                <div class="grafik-canvas-wrap">
                    <canvas id="chartBulanan"></canvas>
                </div>
            </div>

            <!-- Bar: aktivitas login -->
            <div class="grafik-card">
                <div class="grafik-card-header">
                    <div class="grafik-card-title">🔐 Aktivitas Login</div>
                    <div class="grafik-card-sub">7 hari terakhir</div>
                </div>
                <div class="grafik-canvas-wrap">
                    <?php if (empty($labelsLogin)): ?>
                    <div style="display:flex;align-items:center;justify-content:center;height:200px;color:#94a3b8;font-size:.88rem">
                        Belum ada data login.
                    </div>
                    <?php else: ?>
                    <canvas id="chartLogin"></canvas>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <!-- BARIS 3: Top 5 aset terbanyak + Unit per kategori -->
        <div class="grafik-row">

            <!-- Top 5 aset -->
            <div class="grafik-card grafik-card--sm">
                <div class="grafik-card-header">
                    <div class="grafik-card-title">🏆 Top 5 Aset Terbanyak</div>
                    <div class="grafik-card-sub">Berdasarkan jumlah unit</div>
                </div>
                <div class="top-list">
                    <?php foreach ($topAset as $i => $a):
                        $bc = ['Baik'=>'badge--baik','Rusak Ringan'=>'badge--rr','Rusak Berat'=>'badge--rb'][$a['kondisi']] ?? '';
                    ?>
                    <div class="top-item">
                        <div class="top-rank"><?= $i+1 ?></div>
                        <div class="top-info">
                            <div class="top-nama"><?= htmlspecialchars($a['nama_aset']) ?></div>
                            <div class="top-meta">
                                <span class="kategori-tag" style="font-size:.7rem"><?= $a['kategori'] ?></span>
                                <span class="badge <?= $bc ?>" style="font-size:.7rem"><?= $a['kondisi'] ?></span>
                            </div>
                        </div>
                        <div class="top-unit"><?= number_format($a['jumlah']) ?><span>unit</span></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Bar horizontal: unit per kategori -->
            <div class="grafik-card grafik-card--lg">
                <div class="grafik-card-header">
                    <div class="grafik-card-title">📦 Total Unit per Kategori</div>
                    <div class="grafik-card-sub">Jumlah keseluruhan unit fisik</div>
                </div>
                <div class="grafik-canvas-wrap">
                    <canvas id="chartUnitKategori"></canvas>
                </div>
            </div>

        </div>

    </main>
</div>

<script src="js/script.js"></script>
<script src="js/sidebar.js"></script>
<script>
// ── Data dari PHP ke JS ──────────────────────────────────────
const dataKondisi     = <?= json_encode(array_values($dataKondisi)) ?>;
const labelsKategori  = <?= json_encode($labelsKategori) ?>;
const jumlahKategori  = <?= json_encode($jumlahPerKategori) ?>;
const unitKategori    = <?= json_encode($unitPerKategori) ?>;
const labelsBulan     = <?= json_encode($labelsBulan) ?>;
const jumlahBulanan   = <?= json_encode($jumlahBulanan) ?>;
const labelsLogin     = <?= json_encode($labelsLogin) ?>;
const loginBerhasil   = <?= json_encode($loginBerhasil) ?>;
const loginGagal      = <?= json_encode($loginGagal) ?>;

// ── Default Chart.js options ──────────────────────────────────
Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
Chart.defaults.color = '#64748b';

const gridColor  = 'rgba(226,232,240,0.8)';
const tooltipCfg = {
    backgroundColor: '#1e293b',
    titleColor: '#f1f5f9',
    bodyColor:  '#cbd5e1',
    borderColor: '#334155',
    borderWidth: 1,
    padding: 10,
    cornerRadius: 8,
};

// ── 1. Donut Kondisi ─────────────────────────────────────────
new Chart(document.getElementById('chartKondisi'), {
    type: 'doughnut',
    data: {
        labels: ['Baik', 'Rusak Ringan', 'Rusak Berat'],
        datasets: [{
            data: dataKondisi,
            backgroundColor: ['#22c55e','#f59e0b','#ef4444'],
            borderWidth: 3,
            borderColor: '#fff',
            hoverBorderWidth: 4,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: true,
        cutout: '68%',
        plugins: {
            legend: { display: false },
            tooltip: { ...tooltipCfg, callbacks: {
                label: ctx => ` ${ctx.label}: ${ctx.parsed} jenis aset`
            }}
        }
    }
});

// ── 2. Bar Kategori ──────────────────────────────────────────
new Chart(document.getElementById('chartKategori'), {
    type: 'bar',
    data: {
        labels: labelsKategori,
        datasets: [{
            label: 'Jumlah Jenis',
            data: jumlahKategori,
            backgroundColor: [
                '#3b82f6','#8b5cf6','#06b6d4','#f59e0b',
                '#10b981','#f43f5e','#6366f1'
            ],
            borderRadius: 6,
            borderSkipped: false,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false }, tooltip: tooltipCfg },
        scales: {
            x: { grid: { display: false }, ticks: { font: { size: 11 } } },
            y: { grid: { color: gridColor }, beginAtZero: true, ticks: { stepSize: 1 } }
        }
    }
});

// ── 3. Line Bulanan ──────────────────────────────────────────
new Chart(document.getElementById('chartBulanan'), {
    type: 'line',
    data: {
        labels: labelsBulan.length ? labelsBulan : ['Tidak ada data'],
        datasets: [{
            label: 'Aset Masuk',
            data: jumlahBulanan.length ? jumlahBulanan : [0],
            borderColor: '#3b82f6',
            backgroundColor: 'rgba(59,130,246,0.08)',
            borderWidth: 2.5,
            pointRadius: 5,
            pointBackgroundColor: '#3b82f6',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            fill: true,
            tension: 0.4,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false }, tooltip: tooltipCfg },
        scales: {
            x: { grid: { display: false } },
            y: { grid: { color: gridColor }, beginAtZero: true, ticks: { stepSize: 1 } }
        }
    }
});

// ── 4. Bar Login ─────────────────────────────────────────────
<?php if (!empty($labelsLogin)): ?>
new Chart(document.getElementById('chartLogin'), {
    type: 'bar',
    data: {
        labels: labelsLogin,
        datasets: [
            {
                label: 'Berhasil',
                data: loginBerhasil,
                backgroundColor: '#22c55e',
                borderRadius: 4,
                borderSkipped: false,
            },
            {
                label: 'Gagal',
                data: loginGagal,
                backgroundColor: '#ef4444',
                borderRadius: 4,
                borderSkipped: false,
            }
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: {
            legend: { position: 'top', labels: { font: { size: 12 }, padding: 12 } },
            tooltip: tooltipCfg
        },
        scales: {
            x: { grid: { display: false }, stacked: false },
            y: { grid: { color: gridColor }, beginAtZero: true, ticks: { stepSize: 1 } }
        }
    }
});
<?php endif; ?>

// ── 5. Bar Horizontal Unit per Kategori ──────────────────────
new Chart(document.getElementById('chartUnitKategori'), {
    type: 'bar',
    data: {
        labels: labelsKategori,
        datasets: [{
            label: 'Total Unit',
            data: unitKategori,
            backgroundColor: 'rgba(99,102,241,0.8)',
            borderRadius: 6,
            borderSkipped: false,
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false }, tooltip: tooltipCfg },
        scales: {
            x: { grid: { color: gridColor }, beginAtZero: true },
            y: { grid: { display: false }, ticks: { font: { size: 11 } } }
        }
    }
});
</script>
</body>
</html>
