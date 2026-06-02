<?php
// ============================================================
// FILE   : proses.php — PROJECT SAPRAS
// FUNGSI : Handler CRUD (Tambah, Edit, Hapus)
// ============================================================
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }

require_once 'config/database.php';

$aksi = trim($_POST['aksi'] ?? '');

// ─── Helper ───────────────────────────────────────────────────
function bersihkan(string $data): string {
    global $koneksi;
    return $koneksi->real_escape_string(trim(stripslashes($data)));
}

function redirect(string $status, string $pesan, string $extra = ''): void {
    $url = 'index.php?status=' . urlencode($status) . '&pesan=' . urlencode($pesan);
    if ($extra) $url .= '&' . $extra;
    header('Location: ' . $url);
    exit;
}

$katValid = ['Furnitur','Elektronik','Alat Tulis & Kantor',
             'Peralatan Olahraga','Peralatan Laboratorium',
             'Peralatan Kebersihan','Lainnya'];
$kndValid = ['Baik','Rusak Ringan','Rusak Berat'];

function validasi(array $d): array {
    global $katValid, $kndValid;
    $err = [];
    if (empty(trim($d['kode_aset'])))     $err[] = 'Kode Aset tidak boleh kosong.';
    elseif (strlen(trim($d['kode_aset'])) > 30) $err[] = 'Kode Aset maks. 30 karakter.';
    if (empty(trim($d['nama_aset'])))     $err[] = 'Nama Aset tidak boleh kosong.';
    if (!in_array($d['kategori'], $katValid)) $err[] = 'Kategori tidak valid.';
    $jml = (int)($d['jumlah'] ?? 0);
    if ($jml < 1 || $jml > 9999)         $err[] = 'Jumlah harus 1–9999.';
    if (!in_array($d['kondisi'], $kndValid))  $err[] = 'Kondisi tidak valid.';
    if (empty(trim($d['lokasi_ruangan'])))$err[] = 'Lokasi Ruangan tidak boleh kosong.';
    if (empty($d['tanggal_masuk']))       $err[] = 'Tanggal Masuk tidak boleh kosong.';
    elseif (strtotime($d['tanggal_masuk']) > strtotime(date('Y-m-d'))) $err[] = 'Tanggal tidak boleh melebihi hari ini.';
    return $err;
}

// ============================================================
// TAMBAH
// ============================================================
if ($aksi === 'tambah') {
    $raw = [
        'kode_aset'      => $_POST['kode_aset']     ?? '',
        'nama_aset'      => $_POST['nama_aset']      ?? '',
        'kategori'       => $_POST['kategori']       ?? '',
        'jumlah'         => $_POST['jumlah']         ?? '0',
        'kondisi'        => $_POST['kondisi']        ?? '',
        'lokasi_ruangan' => $_POST['lokasi_ruangan'] ?? '',
        'tanggal_masuk'  => $_POST['tanggal_masuk']  ?? '',
        'keterangan'     => $_POST['keterangan']     ?? '',
    ];
    $errors = validasi($raw);
    if ($errors) redirect('error', implode(' | ', $errors), 'form=tambah');

    $kode = bersihkan($raw['kode_aset']);
    $cek  = $koneksi->query("SELECT id FROM aset WHERE kode_aset='$kode' LIMIT 1");
    if ($cek && $cek->num_rows > 0)
        redirect('error', "Kode Aset \"$kode\" sudah terdaftar.", 'form=tambah');

    $nama    = bersihkan($raw['nama_aset']);
    $kat     = bersihkan($raw['kategori']);
    $jml     = (int)$raw['jumlah'];
    $knd     = bersihkan($raw['kondisi']);
    $lokasi  = bersihkan($raw['lokasi_ruangan']);
    $tgl     = bersihkan($raw['tanggal_masuk']);
    $ket     = bersihkan($raw['keterangan']);

    $sql = "INSERT INTO aset (kode_aset,nama_aset,kategori,jumlah,kondisi,lokasi_ruangan,tanggal_masuk,keterangan)
            VALUES ('$kode','$nama','$kat',$jml,'$knd','$lokasi','$tgl','$ket')";
    if ($koneksi->query($sql))
        redirect('sukses', "Aset \"$nama\" berhasil ditambahkan.");
    else
        redirect('error', 'Gagal menyimpan: ' . $koneksi->error, 'form=tambah');
}

// ============================================================
// EDIT
// ============================================================
if ($aksi === 'edit') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) redirect('error', 'ID tidak valid.');

    $raw = [
        'kode_aset'      => $_POST['kode_aset']     ?? '',
        'nama_aset'      => $_POST['nama_aset']      ?? '',
        'kategori'       => $_POST['kategori']       ?? '',
        'jumlah'         => $_POST['jumlah']         ?? '0',
        'kondisi'        => $_POST['kondisi']        ?? '',
        'lokasi_ruangan' => $_POST['lokasi_ruangan'] ?? '',
        'tanggal_masuk'  => $_POST['tanggal_masuk']  ?? '',
        'keterangan'     => $_POST['keterangan']     ?? '',
    ];
    $errors = validasi($raw);
    if ($errors) redirect('error', implode(' | ', $errors), "form=edit&id=$id");

    $cekId = $koneksi->query("SELECT id FROM aset WHERE id=$id LIMIT 1");
    if (!$cekId || $cekId->num_rows === 0) redirect('error', 'Data tidak ditemukan.');

    $kode = bersihkan($raw['kode_aset']);
    $cekKode = $koneksi->query("SELECT id FROM aset WHERE kode_aset='$kode' AND id!=$id LIMIT 1");
    if ($cekKode && $cekKode->num_rows > 0)
        redirect('error', "Kode Aset \"$kode\" sudah dipakai aset lain.", "form=edit&id=$id");

    $nama   = bersihkan($raw['nama_aset']);
    $kat    = bersihkan($raw['kategori']);
    $jml    = (int)$raw['jumlah'];
    $knd    = bersihkan($raw['kondisi']);
    $lokasi = bersihkan($raw['lokasi_ruangan']);
    $tgl    = bersihkan($raw['tanggal_masuk']);
    $ket    = bersihkan($raw['keterangan']);

    $sql = "UPDATE aset SET
                kode_aset='$kode', nama_aset='$nama', kategori='$kat',
                jumlah=$jml, kondisi='$knd', lokasi_ruangan='$lokasi',
                tanggal_masuk='$tgl', keterangan='$ket'
            WHERE id=$id";
    if ($koneksi->query($sql))
        redirect('sukses', "Data \"$nama\" berhasil diperbarui.");
    else
        redirect('error', 'Gagal memperbarui: ' . $koneksi->error, "form=edit&id=$id");
}

// ============================================================
// HAPUS
// ============================================================
if ($aksi === 'hapus') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) redirect('error', 'ID tidak valid.');

    $q = $koneksi->query("SELECT nama_aset FROM aset WHERE id=$id LIMIT 1");
    if (!$q || $q->num_rows === 0) redirect('error', 'Aset tidak ditemukan.');
    $nama = $q->fetch_assoc()['nama_aset'];

    if ($koneksi->query("DELETE FROM aset WHERE id=$id"))
        redirect('sukses', "Aset \"$nama\" berhasil dihapus.");
    else
        redirect('error', 'Gagal menghapus: ' . $koneksi->error);
}

redirect('error', 'Permintaan tidak dikenali.');
