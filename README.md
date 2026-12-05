# SIPERPUS — Sistem Informasi Perpustakaan Ruang Baca Prodi

Aplikasi web Sistem Informasi Perpustakaan berbasis **PHP 8.3 Native + PDO + MySQL** yang dirancang untuk kebutuhan operasional ruang baca program studi kampus. Proyek ini dikembangkan dari modul praktikum Pemrograman Web menuju aplikasi siap pakai dengan fokus pada sirkulasi multi-buku, perhitungan denda otomatis, audit log, dan pelaporan **Harian, Bulanan, dan Tahunan berformat PDF**.

## Dokumentasi Proyek

- [PRD.md](PRD.md) — Product Requirements Document, ERD, arsitektur sistem, komparasi tech stack, dan target SLA/SLO.
- [DESIGN.md](DESIGN.md) — Design Brief lengkap (Editorial Archival Utility dengan palet UNG Maroon `#7B112C`, design tokens, user flow, component library, dan standar WCAG 2.2 AA).
- [AGENTS.md](AGENTS.md) — Konvensi kode, aturan teknis, perintah lokal, dan batasan implementasi.
- [CHANGELOG.md](CHANGELOG.md) — Riwayat rilis dan perubahan versi SemVer (`v1.0.0`).

## Fitur Utama (v1.0.0)

- **Katalog Publik (OPAC):** Pencarian buku berdasarkan judul/penulis/kategori beserta lokasi rak dan status ketersediaan tanpa login.
- **Autentikasi & RBAC:** Login aman (`password_hash`, session regenerasi, CSRF, *rate limiting*) dengan pemisahan peran **Admin** dan **Petugas**.
- **Dashboard Operasional:** Kartu ringkasan KPI, grafik tren peminjaman 12 bulan (Chart.js), dan daftar jatuh tempo.
- **Manajemen Koleksi & Anggota:** CRUD buku, kategori, dan anggota lengkap dengan **Cetak Kartu Anggota PDF**.
- **Sirkulasi Multi-Buku & Denda:** Peminjaman 1–3 buku dalam 1 kode transaksi secara atomik, perpanjangan, pengembalian parsial/penuh, perhitungan denda keterlambatan/rusak/hilang, dan **Cetak Struk Peminjaman PDF**.
- **Laporan Periodik PDF:** Pratinjau web dan ekspor **Laporan Harian, Bulanan, dan Tahunan** dalam format PDF (Dompdf) lengkap dengan kop dinamis dan blok tanda tangan.
- **Pengaturan Dinamis & Audit Log (Admin):** Pengaturan kop PDF, tarif denda, batas pinjam, kelola petugas, dan peninjauan catatan aktivitas kritikal (*read-only*).

## Tech Stack

- **Backend:** PHP 8.3 Native (modular) + PDO (`ATTR_EMULATE_PREPARES => false`)
- **Database:** MySQL 8 / MariaDB 10.11 (InnoDB)
- **Frontend:** Server-Rendered PHP + Bootstrap 5.3 + Bootstrap Icons + Chart.js
- **PDF Engine:** Dompdf (via Composer)
- **Web Server:** Apache (`.htaccess`)

## Instalasi Lokal

1. Clone repositori ke direktori web server lokal (mis. `/var/www/html/` atau `htdocs/`):
   ```bash
   git clone https://github.com/ald0saman/siperpus.git perpustakaan_web
   cd perpustakaan_web
   ```
2. Salin berkas konfigurasi environment lalu sesuaikan kredensial MySQL lokal:
   ```bash
   cp .env.example .env
   ```
3. Impor skema database dan data awal ke MySQL:
   ```bash
   mysql -h 127.0.0.1 -u root -p < sql/perpustakaan.sql
   ```
4. Install dependency PHP:
   ```bash
   composer install
   ```
5. Akses aplikasi melalui web server lokal:
   `http://localhost/pertemuan_12/perpustakaan_web/public/`

## Akun Demo Lokal (Seeder)

> **Peringatan Produksi:** Segera ubah seluruh password bawaan melalui menu **Kelola Petugas** setelah impor awal di lingkungan produksi.

| Peran | Username | Password Default | Hak Akses |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin` | `admin123` | Akses penuh termasuk Pengaturan, Kelola Petugas, dan Audit Log |
| **Petugas** | `petugas` | `petugas123` | Operasional katalog, anggota, sirkulasi, kartu/struk, dan laporan |

## Verifikasi & Pengujian

- **Lint PHP seluruh codebase:**
  ```bash
  find config includes public reports -name "*.php" -exec php -l {} +
  ```
- **Suite Pengujian Otomatis (Regression, E2E, Keamanan, 5 PDF, & Performa SLO):**
  ```bash
  bash tests/verify.sh
  ```

## Panduan Deployment (Produksi)

1. Unggah proyek ke hosting/VPS (jangan unggah `.env` lokal maupun `vendor/` dari mesin dev; jalankan `composer install --no-dev --optimize-autoloader` di server).
2. Arahkan `DocumentRoot` ke folder `public/` (disarankan agar `.env` dan folder non-publik berada di luar web root). Jika menggunakan shared hosting tanpa akses `DocumentRoot`, pastikan `AllowOverride All` dan `mod_rewrite` aktif agar `.htaccess` di root proyek memblokir akses langsung ke `.env`, `config/`, `includes/`, `reports/`, `sql/`, `tests/`, `vendor/`, dan `.git/`.
3. Buat berkas `.env` baru di server dengan `APP_ENV=production` (`display_errors=0`) dan kredensial database produksi.
4. Impor `sql/perpustakaan.sql` ke database produksi, lalu segera ubah password akun default `admin` dan `petugas`.
5. Aktifkan HTTPS (SSL) agar flag cookie `Secure` aktif otomatis, dan jadwalkan backup harian `mysqldump`.

## Checklist Rilis Produksi

- [x] `.env.example` lengkap dan `.env` serta `vendor/` terabaikan di `.gitignore` (tidak ter-track Git).
- [x] `APP_ENV=production` mematikan `display_errors` di `includes/init.php`.
- [x] `sql/perpustakaan.sql` teruji *clean install* beserta seeder awal.
- [x] `tests/verify.sh` lulus 100% dan direktori `tests/` diblokir HTTP `403` oleh `.htaccess`.
- [x] Backup dan restore via `mysqldump` teruji pada database bersih.

## Backup, Restore, & Rencana Rollback

### Backup & Restore Database
- **Backup harian (target RPO <= 24 jam):**
  ```bash
  mysqldump -h 127.0.0.1 -u <db_user> -p --single-transaction <db_name> > backup_$(date +%F).sql
  ```
- **Restore database (target RTO <= 1 jam):**
  ```bash
  mysql -h 127.0.0.1 -u <db_user> -p <db_name> < backup_YYYY-MM-DD.sql
  ```

### Prosedur Rollback Rilis
1. **Aktifkan mode pemeliharaan / hentikan trafik mutasi sementara** untuk mencegah transaksi setengah jalan saat pemulihan.
2. **Rollback kode aplikasi** ke tag rilis stabil sebelumnya atau commit terakhir sebelum deploy:
   ```bash
   git fetch --tags
   git checkout v1.0.0
   composer install --no-dev --optimize-autoloader
   ```
3. **Rollback database (hanya jika ada perubahan skema/data yang rusak)** menggunakan berkas dump terakhir sebelum rilis:
   ```bash
   mysql -h 127.0.0.1 -u <db_user> -p <db_name> < backup_pre_release.sql
   ```
4. **Verifikasi pasca-rollback:** Jalankan `find config includes public reports -name "*.php" -exec php -l {} +` dan pastikan OPAC (`public/index.php`), Login (`public/login.php`), serta Export PDF kembali merespons normal.

## Keamanan

- Kredensial database dikelola lewat `.env` dan diabaikan di `.gitignore`.
- Semua query menggunakan *prepared statement* PDO; seluruh output HTML disanitasi dengan `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- Form mutasi dilindungi token CSRF dan proteksi `.htaccess` memblokir akses langsung ke direktori non-publik.
