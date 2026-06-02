<?php
// ============================================================
// FILE   : config/database.php
// PROJECT: SAPRAS — Sistem Pengelolaan Aset Sarana & Prasarana
// ============================================================

// Deteksi otomatis Termux vs XAMPP
$isTermux = file_exists('/data/data/com.termux')
         || str_contains(PHP_OS_FAMILY, 'Linux') && isset($_SERVER['DOCUMENT_ROOT'])
            && str_contains($_SERVER['DOCUMENT_ROOT'] ?? '', '/storage');

define('DB_HOST',    '127.0.0.1');   // pakai IP bukan 'localhost' — aman untuk keduanya
define('DB_PORT',    3306);
define('DB_USER',    'root');
define('DB_PASS',    '');            // kosongkan jika tidak ada password
define('DB_NAME',    'db_sapras');
define('DB_CHARSET', 'utf8mb4');

$koneksi = new mysqli();

// FIX: pakai real_connect dengan port eksplisit agar tidak pakai socket
$koneksi->real_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

if ($koneksi->connect_error) {
    $kode = $koneksi->connect_errno;
    $msg  = $koneksi->connect_error;

    $panduan = 'Terjadi kesalahan koneksi database.';
    if (str_contains($msg, 'No such file') || str_contains($msg, 'Connection refused')) {
        $panduan = 'MySQL/MariaDB belum berjalan.<br>
            <strong>Termux:</strong> jalankan <code>mysqld_safe --datadir=$PREFIX/var/lib/mysql &</code><br>
            <strong>XAMPP:</strong> klik Start pada MySQL di Control Panel.';
    } elseif (str_contains($msg, 'Access denied')) {
        $panduan = 'Username/password salah. Periksa <code>config/database.php</code>.';
    } elseif (str_contains($msg, 'Unknown database')) {
        $panduan = 'Database <b>db_sapras</b> belum ada. Import dulu file <code>database.sql</code>.';
    }

    die('<div style="font-family:sans-serif;max-width:600px;margin:40px auto;padding:24px;
            background:#fff8f8;border-left:5px solid #dc2626;border-radius:8px;">
        <h3 style="color:#dc2626;margin:0 0 10px">⚠ Koneksi Database Gagal</h3>
        <p>' . $panduan . '</p>
        <hr style="margin:12px 0;border-color:#fecaca">
        <small style="color:#888">Error #' . $kode . ': ' . htmlspecialchars($msg) . '</small>
        </div>');
}

$koneksi->set_charset(DB_CHARSET);
date_default_timezone_set('Asia/Jakarta');
