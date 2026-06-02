-- ============================================================
-- PROJECT SAPRAS — Sistem Pengelolaan Aset Sarana & Prasarana
-- ============================================================

CREATE DATABASE IF NOT EXISTS `db_sapras`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `db_sapras`;

-- Tabel users
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id`         INT(11)      NOT NULL AUTO_INCREMENT,
  `nama`       VARCHAR(100) NOT NULL,
  `username`   VARCHAR(50)  NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `role`       ENUM('admin','petugas') NOT NULL DEFAULT 'petugas',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Akun default (admin123 / petugas123)
INSERT INTO `users` (nama, username, password, role) VALUES
('Administrator', 'admin',   SHA2('admin123',   256), 'admin'),
('Petugas TU',   'petugas', SHA2('petugas123', 256), 'petugas');

-- Tabel aset
DROP TABLE IF EXISTS `aset`;
CREATE TABLE `aset` (
  `id`              INT(11)      NOT NULL AUTO_INCREMENT,
  `kode_aset`       VARCHAR(30)  NOT NULL UNIQUE,
  `nama_aset`       VARCHAR(150) NOT NULL,
  `kategori`        ENUM(
                      'Furnitur',
                      'Elektronik',
                      'Alat Tulis & Kantor',
                      'Peralatan Olahraga',
                      'Peralatan Laboratorium',
                      'Peralatan Kebersihan',
                      'Lainnya'
                    ) NOT NULL DEFAULT 'Lainnya',
  `jumlah`          INT(11)      NOT NULL DEFAULT 1,
  `kondisi`         ENUM('Baik','Rusak Ringan','Rusak Berat') NOT NULL DEFAULT 'Baik',
  `lokasi_ruangan`  VARCHAR(100) NOT NULL,
  `tanggal_masuk`   DATE         NOT NULL,
  `keterangan`      TEXT         NULL,
  `created_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_kode`     (`kode_aset`),
  INDEX `idx_kategori` (`kategori`),
  INDEX `idx_kondisi`  (`kondisi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data contoh
INSERT INTO `aset`
  (kode_aset, nama_aset, kategori, jumlah, kondisi, lokasi_ruangan, tanggal_masuk, keterangan)
VALUES
  ('AST-2024-001','Meja Guru',              'Furnitur',               5,  'Baik',         'Ruang Guru',       '2024-01-10','Meja kayu jati solid'),
  ('AST-2024-002','Kursi Siswa',            'Furnitur',               40, 'Baik',         'Ruang Kelas 7A',   '2024-01-10','Kursi plastik standar'),
  ('AST-2024-003','Proyektor Epson EB-X51', 'Elektronik',             3,  'Baik',         'Ruang Multimedia', '2024-02-15','Resolusi XGA 3600 lumens'),
  ('AST-2024-004','Laptop Lenovo IdeaPad',  'Elektronik',             10, 'Baik',         'Lab Komputer',     '2024-02-20','RAM 8GB, SSD 256GB'),
  ('AST-2024-005','Papan Tulis Whiteboard', 'Alat Tulis & Kantor',    8,  'Baik',         'Ruang Kelas',      '2023-08-01','Ukuran 120x240 cm'),
  ('AST-2024-006','Printer Canon PIXMA',    'Elektronik',             2,  'Rusak Ringan', 'Ruang Tata Usaha', '2023-05-12','Perlu penggantian cartridge'),
  ('AST-2024-007','Lemari Arsip Besi',      'Furnitur',               4,  'Baik',         'Ruang Tata Usaha', '2022-11-30','4 pintu, kunci kombinasi'),
  ('AST-2024-008','Komputer All-in-One',    'Elektronik',             5,  'Rusak Ringan', 'Lab Komputer',     '2021-07-20','Layar retak, perlu perbaikan'),
  ('AST-2024-009','Meja Pingpong',          'Peralatan Olahraga',     1,  'Baik',         'Aula Olahraga',    '2023-03-17','Standar internasional'),
  ('AST-2024-010','Mikroskop Biologi',      'Peralatan Laboratorium', 12, 'Baik',         'Lab IPA',          '2023-09-05','Perbesaran 40x-1000x'),
  ('AST-2024-011','AC Split 1 PK',          'Elektronik',             6,  'Baik',         'Ruang Kelas',      '2024-03-01','Merek Daikin'),
  ('AST-2024-012','Kursi Lipat',            'Furnitur',               60, 'Rusak Ringan', 'Gudang',           '2020-06-15','Beberapa engsel longgar'),
  ('AST-2024-013','Mesin Fotokopi',         'Elektronik',             1,  'Rusak Berat',  'Ruang Tata Usaha', '2019-04-10','Mesin macet total'),
  ('AST-2024-014','Globe Dunia',            'Alat Tulis & Kantor',    5,  'Baik',         'Perpustakaan',     '2023-01-20','Diameter 30 cm'),
  ('AST-2024-015','Tangga Aluminium',       'Peralatan Kebersihan',   2,  'Baik',         'Gudang',           '2022-08-08','Tinggi 3 meter');

-- ============================================================
-- TAMBAHAN: Tabel login_log untuk monitoring login
-- ============================================================
CREATE TABLE IF NOT EXISTS `login_log` (
  `id`         INT(11)      NOT NULL AUTO_INCREMENT,
  `user_id`    INT(11)      NOT NULL,
  `username`   VARCHAR(50)  NOT NULL,
  `nama`       VARCHAR(100) NOT NULL,
  `role`       VARCHAR(20)  NOT NULL,
  `ip_address` VARCHAR(45)  NOT NULL DEFAULT '-',
  `user_agent` TEXT         NULL,
  `status`     ENUM('berhasil','gagal') NOT NULL DEFAULT 'berhasil',
  `keterangan` VARCHAR(200) NULL,
  `waktu`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_waktu`   (`waktu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- CATATAN: Jika database sudah ada sebelumnya,
-- jalankan query ini saja di phpMyAdmin / mysql terminal:
-- ============================================================
-- CREATE TABLE IF NOT EXISTS `login_log` (
--   `id`         INT(11)      NOT NULL AUTO_INCREMENT,
--   `user_id`    INT(11)      NOT NULL,
--   `username`   VARCHAR(50)  NOT NULL,
--   `nama`       VARCHAR(100) NOT NULL,
--   `role`       VARCHAR(20)  NOT NULL,
--   `ip_address` VARCHAR(45)  NOT NULL DEFAULT '-',
--   `user_agent` TEXT         NULL,
--   `status`     ENUM('berhasil','gagal') NOT NULL DEFAULT 'berhasil',
--   `keterangan` VARCHAR(200) NULL,
--   `waktu`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
--   PRIMARY KEY (`id`)
-- ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
