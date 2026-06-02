<?php
// ============================================================
// FILE   : export_pdf.php — PROJECT SAPRAS
// FUNGSI : Cetak / Export data ke halaman print-ready (PDF)
// ============================================================
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
require_once 'config/database.php';

$fKat = isset($_GET['kategori']) ? $koneksi->real_escape_string($_GET['kategori']) : '';
$fKnd = isset($_GET['kondisi'])  ? $koneksi->real_escape_string($_GET['kondisi'])  : '';

$where = "WHERE 1=1";
if ($fKat) $where .= " AND kategori='$fKat'";
if ($fKnd) $where .= " AND kondisi='$fKnd'";

$q    = $koneksi->query("SELECT * FROM aset $where ORDER BY kategori, nama_aset");
$data = [];
while ($r = $q->fetch_assoc()) $data[] = $r;

$totalUnit = array_sum(array_column($data,'jumlah'));
$totalBaik = count(array_filter($data, fn($a) => $a['kondisi']==='Baik'));
$totalRR   = count(array_filter($data, fn($a) => $a['kondisi']==='Rusak Ringan'));
$totalRB   = count(array_filter($data, fn($a) => $a['kondisi']==='Rusak Berat'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan SAPRAS — <?= date('d/m/Y') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Plus Jakarta Sans',sans-serif;font-size:11px;color:#1e293b;background:#fff;padding:20px}
        .no-print{margin-bottom:16px;display:flex;gap:10px}
        @media print{.no-print{display:none!important}}
        .btn-p{padding:8px 20px;border-radius:8px;border:none;cursor:pointer;font-family:inherit;font-size:12px;font-weight:600}
        .btn-p.primary{background:#1e3a5f;color:#fff}
        .btn-p.secondary{background:#f1f5f9;color:#475569}

        .lap-header{display:flex;align-items:center;gap:16px;border-bottom:3px solid #1e3a5f;padding-bottom:12px;margin-bottom:16px}
        .lap-logo{width:56px;height:56px;border-radius:12px;background:#1e3a5f;display:flex;align-items:center;justify-content:center;flex-shrink:0}
        .lap-judul{font-size:15px;font-weight:700;color:#1e3a5f}
        .lap-sub{font-size:10px;color:#64748b;margin-top:2px}
        .lap-meta{text-align:right;font-size:10px;color:#64748b;line-height:1.6;margin-left:auto}

        .stats-row{display:flex;gap:10px;margin-bottom:14px}
        .stat-box{flex:1;border-radius:8px;padding:10px 12px;border-left:4px solid}
        .stat-box.navy{background:#eff6ff;border-color:#1e3a5f}
        .stat-box.green{background:#f0fdf4;border-color:#16a34a}
        .stat-box.yellow{background:#fffbeb;border-color:#d97706}
        .stat-box.red{background:#fff1f2;border-color:#dc2626}
        .stat-box .num{font-size:18px;font-weight:700}
        .stat-box .lbl{font-size:9px;color:#64748b;text-transform:uppercase;letter-spacing:.5px;margin-top:1px}

        .data-table{width:100%;border-collapse:collapse;font-size:10.5px}
        .data-table th{background:#1e3a5f;color:#fff;padding:7px 8px;text-align:left;font-weight:600;font-size:9.5px;letter-spacing:.3px;text-transform:uppercase}
        .data-table th.c,.data-table td.c{text-align:center}
        .data-table td{padding:6px 8px;border-bottom:1px solid #e2e8f0;vertical-align:middle}
        .data-table tbody tr:nth-child(even) td{background:#f8fafc}

        .badge{display:inline-block;padding:2px 7px;border-radius:10px;font-size:9px;font-weight:700}
        .b-baik{background:#dcfce7;color:#15803d}
        .b-rr{background:#fef3c7;color:#b45309}
        .b-rb{background:#fee2e2;color:#b91c1c}
        .kode{font-family:monospace;font-size:10px;background:#f1f5f9;padding:2px 5px;border-radius:4px}

        .lap-footer{margin-top:20px;display:flex;justify-content:space-between;align-items:flex-end;font-size:10px;color:#64748b}
        .ttd-box{text-align:center}
        .ttd-line{width:160px;border-top:1px solid #1e3a5f;margin:40px auto 4px}
        .ttd-label{font-size:9px}
    </style>
</head>
<body>
<div class="no-print">
    <button class="btn-p primary" onclick="window.print()">🖨️ Cetak / Simpan PDF</button>
    <button class="btn-p secondary" onclick="history.back()">← Kembali</button>
</div>

<div class="lap-header">
    <div class="lap-logo">
        <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" width="40">
            <path d="M32 10L8 24v4h4v22h10V36h10v14h10V28h4v-4L32 10z" fill="#60a5fa"/>
            <circle cx="32" cy="20" r="4" fill="#f0f9ff"/>
        </svg>
    </div>
    <div>
        <div class="lap-judul">Project SAPRAS — Laporan Inventaris Aset</div>
        <div class="lap-sub">Sistem Pengelolaan Sarana &amp; Prasarana Sekolah
            <?php if ($fKat) echo " &nbsp;|&nbsp; Kategori: $fKat"; ?>
            <?php if ($fKnd) echo " &nbsp;|&nbsp; Kondisi: $fKnd"; ?>
        </div>
    </div>
    <div class="lap-meta">
        <div><strong>Tanggal:</strong> <?= date('d F Y') ?></div>
        <div><strong>Pukul:</strong> <?= date('H:i') ?> WIB</div>
        <div><strong>Oleh:</strong> <?= htmlspecialchars($_SESSION['user_nama']) ?></div>
    </div>
</div>

<div class="stats-row">
    <div class="stat-box navy"><div class="num"><?= count($data) ?></div><div class="lbl">Jenis Aset</div></div>
    <div class="stat-box navy"><div class="num"><?= number_format($totalUnit) ?></div><div class="lbl">Total Unit</div></div>
    <div class="stat-box green"><div class="num"><?= $totalBaik ?></div><div class="lbl">Kondisi Baik</div></div>
    <div class="stat-box yellow"><div class="num"><?= $totalRR ?></div><div class="lbl">Rusak Ringan</div></div>
    <div class="stat-box red"><div class="num"><?= $totalRB ?></div><div class="lbl">Rusak Berat</div></div>
</div>

<table class="data-table">
    <thead>
        <tr>
            <th style="width:30px" class="c">No</th>
            <th style="width:110px">Kode Aset</th>
            <th>Nama Aset</th>
            <th style="width:120px">Kategori</th>
            <th style="width:42px" class="c">Jml</th>
            <th style="width:90px" class="c">Kondisi</th>
            <th style="width:120px">Lokasi</th>
            <th style="width:75px" class="c">Tgl Masuk</th>
            <th>Keterangan</th>
        </tr>
    </thead>
    <tbody>
    <?php $no=1; foreach ($data as $a):
        $bc = ['Baik'=>'b-baik','Rusak Ringan'=>'b-rr','Rusak Berat'=>'b-rb'][$a['kondisi']] ?? '';
        $tgl = (new DateTime($a['tanggal_masuk']))->format('d/m/Y');
    ?>
    <tr>
        <td class="c"><?= $no++ ?></td>
        <td><span class="kode"><?= htmlspecialchars($a['kode_aset']) ?></span></td>
        <td><?= htmlspecialchars($a['nama_aset']) ?></td>
        <td><?= htmlspecialchars($a['kategori']) ?></td>
        <td class="c"><strong><?= number_format($a['jumlah']) ?></strong></td>
        <td class="c"><span class="badge <?= $bc ?>"><?= $a['kondisi'] ?></span></td>
        <td><?= htmlspecialchars($a['lokasi_ruangan']) ?></td>
        <td class="c"><?= $tgl ?></td>
        <td><?= htmlspecialchars($a['keterangan'] ?? '') ?></td>
    </tr>
    <?php endforeach; ?>
    <tr style="background:#f8fafc;font-weight:700">
        <td colspan="4" style="padding:7px 8px">TOTAL</td>
        <td class="c"><?= number_format($totalUnit) ?></td>
        <td colspan="4"></td>
    </tr>
    </tbody>
</table>

<div class="lap-footer">
    <div>
        <div>Dicetak otomatis oleh Sistem Project SAPRAS v2.0</div>
    </div>
    <div class="ttd-box">
        <div><?= date('d F Y') ?></div>
        <div class="ttd-line"></div>
        <div><?= htmlspecialchars($_SESSION['user_nama']) ?></div>
        <div class="ttd-label"><?= ucfirst($_SESSION['user_role']) ?></div>
    </div>
</div>
</body>
</html>
