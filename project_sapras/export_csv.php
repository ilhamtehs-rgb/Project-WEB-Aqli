<?php
// ============================================================
// FILE   : export_csv.php — PROJECT SAPRAS
// ============================================================
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
require_once 'config/database.php';

$fKat = isset($_GET['kategori']) ? $koneksi->real_escape_string($_GET['kategori']) : '';
$fKnd = isset($_GET['kondisi'])  ? $koneksi->real_escape_string($_GET['kondisi'])  : '';

$where = "WHERE 1=1";
if ($fKat) $where .= " AND kategori='$fKat'";
if ($fKnd) $where .= " AND kondisi='$fKnd'";

$q = $koneksi->query(
    "SELECT kode_aset,nama_aset,kategori,jumlah,kondisi,
            lokasi_ruangan,tanggal_masuk,keterangan,created_at
     FROM aset $where ORDER BY kategori,nama_aset"
);

$namaFile = 'sapras_inventaris_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $namaFile . '"');
header('Pragma: no-cache');
header('Expires: 0');

// BOM untuk Excel UTF-8
echo "\xEF\xBB\xBF";

$out = fopen('php://output', 'w');
fputcsv($out, ['No','Kode Aset','Nama Aset','Kategori','Jumlah',
               'Kondisi','Lokasi Ruangan','Tanggal Masuk','Keterangan','Tanggal Input']);

$no = 1;
while ($r = $q->fetch_assoc()) {
    fputcsv($out, [
        $no++, $r['kode_aset'], $r['nama_aset'], $r['kategori'],
        $r['jumlah'], $r['kondisi'], $r['lokasi_ruangan'],
        $r['tanggal_masuk'], $r['keterangan'], $r['created_at'],
    ]);
}
fclose($out);
exit;
