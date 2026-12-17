<?php
/**
 * SIKAWARGA - Modul Autentikasi & Otorisasi
 * RT 10/RW 007 Perumahan Mega Regency Blok C
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

/**
 * Inisialisasi session dengan konfigurasi aman
 */
function initSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        // Keamanan cookie session: httponly, SameSite, dan Secure otomatis bila HTTPS
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443');
        ini_set('session.use_only_cookies', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        enforceSessionExpiry();
    }
}

/**
 * Akhiri sesi bila tidak aktif terlalu lama atau melewati batas mutlak (memakai logged_in_at)
 */
function enforceSessionExpiry(): void {
    if (empty($_SESSION['user_id'])) {
        return;
    }
    $now      = time();
    $loggedIn = (int)($_SESSION['logged_in_at'] ?? 0);
    $last     = (int)($_SESSION['last_activity'] ?? $loggedIn);

    if ($loggedIn <= 0
        || ($now - $last) > SESSION_IDLE_TIMEOUT
        || ($now - $loggedIn) > SESSION_MAX_LIFETIME) {
        $_SESSION = [];
        flashSet('warning', 'Sesi Anda telah berakhir. Silakan masuk kembali.');
        return;
    }
    $_SESSION['last_activity'] = $now;
}

/**
 * Mencoba login pengguna dengan verifikasi password hash
 * 
 * @param string $username
 * @param string $password
 * @return array ['success' => bool, 'message' => string, 'user' => ?array]
 */
function attemptLogin(string $username, string $password): array {
    initSession();

    $username = trim($username);
    if (empty($username) || empty($password)) {
        return [
            'success' => false,
            'message' => 'Username dan password wajib diisi.',
            'user'    => null
        ];
    }

    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("SELECT id, username, password_hash, role, nama_lengkap FROM pengguna WHERE username = :username LIMIT 1");
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        if (!$user) {
            return [
                'success' => false,
                'message' => 'Username atau password tidak cocok.',
                'user'    => null
            ];
        }

        if (!password_verify($password, $user['password_hash'])) {
            return [
                'success' => false,
                'message' => 'Username atau password tidak cocok.',
                'user'    => null
            ];
        }

        // Regenerate session ID untuk mencegah session fixation
        session_regenerate_id(true);

        // Simpan data login ke session
        $_SESSION['user_id']      = $user['id'];
        $_SESSION['username']     = $user['username'];
        $_SESSION['role']         = $user['role'];
        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
        $_SESSION['logged_in_at'] = time();
        $_SESSION['last_activity'] = time();

        return [
            'success' => true,
            'message' => 'Login berhasil. Selamat datang, ' . $user['nama_lengkap'] . '!',
            'user'    => [
                'id'           => $user['id'],
                'username'     => $user['username'],
                'role'         => $user['role'],
                'nama_lengkap' => $user['nama_lengkap']
            ]
        ];
    } catch (PDOException $e) {
        error_log("Login error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Terjadi kesalahan sistem saat proses login.',
            'user'    => null
        ];
    }
}

/**
 * Mengecek apakah pengguna saat ini sudah login
 */
function isLoggedIn(): bool {
    initSession();
    return !empty($_SESSION['user_id']);
}

/**
 * Mendapatkan data pengguna yang sedang login
 */
function getCurrentUser(): ?array {
    initSession();
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'id'           => $_SESSION['user_id'] ?? null,
        'username'     => $_SESSION['username'] ?? '',
        'role'         => $_SESSION['role'] ?? '',
        'nama_lengkap' => $_SESSION['nama_lengkap'] ?? ''
    ];
}

/**
 * Mendapatkan role pengguna saat ini
 */
function getCurrentRole(): ?string {
    initSession();
    return $_SESSION['role'] ?? null;
}

/**
 * Cek apakah user adalah bendahara
 */
function isBendahara(): bool {
    return getCurrentRole() === 'bendahara';
}

/**
 * Cek apakah user adalah ketua RT
 */
function isKetuaRT(): bool {
    return getCurrentRole() === 'ketua_rt';
}

/**
 * Proteksi halaman: Wajib login
 */
function requireLogin(?string $redirectUrl = null): void {
    initSession();
    if (!isLoggedIn()) {
        flashSet('warning', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
        $url = $redirectUrl ?? (BASE_URL . '/login.php');
        redirect($url);
    }
}

/**
 * Proteksi halaman berdasarkan role tertentu
 * 
 * @param array|string $allowedRoles ('bendahara', 'ketua_rt', atau ['bendahara', 'ketua_rt'])
 */
function requireRole($allowedRoles, ?string $fallbackUrl = null): void {
    requireLogin();

    $allowedRoles = (array) $allowedRoles;
    $currentRole = getCurrentRole();

    if (!in_array($currentRole, $allowedRoles, true)) {
        flashSet('danger', 'Anda tidak memiliki hak akses ke halaman tersebut.');
        $fallback = $fallbackUrl ?? (BASE_URL . '/admin/index.php');
        redirect($fallback);
    }
}

/**
 * Proteksi endpoint (JSON/berkas): balas 403 tanpa redirect bila belum login atau peran tidak sesuai
 *
 * @param array|string $allowedRoles
 */
function requireRoleOrForbid($allowedRoles, string $message = 'Akses ditolak.'): void {
    initSession();
    if (!isLoggedIn() || !in_array(getCurrentRole(), (array) $allowedRoles, true)) {
        http_response_code(403);
        exit($message);
    }
}

/**
 * Logout pengguna dan bersihkan session
 */
function logoutUser(?string $redirectUrl = null): void {
    initSession();
    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    session_destroy();

    $target = $redirectUrl ?? (BASE_URL . '/login.php?logged_out=1');
    header("Location: " . $target);
    exit;
}
