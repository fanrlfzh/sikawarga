<?php
/**
 * SIKAWARGA - Konfigurasi Aplikasi (Example Template)
 * Salin file ini menjadi app/config.php dan sesuaikan dengan lingkungan Anda.
 */

// Konfigurasi Database MySQL
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'sikawarga');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Konfigurasi Lingkungan RT
define('APP_NAME', 'SIKAWARGA');
define('APP_FULL_NAME', 'Sistem Informasi Kas dan Pembayaran Warga');
define('APP_RT_RW', 'RT 10 / RW 007');
define('APP_LINGKUNGAN', 'Perumahan Mega Regency Blok C');
define('APP_TOTAL_KK', 33);
define('NOMINAL_IURAN_DEFAULT', 50000); // Rp 50.000 / KK / bulan

// URL & Path Direktori
define('BASE_URL', 'http://localhost/sikawarga/public');
define('UPLOAD_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR);
define('UPLOAD_MAX_SIZE', 2 * 1024 * 1024); // 2 MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'pdf', 'webp']);

// Zona Waktu
date_default_timezone_set('Asia/Jakarta');

// Keamanan: jangan tampilkan galat ke pengguna (SEC-03); catat ke log server
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');

// Sesi: kedaluwarsa tidak aktif 30 menit, batas mutlak 8 jam (detik)
define('SESSION_IDLE_TIMEOUT', 30 * 60);
define('SESSION_MAX_LIFETIME', 8 * 60 * 60);
