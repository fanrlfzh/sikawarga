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
$self = BASE_URL . '/admin/transaksi.php';
$thn  = (int)date('Y');
$uid  = getCurrentUser()['id'];

$jenis = (($_POST['jenis'] ?? $_GET['jenis'] ?? 'tunai') === 'pengeluaran') ? 'pengeluaran' : 'tunai';
$error = null;
$f = [
    'warga'    => 0,
    'bulan'    => (int)date('n'),
    'nominal'  => $jenis === 'tunai' ? 'Rp ' . number_format((int)NOMINAL_IURAN_DEFAULT, 0, ',', '.') : '',
    'ket'      => '',
    'tanggal'  => date('Y-m-d'),
    'kategori' => '',
];
$warga = $pdo->query("SELECT id, nama, alamat_rumah FROM warga WHERE aktif = 1 ORDER BY nama ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nominal = (int) preg_replace('/\D/', '', (string)($_POST['nominal'] ?? '0'));
    $ket     = trim((string)($_POST['keterangan'] ?? ''));
    $f['nominal'] = $nominal ? 'Rp ' . number_format($nominal, 0, ',', '.') : '';
    $f['ket']     = $ket;

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif ($jenis === 'tunai') {
        $f['warga'] = (int)($_POST['id_warga'] ?? 0);
        $f['bulan'] = (int)($_POST['bulan'] ?? 0);
        $w = null;
        foreach ($warga as $x) if ((int)$x['id'] === $f['warga']) $w = $x;
        if (!$w) $error ??= 'Pilih nama warga.';
        if ($f['bulan'] < 1 || $f['bulan'] > 12) $error ??= 'Pilih bulan iuran.';
        if ($nominal < 1000) $error ??= 'Isi nominal iuran (minimal Rp 1.000).';

        if (!$error) {
            $cek = $pdo->prepare("SELECT status FROM pemasukan WHERE id_warga = :w AND bulan_iuran = :b AND tahun_iuran = :t
                                  AND status IN ('Terverifikasi','Menunggu Verifikasi') LIMIT 1");
            $cek->execute([':w' => $w['id'], ':b' => $f['bulan'], ':t' => $thn]);
            if ($row = $cek->fetch()) {
                $error = 'Iuran ' . getNamaBulan($f['bulan']) . ' ' . $thn . ' atas nama ' . $w['nama'] . ' ' .
                    ($row['status'] === 'Terverifikasi' ? 'sudah lunas.' : 'sudah dikirim warga dan menunggu verifikasi (buka menu Verifikasi Pembayaran).');
            }
        }
        if (!$error) {
            try {
                $pdo->beginTransaction();
                $pdo->prepare("INSERT INTO pemasukan (id_warga, id_pengguna, nominal, bulan_iuran, tahun_iuran, tanggal_bayar, metode_pembayaran, status)
                               VALUES (:w, :u, :nom, :b, :t, NOW(), 'Tunai', 'Terverifikasi')")
                    ->execute([':w' => $w['id'], ':u' => $uid, ':nom' => $nominal, ':b' => $f['bulan'], ':t' => $thn]);
                $idp = (int)$pdo->lastInsertId();
                $pdo->prepare("INSERT INTO log_aktivitas (id_pemasukan, id_pengguna, aktivitas, keterangan, waktu) VALUES (:p, :u, :a, :k, NOW())")
                    ->execute([':p' => $idp, ':u' => $uid,
                               ':a' => 'Iuran tunai dicatat: ' . $w['nama'] . ' (' . getNamaBulan($f['bulan']) . ' ' . $thn . ')',
                               ':k' => $ket !== '' ? $ket : null]);
                $pdo->commit();
                header('Location: ' . $self . '?jenis=tunai&ok=1'); exit;
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = 'Transaksi belum tersimpan. Coba lagi.';
            }
        }
    } else {
        $f['tanggal']  = (string)($_POST['tanggal'] ?? '');
        $f['kategori'] = trim((string)($_POST['kategori'] ?? ''));
        $d = DateTime::createFromFormat('Y-m-d', $f['tanggal']);
        if (!$d || $d->format('Y-m-d') !== $f['tanggal']) $error ??= 'Tanggal tidak valid.';
        if (mb_strlen($f['kategori']) < 3 || mb_strlen($f['kategori']) > 100) $error ??= 'Isi kategori pengeluaran (3-100 karakter).';
        if ($nominal < 1) $error ??= 'Isi nominal pengeluaran.';
        if (mb_strlen($ket) < 3) $error ??= 'Isi keterangan pengeluaran.';
        if (!$error) {
            try {
                $pdo->beginTransaction();
                $pdo->prepare("INSERT INTO pengeluaran (id_pengguna, tanggal, nominal, kategori, keterangan) VALUES (:u, :t, :n, :k, :ket)")
                    ->execute([':u' => $uid, ':t' => $f['tanggal'], ':n' => $nominal, ':k' => $f['kategori'], ':ket' => $ket]);
                $pdo->prepare("INSERT INTO log_aktivitas (id_pemasukan, id_pengguna, aktivitas, keterangan, waktu) VALUES (NULL, :u, :a, :k, NOW())")
                    ->execute([':u' => $uid, ':a' => 'Pengeluaran dicatat: ' . $f['kategori'] . ' (' . admRp($nominal) . ')', ':k' => $ket]);
                $pdo->commit();
                header('Location: ' . $self . '?jenis=pengeluaran&ok=1'); exit;
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = 'Transaksi belum tersimpan. Coba lagi.';
            }
        }
    }
}

adminHead('Transaksi Kas', 'transaksi');
?>
    <div class="card form-card">
            <?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
      <label class="fl" style="margin-top:0">Jenis transaksi</label>
      <div class="seg2">
        <a href="<?= $self ?>?jenis=tunai" class="<?= $jenis === 'tunai' ? 'on' : '' ?>">Iuran tunai</a>
        <a href="<?= $self ?>?jenis=pengeluaran" class="<?= $jenis === 'pengeluaran' ? 'on' : '' ?>">Pengeluaran</a>
      </div>

      <form method="post" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="jenis" value="<?= $jenis ?>">
        <?php if ($jenis === 'tunai'): ?>
          <div class="infobox">Iuran tunai otomatis berstatus Terverifikasi/Lunas dan langsung menambah saldo kas.</div>
          <label class="fl" for="id_warga">Nama warga</label>
          <select class="in" id="id_warga" name="id_warga">
            <option value="">Pilih nama warga</option>
            <?php foreach ($warga as $w): ?>
              <option value="<?= (int)$w['id'] ?>" <?= (int)$w['id'] === $f['warga'] ? 'selected' : '' ?>><?= e($w['nama']) ?> &middot; <?= e($w['alamat_rumah']) ?></option>
            <?php endforeach; ?>
          </select>
          <label class="fl" for="bulan">Bulan iuran</label>
          <select class="in" id="bulan" name="bulan">
            <?php for ($m = 1; $m <= 12; $m++): ?>
              <option value="<?= $m ?>" <?= $m === $f['bulan'] ? 'selected' : '' ?>><?= e(getNamaBulan($m)) ?> <?= $thn ?></option>
            <?php endfor; ?>
          </select>
        <?php else: ?>
          <label class="fl" for="tanggal">Tanggal</label>
          <input class="in" id="tanggal" name="tanggal" type="date" value="<?= e($f['tanggal']) ?>" max="<?= date('Y-m-d') ?>">
          <label class="fl" for="kategori">Kategori</label>
          <input class="in" id="kategori" name="kategori" list="kat" maxlength="100" value="<?= e($f['kategori']) ?>" placeholder="Contoh: Kebersihan">
          <datalist id="kat"><option value="Kebersihan"><option value="Keamanan"><option value="Listrik Lingkungan"><option value="Kegiatan Warga"><option value="Perbaikan Fasilitas"><option value="Lainnya"></datalist>
        <?php endif; ?>
        <label class="fl" for="nominal">Nominal</label>
        <input class="in" id="nominal" name="nominal" inputmode="numeric" placeholder="Rp" value="<?= e($f['nominal']) ?>">
        <label class="fl" for="keterangan">Keterangan<?= $jenis === 'tunai' ? ' (opsional)' : '' ?></label>
        <input class="in" id="keterangan" name="keterangan" maxlength="200" value="<?= e($f['ket']) ?>">
        <button class="btn full" type="submit">Simpan</button>
      </form>
    </div>
    <?php if (isset($_GET['ok']) && !$error): ?><div class="notif" role="status">Transaksi berhasil disimpan</div><?php endif; ?>
    <script>
    document.getElementById('nominal').addEventListener('input', function () {
      var v = this.value.replace(/\D/g, '');
      this.value = v ? 'Rp ' + v.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
    });
    </script>
<?php adminFoot(); ?>