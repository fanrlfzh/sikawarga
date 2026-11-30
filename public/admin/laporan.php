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

$ym = preg_match('/^\d{4}(-(0[1-9]|1[0-2]))?$/', (string)($_GET['periode'] ?? '')) ? $_GET['periode'] : '';

function lapFmt(string $ym): string {
    return strlen($ym) === 4 ? '%Y' : '%Y-%m';
}

function lapLabel(string $ym): string {
    if ($ym === '') return 'Semua periode';
    if (strlen($ym) === 4) return 'Tahun ' . $ym;
    return getNamaBulan((int)substr($ym, 5, 2)) . ' ' . substr($ym, 0, 4);
}

/** $op: '=' | '<'  (tabel dan kolom berasal dari kode, bukan input pengguna) */
function lapSum(PDO $pdo, string $tbl, string $kol, string $op, string $ym, bool $verif): float {
    $sql = "SELECT COALESCE(SUM(nominal),0) FROM $tbl WHERE 1=1" . ($verif ? " AND status = 'Terverifikasi'" : '');
    $par = [];
    if ($ym !== '') { $sql .= " AND DATE_FORMAT($kol,'" . lapFmt($ym) . "') $op :ym"; $par[':ym'] = $ym; }
    $st = $pdo->prepare($sql);
    $st->execute($par);
    return (float)$st->fetchColumn();
}

function lapRows(PDO $pdo, string $ym): array {
    $par = $ym !== '' ? [':ym' => $ym] : [];
    $a = $pdo->prepare("SELECT p.tanggal_bayar AS tgl, w.nama, p.bulan_iuran, p.tahun_iuran, p.metode_pembayaran AS metode, p.nominal
                        FROM pemasukan p JOIN warga w ON w.id = p.id_warga
                        WHERE p.status = 'Terverifikasi'" . ($ym !== '' ? " AND DATE_FORMAT(p.tanggal_bayar,'" . lapFmt($ym) . "') = :ym" : '') . "
                        ORDER BY p.tanggal_bayar ASC");
    $a->execute($par);
    $b = $pdo->prepare("SELECT tanggal AS tgl, kategori, keterangan, nominal FROM pengeluaran" .
                       ($ym !== '' ? " WHERE DATE_FORMAT(tanggal,'" . lapFmt($ym) . "') = :ym" : '') . " ORDER BY tanggal ASC");
    $b->execute($par);
    return [$a->fetchAll(), $b->fetchAll()];
}

$masuk  = lapSum($pdo, 'pemasukan', 'tanggal_bayar', '=', $ym, true);
$keluar = lapSum($pdo, 'pengeluaran', 'tanggal', '=', $ym, false);
$awal   = $ym !== '' ? lapSum($pdo, 'pemasukan', 'tanggal_bayar', '<', $ym, true) - lapSum($pdo, 'pengeluaran', 'tanggal', '<', $ym, false) : 0.0;
$akhir  = $awal + $masuk - $keluar;

/* ------------------------------ UNDUHAN ------------------------------ */
$unduh = $_GET['unduh'] ?? '';
if (in_array($unduh, ['pdf', 'excel'], true)) {
    [$rm, $rk] = lapRows($pdo, $ym);
    $nama = 'laporan-kas-' . ($ym !== '' ? $ym : 'semua-periode');
    setcookie('unduh_ok', '1', time() + 60, '/'); // penanda untuk pesan "berhasil diunduh"
    while (ob_get_level()) ob_end_clean();

    if ($unduh === 'excel') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nama . '.csv"');
        echo "\xEF\xBB\xBF" . "sep=;\r\n";
        $o = fopen('php://output', 'w');
        fputcsv($o, ['LAPORAN KEUANGAN KAS RT 10/RW 007'], ';');
        fputcsv($o, ['Periode', lapLabel($ym)], ';');
        if ($ym !== '') fputcsv($o, ['Saldo awal', (int)$awal], ';');
        fputcsv($o, ['Total pemasukan', (int)$masuk], ';');
        fputcsv($o, ['Total pengeluaran', (int)$keluar], ';');
        fputcsv($o, ['Saldo akhir', (int)$akhir], ';');
        fputcsv($o, [], ';');
        fputcsv($o, ['PEMASUKAN (TERVERIFIKASI)'], ';');
        fputcsv($o, ['Tanggal', 'Nama warga', 'Periode iuran', 'Metode', 'Nominal'], ';');
        foreach ($rm as $r) fputcsv($o, [date('d/m/Y', strtotime($r['tgl'])), $r['nama'], getNamaBulan((int)$r['bulan_iuran']) . ' ' . $r['tahun_iuran'], $r['metode'], (int)$r['nominal']], ';');
        fputcsv($o, [], ';');
        fputcsv($o, ['PENGELUARAN'], ';');
        fputcsv($o, ['Tanggal', 'Kategori', 'Keterangan', 'Nominal'], ';');
        foreach ($rk as $r) fputcsv($o, [date('d/m/Y', strtotime($r['tgl'])), $r['kategori'], $r['keterangan'], (int)$r['nominal']], ';');
        fclose($o);
        exit;
    }

    /* PDF sederhana (tanpa library): font Courier agar kolom rata */
    $pad = function ($s, $w) { $s = mb_strimwidth((string)$s, 0, $w, '.'); return $s . str_repeat(' ', max(0, $w - mb_strlen($s))); };
    $num = fn($n, $w) => str_pad(number_format((float)$n, 0, ',', '.'), $w, ' ', STR_PAD_LEFT);
    $L = ['LAPORAN KEUANGAN KAS', 'RT 10/RW 007 Perumahan Mega Regency Blok C', 'Periode: ' . lapLabel($ym), 'Dicetak: ' . date('d/m/Y H:i'), ''];
    if ($ym !== '') $L[] = $pad('Saldo awal', 25) . 'Rp ' . $num($awal, 15);
    $L[] = $pad('Total pemasukan', 25) . 'Rp ' . $num($masuk, 15);
    $L[] = $pad('Total pengeluaran', 25) . 'Rp ' . $num($keluar, 15);
    $L[] = $pad('Saldo akhir', 25) . 'Rp ' . $num($akhir, 15);
    $L[] = '';
    $L[] = 'PEMASUKAN (TERVERIFIKASI)';
    $L[] = $pad('Tanggal', 11) . $pad('Nama warga', 28) . $pad('Periode', 16) . $pad('Metode', 8) . 'Nominal';
    foreach ($rm as $r) $L[] = $pad(date('d/m/Y', strtotime($r['tgl'])), 11) . $pad($r['nama'], 28) . $pad(getNamaBulan((int)$r['bulan_iuran']) . ' ' . $r['tahun_iuran'], 16) . $pad($r['metode'], 8) . $num($r['nominal'], 12);
    if (!$rm) $L[] = '(tidak ada data)';
    $L[] = '';
    $L[] = 'PENGELUARAN';
    $L[] = $pad('Tanggal', 11) . $pad('Kategori', 22) . $pad('Keterangan', 38) . 'Nominal';
    foreach ($rk as $r) $L[] = $pad(date('d/m/Y', strtotime($r['tgl'])), 11) . $pad($r['kategori'], 22) . $pad($r['keterangan'], 38) . $num($r['nominal'], 12);
    if (!$rk) $L[] = '(tidak ada data)';

    $enc = fn($s) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], mb_convert_encoding($s, 'Windows-1252', 'UTF-8'));
    $hal = array_chunk($L, 60);
    $n   = count($hal);
    $kids = [];
    for ($i = 0; $i < $n; $i++) $kids[] = (4 + $i * 2) . ' 0 R';
    $obj = [1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $n . ' >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>'];
    foreach ($hal as $i => $h) {
        $c = "BT /F1 9 Tf 40 800 Td 12 TL\n";
        foreach ($h as $b) $c .= '(' . $enc($b) . ") Tj T*\n";
        $c .= 'ET';
        $obj[4 + $i * 2] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents ' . (5 + $i * 2) . ' 0 R >>';
        $obj[5 + $i * 2] = '<< /Length ' . strlen($c) . " >>\nstream\n" . $c . "\nendstream";
    }
    $pdf = "%PDF-1.4\n";
    $off = [];
    foreach ($obj as $k => $o) { $off[$k] = strlen($pdf); $pdf .= "$k 0 obj\n$o\nendobj\n"; }
    $x = strlen($pdf);
    $max = max(array_keys($obj));
    $pdf .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
    for ($k = 1; $k <= $max; $k++) $pdf .= sprintf("%010d 00000 n \n", $off[$k]);
    $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n$x\n%%EOF";

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $nama . '.pdf"');
    header('Content-Length: ' . strlen($pdf));
    echo $pdf;
    exit;
}

/* ------------------------------ TAMPILAN ------------------------------ */
$periode = $pdo->query("SELECT ym FROM (SELECT DATE_FORMAT(tanggal_bayar,'%Y-%m') AS ym FROM pemasukan
                        UNION SELECT DATE_FORMAT(tanggal,'%Y-%m') FROM pengeluaran) t ORDER BY ym DESC")->fetchAll(PDO::FETCH_COLUMN);
$self = BASE_URL . '/admin/laporan.php';
$qs   = $ym !== '' ? '&periode=' . $ym : '';

[$rm, $rk] = lapRows($pdo, $ym);

adminHead('Laporan Keuangan', 'laporan');
?>
    <div class="card">
      <div class="tools2">
        <form method="get">
          <select class="in" name="periode" onchange="this.form.submit()" aria-label="Pilih periode">
            <option value="">Semua periode</option>
            <?php $tahunList = array_values(array_unique(array_map(fn($p) => substr($p, 0, 4), $periode))); ?>
            <?php if ($tahunList): ?><optgroup label="Per tahun"><?php foreach ($tahunList as $t): ?><option value="<?= e($t) ?>" <?= $t === $ym ? 'selected' : '' ?>><?= e(lapLabel($t)) ?></option><?php endforeach; ?></optgroup><optgroup label="Per bulan"><?php endif; ?>
            <?php foreach ($periode as $p): ?>
              <option value="<?= e($p) ?>" <?= $p === $ym ? 'selected' : '' ?>><?= e(lapLabel($p)) ?></option>
            <?php endforeach; ?>
          <?php if ($tahunList): ?></optgroup><?php endif; ?></select>
        </form>
        <div class="r">
          <a class="btn" data-dl="PDF" href="<?= $self ?>?unduh=pdf<?= $qs ?>">Unduh PDF</a>
          <a class="btn soft" data-dl="Excel" href="<?= $self ?>?unduh=excel<?= $qs ?>">Unduh Excel</a>
          <?php if (isKetuaRT()): ?><button type="button" class="btn soft" onclick="window.print()">Cetak</button><?php endif; ?>
        </div>
      </div>
      <?php if ($ym !== ''): ?><div class="sumrow"><b>Saldo awal</b><span><?= admRp($awal) ?></span></div><?php endif; ?>
      <div class="sumrow"><b>Total pemasukan</b><span><?= admRp($masuk) ?></span></div>
      <div class="sumrow"><b>Total pengeluaran</b><span><?= admRp($keluar) ?></span></div>
      <div class="sumrow"><b>Saldo akhir</b><span><?= admRp($akhir) ?></span></div>
      <p class="list-title" style="margin-top:24px">Sudah bayar (<?= count($rm) ?>)</p>
      <div class="scroll">
        <table class="tbl stack">
          <thead><tr><th>Tanggal</th><th>Nama warga</th><th>Periode iuran</th><th>Metode</th><th style="text-align:right">Nominal</th></tr></thead>
          <tbody>
          <?php if (!$rm): ?><tr><td colspan="5">Belum ada pembayaran terverifikasi pada periode ini.</td></tr><?php endif; ?>
          <?php foreach ($rm as $r): ?>
            <tr>
              <td data-label="Tanggal"><?= e(date('d/m/Y', strtotime($r['tgl']))) ?></td>
              <td data-label="Nama warga"><?= e($r['nama']) ?></td>
              <td data-label="Periode iuran"><?= e(getNamaBulan((int)$r['bulan_iuran'])) ?> <?= (int)$r['tahun_iuran'] ?></td>
              <td data-label="Metode"><?= e($r['metode']) ?></td>
              <td data-label="Nominal" style="text-align:right"><?= admRp($r['nominal']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <p class="list-title" style="margin-top:24px">Pengeluaran (<?= count($rk) ?>)</p>
      <div class="scroll">
        <table class="tbl stack">
          <thead><tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th style="text-align:right">Nominal</th></tr></thead>
          <tbody>
          <?php if (!$rk): ?><tr><td colspan="4">Belum ada pengeluaran pada periode ini.</td></tr><?php endif; ?>
          <?php foreach ($rk as $r): ?>
            <tr>
              <td data-label="Tanggal"><?= e(date('d/m/Y', strtotime($r['tgl']))) ?></td>
              <td data-label="Kategori"><?= e($r['kategori']) ?></td>
              <td data-label="Keterangan"><?= e($r['keterangan']) ?></td>
              <td data-label="Nominal" style="text-align:right"><?= admRp($r['nominal']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="notif" id="unduhOk" style="display:none" role="status"></div>
    </div>
    <script>
    (function () {
      var ok = document.getElementById('unduhOk');
      function hapus() { document.cookie = 'unduh_ok=; Max-Age=0; path=/'; }
      document.querySelectorAll('[data-dl]').forEach(function (a) {
        a.addEventListener('click', function () {
          hapus(); ok.style.display = 'none';
          var n = 0, t = setInterval(function () {
            n++;
            if (document.cookie.indexOf('unduh_ok=1') > -1) {
              clearInterval(t); hapus(); ok.textContent = 'Laporan ' + a.getAttribute('data-dl') + ' diunduh'; ok.style.display = 'block';
              setTimeout(function () { ok.style.display = 'none'; }, 5000);
            } else if (n > 40) { clearInterval(t); }
          }, 300);
        });
      });
    })();
    </script>
<?php adminFoot(); ?>