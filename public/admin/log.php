<?php
ob_start();
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/layout_admin.php';

initSession();
requireRole('bendahara');
$pdo = getDbConnection();

$q    = trim((string)($_GET['q'] ?? ''));
$like = '%' . $q . '%';
$s = $pdo->prepare("SELECT l.aktivitas, l.keterangan, l.waktu, u.nama_lengkap
                    FROM log_aktivitas l LEFT JOIN pengguna u ON u.id = l.id_pengguna
                    WHERE l.aktivitas LIKE :q1 OR COALESCE(l.keterangan, '') LIKE :q2
                    ORDER BY l.waktu DESC, l.id DESC LIMIT 100");
$s->execute([':q1' => $like, ':q2' => $like]);
$logs = $s->fetchAll();

adminHead('Log Aktivitas', 'log');
?>
    <div class="card">
      <div class="tools">
        <form method="get"><input class="in" name="q" value="<?= e($q) ?>" placeholder="Cari aktivitas..."></form>
        <span class="sub">100 aktivitas terbaru</span>
      </div>
      <div class="loglist" style="margin-top:0">
        <?php if (!$logs): ?><div>Belum ada aktivitas.</div><?php endif; ?>
        <?php foreach ($logs as $i => $l): ?>
          <div>
            <p style="margin:0">
              <?= e($l['aktivitas']) ?>
              <?php if ($l['nama_lengkap'] || $l['keterangan']): ?>
                <br><span style="white-space:normal"><?= e(trim(($l['nama_lengkap'] ? 'oleh ' . $l['nama_lengkap'] : '') . ($l['keterangan'] ? ($l['nama_lengkap'] ? ' · ' : '') . $l['keterangan'] : ''))) ?></span>
              <?php endif; ?>
            </p>
            <?php if ($i === 0 && $q === '' && strtotime($l['waktu']) > time() - 86400): ?><span class="pill y">Baru</span>
            <?php else: ?><span><?= e(admTgl($l['waktu'])) ?></span><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
<?php adminFoot(); ?>