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

$thn = (int)date('Y');
$bln = (int)($_GET['bulan'] ?? date('n'));
if ($bln < 1 || $bln > 12) $bln = (int)date('n');

// skor: 3 = Terverifikasi, 2 = Menunggu Verifikasi, 1/0 = Ditolak atau belum ada
$s = $pdo->prepare("SELECT w.id, w.nama, w.alamat_rumah,
        COALESCE(MAX(CASE p.status WHEN 'Terverifikasi' THEN 3 WHEN 'Menunggu Verifikasi' THEN 2 ELSE 1 END), 0) AS skor
    FROM warga w
    LEFT JOIN pemasukan p ON p.id_warga = w.id AND p.bulan_iuran = :b AND p.tahun_iuran = :t
    WHERE w.aktif = 1
    GROUP BY w.id, w.nama, w.alamat_rumah
    ORDER BY w.nama ASC");
$s->execute([':b' => $bln, ':t' => $thn]);
$daftar = $s->fetchAll();

$sudah = 0;
foreach ($daftar as $d) if ((int)$d['skor'] === 3) $sudah++;
$belum = count($daftar) - $sudah;

adminHead('Status Pembayaran', 'status');
?>
    <div class="card">
      <form method="get" class="filter">
        <select class="in" name="bulan" onchange="this.form.submit()" aria-label="Bulan iuran">
          <?php for ($m = 1; $m <= 12; $m++): ?>
            <option value="<?= $m ?>" <?= $m === $bln ? 'selected' : '' ?>><?= e(getNamaBulan($m)) ?> <?= $thn ?></option>
          <?php endfor; ?>
        </select>
        <span class="pill g">Sudah bayar: <?= $sudah ?></span>
        <span class="pill r">Belum bayar: <?= $belum ?></span>
      </form>
      <p class="note">Sudah bayar = Terverifikasi/Lunas. Menunggu Verifikasi dan Ditolak dihitung belum bayar.<br>
        Penagihan ke warga yang belum bayar dilakukan Bendahara di luar sistem.</p>
      <div class="scroll">
        <table class="tbl stack">
          <thead><tr><th>Nama warga</th><th>Alamat / No. rumah</th><th style="text-align:right">Status</th></tr></thead>
          <tbody>
          <?php if (!$daftar): ?><tr><td colspan="3">Belum ada data warga.</td></tr><?php endif; ?>
          <?php foreach ($daftar as $d): $k = (int)$d['skor']; ?>
            <tr>
              <td data-label="Nama warga"><?= e($d['nama']) ?></td>
              <td data-label="Alamat / No. rumah"><?= e($d['alamat_rumah']) ?></td>
              <td data-label="Status" style="text-align:right">
                <?php if ($k === 3): ?><span class="pill g">Lunas</span>
                <?php elseif ($k === 2): ?><span class="pill y">Belum bayar &middot; menunggu verifikasi</span>
                <?php else: ?><span class="pill r">Belum bayar</span><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
<?php adminFoot(); ?>