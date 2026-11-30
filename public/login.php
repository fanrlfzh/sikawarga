<?php
ob_start();
require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/auth.php';

initSession();
if (isLoggedIn()) { header('Location: ' . BASE_URL . '/admin/index.php'); exit; }

$error    = null;
$username = '';
$info     = isset($_GET['logged_out']) ? 'Anda sudah keluar dari sistem.' : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $_SESSION['login_log'] = array_filter($_SESSION['login_log'] ?? [], fn($t) => $t > time() - 60);

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif (count($_SESSION['login_log']) >= 5) {
        $error = 'Terlalu banyak percobaan. Tunggu satu menit lalu coba lagi.';
    } else {
        $hasil = attemptLogin($username, (string)($_POST['password'] ?? ''));
        if ($hasil['success']) {
            header('Location: ' . BASE_URL . '/admin/index.php');
            exit;
        }
        $_SESSION['login_log'][] = time();
        $error = $hasil['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk - SIKAWARGA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/admin.css?v=1">
</head>
<body>
<div class="login">
  <section class="login-l">
    <div class="brand">SIKA<b>WARGA</b></div>
    <div>
      <h2>Kelola kas RT dengan mudah, tercatat rapi.</h2>
      <p>Sistem Informasi Kas dan Pembayaran Warga RT 10/RW 007</p>
    </div>
    <small>Untuk Bendahara dan Ketua RT</small>
  </section>
  <section class="login-r">
    <form class="login-box" method="post" autocomplete="off">
      <h3>Masuk</h3>
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
      <?php if ($info && !$error): ?><div class="alert ok"><?= e($info) ?></div><?php endif; ?>
      <label class="fl" for="username">Username</label>
      <input class="in" id="username" name="username" value="<?= e($username) ?>" required autofocus>
      <label class="fl" for="password">Password</label>
      <input class="in" id="password" name="password" type="password" required>
      <button class="btn full" type="submit">Masuk</button>
    </form>
  </section>
</div>
</body>
</html>