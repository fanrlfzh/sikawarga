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
  /* MOBILE: menu geser, topbar menempel, tabel jadi kartu */
.menu-btn,.side-back{display:none}
@media(max-width:860px){
  html{-webkit-text-size-adjust:100%}
  .adm{display:block}
  .side{position:fixed;top:0;left:0;bottom:0;width:260px;max-width:82vw;height:100%;z-index:90;padding:26px 10px 22px;flex-direction:column;flex-wrap:nowrap;align-items:stretch;transform:translateX(-100%);transition:transform .22s ease;overflow-y:auto}
  .side .brand{padding:0 12px 22px}
  .side nav{flex-direction:column;overflow:visible;flex:1 1 auto;order:0;margin-top:0;padding-bottom:0}
  .side nav a,.logout{min-height:44px;display:flex;align-items:center;white-space:normal}
  .logout{margin-left:0}
  .side-back{display:block;position:fixed;top:0;right:0;bottom:0;left:0;background:rgba(10,30,30,.45);z-index:80;opacity:0;pointer-events:none;transition:opacity .22s}
  body.menu-open{overflow:hidden}
  body.menu-open .side{transform:none}
  body.menu-open .side-back{opacity:1;pointer-events:auto}
  .main{padding:0 14px 40px}
  .topbar{position:sticky;top:0;z-index:50;background:var(--bg);margin:0 -14px 16px;padding:12px 14px;justify-content:flex-start;gap:12px;border-bottom:1px solid var(--line)}
  .menu-btn{display:inline-flex;flex-direction:column;justify-content:center;gap:4px;width:42px;height:42px;border:1px solid var(--line);border-radius:10px;background:#fff;cursor:pointer;padding:0 11px;flex:none}
  .menu-btn span{display:block;height:2px;border-radius:2px;background:var(--teal)}
  .topbar h1{font-size:18px;min-width:0;flex:1}
  .role{flex:none;font-size:10.5px;max-width:46vw;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .card{padding:16px}
  .stats{grid-template-columns:1fr 1fr;gap:12px}.stat strong{font-size:20px}
  .two{grid-template-columns:1fr}
  .tools{flex-direction:column;align-items:stretch}
  .tools form,.tools .in{max-width:none;width:100%}
  .tools .btn{width:100%}
  .tools2{flex-direction:column;align-items:stretch}
  .tools2 form,.tools2 .in{width:100%}
  .tools2 .r{display:grid;grid-template-columns:1fr 1fr;gap:8px}.tools2 .r .btn{width:100%}
  .filter{flex-direction:column;align-items:stretch}.filter .in{width:100%}
  .btn{min-height:44px;display:inline-flex;align-items:center;justify-content:center}
  .btn.sm{min-height:40px}
  .loglist div{flex-wrap:wrap}
  .legend{flex-wrap:wrap;gap:8px}
  .form-card{max-width:none}
  .detail{grid-template-columns:100px 1fr}
  .actions form,.actions .btn{flex:1 1 100%}.actions form .btn{width:100%}
  .notif{margin-top:28px}
  .tbl.stack,.tbl.stack tbody{display:block}
  .tbl.stack thead{display:none}
  .tbl.stack tr{display:block;border-top:1px solid var(--line);padding:10px 0}
  .tbl.stack tr:first-child{border-top:0}
  .tbl.stack td{display:flex;justify-content:space-between;gap:14px;padding:6px 0;border:0;text-align:right!important;word-break:break-word}
  .tbl.stack td::before{content:attr(data-label);color:var(--mute);font-size:12px;text-align:left;flex:none}
  .tbl.stack td[colspan]{display:block;text-align:left!important}
  .tbl.stack td[colspan]::before{display:none}
  .tbl.stack td.act{justify-content:stretch;padding-top:12px}
  .tbl.stack td.act::before{display:none}
  .tbl.stack td.act form{flex:1;margin:0}.tbl.stack td.act .btn{width:100%}.tbl.stack td.act>.btn{flex:1}
}
@media(max-width:480px){.stats{grid-template-columns:1fr}.tools2 .r{grid-template-columns:1fr}.topbar h1{font-size:17px}}
</style>
</head>
<body>
<div class="adm">
<div class="side-back" id="sideBack"></div>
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
    <div class="topbar"><button type="button" class="menu-btn" id="menuBtn" aria-label="Buka menu" aria-expanded="false"><span></span><span></span><span></span></button><h1><?= e($judul) ?></h1><span class="role"><?= e($peran) ?></span></div>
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
<script>
(function () {
  var b = document.getElementById('menuBtn'), s = document.getElementById('sideBack'), d = document.body;
  if (!b || !s) return;
  function toggle(o) { d.classList.toggle('menu-open', o); b.setAttribute('aria-expanded', o ? 'true' : 'false'); }
  b.addEventListener('click', function () { toggle(!d.classList.contains('menu-open')); });
  s.addEventListener('click', function () { toggle(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') toggle(false); });
  document.querySelectorAll('.side nav a').forEach(function (a) { a.addEventListener('click', function () { toggle(false); }); });
  window.addEventListener('resize', function () { if (window.innerWidth > 860) toggle(false); });
})();
</script>
</body>
</html>
<?php
}