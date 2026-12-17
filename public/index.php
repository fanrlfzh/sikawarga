<?php
/**
 * SIKAWARGA - Halaman warga (tanpa login)
 * ?hal=beranda (default) | ?hal=bayar | ?hal=berhasil
 */
ob_start(); // tahan output liar (spasi/BOM) agar header redirect tidak gagal
require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/auth.php';

// Batas atas nominal per pembayaran (BUG-01). Kolom pemasukan.nominal bertipe DECIMAL(12,2).
if (!defined('NOMINAL_MAKS_IURAN')) define('NOMINAL_MAKS_IURAN', 10000000);

initSession();
$pdo = getDbConnection();

$hal = $_GET['hal'] ?? 'beranda';
if ($_SERVER['REQUEST_METHOD'] === 'POST') $hal = 'bayar';
if (!in_array($hal, ['beranda', 'bayar', 'berhasil'], true)) $hal = 'beranda';
if ($hal === 'berhasil') {
    if (empty($_SESSION['berhasil'])) { header('Location: index.php?hal=bayar'); exit; }
    unset($_SESSION['berhasil']);
}

function norm(string $s): string {
    return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $s)));
}

/** Nama berkas logo: DANA -> dana, "Bank Mandiri" -> mandiri, "BCA" -> bca */
function slugRek(array $r): string {
    if ($r['jenis'] === 'DANA') return 'dana';
    $s = strtolower(preg_replace('/[^a-z0-9]/i', '', (string)$r['nama_bank']));
    return preg_replace('/^bank/', '', $s) ?: $s;
}

/** Alamat logo jika berkas ada di assets/img/bank/, selain itu null (dipakai lencana inisial) */
function logoRek(array $r): ?string {
    $slug = slugRek($r);
    if ($slug === '') return null;
    // Cari di assets/image dan assets/img/bank. Dikenali: dana.png, bank_bca.png, bca.png,
    // dan nama lain yang memuat nama bank (mis. mandiri-logo.png, mandiri.png.png).
    $ext = ['png', 'svg', 'webp', 'jpg', 'jpeg'];
    foreach (['assets/image', 'assets/img/bank'] as $dir) {
        $path = __DIR__ . '/' . $dir;
        if (!is_dir($path)) continue;
        $berkas = [];
        foreach (scandir($path) as $f) {
            $low  = strtolower($f);
            $base = pathinfo($low, PATHINFO_FILENAME);
            if (is_file($path . '/' . $f) && in_array(pathinfo($low, PATHINFO_EXTENSION), $ext, true)) $berkas[$f] = $base;
        }
        foreach ($berkas as $f => $base) {          // 1) nama persis
            if ($base === $slug || $base === 'bank_' . $slug) return $dir . '/' . rawurlencode($f);
        }
        foreach ($berkas as $f => $base) {          // 2) nama memuat kata kuncinya
            if (strpos($base, $slug) !== false) return $dir . '/' . rawurlencode($f);
        }
    }
    return null;
}

function warnaRek(array $r): string {
    $w = ['mandiri' => '#003D79', 'bca' => '#0066AE', 'bri' => '#00529C', 'bni' => '#F26B21', 'dana' => '#118EEA', 'bsi' => '#00A39D', 'cimb' => '#B01E23', 'btn' => '#F7A400'];
    return $w[slugRek($r)] ?? '#5468F5';
}

$tahunIni = (int) date('Y');
$error    = null;
$old      = ['warga' => 0, 'bulan' => 0, 'nominal' => '', 'rek' => 0];
$daftarWarga  = [];
$rekeningList = [];

if ($hal === 'bayar') {
    $daftarWarga  = $pdo->query("SELECT id, nama, alamat_rumah FROM warga WHERE aktif = 1 ORDER BY nama ASC")->fetchAll();
    $rekeningList = $pdo->query("SELECT * FROM rekening_bendahara WHERE is_aktif = 1 ORDER BY jenis ASC, id ASC")->fetchAll();
}

if ($hal === 'bayar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['warga']   = (int)($_POST['id_warga'] ?? 0);
    $old['bulan']   = (int)($_POST['bulan'] ?? 0);
    $nominal        = (int) preg_replace('/\D/', '', (string)($_POST['nominal'] ?? '0'));
    $old['nominal'] = $nominal;
    $old['rek']     = (int)($_POST['id_rekening'] ?? 0);

    $_SESSION['kirim_log'] = array_filter($_SESSION['kirim_log'] ?? [], fn($t) => $t > time() - 60);

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif (!empty($_POST['website']) || count($_SESSION['kirim_log']) >= 5) {
        $error = 'Terlalu banyak percobaan. Tunggu satu menit lalu coba lagi.';
    } else {
        $w = null;
        foreach ($daftarWarga as $x) if ((int)$x['id'] === $old['warga']) $w = $x;
        $rek = null;
        foreach ($rekeningList as $r) if ((int)$r['id'] === $old['rek']) $rek = $r;

        if (!$w) $error ??= 'Pilih nama warga.';
        if ($old['bulan'] < 1 || $old['bulan'] > 12) $error ??= 'Pilih bulan iuran.';
        if ($nominal < 1000) $error ??= 'Isi nominal iuran (minimal Rp 1.000).';
        if ($nominal > NOMINAL_MAKS_IURAN) $error ??= 'Nominal terlalu besar. Maksimal Rp ' . number_format(NOMINAL_MAKS_IURAN, 0, ',', '.') . ' per pembayaran.';
        if (!$rek) $error ??= 'Pilih metode pembayaran.';

        $file = $_FILES['bukti_pembayaran'] ?? null;
        $ext  = '';
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            $error ??= 'Lengkapi bukti pembayaran sebelum mengirim.';
        } elseif ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE || $file['size'] > UPLOAD_MAX_SIZE) {
            $error ??= 'Ukuran berkas melebihi 2 MB.';
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $error ??= 'Berkas gagal diunggah. Coba pilih ulang.';
        } else {
            $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            if (!in_array($ext, ALLOWED_EXTENSIONS, true) || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)) {
                $error ??= 'Format berkas harus JPG, PNG, atau PDF.';
            }
        }

        if (!$error) {
            $cek = $pdo->prepare("SELECT status FROM pemasukan
                WHERE bulan_iuran = :b AND tahun_iuran = :t AND status IN ('Terverifikasi','Menunggu Verifikasi')
                  AND id_warga = :id LIMIT 1");
            $cek->execute([':b' => $old['bulan'], ':t' => $tahunIni, ':id' => $w['id'],
                           ]);
            if ($row = $cek->fetch()) {
                // Pesan netral: tidak membuka status internal (Menunggu Verifikasi/Terverifikasi) kepada warga (BUG-02)
                $error = 'Iuran ' . getNamaBulan($old['bulan']) . ' ' . $tahunIni . ' untuk warga ini sudah tercatat. Hubungi Bendahara bila ada kekeliruan.';
            }
        }

        if (!$error) {
            $namaFile = sprintf('bukti_%s_%s.%s', date('Ymd_His'), bin2hex(random_bytes(6)), $ext);
            $tujuan   = UPLOAD_DIR . $namaFile;
            if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
                $error = 'Berkas gagal disimpan di server. Hubungi Bendahara.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $pdo->prepare("INSERT INTO pemasukan
                        (id_warga, nominal, bulan_iuran, tahun_iuran, tanggal_bayar,
                         metode_pembayaran, id_rekening, bukti_pembayaran, status)
                        VALUES (:w, :nom, :b, :t, NOW(), :m, :r, :bukti, 'Menunggu Verifikasi')")
                        ->execute([':w' => $w['id'],
                                   ':nom' => $nominal, ':b' => $old['bulan'], ':t' => $tahunIni,
                                   ':m' => $rek['jenis'], ':r' => $rek['id'], ':bukti' => $namaFile]);
                    $pdo->prepare("INSERT INTO log_aktivitas (id_pemasukan, id_pengguna, aktivitas, waktu)
                                   VALUES (:id, NULL, :akt, NOW())")
                        ->execute([':id' => (int)$pdo->lastInsertId(),
                                   ':akt' => 'Pembayaran dikirim: ' . $w['nama'] . ' (' . getNamaBulan($old['bulan']) . ' ' . $tahunIni . ')']);
                    $pdo->commit();
                    $_SESSION['kirim_log'][] = time();
                    $_SESSION['berhasil']    = 1;
                    if (!headers_sent()) { header('Location: index.php?hal=berhasil'); exit; }
                    $hal = 'berhasil'; unset($_SESSION['berhasil']);
                } catch (Throwable $ex) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    @unlink($tujuan);
                    $error = 'Pembayaran belum tersimpan. Coba lagi beberapa saat.';
                }
            }
        }
    }
}

$rekJson = json_encode(array_map(fn($r) => [
    'id'    => (int)$r['id'],
    'jenis' => $r['jenis'] === 'DANA' ? 'DANA' : 'BANK',
    'bank'  => (string)$r['nama_bank'],
    'no'    => (string)$r['no_rekening'],
    'an'    => (string)$r['atas_nama'],
    'logo'  => logoRek($r),
    'warna' => warnaRek($r),
], $rekeningList), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $hal === 'beranda' ? 'SIKAWARGA' : 'Bayar Iuran Kas' ?> - <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/warga.css?v=<?= @filemtime(__DIR__ . '/assets/css/warga.css') ?: 500 ?>">
  <style>
/* LOGO METODE PEMBAYARAN: logo tampil selebar aslinya (tidak dipotong menjadi kotak) */
.lg{display:inline-flex;align-items:center;justify-content:center;box-sizing:border-box;height:30px;min-width:46px;padding:3px 8px;border-radius:8px;background:#fff;border:1px solid var(--line);overflow:hidden;flex:none;line-height:1}
.lg img{display:block;height:100%;width:auto;max-width:84px;object-fit:contain}
.lg.ini{border:0;color:#fff;font-weight:800;font-size:10px;letter-spacing:.4px;padding:0 10px;white-space:nowrap}
.seg button{display:flex;align-items:center;justify-content:center;gap:8px}
.bl{display:inline-flex}.bl:empty{display:none}
.bl .lg{height:26px;min-width:40px;padding:2px 6px}
.acc{display:flex;gap:12px;align-items:center}
.acc .lg{height:46px;min-width:72px;padding:4px 10px}.acc .lg img{max-width:110px}.acc .lg.ini{font-size:12px;padding:0 14px}
.acc-t{min-width:0}
.rek-chips{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}
.rek-chips[hidden]{display:none}
.rek-chips .chip{display:flex;align-items:center;gap:8px;border:1px solid var(--line);background:#fff;border-radius:8px;padding:6px 10px;font:600 12px 'Plus Jakarta Sans',sans-serif;color:var(--ink);cursor:pointer}
.rek-chips .chip.on{border-color:var(--teal);box-shadow:0 0 0 1px var(--teal)}
.rek-chips .lg{height:26px;min-width:40px;padding:2px 6px}
.rek-chips .lg.ini{font-size:9px}
  </style>
</head>
<body>

<?php if ($hal === 'beranda'): ?>
<div class="wrap">
  <div class="brand">SIKA<b>WARGA</b></div>
  <span class="tag">RT 10/RW 007 &middot; Perumahan Mega Regency Blok C</span>
  <div class="hero">
    <div>
      <h1>Kelola kas RT dengan mudah dan tercatat rapi.</h1>
      <p>SIKAWARGA (Sistem Informasi Kas dan Pembayaran Warga) menggantikan buku kas fisik. Warga membayar iuran dari rumah, Bendahara memverifikasi, dan Ketua RT memantau laporan.</p>
      <div class="btns">
        <a class="btn t" href="index.php?hal=bayar">Bayar Iuran</a>
        <a class="btn d" href="<?= isLoggedIn() ? 'admin/index.php' : 'login.php' ?>"><?= isLoggedIn() ? 'Dashboard' : 'Login Pengurus' ?></a>
      </div>
      <div class="note">Warga tidak perlu akun. Login hanya untuk Bendahara dan Ketua RT.</div>
    </div>
    <div class="card how"><h3>Cara bayar iuran</h3><ul>
      <li><span class="n">1</span>Cari nama Anda dan pilih bulan iuran</li>
      <li><span class="n">2</span>Transfer DANA atau Bank ke rekening Bendahara</li>
      <li><span class="n">3</span>Unggah bukti pembayaran, lalu kirim</li>
      <li><span class="n">4</span>Bendahara memeriksa dan memverifikasi</li></ul></div>
  </div>
  <div class="feat">
    <div class="card"><h4>Pencatatan kas</h4><p>Pemasukan iuran (DANA, bank, tunai) dan pengeluaran tercatat dalam satu sistem.</p></div>
    <div class="card"><h4>Verifikasi dan log</h4><p>Bukti pembayaran diperiksa Bendahara, setiap aktivitas tercatat.</p></div>
    <div class="card"><h4>Laporan keuangan</h4><p>Status iuran dan laporan keuangan dapat diunduh PDF atau Excel.</p></div>
  </div>
</div>

<?php elseif ($hal === 'bayar'): ?>
<div class="phone">
  <div class="top">
    <a class="back" href="index.php">&larr; Beranda</a>
    <div class="brand">SIKA<b>WARGA</b></div>
    <h2>Bayar Iuran Kas RT</h2>
    <small>RT 10/RW 007 Perumahan Mega Regency Blok C</small>
  </div>

  <form id="iuranForm" method="post" enctype="multipart/form-data" novalidate data-rek="<?= (int)$old['rek'] ?>">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <div class="hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
    <input type="hidden" name="id_rekening" id="id_rekening" value="">
    <script type="application/json" id="rek-data"><?= $rekJson ?></script>

    <div class="card box c-metode">
      <h6>Metode pembayaran</h6>
      <div class="seg" id="seg">
        <button type="button" data-j="DANA"><span class="bl"></span>DANA</button>
        <button type="button" data-j="BANK"><span class="bl"></span>Bank</button>
      </div>
      <div class="rek-chips" id="rekChips" hidden></div>
      <div class="acc">
        <span id="accLogo"></span>
        <div class="acc-t">
          <small id="accLabel">Rekening tujuan Bendahara</small>
          <strong id="accNo">-</strong>
          <small id="accAn"></small>
        </div>
      </div>
    </div>

    <div class="card box c-form">
      <label for="warga">Nama warga</label>
      <select class="in" id="warga" name="id_warga">
        <option value="">Pilih nama warga</option>
        <?php foreach ($daftarWarga as $w): ?>
          <option value="<?= (int)$w['id'] ?>" <?= (int)$w['id'] === $old['warga'] ? 'selected' : '' ?>><?= e($w['nama']) ?> &middot; <?= e($w['alamat_rumah']) ?></option>
        <?php endforeach; ?>
      </select>

      <label for="bulan">Bulan iuran</label>
      <select class="in" id="bulan" name="bulan">
        <option value="">Pilih bulan</option>
        <?php for ($m = 1; $m <= 12; $m++): ?>
          <option value="<?= $m ?>" <?= $m === $old['bulan'] ? 'selected' : '' ?>><?= e(getNamaBulan($m)) ?> <?= $tahunIni ?></option>
        <?php endfor; ?>
      </select>

      <label for="nominal">Nominal iuran</label>
      <input class="in" id="nominal" name="nominal" placeholder="Rp" inputmode="numeric" autocomplete="off"
             value="<?= $old['nominal'] ? 'Rp ' . number_format((int)$old['nominal'], 0, ',', '.') : '' ?>">

      <label for="bukti">Bukti pembayaran (wajib)</label>
      <label class="up" id="up" for="bukti">Ketuk untuk unggah foto/screenshot bukti</label>
      <input type="file" id="bukti" name="bukti_pembayaran" accept=".jpg,.jpeg,.png,.webp,.pdf,image/*,application/pdf" hidden>

      <div class="err <?= $error ? 'on' : '' ?>" id="err" role="alert"><?= $error ? e($error) : '' ?></div>
      <button type="submit" class="send" id="send">Kirim Pembayaran</button>
    </div>
  </form>
</div>

<?php else: ?>
<div class="phone sukses">
  <div class="card ok" aria-live="polite">
    <i>&#10003;</i>
    <h2>Pembayaran berhasil dikirim</h2>
    <p>Terima kasih. Bukti pembayaran Anda akan diperiksa oleh Bendahara.</p>
  </div>
  <a class="btn t ok-btn" href="index.php?hal=bayar">Kembali ke Form</a>
</div>
<?php endif; ?>

<script src="assets/js/warga.js?v=500"></script>
</body>
</html>