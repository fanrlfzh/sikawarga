# SIKAWARGA (Sistem Informasi Kas dan Pembayaran Warga)
### RT 10 / RW 007 Perumahan Mega Regency Blok C (33 KK)

Aplikasi web pencatatan kas dan konfirmasi pembayaran iuran bulanan warga RT 10/RW 007 Perumahan Mega Regency Blok C dengan 33 Kepala Keluarga (KK).

Dibangun menggunakan:
- **PHP 8 Native terstruktur** (tanpa framework)
- **PDO (PHP Data Objects)** dengan *prepared statements* & mode exception
- **MySQL / MariaDB** (InnoDB, utf8mb4)
- **HTML, CSS, dan JavaScript Murni** (Mobile-first, Google Font Inter, tanpa library bloated)
- **Arsitektur Berjalan di XAMPP**

---

## 📁 Struktur Direktori Proyek

```text
sikawarga/
├── app/                        # Logika backend & konfigurasi (terproteksi di luar akses langsung)
│   ├── config.example.php      # Contoh template konfigurasi
│   ├── config.php              # Konfigurasi aktif (database, URL, konstanta RT)
│   ├── db.php                  # Koneksi database PDO singleton (utf8mb4 & prepared statements)
│   ├── auth.php                # Autentikasi sesi, verifikasi password hash, proteksi role
│   └── helpers.php             # Helper formatting Rupiah, tanggal ID, badges, saldo dinamis, CSRF
├── database/                   # Skema dan data awal
│   ├── schema.sql              # Struktur tabel database MySQL (tanpa kolom catatan)
│   ├── seed.sql                # Data awal (pengguna, rekening, 33 KK, transaksi iuran, log)
│   └── generate_hash.php       # Utilitas pembuat password hash (PHP password_hash)
├── public/                     # Folder web root yang dapat diakses publik via browser
│   ├── index.php               # Halaman utama & pengiriman bukti pembayaran warga
│   ├── login.php               # Halaman login Bendahara & Ketua RT
│   ├── styleguide.php          # Demo interaktif Design System (laptop, tablet, HP)
│   ├── admin/                  # Panel khusus Bendahara dan Ketua RT
│   │   ├── index.php           # Dashboard admin
│   │   ├── verifikasi.php      # Verifikasi pembayaran (HANYA Bendahara, RT mendapat 403)
│   │   ├── status.php          # Status iuran per warga 33 KK (Bendahara & Ketua RT, hanya lihat)
│   │   └── bukti.php           # Pratinjau bukti transfer aman dengan pengecekan login
│   └── assets/
│       ├── css/
│       │   └── style.css       # Desain tenang, bersih, teal #14746F, tombol 3 jenis
│       └── js/
│           └── main.js         # Drawer HP, modal konfirmasi, pilihan metode DANA/Bank
├── uploads/                    # Folder bukti transfer pembayaran (di luar public)
│   └── .gitkeep
└── README.md                   # Dokumentasi instalasi dan penggunaan
```

---

## 🗄️ Struktur Database

1. **`pengguna`**: Akun Bendahara dan Ketua RT (`id`, `username`, `password_hash`, `role` ENUM('bendahara','ketua_rt'), `nama_lengkap`, `created_at`).
2. **`warga`**: Data 33 KK warga Blok C (`id`, `nama`, `alamat_rumah`, `no_kontak`, `aktif`).
3. **`rekening_bendahara`**: Nomor rekening Bank Mandiri & akun DANA resmi RT (`id`, `id_pengguna`, `jenis` ENUM('Bank','DANA'), `nama_bank`, `no_rekening`, `atas_nama`, `is_aktif`).
4. **`pemasukan`**: Data iuran kas bulanan warga (`id`, `id_warga`, `id_pengguna`, `id_rekening`, `nominal`, `bulan_iuran`, `tahun_iuran`, `tanggal_bayar`, `metode_pembayaran`, `bukti_pembayaran`, `status` ENUM('Menunggu Verifikasi','Terverifikasi','Ditolak')).  
   *Index terpasang pada*: `(tahun_iuran, bulan_iuran, status)`.
5. **`pengeluaran`**: Pengeluaran operasional lingkungan RT 10 (`id`, `id_pengguna`, `tanggal`, `nominal`, `kategori`, `keterangan`).
6. **`log_aktivitas`**: Audit log histori aksi verifikasi/penolakan dan pencatatan kas (`id`, `id_pemasukan`, `id_pengguna`, `aktivitas`, `keterangan`, `waktu`).

> **Catatan Penting Saldo Kas:**  
> Saldo kas **TIDAK disimpan statis** di dalam tabel database. Saldo dihitung dinamis setiap saat dengan rumus:  
> `Saldo Kas = SUM(nominal pemasukan Terverifikasi) - SUM(nominal pengeluaran)`  
> Fungsi kalkulasi ini telah diimplementasikan pada `hitungRingkasanKas()` di `app/helpers.php`.

---

## 🚀 Panduan Instalasi di XAMPP

### 1. Letakkan Proyek di Folder `htdocs`
Pastikan folder proyek ini berada di direktori XAMPP Anda:
```text
C:\xampp\htdocs\sikawarga
```

### 2. Nyalakan Apache dan MySQL
Buka **XAMPP Control Panel**, lalu klik **Start** pada modul **Apache** dan **MySQL**.

---

### 3. Cara Import Database lewat phpMyAdmin

1. Buka browser Anda dan kunjungi:  
   👉 **[http://localhost/phpmyadmin](http://localhost/phpmyadmin)**
2. Klik tab **"Databases"** (atau **"Basis data"**) di bilah menu atas.
3. Pada kolom **Create database**, ketik nama basis data:  
   `sikawarga`  
   Pilih collation: `utf8mb4_unicode_ci`, lalu klik tombol **Create**.
4. Klik database `sikawarga` yang baru dibuat pada daftar sebelah kiri.
5. Klik tab **"Import"** di bilah menu atas:
   - Klik tombol **"Choose File"** (atau **"Pilih Berkas"**).
   - Navigasikan ke file: `C:\xampp\htdocs\sikawarga\database\schema.sql`.
   - Gulir ke bawah dan klik tombol **"Import"** (atau **"Kirim"**). Tunggu hingga muncul centang hijau sukses.
6. Masih di dalam database `sikawarga`, klik tab **"Import"** sekali lagi:
   - Klik tombol **"Choose File"**.
   - Navigasikan ke file: `C:\xampp\htdocs\sikawarga\database\seed.sql`.
   - Gulir ke bawah dan klik tombol **"Import"**.
7. Selesai! Seluruh tabel dan 33 data KK warga beserta contoh pemasukan/pengeluaran telah terpasang.

#### *Alternatif Cepat via Command Prompt / Terminal:*
```bash
# Masuk ke MySQL XAMPP dan import otomatis
C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\sikawarga\database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\sikawarga\database\seed.sql
```

---

### 4. Konfigurasi `app/config.php`
File `app/config.php` sudah disiapkan dengan pengaturan default XAMPP:
- Host: `localhost`
- Database: `sikawarga`
- User: `root`
- Password: *(kosong)*
- Port: `3306`

Jika konfigurasi database Anda berbeda, sesuaikan nilai pada `app/config.php` (tersedia template di `app/config.example.php`).

---

## 🌐 Cara Mengakses Aplikasi di Browser

Buka peramban (Chrome / Edge / Firefox) dan buka tautan berikut:

| Halaman | Tautan URL | Keterangan |
| :--- | :--- | :--- |
| **Beranda Publik** | [http://localhost/sikawarga/public](http://localhost/sikawarga/public) | Halaman muka warga, ringkasan saldo, info rekening kas RT |
| **Style Guide & Design System** | [http://localhost/sikawarga/public/styleguide.php](http://localhost/sikawarga/public/styleguide.php) | **Showcase seluruh komponen UI & pengujian responsif** |
| **Login Pengurus** | [http://localhost/sikawarga/public/login.php](http://localhost/sikawarga/public/login.php) | Halaman login Bendahara & Ketua RT |
| **Dashboard Admin** | [http://localhost/sikawarga/public/admin/](http://localhost/sikawarga/public/admin/) | Panel pengurus dengan metrik kas dinamis |

---

## 🔑 Kredensial Akun Bawaan (Seed Data)

Password telah di-hash secara aman menggunakan algoritma standar PHP `password_hash()` (BCRYPT):

| Peran (Role) | Username | Password | Nama Pengurus |
| :--- | :--- | :--- | :--- |
| **Bendahara RT** | `bendahara` | `bendahara123` | Hj. Siti Aminah, S.E. |
| **Ketua RT** | `ketua_rt` | `ketua123` | Bpk. H. Rahmat Hidayat |

*Catatan: Pada halaman login telah disediakan tombol chip demo untuk mengisi kredensial secara otomatis.*

---

## 🎨 Spesifikasi Design System (Tahap 1)

1. **Palet Warna**:
   - **Teal / Hijau Tua RT (Primary)**: `#0f766e` (Hover: `#115e59`, Light: `#ccfbf1`, Sidebar: `#134e4a`).
   - **Oranye Lembut (Accent)**: `#ea580c` (Soft background: `#fff7ed`, Border: `#fed7aa`).
   - **Status Pembayaran**:
     - *Terverifikasi*: Hijau `#16a34a` (bg: `#f0fdf4`, border: `#bbf7d0`).
     - *Menunggu Verifikasi*: Kuning/Amber `#d97706` (bg: `#fffbeb`, border: `#fde68a`).
     - *Ditolak*: Merah `#dc2626` (bg: `#fef2f2`, border: `#fecaca`).
2. **Tipografi**:
   - Google Font `Inter` dengan fallback `system-ui, -apple-system, sans-serif`.
   - Ukuran dasar 16px, hierarki judul yang terukur.
3. **Aksesibilitas Mobile & Layar Sentuh**:
   - Semua tombol (`.btn`) memiliki **tinggi minimal 44px** untuk kemudahan sentuhan jari.
   - Form kontrol (`.form-control`, `.form-select`) dengan tinggi 44px dan focus ring yang jelas.
4. **Responsivitas (Mobile-First)**:
   - **Smartphone (< 768px)**:
     - Form tampil dalam 1 kolom vertikal.
     - Top bar dengan tombol hamburger & drawer samping off-canvas.
     - **Tabel Responsif Kartu**: Tabel iuran otomatis bertransformasi menjadi kartu mandiri yang rapi (menggunakan atribut `data-label`), menghilangkan horizontal scrolling.
   - **Tablet (768px - 1023px)**:
     - Sidebar ringkas mode ikon (72px) hemat ruang.
     - Form dan grid statistik 2 kolom.
   - **Laptop / Layar Lebar (≥ 1024px)**:
     - Sidebar permanen penuh (260px).
     - Form multi-kolom rapi (`.form-grid-2`).
     - Grid ringkasan statistik 4 kolom.
5. **Komponen Interaktif**:
   - Modal dialog konfirmasi verifikasi dan penolakan iuran.
   - Toast notification mengambang dengan auto-dismiss.
   - Dropzone area upload struk/bukti transfer file.
   - Komponen keadaan kosong (*Empty State*).

---
&copy; 2026 RT 10 / RW 007 Perumahan Mega Regency Blok C. All rights reserved.
