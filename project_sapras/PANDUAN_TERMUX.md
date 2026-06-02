# 📱 PANDUAN MENJALANKAN PROJECT SAPRAS DI TERMUX
## Step by Step — Lengkap & Urut

---

## ✅ PERSIAPAN AWAL

### Aplikasi yang harus diinstall di HP:
1. **Termux** — dari F-Droid (bukan Play Store, versi Play Store sudah tidak diupdate)
   → https://f-droid.org/packages/com.termux/
2. **Browser** — Chrome / Firefox

### File yang sudah ada:
- `project_sapras.zip` → extract ke folder Download

---

## 🔧 TAHAP 1 — Install Paket (Lakukan Sekali Saja)

Buka Termux, jalankan satu per satu:

```bash
termux-setup-storage
```
> Izinkan akses storage saat muncul popup.

```bash
pkg update -y && pkg upgrade -y
```
> Tunggu sampai selesai (bisa 2-5 menit).

```bash
pkg install php mariadb unzip -y
```
> Tunggu sampai selesai.

---

## 🗄️ TAHAP 2 — Setup Database (Lakukan Sekali Saja)

### 2a. Inisialisasi MariaDB
```bash
mysql_install_db
```
> Tunggu sampai selesai. Hanya perlu dijalankan sekali.

### 2b. Jalankan MariaDB
```bash
mysqld_safe --datadir=$PREFIX/var/lib/mysql &
```
> Tunggu 5-10 detik sampai muncul:
> `mysqld_safe Starting mysqld daemon`
> Lalu tekan **Enter** untuk kembali ke prompt.

### 2c. Buat database
```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS db_sapras CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 2d. Import data ke database
```bash
mysql -u root db_sapras < /storage/emulated/0/Download/project_sapras/database.sql
```
> Jika tidak ada error = berhasil.

### 2e. Verifikasi import berhasil
```bash
mysql -u root -e "USE db_sapras; SHOW TABLES; SELECT COUNT(*) as jumlah_aset FROM aset;"
```
> Harus muncul tabel `aset` dan `users`, serta jumlah data aset (15 data contoh).

---

## 🚀 TAHAP 3 — Jalankan Project

### 3a. Masuk ke folder project
```bash
cd /storage/emulated/0/Download/project_sapras
```

### 3b. Jalankan PHP server
```bash
php -S 0.0.0.0:8080
```
> Harus muncul:
> `PHP Development Server started at http://0.0.0.0:8080`
> Jangan tutup Termux selama aplikasi dipakai!

---

## 🌐 TAHAP 4 — Buka di Browser

### Di HP yang sama (Termux):
```
http://localhost:8080/login.php
```

### Di HP/Laptop lain (WiFi sama):
Cari IP dulu — buka tab baru Termux:
```bash
ip addr show wlan0 | grep 'inet '
```
Lihat angka setelah `inet`, contoh: `192.168.1.5`

Lalu buka di browser perangkat lain:
```
http://192.168.1.5:8080/login.php
```

---

## 🔑 TAHAP 5 — Login

| Role    | Username  | Password    |
|---------|-----------|-------------|
| Admin   | `admin`   | `admin123`  |
| Petugas | `petugas` | `petugas123`|

---

## ♻️ SETIAP KALI BUKA TERMUX LAGI

Jalankan berurutan:

```bash
# 1. Jalankan MariaDB
mysqld_safe --datadir=$PREFIX/var/lib/mysql &
```
> Tunggu 5 detik, tekan Enter.

```bash
# 2. Masuk folder & jalankan server
cd /storage/emulated/0/Download/project_sapras && php -S 0.0.0.0:8080
```

---

## ❌ TROUBLESHOOTING

### Error: "No such file or directory" saat koneksi DB
```bash
# Pastikan MariaDB sudah jalan
mysqld_safe --datadir=$PREFIX/var/lib/mysql &
```

### Error: "Connection refused"
```bash
# Cek apakah MySQL sudah running
mysql -u root -e "SELECT 1;"
# Kalau error, jalankan lagi mysqld_safe
```

### Error: "Unknown database db_sapras"
```bash
# Ulangi import
mysql -u root -e "CREATE DATABASE IF NOT EXISTS db_sapras;"
mysql -u root db_sapras < /storage/emulated/0/Download/project_sapras/database.sql
```

### Error: "Address already in use" (port 8080 sudah dipakai)
```bash
# Ganti port
php -S 0.0.0.0:9090
# Lalu buka: http://localhost:9090/login.php
```

### PHP server mati sendiri (layar HP mati)
```bash
# Aktifkan wake lock agar Termux tidak mati
termux-wake-lock
```
> Jalankan ini sebelum `php -S ...`

### Folder project tidak ditemukan
```bash
# Cek lokasi file
ls /storage/emulated/0/Download/ | grep sapras
# Sesuaikan path cd-nya
```

---

## 📁 STRUKTUR FILE YANG BENAR

```
/storage/emulated/0/Download/project_sapras/
├── config/
│   └── database.php
├── css/
│   └── style.css
├── js/
│   └── script.js
├── login.php
├── index.php
├── proses.php
├── logout.php
├── export_pdf.php
├── export_csv.php
└── database.sql
```

---

*Project SAPRAS v2.0 — Sistem Pengelolaan Sarana & Prasarana*
