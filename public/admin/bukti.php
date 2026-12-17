<?php
/**
 * SIKAWARGA - Penampil Bukti Pembayaran Aman
 * Hanya dapat diakses oleh pengguna yang sudah login (Bendahara / Ketua RT)
 */

require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/auth.php';

// Wajib login sebagai Bendahara atau Ketua RT (pemeriksaan terpusat di app/auth.php)
requireRoleOrForbid(['bendahara', 'ketua_rt'], 'Akses ditolak. Silakan login terlebih dahulu.');

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(404);
    die('ID bukti tidak valid.');
}

$pdo = getDbConnection();
$stmt = $pdo->prepare("SELECT bukti_pembayaran FROM pemasukan WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();

if (!$row || empty($row['bukti_pembayaran'])) {
    http_response_code(404);
    die('Bukti pembayaran tidak ditemukan.');
}

// Sanitasi nama file demi keamanan
$fileName = basename($row['bukti_pembayaran']);
$filePath = UPLOAD_DIR . $fileName;

if (!file_exists($filePath)) {
    // Jika file fisik belum ada (misal data dummy seed), kirim placeholder SVG informatif
    header('Content-Type: image/svg+xml');
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="600" height="400" viewBox="0 0 600 400">
      <rect width="600" height="400" fill="#F3F4F6"/>
      <rect x="20" y="20" width="560" height="360" rx="12" fill="#FFFFFF" stroke="#E5E7EB" stroke-width="2"/>
      <circle cx="300" cy="160" r="40" fill="#E6F4F3"/>
      <path d="M290 160h20m-10-10v20" stroke="#14746F" stroke-width="3" stroke-linecap="round"/>
      <text x="300" y="240" font-family="Inter, sans-serif" font-size="18" font-weight="bold" fill="#1F2937" text-anchor="middle">Pratinjau Bukti Pembayaran</text>
      <text x="300" y="270" font-family="Inter, sans-serif" font-size="14" fill="#6B7280" text-anchor="middle">Nama File: ' . htmlspecialchars($fileName) . '</text>
      <text x="300" y="300" font-family="Inter, sans-serif" font-size="12" fill="#9CA3AF" text-anchor="middle">Unggahan baru akan tersimpan di folder uploads/ sistem.</text>
    </svg>';
    exit;
}

$ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
$mimeMap = [
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'webp' => 'image/webp',
    'pdf'  => 'application/pdf'
];

$contentType = $mimeMap[$ext] ?? 'application/octet-stream';

header('Content-Type: ' . $contentType);
header('Content-Length: ' . filesize($filePath));
header('Content-Disposition: inline; filename="' . $fileName . '"');
header('Cache-Control: private, max-age=86400');

readfile($filePath);
exit;
