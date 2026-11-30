<?php
/**
 * SIKAWARGA - Panduan Desain & Demo Komponen (Style Guide)
 * RT 10/RW 007 Perumahan Mega Regency Blok C
 */

require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/helpers.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panduan Desain - <?= APP_NAME ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="admin-wrapper">

  <!-- BACKDROP MENU MOBILE -->
  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <!-- SIDEBAR ADMIN (PUTIH/ABU MUDA) -->
  <aside class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-brand">
      <div>
        <div class="brand-text"><?= APP_NAME ?></div>
        <div class="brand-subtext"><?= APP_RT_RW ?> &bull; Blok C</div>
      </div>
      <button type="button" class="modal-close" id="sidebarCloseBtn" style="color:var(--color-text-muted);" aria-label="Tutup Menu">
        <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
        </svg>
      </button>
    </div>

    <nav class="sidebar-nav">
      <a href="index.php" class="nav-link">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
        </svg>
        <span>Halaman Utama</span>
      </a>

      <a href="styleguide.php" class="nav-link active">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4 4 4 0 014-4 4 4 0 014 4 4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/>
        </svg>
        <span>Panduan Desain</span>
      </a>

      <a href="admin/verifikasi.php" class="nav-link">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span>Verifikasi (Bendahara)</span>
      </a>

      <a href="admin/status.php" class="nav-link">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
        </svg>
        <span>Status Iuran Warga</span>
      </a>

      <a href="login.php" class="nav-link">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
        </svg>
        <span>Login</span>
      </a>
    </nav>

    <div class="sidebar-footer">
      <div class="sidebar-user-name">Sistem Kas RT 10</div>
      <div class="sidebar-user-role">Mega Regency Blok C</div>
    </div>
  </aside>

  <!-- KONTEN UTAMA -->
  <div class="admin-main">
    
    <!-- TOPBAR -->
    <header class="admin-topbar">
      <div class="d-flex align-center gap-3">
        <button type="button" class="btn-hamburger" id="btnHamburger" aria-label="Buka Menu">
          <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
        </button>
        <div>
          <h1 class="page-title" style="margin: 0;">Panduan Desain &amp; Komponen</h1>
          <div class="text-xs text-muted">Desain tenang, bersih, dan mudah digunakan orang awam</div>
        </div>
      </div>

      <div>
        <a href="admin/status.php" class="btn btn-primary btn-sm">Buka Halaman Status</a>
      </div>
    </header>

    <main class="admin-content">

      <!-- 1. PALET WARNA -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">1. Palet Warna Utama &amp; Status</div>
        </div>
        <div class="card-body">
          <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: var(--space-3);">
            
            <div style="border: 1px solid var(--color-border); border-radius: var(--radius-btn); overflow: hidden;">
              <div style="height: 48px; background: #14746F;"></div>
              <div style="padding: 8px; font-size: 0.75rem;">
                <div class="font-bold">Teal Utama</div>
                <div class="text-muted">#14746F</div>
              </div>
            </div>

            <div style="border: 1px solid var(--color-border); border-radius: var(--radius-btn); overflow: hidden;">
              <div style="height: 48px; background: #E6F4F3;"></div>
              <div style="padding: 8px; font-size: 0.75rem;">
                <div class="font-bold">Teal Muda (Menu)</div>
                <div class="text-muted">#E6F4F3</div>
              </div>
            </div>

            <div style="border: 1px solid var(--color-border); border-radius: var(--radius-btn); overflow: hidden;">
              <div style="height: 48px; background: #1F2937;"></div>
              <div style="padding: 8px; font-size: 0.75rem;">
                <div class="font-bold" style="color:#FFF;">Teks Utama</div>
                <div class="text-muted">#1F2937</div>
              </div>
            </div>

            <div style="border: 1px solid var(--color-border); border-radius: var(--radius-btn); overflow: hidden;">
              <div style="height: 48px; background: #6B7280;"></div>
              <div style="padding: 8px; font-size: 0.75rem;">
                <div class="font-bold" style="color:#FFF;">Teks Sekunder</div>
                <div class="text-muted">#6B7280</div>
              </div>
            </div>

            <div style="border: 1px solid var(--color-border); border-radius: var(--radius-btn); overflow: hidden;">
              <div style="height: 48px; background: #F7F8FA; border-bottom: 1px solid var(--color-border);"></div>
              <div style="padding: 8px; font-size: 0.75rem;">
                <div class="font-bold">Latar Belakang</div>
                <div class="text-muted">#F7F8FA</div>
              </div>
            </div>

            <div style="border: 1px solid var(--color-border); border-radius: var(--radius-btn); overflow: hidden;">
              <div style="height: 48px; background: #16A34A;"></div>
              <div style="padding: 8px; font-size: 0.75rem;">
                <div class="font-bold" style="color:#FFF;">Hijau Status</div>
                <div class="text-muted">#16A34A</div>
              </div>
            </div>

            <div style="border: 1px solid var(--color-border); border-radius: var(--radius-btn); overflow: hidden;">
              <div style="height: 48px; background: #D97706;"></div>
              <div style="padding: 8px; font-size: 0.75rem;">
                <div class="font-bold" style="color:#FFF;">Kuning Status</div>
                <div class="text-muted">#D97706</div>
              </div>
            </div>

            <div style="border: 1px solid var(--color-border); border-radius: var(--radius-btn); overflow: hidden;">
              <div style="height: 48px; background: #DC2626;"></div>
              <div style="padding: 8px; font-size: 0.75rem;">
                <div class="font-bold" style="color:#FFF;">Merah Status</div>
                <div class="text-muted">#DC2626</div>
              </div>
            </div>

          </div>
        </div>
      </div>

      <!-- 2. TIGA JENIS TOMBOL (MIN 44PX) -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">2. Tiga Jenis Tombol (Tinggi Min 44px)</div>
        </div>
        <div class="card-body">
          <div class="d-flex gap-3" style="flex-wrap: wrap;">
            <!-- 1. Utama -->
            <button type="button" class="btn btn-primary">
              Tombol Utama (Teal)
            </button>

            <!-- 2. Sekunder -->
            <button type="button" class="btn btn-secondary">
              Tombol Sekunder (Outline)
            </button>

            <!-- 3. Bahaya -->
            <button type="button" class="btn btn-danger">
              Tombol Bahaya (Merah)
            </button>

            <button type="button" class="btn btn-primary" disabled>
              Tombol Nonaktif
            </button>
          </div>
        </div>
      </div>

      <!-- 3. BADGE STATUS KECIL -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">3. Badge Status</div>
        </div>
        <div class="card-body">
          <div class="d-flex gap-3" style="flex-wrap: wrap;">
            <span class="badge badge-success">
              <span class="badge-dot"></span> Sudah Bayar
            </span>

            <span class="badge badge-warning">
              <span class="badge-dot"></span> Menunggu Verifikasi
            </span>

            <span class="badge badge-danger">
              <span class="badge-dot"></span> Belum Bayar
            </span>

            <span class="badge badge-neutral">DANA</span>
            <span class="badge badge-neutral">Bank Mandiri</span>
            <span class="badge badge-primary">Bendahara</span>
            <span class="badge badge-primary">Ketua RT</span>
          </div>
        </div>
      </div>

      <!-- 4. FORM DENGAN DUA TOMBOL METODE DANA / BANK -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">4. Form Warga (Tanpa Catatan &amp; Tanpa Tanggal Bayar)</div>
            <div class="card-subtitle">Pilihan metode pembayaran berupa 2 tombol dengan nomor rekening otomatis</div>
          </div>
        </div>
        <div class="card-body">
          <form onsubmit="event.preventDefault(); alert('Demo form: Data siap disimpan.');">
            <div class="form-grid form-grid-2">
              
              <div class="form-group col-span-2">
                <label class="form-label" for="demoWarga">Nama Warga (Kepala Keluarga)</label>
                <select id="demoWarga" class="form-select">
                  <option>Bambang Sutrisno &mdash; Blok C1 No. 01</option>
                  <option>Budi Santoso &mdash; Blok C1 No. 02</option>
                </select>
              </div>

              <div class="form-group">
                <label class="form-label" for="demoBulan">Bulan Iuran</label>
                <select id="demoBulan" class="form-select">
                  <option>Oktober</option>
                  <option>November</option>
                </select>
              </div>

              <div class="form-group">
                <label class="form-label" for="demoTahun">Tahun</label>
                <select id="demoTahun" class="form-select">
                  <option>2026</option>
                </select>
              </div>

              <!-- DUA TOMBOL PILIHAN DANA DAN BANK -->
              <div class="form-group col-span-2">
                <label class="form-label">Metode Pembayaran</label>
                <div class="payment-toggle-group">
                  <div class="payment-toggle-btn active" data-metode="DANA">
                    <div class="payment-toggle-title">DANA</div>
                    <div class="text-xs text-muted">Aplikasi Dompet Digital</div>
                  </div>

                  <div class="payment-toggle-btn" data-metode="Bank">
                    <div class="payment-toggle-title">Transfer Bank</div>
                    <div class="text-xs text-muted">Bank Mandiri</div>
                  </div>
                </div>

                <div id="rekeningDanaInfo" class="rekening-info-box">
                  <div class="text-xs text-muted mb-1">Nomor Akun DANA Kas RT:</div>
                  <div class="rekening-number">0812-9876-5432</div>
                  <div class="text-xs text-muted">Atas Nama: <strong>Kas RT 10 Mega Regency</strong></div>
                </div>

                <div id="rekeningBankInfo" class="rekening-info-box" style="display: none;">
                  <div class="text-xs text-muted mb-1">Nomor Rekening Mandiri:</div>
                  <div class="rekening-number">156-00-1928374-1</div>
                  <div class="text-xs text-muted">Atas Nama: <strong>Siti Aminah</strong> (Bendahara)</div>
                </div>
              </div>

              <!-- UNGGAH BUKTI FILE -->
              <div class="form-group col-span-2">
                <label class="form-label">Bukti Pembayaran</label>
                <div class="file-upload-box">
                  <input type="file" id="demoFile" accept=".jpg,.jpeg,.png,.pdf,.webp">
                  <div class="file-text-indicator text-sm font-medium mb-1">
                    Klik di sini untuk memilih foto bukti transfer
                  </div>
                  <div class="text-xs text-muted">
                    Format didukung: JPG, PNG, PDF (Maksimal 2 MB)
                  </div>
                </div>
              </div>

            </div>

            <!-- Satu Tindakan Utama -->
            <div class="d-flex justify-end mt-4">
              <button type="submit" class="btn btn-primary btn-block">
                Kirim Pembayaran
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- 5. TABEL BERSIH (RESPONSIF KARTU DI HP) -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">5. Tabel Bersih (Tanpa Zebra, Garis Tipis, Menjadi Kartu di HP)</div>
            <div class="card-subtitle">Uji coba dengan mengecilkan browser ke 360px untuk melihat transformasi kartu</div>
          </div>
        </div>
        <div class="table-responsive">
          <table class="table table-card-mobile">
            <thead>
              <tr>
                <th>No</th>
                <th>Nama Warga</th>
                <th>Alamat Rumah</th>
                <th>Status</th>
                <th>Tanggal Bayar</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td data-label="No" class="text-muted">1</td>
                <td data-label="Nama Warga" class="font-semibold">Bambang Sutrisno</td>
                <td data-label="Alamat Rumah">Blok C1 No. 01</td>
                <td data-label="Status">
                  <span class="badge badge-success"><span class="badge-dot"></span> Sudah Bayar</span>
                </td>
                <td data-label="Tanggal Bayar">01 Oktober 2026</td>
              </tr>
              <tr>
                <td data-label="No" class="text-muted">2</td>
                <td data-label="Nama Warga" class="font-semibold">Dedi Kurniawan</td>
                <td data-label="Alamat Rumah">Blok C1 No. 05</td>
                <td data-label="Status">
                  <span class="badge badge-danger"><span class="badge-dot"></span> Belum Bayar</span>
                </td>
                <td data-label="Tanggal Bayar">-</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- 6. MODAL KONFIRMASI TENANG -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">6. Dialog Konfirmasi Tindakan</div>
        </div>
        <div class="card-body">
          <div class="d-flex gap-3">
            <button type="button" class="btn btn-primary" data-modal-target="#modalDemoSetujui">
              Buka Konfirmasi Setujui
            </button>
            <button type="button" class="btn btn-danger" data-modal-target="#modalDemoTolak">
              Buka Dialog Tolak
            </button>
          </div>
        </div>
      </div>

    </main>
  </div>
</div>

<!-- Modal Demo Setujui -->
<div class="modal-backdrop" id="modalDemoSetujui">
  <div class="modal-dialog">
    <div class="modal-header">
      <div class="modal-title">Konfirmasi Persetujuan</div>
      <button type="button" class="modal-close" data-modal-close aria-label="Tutup">&times;</button>
    </div>
    <div class="modal-body">
      <p class="mb-3">Setujui pembayaran iuran kas dari <strong>Bambang Sutrisno</strong> sebesar <strong>Rp 50.000</strong>?</p>
      <p class="text-xs text-muted" style="margin:0;">Nominal akan otomatis ditambahkan ke saldo kas yang berjalan.</p>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
      <button type="button" class="btn btn-primary" data-modal-close onclick="alert('Pembayaran disetujui');">
        Setujui Pembayaran
      </button>
    </div>
  </div>
</div>

<!-- Modal Demo Tolak -->
<div class="modal-backdrop" id="modalDemoTolak">
  <div class="modal-dialog">
    <div class="modal-header">
      <div class="modal-title text-danger">Tolak Pembayaran</div>
      <button type="button" class="modal-close" data-modal-close aria-label="Tutup">&times;</button>
    </div>
    <div class="modal-body">
      <p class="text-sm mb-3">Masukkan alasan penolakan iuran agar warga dapat memperbaikinya:</p>
      <div class="form-group">
        <label class="form-label" for="demoAlasan">Alasan Penolakan <span class="required">*</span></label>
        <textarea id="demoAlasan" class="form-control" rows="3" placeholder="Contoh: Bukti transfer buram atau tidak terbaca..."></textarea>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
      <button type="button" class="btn btn-danger" data-modal-close onclick="alert('Pembayaran ditolak.');">
        Tolak Pembayaran
      </button>
    </div>
  </div>
</div>

<script src="assets/js/main.js"></script>
</body>
</html>
