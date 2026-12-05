# AGENTS.md — SIPERPUS (Sistem Informasi Perpustakaan Ruang Baca Prodi)

## 1. Ringkasan Tech Stack

SIPERPUS dibangun menggunakan **PHP 8.3 Native** berarsitektur modular dengan **PDO**, database **MySQL 8 / MariaDB 10.11 (InnoDB)**, dan **Apache Web Server** (`.htaccess`). Layer antarmuka menggunakan Server-Rendered PHP dengan **Bootstrap 5.3**, **Bootstrap Icons**, dan **Chart.js** melalui CDN. Dokumen PDF dihasilkan menggunakan **Dompdf** (via Composer), konfigurasi dikelola via `.env`, dan backup database menggunakan `mysqldump`.

## 2. Struktur Folder

```text
perpustakaan_web/
├── .env                  # Kredensial & config environment lokal (jangan di-commit)
├── .env.example          # Template konfigurasi environment untuk deployment
├── .htaccess             # Proteksi akses langsung ke folder sensitif di Apache
├── config/               # Konfigurasi koneksi PDO dan loader environment
├── includes/             # Middleware auth/RBAC, CSRF, settings, audit log, & layout UI
├── public/               # Entry point halaman web (OPAC, CRUD, sirkulasi, laporan)
│   └── .htaccess         # Nonaktifkan directory listing & keamanan dasar public
├── reports/              # Template HTML/CSS PDF untuk Dompdf (laporan, kartu, struk)
├── sql/                  # Skema database relasional & seeder data awal
├── tests/                # Skrip verifikasi regression & E2E (verify.sh; diblokir di .htaccess)
└── vendor/               # Dependency Composer (Dompdf; jangan di-commit)
```

## 3. Konvensi Kode

- **Naming**:
  - Gunakan huruf kecil (*lowercase*) dan `snake_case` untuk nama file PHP (`laporan_pdf.php`, `audit_log.php`), nama fungsi helper (`aman()`, `csrf_field()`, `log_audit()`), serta nama tabel dan kolom database.
  - Gunakan `$camelCase` untuk nama variabel PHP dan `UPPER_SNAKE_CASE` untuk konstanta serta kunci `.env`.
  - Gunakan `PascalCase` bila membuat class helper PHP.
- **Style**:
  - Ikuti gaya **PSR-12** (indentasi 4 spasi, UTF-8 tanpa BOM, baris akhir LF).
  - Selalu gunakan `require_once __DIR__ . '/...'` untuk memuat file internal agar path aman di localhost maupun hosting Linux.
  - Tulis komentar singkat hanya untuk menjelaskan *alasan* logika bisnis (misal perhitungan denda atau locking stok), bukan mengulang kode.
  - Gunakan **Bootstrap Icons** (`bi bi-...`) untuk seluruh ikon UI; jangan gunakan emoji.
  - Ikuti seluruh design tokens (palet UNG Maroon `#7B112C`, tipografi, spacing, radius) dan spesifikasi komponen yang tertulis di `DESIGN.md`.
- **Pola Wajib**:
  - **Database & SQL**: Wajib gunakan *prepared statement* PDO dengan `PDO::ATTR_EMULATE_PREPARES => false` dan `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`.
  - **Transaksi Sirkulasi**: Wajib bungkus peminjaman multi-buku (`peminjaman` + `detail_peminjaman`) dan pengembalian stok dalam transaksi atomik (`BEGIN`/`COMMIT`/`ROLLBACK`) dengan `SELECT ... FOR UPDATE`.
  - **Keamanan**: Wajib sanitasi semua output HTML via `aman()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`), validasi token CSRF pada seluruh endpoint `POST`, hash password dengan `password_hash()`, verifikasi via `password_verify()`, dan jalankan `session_regenerate_id(true)` saat login.
  - **Session & Error Handling**: Set cookie session `HttpOnly`, `SameSite=Lax`, `use_strict_mode=1`, dan `Secure` otomatis pada HTTPS; matikan `display_errors` di `APP_ENV=production` dan tampilkan pesan ramah pengguna.
  - **RBAC & Audit**: Pisahkan akses `admin` vs `petugas` di middleware (`require_login()`, `require_admin()`); catat seluruh aksi kritikal (login, CRUD, sirkulasi, ubah pengaturan) ke tabel `audit_logs`.
  - **Validasi Input**: Wajib lakukan validasi *server-side* pada semua input sebelum menyentuh database; gunakan pola PRG (*Post-Redirect-Get*, HTTP 303) setelah mutasi.

## 4. Perintah

| Tugas | Perintah |
| :--- | :--- |
| **Install dependency** | `composer install` (atau `composer require dompdf/dompdf` saat inisialisasi) |
| **Impor database** | `mysql -h 127.0.0.1 -u root -p < sql/perpustakaan.sql` |
| **Run (dev)** | Akses via Apache lokal: `http://localhost/pertemuan_12/perpustakaan_web/public/` |
| **Lint (semua file)** | `find config includes public reports -name "*.php" -exec php -l {} +` |
| **Lint (satu file)** | `php -l public/<nama_file>.php` |
| **Test (semua)** | `bash tests/verify.sh` (verifikasi endpoint HTTP, RBAC, CRUD, transaksi stok, & PDF) |
| **Test (satu file)** | `curl -i http://localhost/pertemuan_12/perpustakaan_web/public/<nama_file>.php` |
| **Backup database** | `mysqldump -h 127.0.0.1 -u root -p perpustakaan_web > backup_$(date +%F).sql` |
| **Build** | Tidak memerlukan build step (PHP native + CDN) |

## 5. Yang TIDAK Boleh Dilakukan

- **Jangan gunakan emoji** di seluruh antarmuka web maupun template PDF (wajib gunakan Bootstrap Icons).
- **Jangan commit file `.env` atau folder `vendor/`** ke repositori (mencegah kebocoran kredensial dan bloat repo).
- **Jangan tambah dependency Composer baru tanpa izin** (jaga proyek tetap ringan dan mudah dirawat).
- **Jangan ubah skema database secara manual tanpa memperbarui `sql/perpustakaan.sql`** (menjaga reproduksibilitas saat deploy/demo).
- **Jangan gabungkan variabel langsung ke query SQL** (rawan SQL Injection; wajib *prepared statement* PDO).
- **Jangan ubah `stok_tersedia` atau `stok_total` di luar transaksi database atomik** (mencegah *stock discrepancy*).
- **Jangan hapus data buku yang masih memiliki item berstatus `dipinjam`** (menjaga integritas riwayat sirkulasi).
- **Jangan tampilkan error teknis PHP/SQL ke pengguna saat `APP_ENV=production`** (rawan kebocoran informasi server).
- **Jangan ganti stack ke framework backend berat atau SPA** seperti Laravel atau React/Next.js (stack dikunci ke PHP 8.3 Native + Bootstrap 5.3).
- **Jangan implementasikan standar MARC21/Z39.50 atau *stock opname* barcode scanner** (out of scope).
- **Jangan bangun integrasi SSO / SIAKAD kampus** (out of scope).
- **Jangan tambahkan notifikasi otomatis WhatsApp, Email, atau SMS** (out of scope).
- **Jangan buat akun login mahasiswa, *self-checkout*, atau *booking online*** (out of scope).
- **Jangan tambahkan arsitektur multi-cabang atau multi-tenant** (out of scope).
