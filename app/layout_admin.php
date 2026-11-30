<?php
/** SIKAWARGA - Layout bersama halaman Bendahara/Ketua RT */

function admTgl(?string $dt): string {
    if (!$dt) return '-';
    $t = strtotime($dt);
    $b = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return date('j', $t) . ' ' . $b[(int)date('n', $t)] . ' ' . date('Y, H.i', $t);
}

function admRp($n): string {
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

/** $aktif: dashboard | warga | transaksi | verifikasi | log | status | laporan */
function adminHead(string $judul, string $aktif): void {
    $u     = getCurrentUser();
    $peran = ($u['role'] ?? '') === 'ketua_rt' ? 'Ketua RT · Hanya lihat' : 'Bendahara';
    $menu  = [
        'dashboard'  => ['Dashboard', 'index.php'],
        'warga'      => ['Data Warga', 'warga.php'],
        'transaksi'  => ['Transaksi Kas', 'transaksi.php'],
        'verifikasi' => ['Verifikasi Pembayaran', 'verifikasi.php'],
        'log'        => ['Log Aktivitas', 'log.php'],
        'status'     => ['Status Pembayaran', 'status.php'],
        'laporan'    => ['Laporan', 'laporan.php'],
    ];
    if (($u['role'] ?? '') === 'ketua_rt') {
        $menu = array_intersect_key($menu, array_flip(['dashboard', 'status', 'laporan']));
    }
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul) ?> - SIKAWARGA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css?v=<?= @filemtime(__DIR__ . '/../public/assets/css/admin.css') ?: 1 ?>">
  <style>
/* VERIFIKASI / TRANSAKSI / LAPORAN */
.list-title{font-size:13px;font-weight:700;margin:0 0 6px}
.item{display:grid;grid-template-columns:1fr 130px 110px;gap:12px;align-items:center;padding:12px 0;border-bottom:1px solid var(--line)}
.item:last-child{border-bottom:0}
.item b{display:block;font-size:13px}.item small{font-size:12px;color:var(--mute)}
.item .mid{text-align:center}.item .end{text-align:right}
.detail{display:grid;grid-template-columns:140px 1fr;gap:10px 16px;font-size:13px;margin:0 0 16px}
.detail dt{color:var(--mute)}.detail dd{margin:0;font-weight:600}
.bukti{max-width:100%;border:1px solid var(--line);border-radius:10px;margin:6px 0 16px;display:block;max-height:480px}
.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:14px}
.actions form{margin:0}
.seg2{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px}
.seg2 a{border-radius:10px;padding:13px;text-align:center;font-size:13px;font-weight:700;background:#E4ECE8;color:#2E6B2E}
.seg2 a.on{background:var(--teal);color:#fff}
.infobox{background:#DCEDE5;color:#1D5B49;border-radius:8px;padding:10px 12px;font-size:12px;line-height:1.5;margin-bottom:6px}
.sumrow{display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--line);font-size:13px}
.sumrow b{font-weight:600}
.btn.soft{background:#DCEDE5;color:#1D5B49}
.tools2{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.tools2 form{margin:0}.tools2 .in{width:220px}.tools2 .r{display:flex;gap:8px}
@media(max-width:860px){.item{grid-template-columns:1fr auto}.item .mid{grid-column:1;text-align:left}.item .end{grid-column:2;grid-row:1/span 2}.detail{grid-template-columns:110px 1fr}}
.notif{display:block;width:100%;max-width:380px;margin:48px auto 8px;background:#1B9A4F;color:#fff;border-radius:8px;padding:13px 16px;text-align:center;font-size:12px;font-weight:700}
.lo-back{position:fixed;inset:0;background:rgba(10,30,30,.45);display:none;align-items:center;justify-content:center;padding:20px;z-index:100}
.lo-back.on{display:flex}
.lo-box{background:#fff;border-radius:14px;max-width:360px;width:100%;padding:22px}
.lo-box h3{margin:0 0 6px;font-size:16px}
.lo-box p{margin:0 0 18px;font-size:13px;color:var(--mute);line-height:1.5}
.lo-act{display:flex;gap:10px;justify-content:flex-end}
@media print{.side,.tools2,.notif,.lo-back{display:none!important}.adm{display:block}.main{padding:0}.card{border:0}}
  </style>
</head>
<body>
<div class="adm">
  <aside class="side">
    <div class="brand">SIKA<b>WARGA</b></div>
    <nav>
      <?php foreach ($menu as $k => $m): ?>
        <a href="<?= BASE_URL ?>/admin/<?= $m[1] ?>" class="<?= $k === $aktif ? 'on' : '' ?>"><?= e($m[0]) ?></a>
      <?php endforeach; ?>
    </nav>
    <a class="logout" id="btnLogout" href="<?= BASE_URL ?>/logout.php">Logout</a>
  </aside>
  <main class="main">
    <div class="topbar"><h1><?= e($judul) ?></h1><span class="role"><?= e($peran) ?></span></div>
<?php
}

function adminFoot(): void {
    ?>
  </main>
</div>

<div class="lo-back" id="loModal" role="dialog" aria-modal="true" aria-labelledby="loJudul">
  <div class="lo-box">
    <h3 id="loJudul">Keluar dari SIKAWARGA?</h3>
    <p>Anda perlu login lagi untuk membuka panel pengurus.</p>
    <div class="lo-act">
      <button type="button" class="btn soft sm" id="loBatal">Batal</button>
      <a class="btn sm" id="loYa" href="<?= BASE_URL ?>/logout.php">Ya, Keluar</a>
    </div>
  </div>
</div>
<script>
(function () {
  var btn = document.getElementById('btnLogout'), m = document.getElementById('loModal');
  if (!btn || !m) return;
  function buka() { m.classList.add('on'); document.getElementById('loBatal').focus(); }
  function tutup() { m.classList.remove('on'); btn.focus(); }
  btn.addEventListener('click', function (e) { e.preventDefault(); buka(); });
  document.getElementById('loBatal').addEventListener('click', tutup);
  m.addEventListener('click', function (e) { if (e.target === m) tutup(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && m.classList.contains('on')) tutup(); });
})();
</script>
</body>
</html>
<?php
}