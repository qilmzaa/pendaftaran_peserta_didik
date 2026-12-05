-- ============================================================
-- Database: db_ppdb
-- Aplikasi : Pendaftaran Peserta Didik Baru (PPDB)
-- Sekolah  : SMK PGRI 2 Ponorogo
-- Charset  : utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS `db_ppdb`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_general_ci;

USE `db_ppdb`;

-- ------------------------------------------------------------
-- Tabel: pendaftaran
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pendaftaran` (
  `id`             INT(11)      NOT NULL AUTO_INCREMENT,
  `nama_lengkap`   VARCHAR(100) NOT NULL,
  `nisn`           VARCHAR(10)  NOT NULL,
  `tempat_lahir`   VARCHAR(50)  NOT NULL,
  `tanggal_lahir`  DATE         NOT NULL,
  `jenis_kelamin`  VARCHAR(20)  NOT NULL,
  `alamat`         TEXT         NOT NULL,
  `asal_sekolah`   VARCHAR(100) NOT NULL,
  `no_hp`          VARCHAR(15)  NOT NULL,
  `jurusan`        VARCHAR(10)  NOT NULL,
  `tanggal_daftar` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_nisn` (`nisn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabel: admin (akun administrator panel PPDB)
-- Password disimpan sebagai hash password_hash() - BUKAN plaintext.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin` (
  `id`           INT(11)      NOT NULL AUTO_INCREMENT,
  `username`     VARCHAR(50)  NOT NULL,
  `password`     VARCHAR(255) NOT NULL,
  `nama`         VARCHAR(100) DEFAULT NULL,
  `dibuat_pada`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabel: pengaturan (kunci/nilai)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pengaturan` (
  `kunci`  VARCHAR(50)  NOT NULL,
  `nilai`  VARCHAR(255) NOT NULL,
  PRIMARY KEY (`kunci`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- SEED akun admin
--   username : admin
--   password : admin123   (disimpan sebagai hash password_hash(), aman diulang)
--   >>> GANTI PASSWORD DEFAULT INI SEGERA SETELAH MASUK <<<
-- ------------------------------------------------------------
INSERT IGNORE INTO `admin` (`username`, `password`, `nama`) VALUES
('admin', '$2y$10$TKIhIK/6n6a6yKHGxSFA7u9kK38mWIKR3S62INe0uXF1sz5XLNHRG', 'Administrator PPDB');

-- ------------------------------------------------------------
-- SEED pengaturan awal
-- ------------------------------------------------------------
INSERT IGNORE INTO `pengaturan` (`kunci`, `nilai`) VALUES
('status_pendaftaran', 'buka'),
('kuota', '120');
