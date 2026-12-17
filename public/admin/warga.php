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

$aksi  = $_GET['aksi'] ?? '';
$idEdit = (int)($_GET['id'] ?? 0);
$error = null;
$f     = ['nama' => '', 'alamat' => '', 'kontak' => ''];
$self  = BASE_URL . '/admin/warga.php';

if ($aksi === 'edit' && $idEdit) {
    $r = $pdo->prepare("SELECT nama, alamat_rumah, no_kontak FROM warga WHERE id = :id AND aktif = 1");
    $r->execute([':id' => $idEdit]);
    if ($row = $r->fetch()) {
        $f = ['nama' => $row['nama'], 'alamat' => $row['alamat_rumah'], 'kontak' => $row['no_kontak']];
    } else {
        header('Location: ' . $self); exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif (($_POST['do'] ?? '') === 'hapus') {
        // Dinonaktifkan (bukan dihapus permanen) agar riwayat pembayaran warga tetap aman
        $pdo->prepare("UPDATE warga SET aktif = 0 WHERE id = :id")->execute([':id' => (int)($_POST['id'] ?? 0)]);
        header('Location: ' . $self . '?ok=hapus'); exit;
    } else {
        $f = ['nama'   => trim((string)($_POST['nama'] ?? '')),
              'alamat' => trim((string)($_POST['alamat'] ?? '')),
              'kontak' => trim((string)($_POST['kontak'] ?? ''))];
        $idPost = (int)($_POST['id'] ?? 0);

        if (mb_strlen($f['nama']) < 3 || mb_strlen($f['nama']) > 100) $error ??= 'Nama wajib diisi (3-100 karakter).';
        if (mb_strlen($f['alamat']) < 3 || mb_strlen($f['alamat']) > 255) $error ??= 'Alamat / No. rumah wajib diisi, contoh: Blok C No. 12.';
        if (!preg_match('/^[0-9+\-\s]{6,30}$/', $f['kontak'])) $error ??= 'Kontak tidak valid. Isi nomor telepon/WhatsApp.';

        if (!$error) {
            $cek = $pdo->prepare("SELECT id FROM warga WHERE aktif = 1 AND LOWER(TRIM(nama)) = :n AND LOWER(TRIM(alamat_rumah)) = :a AND id <> :id LIMIT 1");
            $cek->execute([':n' => mb_strtolower($f['nama']), ':a' => mb_strtolower($f['alamat']), ':id' => $idPost]);
            if ($cek->fetch()) $error = 'Warga dengan nama dan alamat yang sama sudah ada.';
        }
        if (!$error) {
            if ($idPost) {
                $pdo->prepare("UPDATE warga SET nama = :n, alamat_rumah = :a, no_kontak = :k WHERE id = :id")
                    ->execute([':n' => $f['nama'], ':a' => $f['alamat'], ':k' => $f['kontak'], ':id' => $idPost]);
                header('Location: ' . $self . '?ok=edit'); exit;
            }
            $pdo->prepare("INSERT INTO warga (nama, alamat_rumah, no_kontak, aktif) VALUES (:n, :a, :k, 1)")
                ->execute([':n' => $f['nama'], ':a' => $f['alamat'], ':k' => $f['kontak']]);
            header('Location: ' . $self . '?ok=tambah'); exit;
        }
        $aksi = $idPost ? 'edit' : 'tambah';
        $idEdit = $idPost;
    }
}

$formMode = in_array($aksi, ['tambah', 'edit'], true);

if ($formMode) {
    adminHead('Form Data Warga', 'warga');
    ?>
    <div class="card form-card">
      <form method="post" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="id" value="<?= $aksi === 'edit' ? (int)$idEdit : 0 ?>">
        <?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
        <label class="fl" for="nama" style="margin-top:0">Nama</label>
        <input class="in" id="nama" name="nama" value="<?= e($f['nama']) ?>" maxlength="100" required>
        <label class="fl" for="alamat">Alamat / No. rumah</label>
        <input class="in" id="alamat" name="alamat" value="<?= e($f['alamat']) ?>" maxlength="255" required>
        <label class="fl" for="kontak">Kontak</label>
        <input class="in" id="kontak" name="kontak" value="<?= e($f['kontak']) ?>" maxlength="30" inputmode="tel" required>
        <button class="btn full" type="submit">Simpan</button>
      </form>
      <p class="note"><a href="<?= $self ?>">&larr; Kembali ke Data Warga</a></p>
    </div>
    <?php
    adminFoot();
    exit;
}

$q = trim((string)($_GET['q'] ?? ''));
$s = $pdo->prepare("SELECT id, nama, alamat_rumah, no_kontak FROM warga
                    WHERE aktif = 1 AND (nama LIKE :q1 OR alamat_rumah LIKE :q2) ORDER BY nama ASC");
$like = '%' . $q . '%';
$s->execute([':q1' => $like, ':q2' => $like]);
$daftar = $s->fetchAll();
$ok = ['tambah' => 'Warga berhasil ditambahkan.', 'edit' => 'Data warga berhasil diperbarui.', 'hapus' => 'Data warga berhasil dihapus.'][$_GET['ok'] ?? ''] ?? null;

adminHead('Data Warga', 'warga');
?>
    <div class="card">
      <?php if ($ok): ?><div class="alert ok"><?= e($ok) ?></div><?php endif; ?>
      <?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
      <div class="tools">
        <form method="get"><input class="in" name="q" value="<?= e($q) ?>" placeholder="Cari warga..."></form>
        <a class="btn" href="<?= $self ?>?aksi=tambah">+ Tambah Warga</a>
      </div>
      <div class="scroll">
        <table class="tbl stack">
          <thead><tr><th>Nama</th><th>Alamat / No. rumah</th><th>Kontak</th><th>Aksi</th></tr></thead>
          <tbody>
          <?php if (!$daftar): ?><tr><td colspan="4">Belum ada data warga.</td></tr><?php endif; ?>
          <?php foreach ($daftar as $w): ?>
            <tr>
              <td data-label="Nama"><?= e($w['nama']) ?></td>
              <td data-label="Alamat / No. rumah"><?= e($w['alamat_rumah']) ?></td>
              <td data-label="Kontak"><?= e($w['no_kontak']) ?></td>
              <td class="act">
                <a class="btn sm" href="<?= $self ?>?aksi=edit&amp;id=<?= (int)$w['id'] ?>">Edit</a>
                <form method="post" data-hapus data-nama="<?= e($w['nama']) ?>" data-alamat="<?= e($w['alamat_rumah']) ?>">
                  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                  <input type="hidden" name="do" value="hapus">
                  <input type="hidden" name="id" value="<?= (int)$w['id'] ?>">
                  <button class="btn sm out" type="submit">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <style>
      #hpModal .lo-box{max-width:420px;padding:26px}
      #hpModal h3{font-size:20px;margin:0 0 10px}
      #hpModal p{font-size:14px;color:#3D5857;margin:0 0 22px}
      #hpModal p b{color:#163B3B}
      .btn.line{background:#fff;color:var(--teal);border:1px solid var(--teal)}
      .btn.danger{background:#B42318;color:#fff}
      #hpModal .btn{padding:11px 20px;font-size:14px;border-radius:10px}
    </style>
    <div class="lo-back" id="hpModal" role="dialog" aria-modal="true" aria-labelledby="hpJudul">
      <div class="lo-box">
        <h3 id="hpJudul">Hapus data warga?</h3>
        <p>Data <b id="hpNama"></b><span id="hpAlamatWrap"> (<span id="hpAlamat"></span>)</span> akan dihapus dari daftar warga aktif. Riwayat pembayarannya tetap tersimpan.</p>
        <div class="lo-act">
          <button type="button" class="btn line" id="hpBatal">Batal</button>
          <button type="button" class="btn danger" id="hpYa">Ya, hapus</button>
        </div>
      </div>
    </div>
    <script>
    (function () {
      var m = document.getElementById('hpModal'), batal = document.getElementById('hpBatal'), ya = document.getElementById('hpYa');
      var nama = document.getElementById('hpNama'), alamat = document.getElementById('hpAlamat'), wrap = document.getElementById('hpAlamatWrap');
      var target = null;
      function tutup() { m.classList.remove('on'); target = null; }
      document.querySelectorAll('form[data-hapus]').forEach(function (f) {
        f.addEventListener('submit', function (e) {
          e.preventDefault();
          target = f;
          nama.textContent = f.getAttribute('data-nama') || '';
          var a = f.getAttribute('data-alamat') || '';
          alamat.textContent = a; wrap.hidden = !a;
          m.classList.add('on'); batal.focus();
        });
      });
      batal.addEventListener('click', tutup);
      ya.addEventListener('click', function () { if (target) { ya.disabled = true; target.submit(); } });
      m.addEventListener('click', function (e) { if (e.target === m) tutup(); });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && m.classList.contains('on')) tutup(); });
    })();
    </script>
<?php adminFoot(); ?>