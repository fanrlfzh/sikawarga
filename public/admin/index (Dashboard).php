<?php
ob_start();
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/layout_admin.php';

initSession();
requireRole(['bendahara', 'ketua_rt']);
$pdo = getDbConnection();

$bln = (int)date('n');
$thn = (int)date('Y');

$masuk  = (float)$pdo->query("SELECT COALESCE(SUM(nominal),0) FROM pemasukan WHERE status = 'Terverifikasi'")->fetchColumn();
$keluar = (float)$pdo->query("SELECT COALESCE(SUM(nominal),0) FROM pengeluaran")->fetchColumn();
$saldo  = $masuk - $keluar;
$total  = (int)$pdo->query("SELECT COUNT(*) FROM warga WHERE aktif = 1")->fetchColumn();

$st = $pdo->prepare("SELECT COUNT(DISTINCT p.id_warga) FROM pemasukan p
                     JOIN warga w ON w.id = p.id_warga AND w.aktif = 1
                     WHERE p.status = 'Terverifikasi' AND p.bulan_iuran = :b AND p.tahun_iuran = :t");
$st->execute([':b' => $bln, ':t' => $thn]);
$sudah  = (int)$st->fetchColumn();
$belum  = max(0, $total - $sudah);
$persen = $total ? round($sudah / $total * 100) : 0;

$logs = $pdo->query("SELECT aktivitas, waktu FROM log_aktivitas ORDER BY waktu DESC, id DESC LIMIT 8")->fetchAll();

adminHead('Dashboard', 'dashboard');
?>
    <section class="stats">
      <div class="card stat"><small>Saldo kas</small><strong><?= admRp($saldo) ?></strong></div>
      <div class="card stat"><small>Total pemasukan</small><strong><?= admRp($masuk) ?></strong></div>
      <div class="card stat"><small>Total pengeluaran</small><strong><?= admRp($keluar) ?></strong></div>
      <div class="card stat"><small>Sudah / belum bayar bulan ini</small><strong><?= $sudah ?> / <?= $belum ?></strong></div>
    </section>

    <section class="two">
      <div class="card">
        <h3>Iuran bulan berjalan</h3>
        <div class="sub">dari <?= $total ?> warga &middot; <?= e(getNamaBulan($bln)) ?> <?= $thn ?></div>
        <div class="bar"><i style="width:<?= $persen ?>%"></i></div>
        <div class="legend"><span class="pill g">Sudah bayar</span><span class="pill r">Belum bayar</span></div>
      </div>
      <div class="card">
        <h3>Log aktivitas real-time</h3>
        <div class="loglist">
          <?php if (!$logs): ?><div>Belum ada aktivitas.</div><?php endif; ?>
          <?php foreach ($logs as $i => $l): ?>
            <div>
              <?= e($l['aktivitas']) ?>
              <?php if ($i === 0 && strtotime($l['waktu']) > time() - 86400): ?><span class="pill y">Baru</span>
              <?php else: ?><span><?= e(admTgl($l['waktu'])) ?></span><?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
<?php adminFoot(); ?>