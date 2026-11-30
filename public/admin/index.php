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

/* Endpoint log real-time (dipanggil oleh skrip polling di bawah) */
if (isset($_GET['feed'])) {
    session_write_close();
    $rows = $pdo->query("SELECT aktivitas, waktu FROM log_aktivitas ORDER BY waktu DESC, id DESC LIMIT 8")->fetchAll();
    $out = [];
    foreach ($rows as $i => $l) {
        $out[] = [
            'aktivitas' => $l['aktivitas'],
            'waktu'     => admTgl($l['waktu']),
            'baru'      => ($i === 0 && strtotime($l['waktu']) > time() - 86400),
        ];
    }
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($out, JSON_UNESCAPED_UNICODE);
    exit;
}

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

function grafikSingkat(float $v): string {
    $a = abs($v);
    $t = $v < 0 ? '-' : '';
    if ($a >= 1000000) return $t . rtrim(rtrim(number_format($a / 1000000, 1, ',', '.'), '0'), ',') . ' jt';
    if ($a >= 1000) return $t . number_format($a / 1000, 0, ',', '.') . ' rb';
    return $t . number_format($a, 0, ',', '.');
}

/** Grafik SVG: batang pemasukan dan pengeluaran per bulan, garis saldo kas akhir bulan */
function grafikKasSvg(array $in, array $out, array $saldo, int $akhir, int $tahun): string {
    $W = 640; $H = 300; $pl = 62; $pr = 14; $pt = 14; $pb = 34;
    $pw = $W - $pl - $pr; $ph = $H - $pt - $pb;
    $semua = array_merge(array_values($in), array_values($out), array_slice(array_values($saldo), 0, $akhir), [0.0]);
    $max = max($semua); $min = min($semua);
    if ($max - $min < 1) $max = $min + 1000;
    $raw = ($max - $min) / 4;
    $mag = pow(10, floor(log10($raw)));
    $n = $raw / $mag;
    $step = ($n <= 1 ? 1 : ($n <= 2 ? 2 : ($n <= 5 ? 5 : 10))) * $mag;
    $yMax = ceil($max / $step) * $step;
    $yMin = floor($min / $step) * $step;
    if ($yMax <= $yMin) $yMax = $yMin + $step;
    $Y = fn(float $v): float => $pt + ($yMax - $v) / ($yMax - $yMin) * $ph;
    $bln = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    $o = '<svg class="gk-svg" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="Grafik tren kas bulanan ' . $tahun . '" xmlns="http://www.w3.org/2000/svg">';
    for ($v = $yMin; $v <= $yMax + $step / 2; $v += $step) {
        $y = round($Y($v), 1);
        $o .= '<line x1="' . $pl . '" x2="' . ($W - $pr) . '" y1="' . $y . '" y2="' . $y . '" stroke="' . (abs($v) < 0.5 ? '#9DB0AD' : '#E3E8E6') . '" stroke-width="1"/>';
        $o .= '<text x="' . ($pl - 8) . '" y="' . ($y + 4) . '" text-anchor="end" font-size="11" fill="#5F6F6D">' . grafikSingkat((float)$v) . '</text>';
    }
    $gw = $pw / 12;
    $bw = min(16, $gw * 0.3);
    $y0 = $Y(0.0);
    for ($m = 1; $m <= 12; $m++) {
        $cx = $pl + $gw * ($m - 0.5);
        foreach ([[$in[$m], '#1D7A4D', 'Pemasukan', -$bw - 1], [$out[$m], '#C8553D', 'Pengeluaran', 1]] as [$val, $warna, $nama, $dx]) {
            if ($val <= 0) continue;
            $yy = $Y((float)$val);
            $o .= '<rect x="' . round($cx + $dx, 1) . '" y="' . round(min($y0, $yy), 1) . '" width="' . round($bw, 1) . '" height="' . round(abs($y0 - $yy), 1) . '" rx="2" fill="' . $warna . '"><title>' . $nama . ' ' . $bln[$m] . ' ' . $tahun . ': ' . admRp($val) . '</title></rect>';
        }
        $o .= '<text x="' . round($cx, 1) . '" y="' . ($H - 12) . '" text-anchor="middle" font-size="11" fill="#5F6F6D">' . $bln[$m] . '</text>';
    }
    $pts = [];
    for ($m = 1; $m <= $akhir; $m++) $pts[] = round($pl + $gw * ($m - 0.5), 1) . ',' . round($Y((float)$saldo[$m]), 1);
    if (count($pts) > 1) $o .= '<polyline points="' . implode(' ', $pts) . '" fill="none" stroke="#114545" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>';
    for ($m = 1; $m <= $akhir; $m++) {
        $o .= '<circle cx="' . round($pl + $gw * ($m - 0.5), 1) . '" cy="' . round($Y((float)$saldo[$m]), 1) . '" r="3.5" fill="#fff" stroke="#114545" stroke-width="2"><title>Saldo akhir ' . $bln[$m] . ' ' . $tahun . ': ' . admRp($saldo[$m]) . '</title></circle>';
    }
    return $o . '</svg>';
}

/* Data grafik tren kas bulanan (FR-11) */
$thnGrafik = (int)($_GET['tahun'] ?? date('Y'));
$thnList = array_map('intval', $pdo->query("SELECT y FROM (SELECT YEAR(tanggal_bayar) AS y FROM pemasukan WHERE status = 'Terverifikasi'
        UNION SELECT YEAR(tanggal) FROM pengeluaran) t WHERE y IS NOT NULL ORDER BY y DESC")->fetchAll(PDO::FETCH_COLUMN));
if (!in_array((int)date('Y'), $thnList, true)) array_unshift($thnList, (int)date('Y'));
if (!in_array($thnGrafik, $thnList, true)) $thnGrafik = (int)date('Y');

$gIn = array_fill(1, 12, 0.0);
$gOut = array_fill(1, 12, 0.0);
$q = $pdo->prepare("SELECT MONTH(tanggal_bayar) AS m, SUM(nominal) AS s FROM pemasukan
                    WHERE status = 'Terverifikasi' AND YEAR(tanggal_bayar) = :y GROUP BY MONTH(tanggal_bayar)");
$q->execute([':y' => $thnGrafik]);
foreach ($q->fetchAll() as $r) $gIn[(int)$r['m']] = (float)$r['s'];
$q = $pdo->prepare("SELECT MONTH(tanggal) AS m, SUM(nominal) AS s FROM pengeluaran WHERE YEAR(tanggal) = :y GROUP BY MONTH(tanggal)");
$q->execute([':y' => $thnGrafik]);
foreach ($q->fetchAll() as $r) $gOut[(int)$r['m']] = (float)$r['s'];
$q = $pdo->prepare("SELECT (SELECT COALESCE(SUM(nominal), 0) FROM pemasukan WHERE status = 'Terverifikasi' AND YEAR(tanggal_bayar) < :y1)
                         - (SELECT COALESCE(SUM(nominal), 0) FROM pengeluaran WHERE YEAR(tanggal) < :y2)");
$q->execute([':y1' => $thnGrafik, ':y2' => $thnGrafik]);
$run = (float)$q->fetchColumn();
$gSaldo = [];
for ($m = 1; $m <= 12; $m++) { $run += $gIn[$m] - $gOut[$m]; $gSaldo[$m] = $run; }
$gAkhir = $thnGrafik === (int)date('Y') ? (int)date('n') : 12;

ob_start();
?>
    <style>
      .gk-head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;flex-wrap:wrap;margin-bottom:10px}
      .gk-head form{margin:0}.gk-head .in{width:auto;min-width:110px}
      .gk-wrap{overflow-x:auto}
      .gk-svg{display:block;width:100%;height:auto;min-width:520px}
      .gk-legend{display:flex;gap:16px;flex-wrap:wrap;font-size:12px;color:var(--mute);margin-top:8px}
      .gk-legend i{display:inline-block;width:10px;height:10px;border-radius:2px;margin-right:6px;vertical-align:-1px}
      .gk-legend i.ln{width:16px;height:3px;background:#114545;vertical-align:3px}
    </style>
    <div class="card" id="grafikKas" style="margin-top:16px">
      <div class="gk-head">
        <div>
          <h3>Tren kas bulanan</h3>
          <div class="sub">Pemasukan terverifikasi, pengeluaran, dan saldo kas akhir bulan &middot; <?= $thnGrafik ?></div>
        </div>
        <?php if (count($thnList) > 1): ?>
        <form method="get">
          <select class="in" name="tahun" onchange="this.form.submit()" aria-label="Pilih tahun grafik">
            <?php foreach ($thnList as $t): ?><option value="<?= $t ?>" <?= $t === $thnGrafik ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
          </select>
        </form>
        <?php endif; ?>
      </div>
      <div class="gk-wrap"><?= grafikKasSvg($gIn, $gOut, $gSaldo, $gAkhir, $thnGrafik) ?></div>
      <div class="gk-legend">
        <span><i style="background:#1D7A4D"></i>Pemasukan</span>
        <span><i style="background:#C8553D"></i>Pengeluaran</span>
        <span><i class="ln"></i>Saldo kas</span>
      </div>
    </div>
<?php
$grafikHtml = ob_get_clean();

if (isKetuaRT()) {
    $ls = $pdo->prepare("SELECT w.nama, MAX(CASE p.status WHEN 'Terverifikasi' THEN 1 ELSE 0 END) AS lunas
        FROM warga w LEFT JOIN pemasukan p ON p.id_warga = w.id AND p.bulan_iuran = :b AND p.tahun_iuran = :t
        WHERE w.aktif = 1 GROUP BY w.id, w.nama ORDER BY w.nama ASC");
    $ls->execute([':b' => $bln, ':t' => $thn]);
    $daftarRt = $ls->fetchAll();
    adminHead('Dashboard Kas', 'dashboard');
    ?>
    <section class="stats">
      <div class="card stat"><small>Saldo kas</small><strong><?= admRp($saldo) ?></strong></div>
      <div class="card stat"><small>Total pemasukan</small><strong><?= admRp($masuk) ?></strong></div>
      <div class="card stat"><small>Total pengeluaran</small><strong><?= admRp($keluar) ?></strong></div>
      <div class="card stat"><small>Sudah / belum bayar bulan ini</small><strong><?= $sudah ?> / <?= $belum ?></strong></div>
    </section>
    <?= $grafikHtml ?>
    <div class="card" style="margin-top:16px">
      <div class="tools2" style="align-items:center">
        <h3 style="margin:0">Status iuran bulan berjalan</h3>
        <a class="btn" href="<?= BASE_URL ?>/admin/laporan.php?unduh=pdf">Unduh Laporan</a>
      </div>
      <?php foreach ($daftarRt as $d): ?>
        <div class="sumrow"><span><?= e($d['nama']) ?></span>
          <span class="pill <?= (int)$d['lunas'] ? 'g' : 'r' ?>"><?= (int)$d['lunas'] ? 'Lunas' : 'Belum bayar' ?></span></div>
      <?php endforeach; ?>
    </div>
    <?php
    adminFoot();
    exit;
}

adminHead('Dashboard', 'dashboard');
?>
    <section class="stats">
      <div class="card stat"><small>Saldo kas</small><strong><?= admRp($saldo) ?></strong></div>
      <div class="card stat"><small>Total pemasukan</small><strong><?= admRp($masuk) ?></strong></div>
      <div class="card stat"><small>Total pengeluaran</small><strong><?= admRp($keluar) ?></strong></div>
      <div class="card stat"><small>Sudah / belum bayar bulan ini</small><strong><?= $sudah ?> / <?= $belum ?></strong></div>
    </section>

    <?= $grafikHtml ?>
    <section class="two">
      <div class="card">
        <h3>Iuran bulan berjalan</h3>
        <div class="sub">dari <?= $total ?> warga &middot; <?= e(getNamaBulan($bln)) ?> <?= $thn ?></div>
        <div class="bar"><i style="width:<?= $persen ?>%"></i></div>
        <div class="legend"><span class="pill g">Sudah bayar</span><span class="pill r">Belum bayar</span></div>
      </div>
      <div class="card">
        <h3>Log aktivitas real-time</h3>
        <div class="loglist" id="loglist">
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

<script>
(function () {
  var box = document.getElementById('loglist');
  if (!box) return;
  function render(items) {
    box.textContent = '';
    if (!items.length) {
      var d = document.createElement('div');
      d.textContent = 'Belum ada aktivitas.';
      box.appendChild(d);
      return;
    }
    items.forEach(function (it) {
      var row = document.createElement('div');
      row.appendChild(document.createTextNode(it.aktivitas + ' '));
      var s = document.createElement('span');
      if (it.baru) { s.className = 'pill y'; s.textContent = 'Baru'; }
      else { s.textContent = it.waktu; }
      row.appendChild(s);
      box.appendChild(row);
    });
  }
  function poll() {
    if (document.hidden) return;
    fetch('index.php?feed=1', { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) { if (d) render(d); })
      .catch(function () {});
  }
  setInterval(poll, 5000);
})();
</script>
<?php adminFoot(); ?>