<?php
ob_start();
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/layout_admin.php';

initSession();
requireRole('bendahara');
$pdo  = getDbConnection();
$self = BASE_URL . '/admin/verifikasi.php';

/* --- Tampilkan berkas bukti (hanya untuk Bendahara yang login) --- */
if (isset($_GET['bukti'])) {
    $s = $pdo->prepare("SELECT bukti_pembayaran FROM pemasukan WHERE id = :id");
    $s->execute([':id' => (int)$_GET['bukti']]);
    $nama = basename((string)$s->fetchColumn());
    $path = UPLOAD_DIR . $nama;
    if ($nama === '' || !is_file($path)) { http_response_code(404); exit('Berkas tidak ditemukan.'); }
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: ' . (new finfo(FILEINFO_MIME_TYPE))->file($path));
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: inline; filename="' . $nama . '"');
    readfile($path);
    exit;
}

$error = null;

/* --- Proses setujui / tolak --- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)($_POST['id'] ?? 0);
    $do     = $_POST['do'] ?? '';
    $alasan = trim((string)($_POST['alasan'] ?? ''));
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif (!in_array($do, ['setuju', 'tolak'], true)) {
        $error = 'Aksi tidak dikenali.';
    } else {
        $q = $pdo->prepare("SELECT p.bulan_iuran, p.tahun_iuran, w.nama FROM pemasukan p
                            JOIN warga w ON w.id = p.id_warga
                            WHERE p.id = :id AND p.status = 'Menunggu Verifikasi'");
        $q->execute([':id' => $id]);
        if (!($p = $q->fetch())) {
            $error = 'Pengajuan tidak ditemukan atau sudah diproses.';
        } else {
            try {
                $pdo->beginTransaction();
                $pdo->prepare("UPDATE pemasukan SET status = :s, id_pengguna = :u WHERE id = :id AND status = 'Menunggu Verifikasi'")
                    ->execute([':s' => $do === 'setuju' ? 'Terverifikasi' : 'Ditolak', ':u' => getCurrentUser()['id'], ':id' => $id]);
                $pdo->prepare("INSERT INTO log_aktivitas (id_pemasukan, id_pengguna, aktivitas, keterangan, waktu)
                               VALUES (:p, :u, :a, :k, NOW())")
                    ->execute([':p' => $id, ':u' => getCurrentUser()['id'],
                               ':a' => 'Pembayaran ' . $p['nama'] . ' (' . getNamaBulan((int)$p['bulan_iuran']) . ' ' . $p['tahun_iuran'] . ') ' . ($do === 'setuju' ? 'diverifikasi' : 'ditolak'),
                               ':k' => $alasan !== '' ? $alasan : null]);
                $pdo->commit();
                header('Location: ' . $self . '?ok=' . $do); exit;
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = 'Gagal menyimpan. Coba lagi.';
            }
        }
    }
}

/* --- Detail satu pengajuan --- */
$detail = null;
if (isset($_GET['id'])) {
    $q = $pdo->prepare("SELECT p.*, w.nama, w.alamat_rumah FROM pemasukan p JOIN warga w ON w.id = p.id_warga
                        WHERE p.id = :id AND p.status = 'Menunggu Verifikasi'");
    $q->execute([':id' => (int)$_GET['id']]);
    $detail = $q->fetch() ?: null;
}

if ($detail):
    adminHead('Verifikasi Pembayaran', 'verifikasi');
    $ext = strtolower(pathinfo((string)$detail['bukti_pembayaran'], PATHINFO_EXTENSION));
    ?>
    <div class="card form-card">
      <?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
      <p class="list-title"><?= e($detail['nama']) ?></p>
      <dl class="detail">
        <dt>Alamat</dt><dd><?= e($detail['alamat_rumah']) ?></dd>
        <dt>Periode iuran</dt><dd><?= e(getNamaBulan((int)$detail['bulan_iuran'])) ?> <?= (int)$detail['tahun_iuran'] ?></dd>
        <dt>Nominal</dt><dd><?= admRp($detail['nominal']) ?></dd>
        <dt>Metode</dt><dd><?= e($detail['metode_pembayaran']) ?></dd>
        <dt>Dikirim</dt><dd><?= e(admTgl($detail['tanggal_bayar'])) ?></dd>
      </dl>
      <?php if ($ext === 'pdf'): ?>
        <p><a class="btn sm" target="_blank" rel="noopener" href="<?= $self ?>?bukti=<?= (int)$detail['id'] ?>">Buka bukti (PDF)</a></p>
      <?php else: ?>
        <img class="bukti" src="<?= $self ?>?bukti=<?= (int)$detail['id'] ?>" alt="Bukti pembayaran">
      <?php endif; ?>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="id" value="<?= (int)$detail['id'] ?>">
        <label class="fl" for="alasan" style="margin-top:0">Catatan (opsional, tersimpan di log)</label>
        <input class="in" id="alasan" name="alasan" maxlength="200" placeholder="Contoh: bukti tidak terbaca">
        <div class="actions">
          <button class="btn" name="do" value="setuju" type="submit">Setujui</button>
          <button class="btn out" name="do" value="tolak" type="submit" onclick="return confirm('Tolak pembayaran ini?')">Tolak</button>
        </div>
      </form>
      <p class="note"><a href="<?= $self ?>">&larr; Kembali ke daftar</a></p>
    </div>
    <?php
    adminFoot();
    exit;
endif;

/* --- Daftar pengajuan --- */
$daftar = $pdo->query("SELECT p.id, p.nominal, p.bulan_iuran, p.tahun_iuran, p.metode_pembayaran, p.status, w.nama
                       FROM pemasukan p JOIN warga w ON w.id = p.id_warga
                       WHERE p.status IN ('Menunggu Verifikasi','Ditolak')
                       ORDER BY (p.status = 'Menunggu Verifikasi') DESC, p.tanggal_bayar DESC LIMIT 100")->fetchAll();
$ok = ['setuju' => 'Pembayaran berhasil diverifikasi.', 'tolak' => 'Pembayaran ditolak.'][$_GET['ok'] ?? ''] ?? null;

adminHead('Verifikasi Pembayaran', 'verifikasi');
?>
    <div class="card">
      <?php if ($ok): ?><div class="alert ok"><?= e($ok) ?></div><?php endif; ?>
      <?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
      <p class="list-title">Pengajuan dari warga</p>
      <?php if (!$daftar): ?><div class="note">Belum ada pengajuan yang perlu diperiksa.</div><?php endif; ?>
      <?php foreach ($daftar as $d): $tunggu = $d['status'] === 'Menunggu Verifikasi'; ?>
        <div class="item">
          <div>
            <b><?= e($d['nama']) ?></b>
            <small><?= e(getNamaBulan((int)$d['bulan_iuran'])) ?> <?= (int)$d['tahun_iuran'] ?> &middot; <?= admRp($d['nominal']) ?> &middot; <?= e($d['metode_pembayaran']) ?></small>
          </div>
          <div class="mid"><span class="pill <?= $tunggu ? 'y' : 'r' ?>"><?= $tunggu ? 'Menunggu' : 'Ditolak' ?></span></div>
          <div class="end"><?php if ($tunggu): ?><a class="btn sm" href="<?= $self ?>?id=<?= (int)$d['id'] ?>">Verifikasi</a><?php endif; ?></div>
        </div>
      <?php endforeach; ?>
    </div>
<?php adminFoot(); ?>