<?php
/**
 * SIKAWARGA - File Helper Fungsi Umum
 * RT 10/RW 007 Perumahan Mega Regency Blok C
 */

/**
 * Escape string untuk mencegah XSS
 */
function e(?string $string): string {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Format angka ke format mata uang Rupiah
 */
function formatRupiah($nominal, bool $withPrefix = true): string {
    $num = (float) $nominal;
    $formatted = number_format($num, 0, ',', '.');
    return $withPrefix ? 'Rp ' . $formatted : $formatted;
}

/**
 * Nama bulan dalam Bahasa Indonesia
 */
function getNamaBulan(int $bulan): string {
    $daftarBulan = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember'
    ];

    return $daftarBulan[$bulan] ?? 'Bulan ' . $bulan;
}

/**
 * Format tanggal standar Indonesia (contoh: 14 Oktober 2026 atau 14 Okt 2026, 09:30)
 */
function formatTanggal(?string $dateString, bool $withTime = false): string {
    if (!$dateString) {
        return '-';
    }

    $timestamp = strtotime($dateString);
    if (!$timestamp) {
        return $dateString;
    }

    $hari  = date('d', $timestamp);
    $bulan = (int) date('m', $timestamp);
    $tahun = date('Y', $timestamp);

    $hasil = $hari . ' ' . getNamaBulan($bulan) . ' ' . $tahun;
    if ($withTime) {
        $hasil .= ' ' . date('H:i', $timestamp) . ' WIB';
    }

    return $hasil;
}

/**
 * Render komponen HTML Badge Status Pembayaran
 */
function renderBadgeStatus(string $status): string {
    switch ($status) {
        case 'Terverifikasi':
            return '<span class="badge badge-success"><span class="badge-dot"></span> Terverifikasi</span>';
        case 'Menunggu Verifikasi':
            return '<span class="badge badge-warning"><span class="badge-dot"></span> Menunggu Verifikasi</span>';
        case 'Ditolak':
            return '<span class="badge badge-danger"><span class="badge-dot"></span> Ditolak</span>';
        default:
            return '<span class="badge badge-secondary">' . e($status) . '</span>';
    }
}

/**
 * Render komponen HTML Badge Metode Pembayaran
 */
function renderBadgeMetode(string $metode): string {
    switch ($metode) {
        case 'DANA':
            return '<span class="badge badge-dana"><svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8z"/></svg> DANA</span>';
        case 'Bank':
            return '<span class="badge badge-bank"><svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M4 10h3v7H4zm6 0h3v7h-3zm6 0h3v7h-3zM2 22h19v-3H2zm10-20L2 6v2h19V6z"/></svg> Transfer Bank</span>';
        case 'Tunai':
            return '<span class="badge badge-tunai"><svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M21 18v1c0 1.1-.9 2-2 2H5c-1.11 0-2-.9-2-2V5c0-1.1.89-2 2-2h14c1.1 0 2 .9 2 2v1h-9c-1.11 0-2 .9-2 2v8c0 1.1.89 2 2 2h9zm-9-2h10V8H12v8zm4-2.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/></svg> Tunai</span>';
        default:
            return '<span class="badge badge-secondary">' . e($metode) . '</span>';
    }
}

/**
 * Render komponen HTML Badge Peran/Role Pengguna
 */
function renderBadgeRole(string $role): string {
    if ($role === 'bendahara') {
        return '<span class="badge badge-primary">Bendahara RT</span>';
    } elseif ($role === 'ketua_rt') {
        return '<span class="badge badge-accent">Ketua RT 10</span>';
    }
    return '<span class="badge badge-secondary">' . e($role) . '</span>';
}

/**
 * Menghitung saldo kas dan ringkasan keuangan RT secara dinamis:
 * Saldo = SUM(nominal pemasukan Terverifikasi) - SUM(nominal pengeluaran)
 */
function hitungRingkasanKas(PDO $pdo): array {
    // Total pemasukan terverifikasi
    $stmtIn = $pdo->query("SELECT COALESCE(SUM(nominal), 0) AS total FROM pemasukan WHERE status = 'Terverifikasi'");
    $totalPemasukan = (float) $stmtIn->fetch()['total'];

    // Total nominal menunggu verifikasi
    $stmtPending = $pdo->query("SELECT COALESCE(SUM(nominal), 0) AS total, COUNT(*) AS jml FROM pemasukan WHERE status = 'Menunggu Verifikasi'");
    $pendingData = $stmtPending->fetch();
    $totalMenunggu = (float) $pendingData['total'];
    $jmlMenunggu = (int) $pendingData['jml'];

    // Total pengeluaran
    $stmtOut = $pdo->query("SELECT COALESCE(SUM(nominal), 0) AS total FROM pengeluaran");
    $totalPengeluaran = (float) $stmtOut->fetch()['total'];

    // Saldo kas berjalan
    $saldoKas = $totalPemasukan - $totalPengeluaran;

    // Total KK warga
    $stmtWarga = $pdo->query("SELECT COUNT(*) AS total FROM warga WHERE aktif = 1");
    $totalWarga = (int) $stmtWarga->fetch()['total'];

    return [
        'total_pemasukan'   => $totalPemasukan,
        'total_pengeluaran' => $totalPengeluaran,
        'saldo_kas'         => $saldoKas,
        'total_menunggu'    => $totalMenunggu,
        'jml_menunggu'      => $jmlMenunggu,
        'total_warga'       => $totalWarga
    ];
}

/**
 * Mengatur flash message (tipe: success, error, warning, info)
 */
function flashSet(string $type, string $message): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message
    ];
}

/**
 * Mengambil flash message dan menghapusnya dari session
 */
function flashGet(): ?array {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Menghasilkan token CSRF untuk form
 */
function csrfToken(): string {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validasi token CSRF dari form submit
 */
function verifyCsrfToken(?string $token): bool {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Redirect ke URL tertentu
 */
function redirect(string $url): void {
    header("Location: " . $url);
    exit;
}
