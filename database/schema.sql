-- ===================================================================
-- SIKAWARGA - Sistem Informasi Kas dan Pembayaran Warga
-- RT 10/RW 007 Perumahan Mega Regency Blok C (33 KK)
-- Database Schema
-- ===================================================================

CREATE DATABASE IF NOT EXISTS `sikawarga`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `sikawarga`;

-- -------------------------------------------------------------------
-- 1. Tabel: pengguna
-- Menyimpan akun pengurus (bendahara dan ketua RT)
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pengguna` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('bendahara', 'ketua_rt') NOT NULL,
    `nama_lengkap` VARCHAR(100) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------
-- 2. Tabel: warga
-- Menyimpan data 33 KK warga RT 10/RW 007 Blok C
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `warga` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nama` VARCHAR(100) NOT NULL,
    `alamat_rumah` VARCHAR(255) NOT NULL,
    `no_kontak` VARCHAR(30) NOT NULL,
    `aktif` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------
-- 3. Tabel: rekening_bendahara
-- Nomor rekening Bank atau akun DANA untuk transfer kas warga
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `rekening_bendahara` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `id_pengguna` INT NOT NULL,
    `jenis` ENUM('Bank', 'DANA') NOT NULL,
    `nama_bank` VARCHAR(50) NULL,
    `no_rekening` VARCHAR(50) NOT NULL,
    `atas_nama` VARCHAR(100) NOT NULL,
    `is_aktif` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_rekening_pengguna` 
        FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna`(`id`) 
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------
-- 4. Tabel: pemasukan
-- Data iuran kas bulanan warga.
-- Saldo kas TIDAK disimpan di tabel, namun dihitung dinamis:
-- Saldo = SUM(nominal pemasukan Terverifikasi) - SUM(nominal pengeluaran)
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pemasukan` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `id_warga` INT NULL,
    `nama_pengirim` VARCHAR(100) NULL,
    `alamat_pengirim` VARCHAR(150) NULL,
    `id_pengguna` INT NULL,
    `id_rekening` INT NULL,
    `nominal` DECIMAL(12,2) NOT NULL,
    `bulan_iuran` TINYINT NOT NULL COMMENT '1-12',
    `tahun_iuran` SMALLINT NOT NULL,
    `tanggal_bayar` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `metode_pembayaran` ENUM('DANA', 'Bank', 'Tunai') NOT NULL,
    `bukti_pembayaran` VARCHAR(255) NULL,
    `status` ENUM('Menunggu Verifikasi', 'Terverifikasi', 'Ditolak') NOT NULL DEFAULT 'Menunggu Verifikasi',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pemasukan_warga` 
        FOREIGN KEY (`id_warga`) REFERENCES `warga`(`id`) 
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_pemasukan_pengguna` 
        FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna`(`id`) 
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_pemasukan_rekening` 
        FOREIGN KEY (`id_rekening`) REFERENCES `rekening_bendahara`(`id`) 
        ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_pemasukan_periode_status` (`tahun_iuran`, `bulan_iuran`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------
-- 5. Tabel: pengeluaran
-- Pengeluaran operasional kas RT yang dicatat oleh bendahara
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pengeluaran` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `id_pengguna` INT NOT NULL,
    `tanggal` DATE NOT NULL,
    `nominal` DECIMAL(12,2) NOT NULL,
    `kategori` VARCHAR(100) NOT NULL,
    `keterangan` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pengeluaran_pengguna` 
        FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna`(`id`) 
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------
-- 6. Tabel: log_aktivitas
-- Audit trail aksi (verifikasi pembayaran, penolakan, pencatatan)
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `log_aktivitas` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `id_pemasukan` INT NULL,
    `id_pengguna` INT NULL,
    `aktivitas` TEXT NOT NULL,
    `keterangan` TEXT NULL,
    `waktu` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_log_pemasukan` 
        FOREIGN KEY (`id_pemasukan`) REFERENCES `pemasukan`(`id`) 
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_log_pengguna` 
        FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna`(`id`) 
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
