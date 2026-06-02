<?php
// ============================================================
// FILE   : index.php — PROJECT SAPRAS
// ============================================================
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

$userNama = $_SESSION['user_nama'] ?? 'Pengguna';
$userRole = $_SESSION['user_role'] ?? 'petugas';

require_once 'config/database.php';

$statusPesan = trim($_GET['status'] ?? '');
$pesanTeks   = htmlspecialchars(urldecode($_GET['pesan'] ?? ''));
$formMode    = trim($_GET['form']   ?? '');
$editId      = (int)($_GET['id']    ?? 0);

$tampilkanForm = false;
$modeEdit      = false;
$dataEdit      = null;

if ($formMode === 'tambah') {
    $tampilkanForm = true;
} elseif ($formMode === 'edit' && $editId > 0) {
    $qEdit = $koneksi->query("SELECT * FROM aset WHERE id=$editId LIMIT 1");
    if ($qEdit && $qEdit->num_rows > 0) {
        $dataEdit      = $qEdit->fetch_assoc();
        $tampilkanForm = true;
        $modeEdit      = true;
    }
}

$qAset      = $koneksi->query("SELECT * FROM aset ORDER BY created_at DESC");
$daftarAset = [];
if ($qAset) while ($row = $qAset->fetch_assoc()) $daftarAset[] = $row;
$totalAset  = count($daftarAset);

$totalBarang = $totalBaik = $totalRR = $totalRB = 0;
foreach ($daftarAset as $a) {
    $totalBarang += $a['jumlah'];
    if ($a['kondisi'] === 'Baik')         $totalBaik++;
    if ($a['kondisi'] === 'Rusak Ringan') $totalRR++;
    if ($a['kondisi'] === 'Rusak Berat')  $totalRB++;
}

$listKategori = ['Furnitur','Elektronik','Alat Tulis & Kantor',
                 'Peralatan Olahraga','Peralatan Laboratorium',
                 'Peralatan Kebersihan','Lainnya'];
$listKondisi  = ['Baik','Rusak Ringan','Rusak Berat'];

function h(string $key, array $data = []): string {
    return isset($data[$key]) ? htmlspecialchars($data[$key], ENT_QUOTES) : '';
}

$bulanInd = ['01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun',
             '07'=>'Jul','08'=>'Agt','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project SAPRAS — Sarana &amp; Prasarana</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/sidebar.css">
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
            <span>Dashboard</span>
        </div>
    </div>
    <div class="topbar-right">
        <span class="topbar-date">📅 <?= date('d F Y') ?></span>
        <button class="btn btn-primary btn-sm" onclick="bukaFormTambah()">+ Tambah Aset</button>
    </div>
</header>

<main class="page-content">

    <!-- ALERT -->
    <?php if ($statusPesan && $pesanTeks): ?>
    <div class="alert alert--<?= htmlspecialchars($statusPesan) ?>" id="alertPesan" role="alert">
        <span class="alert-icon">
            <?php if ($statusPesan === 'sukses'): ?>
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            <?php else: ?>
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <?php endif; ?>
        </span>
        <span class="alert-text"><?= $pesanTeks ?></span>
        <button class="alert-close" onclick="tutupAlert()">&times;</button>
    </div>
    <?php endif; ?>

    <!-- DASHBOARD CARDS -->
    <section class="section-dashboard">
        <h2 class="section-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
            Ringkasan Inventaris
        </h2>
        <div class="cards-grid">
            <article class="stat-card stat-card--navy">
                <div class="stat-card__icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                </div>
                <div class="stat-card__body">
                    <p class="stat-card__label">Total Jenis Aset</p>
                    <p class="stat-card__value"><?= $totalAset ?></p>
                    <p class="stat-card__sub"><?= number_format($totalBarang) ?> unit total</p>
                </div>
            </article>
            <article class="stat-card stat-card--baik">
                <div class="stat-card__icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
                <div class="stat-card__body">
                    <p class="stat-card__label">Kondisi Baik</p>
                    <p class="stat-card__value"><?= $totalBaik ?></p>
                    <p class="stat-card__sub"><?= $totalAset > 0 ? round(($totalBaik/$totalAset)*100) : 0 ?>% dari total</p>
                </div>
            </article>
            <article class="stat-card stat-card--rr">
                <div class="stat-card__icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                </div>
                <div class="stat-card__body">
                    <p class="stat-card__label">Rusak Ringan</p>
                    <p class="stat-card__value"><?= $totalRR ?></p>
                    <p class="stat-card__sub">Perlu perhatian segera</p>
                </div>
            </article>
            <article class="stat-card stat-card--rb">
                <div class="stat-card__icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                </div>
                <div class="stat-card__body">
                    <p class="stat-card__label">Rusak Berat</p>
                    <p class="stat-card__value"><?= $totalRB ?></p>
                    <p class="stat-card__sub">Perlu penanganan khusus</p>
                </div>
            </article>
        </div>
        <?php if ($totalAset > 0):
            $pctBaik = ($totalBaik/$totalAset)*100;
            $pctRR   = ($totalRR/$totalAset)*100;
            $pctRB   = ($totalRB/$totalAset)*100;
        ?>
        <div class="kondisi-progress-wrapper">
            <p class="kondisi-progress-label">Distribusi Kondisi Aset</p>
            <div class="kondisi-progress-bar">
                <?php if ($pctBaik > 0): ?>
                <div class="progress-seg progress-seg--baik" style="width:<?= $pctBaik ?>%"
                     title="Baik: <?= $totalBaik ?>">
                    <?php if ($pctBaik > 8): ?><?= round($pctBaik) ?>%<?php endif; ?>
                </div>
                <?php endif; ?>
                <?php if ($pctRR > 0): ?>
                <div class="progress-seg progress-seg--rr" style="width:<?= $pctRR ?>%"
                     title="Rusak Ringan: <?= $totalRR ?>">
                    <?php if ($pctRR > 8): ?><?= round($pctRR) ?>%<?php endif; ?>
                </div>
                <?php endif; ?>
                <?php if ($pctRB > 0): ?>
                <div class="progress-seg progress-seg--rb" style="width:<?= $pctRB ?>%"
                     title="Rusak Berat: <?= $totalRB ?>">
                    <?php if ($pctRB > 8): ?><?= round($pctRB) ?>%<?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="kondisi-progress-legend">
                <span class="legend-item"><span class="legend-dot legend-dot--baik"></span>Baik (<?= $totalBaik ?>)</span>
                <span class="legend-item"><span class="legend-dot legend-dot--rr"></span>Rusak Ringan (<?= $totalRR ?>)</span>
                <span class="legend-item"><span class="legend-dot legend-dot--rb"></span>Rusak Berat (<?= $totalRB ?>)</span>
            </div>
        </div>
        <?php endif; ?>
    </section>

    <!-- FORM TAMBAH / EDIT -->
    <section class="section-form <?= $tampilkanForm ? 'form-terbuka' : '' ?>" id="sectionForm">
        <div class="form-card" id="formCard">
            <div class="form-card__header">
                <h2 class="form-card__title">
                    <?= $modeEdit ? '✏️ Edit Data Aset' : '➕ Tambah Aset Baru' ?>
                </h2>
                <button class="btn-close-form" onclick="tutupForm()" title="Tutup">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <form action="proses.php" method="POST" id="formAset" novalidate>
                <input type="hidden" name="aksi" id="inputAksi" value="<?= $modeEdit ? 'edit' : 'tambah' ?>">
                <?php if ($modeEdit && $dataEdit): ?>
                <input type="hidden" name="id" value="<?= $dataEdit['id'] ?>">
                <?php endif; ?>
                <div class="form-grid">
                    <!-- Kode Aset -->
                    <div class="form-group">
                        <label for="kode_aset" class="form-label">Kode Aset <span class="required-mark">*</span></label>
                        <input type="text" id="kode_aset" name="kode_aset" class="form-input"
                               placeholder="cth: AST-2024-016" maxlength="30"
                               value="<?= $modeEdit ? h('kode_aset',$dataEdit) : '' ?>"
                               autocomplete="off" required>
                        <span class="form-hint">Kode unik, maks. 30 karakter</span>
                        <span class="form-error" id="err_kode_aset"></span>
                    </div>
                    <!-- Nama Aset -->
                    <div class="form-group">
                        <label for="nama_aset" class="form-label">Nama Aset <span class="required-mark">*</span></label>
                        <input type="text" id="nama_aset" name="nama_aset" class="form-input"
                               placeholder="cth: Proyektor Epson EB-X51" maxlength="150"
                               value="<?= $modeEdit ? h('nama_aset',$dataEdit) : '' ?>"
                               autocomplete="off" required>
                        <span class="form-error" id="err_nama_aset"></span>
                    </div>
                    <!-- Kategori -->
                    <div class="form-group">
                        <label for="kategori" class="form-label">Kategori <span class="required-mark">*</span></label>
                        <select id="kategori" name="kategori" class="form-select" required>
                            <option value="" disabled <?= !$modeEdit ? 'selected' : '' ?>>-- Pilih Kategori --</option>
                            <?php foreach ($listKategori as $k): ?>
                            <option value="<?= $k ?>" <?= ($modeEdit && $dataEdit['kategori']===$k)?'selected':'' ?>><?= $k ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="form-error" id="err_kategori"></span>
                    </div>
                    <!-- Jumlah -->
                    <div class="form-group">
                        <label for="jumlah" class="form-label">Jumlah (unit) <span class="required-mark">*</span></label>
                        <input type="number" id="jumlah" name="jumlah" class="form-input"
                               placeholder="cth: 10" min="1" max="9999"
                               value="<?= $modeEdit ? h('jumlah',$dataEdit) : '' ?>" required>
                        <span class="form-error" id="err_jumlah"></span>
                    </div>
                    <!-- Kondisi -->
                    <div class="form-group">
                        <label for="kondisi" class="form-label">Kondisi <span class="required-mark">*</span></label>
                        <select id="kondisi" name="kondisi" class="form-select" required>
                            <option value="" disabled <?= !$modeEdit ? 'selected' : '' ?>>-- Pilih Kondisi --</option>
                            <?php foreach ($listKondisi as $k): ?>
                            <option value="<?= $k ?>" <?= ($modeEdit && $dataEdit['kondisi']===$k)?'selected':'' ?>><?= $k ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="form-error" id="err_kondisi"></span>
                    </div>
                    <!-- Lokasi -->
                    <div class="form-group">
                        <label for="lokasi_ruangan" class="form-label">Lokasi Ruangan <span class="required-mark">*</span></label>
                        <input type="text" id="lokasi_ruangan" name="lokasi_ruangan" class="form-input"
                               placeholder="cth: Lab Komputer" maxlength="100"
                               value="<?= $modeEdit ? h('lokasi_ruangan',$dataEdit) : '' ?>"
                               autocomplete="off" required>
                        <span class="form-error" id="err_lokasi_ruangan"></span>
                    </div>
                    <!-- Tanggal -->
                    <div class="form-group">
                        <label for="tanggal_masuk" class="form-label">Tanggal Masuk <span class="required-mark">*</span></label>
                        <input type="date" id="tanggal_masuk" name="tanggal_masuk" class="form-input"
                               max="<?= date('Y-m-d') ?>"
                               value="<?= $modeEdit ? h('tanggal_masuk',$dataEdit) : '' ?>" required>
                        <span class="form-error" id="err_tanggal_masuk"></span>
                    </div>
                    <!-- Keterangan -->
                    <div class="form-group form-group--full">
                        <label for="keterangan" class="form-label">Keterangan <span class="optional-mark">(Opsional)</span></label>
                        <textarea id="keterangan" name="keterangan" class="form-textarea"
                                  rows="3" maxlength="500"
                                  placeholder="Catatan tambahan, riwayat, dll."><?= $modeEdit ? h('keterangan',$dataEdit) : '' ?></textarea>
                        <span class="form-hint">Maks. 500 karakter</span>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-ghost" onclick="tutupForm()">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitForm">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v14a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        <?= $modeEdit ? 'Simpan Perubahan' : 'Tambah Aset' ?>
                    </button>
                </div>
            </form>
        </div>
    </section>

    <!-- TABEL DATA -->
    <section class="section-tabel">
        <div class="tabel-header">
            <h2 class="section-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                Data Inventaris Aset
            </h2>
            <div class="tabel-toolbar">
                <!-- Search -->
                <div class="search-wrapper">
                    <svg class="search-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="search" id="inputSearch" class="form-input search-input"
                           placeholder="Cari nama, kode, lokasi..."
                           autocomplete="off">
                    <button class="search-clear" id="btnClearSearch" onclick="bersihkanSearch()" style="display:none">&times;</button>
                </div>
                <!-- Filter Kategori -->
                <select id="filterKategori" class="form-select form-select--sm" onchange="jalankanFilter()">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($listKategori as $k): ?>
                    <option value="<?= $k ?>"><?= $k ?></option>
                    <?php endforeach; ?>
                </select>
                <!-- Filter Kondisi -->
                <select id="filterKondisi" class="form-select form-select--sm" onchange="jalankanFilter()">
                    <option value="">Semua Kondisi</option>
                    <option value="Baik">Baik</option>
                    <option value="Rusak Ringan">Rusak Ringan</option>
                    <option value="Rusak Berat">Rusak Berat</option>
                </select>
                <!-- Export -->
                <a href="laporan_pdf.php" class="btn btn-ghost btn-sm">
                    🖨️ Laporan PDF
                </a>
                <a href="export_csv.php" class="btn btn-ghost btn-sm">
                    📊 CSV
                </a>
                <!-- Tambah -->
                <button class="btn btn-primary btn-sm" onclick="bukaFormTambah()">+ Tambah</button>
            </div>
        </div>

        <p class="tabel-info">
            Menampilkan <strong id="jmlTampil"><?= $totalAset ?></strong> dari <strong><?= $totalAset ?></strong> data
        </p>

        <div class="tabel-wrapper">
            <table class="data-table" id="tabelAset">
                <thead>
                    <tr>
                        <th class="col-no">No.</th>
                        <th class="col-kode">Kode Aset</th>
                        <th class="col-nama">Nama Aset</th>
                        <th class="col-kategori">Kategori</th>
                        <th class="col-jumlah">Jumlah</th>
                        <th class="col-kondisi">Kondisi</th>
                        <th class="col-lokasi">Lokasi Ruangan</th>
                        <th class="col-tanggal">Tgl. Masuk</th>
                        <th class="col-aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody id="bodyTabel">
                <?php if (empty($daftarAset)): ?>
                <tr>
                    <td colspan="9">
                        <div class="empty-state">
                            <p>Belum ada data aset.</p>
                            <button class="btn btn-primary btn-sm" onclick="bukaFormTambah()">Tambah Aset Pertama</button>
                        </div>
                    </td>
                </tr>
                <?php else: $no=1; foreach ($daftarAset as $aset):
                    $badgeClass = match($aset['kondisi']) {
                        'Baik'         => 'badge--baik',
                        'Rusak Ringan' => 'badge--rr',
                        'Rusak Berat'  => 'badge--rb',
                        default        => ''
                    };
                    $tglObj = new DateTime($aset['tanggal_masuk']);
                    $tglFmt = $tglObj->format('d') . ' ' . $bulanInd[$tglObj->format('m')] . ' ' . $tglObj->format('Y');
                    // FIX: data-kondisi dan data-kategori langsung dari PHP — tidak perlu JS set
                    $dataKondisi  = strtolower($aset['kondisi']);
                    $dataKategori = strtolower($aset['kategori']);
                    $searchable   = strtolower($aset['kode_aset'].' '.$aset['nama_aset'].' '.$aset['kategori'].' '.$aset['kondisi'].' '.$aset['lokasi_ruangan']);
                ?>
                <tr class="baris-aset"
                    data-searchable="<?= htmlspecialchars($searchable) ?>"
                    data-kondisi="<?= htmlspecialchars($dataKondisi) ?>"
                    data-kategori="<?= htmlspecialchars($dataKategori) ?>">
                    <td class="col-no td-center"><?= $no++ ?></td>
                    <td class="col-kode"><code class="kode-aset"><?= htmlspecialchars($aset['kode_aset']) ?></code></td>
                    <td class="col-nama">
                        <div class="nama-aset-wrapper">
                            <span class="nama-aset-text"><?= htmlspecialchars($aset['nama_aset']) ?></span>
                            <?php if ($aset['keterangan']): ?>
                            <span class="tooltip-trigger" title="<?= htmlspecialchars($aset['keterangan'],ENT_QUOTES) ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                            </span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="col-kategori"><span class="kategori-tag"><?= htmlspecialchars($aset['kategori']) ?></span></td>
                    <td class="col-jumlah td-center"><span class="jumlah-chip"><?= number_format($aset['jumlah']) ?></span></td>
                    <td class="col-kondisi td-center"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($aset['kondisi']) ?></span></td>
                    <td class="col-lokasi"><?= htmlspecialchars($aset['lokasi_ruangan']) ?></td>
                    <td class="col-tanggal td-center"><span class="tanggal-text"><?= $tglFmt ?></span></td>
                    <td class="col-aksi td-center">
                        <div class="aksi-wrapper">
                            <a href="index.php?form=edit&id=<?= $aset['id'] ?>#sectionForm"
                               class="btn-aksi btn-aksi--edit" title="Edit">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                Edit
                            </a>
                            <form action="proses.php" method="POST" class="form-hapus"
                                  onsubmit="return konfirmasiHapus(event,'<?= addslashes(htmlspecialchars($aset['nama_aset'])) ?>')">
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="id" value="<?= $aset['id'] ?>">
                                <button type="submit" class="btn-aksi btn-aksi--hapus" title="Hapus">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <div class="search-empty" id="searchEmpty" style="display:none">
            <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <p>Tidak ada aset yang cocok dengan pencarian.</p>
            <button class="btn btn-ghost btn-sm" onclick="bersihkanSearch()">Tampilkan Semua</button>
        </div>
    </section>

</main>

<footer class="site-footer">
    <div class="footer-inner container">
        <p class="footer-copy">&copy; <?= date('Y') ?> <strong>Project SAPRAS</strong> — Sistem Pengelolaan Sarana &amp; Prasarana</p>
        <p class="footer-meta">v2.0</p>
    </div>
</footer>

</div><!-- /.main-wrapper -->

<button class="scroll-top" id="scrollTop" onclick="window.scrollTo({top:0,behavior:'smooth'})">▲</button>

<script src="js/script.js"></script>
<script src="js/sidebar.js"></script>
<?php if ($tampilkanForm): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const s = document.getElementById('sectionForm');
    if (s) { s.classList.add('form-terbuka'); setTimeout(()=>s.scrollIntoView({behavior:'smooth',block:'start'}),150); }
});
</script>
<?php endif; ?>
</body>
</html>
