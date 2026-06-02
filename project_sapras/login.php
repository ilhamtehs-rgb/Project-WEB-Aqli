<?php
// ============================================================
// FILE   : login.php — PROJECT SAPRAS
// ============================================================
session_start();
if (isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'config/database.php';
    $username  = trim($_POST['username'] ?? '');
    $password  = trim($_POST['password'] ?? '');
    $ip        = $_SERVER['REMOTE_ADDR'] ?? '-';
    $ua        = $koneksi->real_escape_string($_SERVER['HTTP_USER_AGENT'] ?? '-');

    if (empty($username) || empty($password)) {
        $error = 'Username dan password tidak boleh kosong.';
    } else {
        $u    = $koneksi->real_escape_string($username);
        $hash = hash('sha256', $password);
        $q    = $koneksi->query(
            "SELECT id, nama, username, role FROM users
             WHERE username='$u' AND password='$hash' LIMIT 1"
        );
        if ($q && $q->num_rows > 0) {
            $user = $q->fetch_assoc();
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_nama'] = $user['nama'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['username']  = $user['username'];
            // Catat login berhasil
            $uid  = (int)$user['id'];
            $nama = $koneksi->real_escape_string($user['nama']);
            $role = $koneksi->real_escape_string($user['role']);
            $koneksi->query("INSERT INTO login_log (user_id,username,nama,role,ip_address,user_agent,status)
                             VALUES ($uid,'$u','$nama','$role','$ip','$ua','berhasil')");
            header('Location: index.php');
            exit;
        } else {
            // Catat login gagal
            $koneksi->query("INSERT INTO login_log (user_id,username,nama,role,ip_address,user_agent,status,keterangan)
                             VALUES (0,'$u','-','-','$ip','$ua','gagal','Username atau password salah')");
            $error = 'Username atau password salah.';
        }
    }
}

// Konten halaman statis
$halamanAktif = $_GET['h'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php
        $titles = ['beranda'=>'Beranda','tentang'=>'Tentang','panduan'=>'Panduan'];
        echo isset($titles[$halamanAktif]) ? $titles[$halamanAktif].' — ' : '';
        ?>Project SAPRAS
    </title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        :root{--accent:#3b9fd4;--glass:rgba(255,255,255,0.13);--glass-border:rgba(255,255,255,0.28)}
        html,body{height:100%;font-family:'Sora',sans-serif}
        body{overflow-x:hidden}

        /* SCENE */
        .scene{position:fixed;inset:0;
            background:linear-gradient(180deg,#deeef8 0%,#c5e0f2 18%,#a8d0ee 35%,
                #8bbde6 50%,#5a9fc9 65%,#3a7fac 78%,#1e5a80 90%,#0f3554 100%);
            z-index:0}
        .sun{position:absolute;top:8%;left:50%;transform:translateX(-50%);
            width:90px;height:90px;border-radius:50%;
            background:radial-gradient(circle,#fff8e1 0%,#fffde7 40%,transparent 70%);
            box-shadow:0 0 60px 30px rgba(255,255,200,.5),0 0 120px 60px rgba(255,255,200,.2);
            animation:sunPulse 6s ease-in-out infinite}
        @keyframes sunPulse{
            0%,100%{box-shadow:0 0 60px 30px rgba(255,255,200,.5),0 0 120px 60px rgba(255,255,200,.2)}
            50%{box-shadow:0 0 80px 40px rgba(255,255,200,.6),0 0 150px 80px rgba(255,255,200,.25)}}
        .cloud{position:absolute;background:rgba(255,255,255,.55);border-radius:50px;filter:blur(6px)}
        .cloud::before,.cloud::after{content:'';position:absolute;background:inherit;border-radius:50%}
        .c1{width:180px;height:45px;top:12%;left:5%;animation:drift 28s linear infinite}
        .c1::before{width:80px;height:80px;top:-40px;left:20px}.c1::after{width:60px;height:60px;top:-30px;left:70px}
        .c2{width:220px;height:50px;top:18%;left:62%;animation:drift 36s linear infinite 8s;opacity:.7}
        .c2::before{width:90px;height:90px;top:-45px;left:30px}.c2::after{width:70px;height:70px;top:-35px;left:90px}
        .c3{width:140px;height:35px;top:8%;left:36%;animation:drift 22s linear infinite 4s;opacity:.5}
        .c3::before{width:60px;height:60px;top:-30px;left:15px}.c3::after{width:50px;height:50px;top:-25px;left:55px}
        @keyframes drift{0%{transform:translateX(0)}50%{transform:translateX(40px)}100%{transform:translateX(0)}}
        .bird{position:absolute;width:24px;height:8px;
            border-top:2px solid rgba(30,60,90,.5);border-left:2px solid rgba(30,60,90,.5);
            border-right:2px solid rgba(30,60,90,.5);border-radius:50% 50% 0 0;animation:fly linear infinite}
        .bird::before{content:'';position:absolute;right:-13px;top:-2px;width:13px;height:8px;
            border-top:2px solid rgba(30,60,90,.5);border-right:2px solid rgba(30,60,90,.5);border-radius:0 50% 0 0}
        .b1{top:14%;left:8%;animation-duration:22s}
        .b2{top:22%;left:22%;animation-duration:26s;animation-delay:3s;width:18px}
        .b3{top:8%;left:72%;animation-duration:19s;animation-delay:7s;width:20px}
        @keyframes fly{
            0%{transform:translateX(0) scaleY(1)}25%{transform:translateX(80px) scaleY(.7)}
            50%{transform:translateX(160px) scaleY(1)}75%{transform:translateX(80px) scaleY(.7)}
            100%{transform:translateX(0) scaleY(1)}}
        .mountains{position:absolute;bottom:0;left:0;right:0}
        .mountains svg{width:100%;display:block}
        .trees{position:absolute;bottom:0;left:0;right:0;height:38%;pointer-events:none}
        .trees svg{width:100%;height:100%}

        /* LAYOUT */
        .page{position:relative;z-index:10;min-height:100vh;display:flex;flex-direction:column}

        /* TOP NAV */
        .topnav{display:flex;justify-content:space-between;align-items:center;padding:1rem 2rem;
            background:rgba(0,0,0,0.12);backdrop-filter:blur(8px);
            border-bottom:1px solid rgba(255,255,255,0.1);}
        .topnav-brand{display:flex;align-items:center;gap:10px}
        .topnav-brand svg{width:34px;height:34px}
        .topnav-brand-name{font-size:.95rem;font-weight:700;color:#fff;letter-spacing:1px}
        .topnav-links{display:flex;align-items:center;gap:1.5rem}
        .topnav-links a{
            font-size:.8rem;font-weight:600;letter-spacing:1px;text-transform:uppercase;
            color:rgba(255,255,255,.7);text-decoration:none;padding:.3rem 0;
            border-bottom:2px solid transparent;transition:all .2s}
        .topnav-links a:hover{color:#fff}
        .topnav-links a.active{color:#fff;border-bottom-color:#fff}

        /* MAIN CONTENT AREA */
        .main-area{flex:1;display:flex;align-items:center;justify-content:center;
            padding:2rem 1.5rem 6rem}

        /* GLASS CARD — Login */
        .glass-card{
            width:100%;max-width:400px;
            background:var(--glass);
            backdrop-filter:blur(20px) saturate(1.4);
            -webkit-backdrop-filter:blur(20px) saturate(1.4);
            border:1px solid var(--glass-border);border-radius:24px;
            box-shadow:0 8px 32px rgba(0,0,0,.25),inset 0 1px 0 rgba(255,255,255,.3);
            padding:2.2rem 2rem 1.8rem;
            animation:cardIn .6s cubic-bezier(.34,1.56,.64,1) both}
        @keyframes cardIn{from{opacity:0;transform:translateY(30px) scale(.96)}to{opacity:1;transform:translateY(0) scale(1)}}

        /* CONTENT CARD — Beranda/Tentang/Panduan */
        .content-card{
            width:100%;max-width:760px;
            background:var(--glass);
            backdrop-filter:blur(20px) saturate(1.4);
            -webkit-backdrop-filter:blur(20px) saturate(1.4);
            border:1px solid var(--glass-border);border-radius:24px;
            box-shadow:0 8px 32px rgba(0,0,0,.25);
            padding:2.5rem 2.5rem 2rem;
            animation:cardIn .5s ease both}

        .card-logo{text-align:center;margin-bottom:.5rem}
        .card-logo svg{width:52px;height:52px}
        .card-title{text-align:center;font-size:1.45rem;font-weight:700;color:#fff;
            letter-spacing:1.5px;text-transform:uppercase;margin-bottom:.3rem;
            text-shadow:0 2px 8px rgba(0,0,0,.3)}
        .card-sub{text-align:center;font-size:.72rem;color:rgba(255,255,255,.55);
            letter-spacing:.5px;margin-bottom:1.5rem}

        /* FORM */
        .form-group{margin-bottom:.9rem;position:relative}
        .form-label{display:block;font-size:.72rem;font-weight:600;letter-spacing:1px;
            text-transform:uppercase;color:rgba(255,255,255,.7);margin-bottom:.4rem}
        .form-field{width:100%;padding:.72rem 1rem .72rem 2.6rem;
            background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.25);
            border-radius:10px;font-family:'Sora',sans-serif;font-size:.9rem;color:#fff;
            outline:none;transition:all .2s}
        .form-field::placeholder{color:rgba(255,255,255,.4)}
        .form-field:focus{background:rgba(255,255,255,.18);border-color:rgba(255,255,255,.55);
            box-shadow:0 0 0 3px rgba(255,255,255,.1)}
        .field-icon{position:absolute;left:12px;bottom:12px;color:rgba(255,255,255,.5);pointer-events:none}
        .toggle-pw{position:absolute;right:10px;bottom:10px;background:none;border:none;
            cursor:pointer;color:rgba(255,255,255,.5);padding:2px;display:flex;align-items:center;transition:color .2s}
        .toggle-pw:hover{color:rgba(255,255,255,.9)}
        .row-remember{display:flex;align-items:center;justify-content:space-between;margin:.5rem 0 1.1rem}
        .check-label{display:flex;align-items:center;gap:8px;font-size:.78rem;
            color:rgba(255,255,255,.7);cursor:pointer;user-select:none}
        .check-label input{display:none}
        .checkmark{width:16px;height:16px;border:1.5px solid rgba(255,255,255,.4);border-radius:4px;
            background:rgba(255,255,255,.08);display:flex;align-items:center;justify-content:center;
            flex-shrink:0;transition:all .2s}
        .check-label input:checked+.checkmark{background:var(--accent);border-color:var(--accent)}
        .check-label input:checked+.checkmark::after{content:'';width:8px;height:5px;
            border-left:2px solid #fff;border-bottom:2px solid #fff;transform:rotate(-45deg) translateY(-1px)}
        .btn-login{width:100%;padding:.82rem;background:rgba(255,255,255,.2);
            border:1px solid rgba(255,255,255,.4);border-radius:10px;
            font-family:'Sora',sans-serif;font-size:.9rem;font-weight:700;
            letter-spacing:1.5px;text-transform:uppercase;color:#fff;cursor:pointer;transition:all .25s}
        .btn-login:hover{background:rgba(255,255,255,.3);border-color:rgba(255,255,255,.6);
            transform:translateY(-2px);box-shadow:0 8px 20px rgba(0,0,0,.2)}
        .error-box{background:rgba(220,38,38,.2);border:1px solid rgba(252,165,165,.4);
            border-radius:10px;padding:.6rem 1rem;font-size:.8rem;color:#fecaca;
            display:flex;align-items:center;gap:8px;margin-bottom:.9rem;animation:shake .4s ease}
        @keyframes shake{0%,100%{transform:translateX(0)}25%{transform:translateX(-6px)}75%{transform:translateX(6px)}}
        .divider{display:flex;align-items:center;gap:10px;margin:.9rem 0;
            color:rgba(255,255,255,.3);font-size:.72rem}
        .divider::before,.divider::after{content:'';flex:1;height:1px;background:rgba(255,255,255,.2)}
        .row-register{text-align:center;font-size:.78rem;color:rgba(255,255,255,.55)}
        .row-register a{color:rgba(255,255,255,.9);font-weight:700;text-decoration:none}

        /* KONTEN HALAMAN STATIS */
        .content-title{font-size:1.6rem;font-weight:700;color:#fff;margin-bottom:.4rem;
            text-shadow:0 2px 8px rgba(0,0,0,.3)}
        .content-sub{font-size:.82rem;color:rgba(255,255,255,.6);margin-bottom:1.6rem;
            padding-bottom:1.2rem;border-bottom:1px solid rgba(255,255,255,.15)}
        .content-body{color:rgba(255,255,255,.85);line-height:1.8;font-size:.92rem}
        .content-body h3{font-size:1rem;font-weight:700;color:#fff;margin:1.4rem 0 .5rem;
            display:flex;align-items:center;gap:8px}
        .content-body p{margin-bottom:.8rem}
        .content-body ul{padding-left:1.2rem;margin-bottom:.8rem}
        .content-body ul li{margin-bottom:.4rem}
        .content-body .highlight-box{
            background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);
            border-radius:12px;padding:1rem 1.2rem;margin:1rem 0}
        .content-body .step{display:flex;gap:12px;margin-bottom:1rem;align-items:flex-start}
        .content-body .step-num{
            width:28px;height:28px;border-radius:50%;background:rgba(255,255,255,.2);
            color:#fff;font-weight:700;font-size:.82rem;display:flex;align-items:center;
            justify-content:center;flex-shrink:0;margin-top:1px}
        .content-body .step-text{flex:1}
        .content-body code{background:rgba(0,0,0,.25);padding:2px 7px;border-radius:5px;
            font-family:monospace;font-size:.85rem;color:#93c5fd}
        .btn-ke-login{
            display:inline-flex;align-items:center;gap:8px;margin-top:1.5rem;
            padding:.7rem 1.5rem;background:rgba(255,255,255,.2);
            border:1px solid rgba(255,255,255,.35);border-radius:10px;
            color:#fff;font-weight:600;font-size:.85rem;text-decoration:none;
            transition:all .2s}
        .btn-ke-login:hover{background:rgba(255,255,255,.3);transform:translateY(-1px)}

        /* FOOTER */
        .page-footer{
            position:relative;z-index:10;text-align:center;
            padding:1rem;font-size:.72rem;color:rgba(255,255,255,.4)}
    </style>
</head>
<body>
<!-- SCENE -->
<div class="scene">
    <div class="sun"></div>
    <div class="cloud c1"></div><div class="cloud c2"></div><div class="cloud c3"></div>
    <div class="bird b1"></div><div class="bird b2"></div><div class="bird b3"></div>
    <div class="mountains">
        <svg viewBox="0 0 1440 400" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
            <polygon points="0,400 0,280 180,160 320,240 480,130 620,220 780,100 920,200 1080,120 1220,210 1440,140 1440,400" fill="#3a7fac" opacity="0.6"/>
            <polygon points="0,400 0,320 120,230 260,300 400,200 540,280 700,160 840,250 1000,170 1150,260 1300,180 1440,240 1440,400" fill="#1e5a80"/>
            <polygon points="0,400 0,350 100,280 220,340 360,250 480,320 620,230 760,310 900,240 1040,320 1180,250 1320,330 1440,260 1440,400" fill="#0f3554"/>
        </svg>
    </div>
    <div class="trees">
        <svg viewBox="0 0 1440 300" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
            <g fill="#081b2e">
                <polygon points="30,300 50,180 70,300"/><polygon points="20,300 50,140 80,300"/><rect x="46" y="240" width="8" height="60"/>
                <polygon points="90,300 115,190 140,300"/><polygon points="78,300 115,150 152,300"/><rect x="111" y="250" width="8" height="50"/>
                <polygon points="155,300 175,200 195,300"/><polygon points="145,300 175,165 205,300"/><rect x="171" y="255" width="8" height="45"/>
                <polygon points="1270,300 1295,185 1320,300"/><polygon points="1258,300 1295,145 1332,300"/><rect x="1291" y="248" width="8" height="52"/>
                <polygon points="1330,300 1360,175 1390,300"/><polygon points="1316,300 1360,130 1404,300"/><rect x="1356" y="244" width="8" height="56"/>
                <polygon points="1390,300 1415,188 1440,300"/><polygon points="1378,300 1415,150 1445,300"/><rect x="1411" y="250" width="8" height="50"/>
            </g>
            <rect x="0" y="290" width="1440" height="20" fill="#050f1a"/>
        </svg>
    </div>
</div>

<div class="page">
    <!-- TOP NAV -->
    <nav class="topnav">
        <div class="topnav-brand">
            <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect width="64" height="64" rx="14" fill="rgba(255,255,255,0.15)"/>
                <path d="M32 10L8 24v4h4v22h10V36h10v14h10V28h4v-4L32 10z" fill="#60a5fa"/>
                <path d="M26 36h12v14H26z" fill="rgba(255,255,255,0.3)"/>
                <circle cx="32" cy="20" r="4" fill="#fff"/>
            </svg>
            <span class="topnav-brand-name">PROJECT SAPRAS</span>
        </div>
        <div class="topnav-links">
            <a href="login.php?h=beranda" class="<?= $halamanAktif==='beranda'?'active':'' ?>">Beranda</a>
            <a href="login.php?h=tentang"  class="<?= $halamanAktif==='tentang' ?'active':'' ?>">Tentang</a>
            <a href="login.php?h=panduan"  class="<?= $halamanAktif==='panduan' ?'active':'' ?>">Panduan</a>
            <a href="login.php"            class="<?= $halamanAktif===''         ?'active':'' ?>">Login</a>
        </div>
    </nav>

    <!-- MAIN AREA -->
    <div class="main-area">

    <?php if ($halamanAktif === 'beranda'): ?>
    <!-- ===== BERANDA ===== -->
    <div class="content-card">
        <div class="content-title">🏫 Selamat Datang di Project SAPRAS</div>
        <div class="content-sub">Sistem Pengelolaan Sarana &amp; Prasarana Sekolah — Versi 2.0</div>
        <div class="content-body">
            <p>
                <strong>Project SAPRAS</strong> adalah sistem informasi berbasis web yang dirancang
                untuk membantu sekolah dalam mengelola data inventaris sarana dan prasarana secara
                digital, terstruktur, dan efisien.
            </p>
            <div class="highlight-box">
                <h3>✨ Apa yang bisa dilakukan?</h3>
                <ul>
                    <li>📋 Mencatat seluruh aset sekolah secara terpusat</li>
                    <li>🔍 Mencari dan memfilter data aset dengan cepat</li>
                    <li>📊 Melihat kondisi aset secara real-time (Baik / Rusak Ringan / Rusak Berat)</li>
                    <li>🖨️ Mencetak laporan inventaris resmi dalam format PDF</li>
                    <li>📥 Mengekspor data ke format CSV untuk diolah di Excel</li>
                    <li>🕐 Memantau riwayat login pengguna sistem</li>
                </ul>
            </div>
            <h3>🏛️ Digunakan oleh</h3>
            <p>Bagian Tata Usaha sekolah, khususnya petugas dan admin yang bertanggung jawab
            atas pengelolaan inventaris sarana dan prasarana.</p>
            <a href="login.php" class="btn-ke-login">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                Masuk ke Sistem
            </a>
        </div>
    </div>

    <?php elseif ($halamanAktif === 'tentang'): ?>
    <!-- ===== TENTANG ===== -->
    <div class="content-card">
        <div class="content-title">ℹ️ Tentang Project SAPRAS</div>
        <div class="content-sub">Informasi sistem dan pengembang</div>
        <div class="content-body">
            <div class="highlight-box">
                <h3>📌 Identitas Sistem</h3>
                <ul>
                    <li><strong>Nama Sistem:</strong> Project SAPRAS</li>
                    <li><strong>Kepanjangan:</strong> Sistem Pengelolaan Sarana &amp; Prasarana</li>
                    <li><strong>Versi:</strong> 2.0</li>
                    <li><strong>Platform:</strong> PHP &amp; MySQL (berbasis web)</li>
                    <li><strong>Dibuat untuk:</strong> Final Project — Pemrograman Web</li>
                </ul>
            </div>
            <h3>🎯 Tujuan Sistem</h3>
            <p>
                Menggantikan pencatatan inventaris manual yang rentan terhadap kesalahan dan
                kehilangan data, dengan sistem digital yang terstruktur, mudah diakses, dan
                dapat dicetak kapan saja.
            </p>
            <h3>⚙️ Teknologi yang Digunakan</h3>
            <ul>
                <li><strong>Backend:</strong> PHP 8 (tanpa framework)</li>
                <li><strong>Database:</strong> MySQL / MariaDB</li>
                <li><strong>Frontend:</strong> HTML5, CSS3 (Glassmorphism), Vanilla JavaScript</li>
                <li><strong>Server lokal:</strong> XAMPP / Termux + MariaDB</li>
            </ul>
            <h3>🔐 Keamanan</h3>
            <ul>
                <li>Password di-hash menggunakan SHA-256</li>
                <li>Session regenerate setelah login</li>
                <li>Validasi input di sisi server dan client</li>
                <li>Log aktivitas login tercatat otomatis</li>
            </ul>
            <a href="login.php" class="btn-ke-login">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                Masuk ke Sistem
            </a>
        </div>
    </div>

    <?php elseif ($halamanAktif === 'panduan'): ?>
    <!-- ===== PANDUAN ===== -->
    <div class="content-card">
        <div class="content-title">📖 Panduan Penggunaan</div>
        <div class="content-sub">Cara menggunakan Project SAPRAS dengan benar</div>
        <div class="content-body">
            <h3>🔑 Cara Login</h3>
            <div class="step">
                <div class="step-num">1</div>
                <div class="step-text">Klik menu <strong>Login</strong> di navigasi atas, atau klik tombol "Masuk ke Sistem"</div>
            </div>
            <div class="step">
                <div class="step-num">2</div>
                <div class="step-text">Masukkan <strong>username</strong> dan <strong>password</strong> yang diberikan oleh admin</div>
            </div>
            <div class="step">
                <div class="step-num">3</div>
                <div class="step-text">Klik tombol <strong>Masuk</strong> — sistem akan mengarahkan ke dashboard utama</div>
            </div>

            <h3>📋 Mengelola Data Aset</h3>
            <div class="step">
                <div class="step-num">1</div>
                <div class="step-text"><strong>Tambah aset</strong> — klik tombol "+ Tambah Aset" di sudut kanan atas</div>
            </div>
            <div class="step">
                <div class="step-num">2</div>
                <div class="step-text"><strong>Edit aset</strong> — klik tombol "Edit" pada baris data yang ingin diubah</div>
            </div>
            <div class="step">
                <div class="step-num">3</div>
                <div class="step-text"><strong>Hapus aset</strong> — klik tombol "Hapus" lalu konfirmasi penghapusan</div>
            </div>
            <div class="step">
                <div class="step-num">4</div>
                <div class="step-text"><strong>Cari aset</strong> — gunakan kotak pencarian atau filter kategori/kondisi</div>
            </div>

            <h3>🖨️ Mencetak Laporan</h3>
            <div class="step">
                <div class="step-num">1</div>
                <div class="step-text">Klik menu <strong>Laporan PDF</strong> di navigasi atas dashboard</div>
            </div>
            <div class="step">
                <div class="step-num">2</div>
                <div class="step-text">Pilih filter jika perlu (kategori atau kondisi tertentu)</div>
            </div>
            <div class="step">
                <div class="step-num">3</div>
                <div class="step-text">Klik tombol <strong>"Cetak / Simpan PDF"</strong> — gunakan <code>Ctrl+P</code> atau fitur print browser</div>
            </div>

            <h3>🔐 Akun Default</h3>
            <div class="highlight-box">
                <ul>
                    <li>Admin &nbsp;→ username: <code>admin</code> &nbsp;/ password: <code>admin123</code></li>
                    <li>Petugas → username: <code>petugas</code> / password: <code>petugas123</code></li>
                </ul>
                <p style="margin-top:.6rem;font-size:.8rem;opacity:.7">⚠️ Segera ganti password setelah pertama kali login.</p>
            </div>
            <a href="login.php" class="btn-ke-login">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                Masuk ke Sistem
            </a>
        </div>
    </div>

    <?php else: ?>
    <!-- ===== FORM LOGIN ===== -->
    <div class="glass-card">
        <div class="card-logo">
            <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect width="64" height="64" rx="16" fill="rgba(255,255,255,0.15)"/>
                <path d="M32 10L8 24v4h4v22h10V36h10v14h10V28h4v-4L32 10z" fill="#60a5fa"/>
                <path d="M26 36h12v14H26z" fill="rgba(255,255,255,0.3)"/>
                <circle cx="32" cy="20" r="4" fill="#fff"/>
            </svg>
        </div>
        <h1 class="card-title">SAPRAS</h1>
        <p class="card-sub">Sistem Pengelolaan Sarana &amp; Prasarana</p>

        <?php if (!empty($error)): ?>
        <div class="error-box">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="login.php" onsubmit="return cekForm()">
            <div class="form-group">
                <label class="form-label" for="username">Username</label>
                <span class="field-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </span>
                <input type="text" id="username" name="username" class="form-field"
                       placeholder="Masukkan username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       autocomplete="username" autofocus>
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <span class="field-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                </span>
                <input type="password" id="password" name="password" class="form-field"
                       placeholder="Masukkan password" autocomplete="current-password">
                <button type="button" class="toggle-pw" onclick="togglePw()">
                    <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
            <div class="row-remember">
                <label class="check-label">
                    <input type="checkbox" name="remember">
                    <span class="checkmark"></span>Ingat Saya
                </label>
            </div>
            <button type="submit" class="btn-login">Masuk</button>
        </form>
        <div class="divider">atau</div>
        <div class="row-register">Belum punya akun? <a href="login.php?h=panduan">Lihat Panduan</a></div>
    </div>
    <?php endif; ?>

    </div><!-- /.main-area -->

    <div class="page-footer">&copy; <?= date('Y') ?> Project SAPRAS — Sistem Pengelolaan Sarana &amp; Prasarana</div>
</div>

<script>
function togglePw() {
    const pw = document.getElementById('password');
    const ico = document.getElementById('eyeIcon');
    if (!pw || !ico) return;
    if (pw.type === 'password') {
        pw.type = 'text';
        ico.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/>';
    } else {
        pw.type = 'password';
        ico.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
    }
}
function cekForm() {
    const u = document.getElementById('username')?.value.trim();
    const p = document.getElementById('password')?.value.trim();
    if (!u || !p) { alert('Username dan password harus diisi!'); return false; }
    return true;
}
</script>
</body>
</html>
