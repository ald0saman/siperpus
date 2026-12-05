# Changelog

Seluruh perubahan penting pada proyek **SIPERPUS (Sistem Informasi Perpustakaan Ruang Baca Prodi)** didokumentasikan pada berkas ini. Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/) dan penomoran versi mengacu pada [Semantic Versioning](https://semver.org/lang/id/).

## [1.0.0] - 2026-12-06

### Added
- **Skema & Seeder Database Relasional** (`sql/perpustakaan.sql`): 8 tabel InnoDB (`users`, `kategori`, `buku`, `anggota`, `peminjaman`, `detail_peminjaman`, `pengaturan`, `audit_logs`), 6 foreign key, 5 indeks komposit, constraint `CHECK (stok_tersedia <= stok_total)`, serta data awal realistis lintas tahun 2025–2026.
- **Fondasi Modular PHP 8.3 & Keamanan Inti** (`config/`, `includes/`): Koneksi PDO (`ATTR_EMULATE_PREPARES => false`), loader `.env`, session hardening (`HttpOnly`, `SameSite=Lax`, `use_strict_mode=1`, `Secure` pada HTTPS), proteksi CSRF, helper sanitasi `aman()`, pengaturan dinamis, dan pencatat `audit_logs` *append-only*.
- **Design System Editorial Archival Utility** (`public/assets/css/app.css`, `includes/layout_header.php`, `includes/layout_footer.php`, `includes/ui_components.php`): Palet UNG Maroon (`#7B112C`) & Warm Paper (`#F7F5F0`), komponen `AppShell`, `KpiCard`, `ContentSurface`, `DataTable`, `StatusBadge`, `ToastAlert`, `EmptyState`, standar WCAG 2.2 AA, dan 100% Bootstrap Icons tanpa emoji.
- **Katalog Publik (OPAC) & Autentikasi** (`public/index.php`, `public/login.php`, `public/logout.php`): Pencarian buku tanpa login dengan filter kategori dan lokasi rak, verifikasi password `password_hash()`/`password_verify()`, pembatasan percobaan login (5 kali/60 detik, HTTP 429), regenerasi session, dan logout `POST` ber-CSRF.
- **Dashboard Operasional** (`public/dashboard.php`): 5 kartu KPI utama, grafik tren peminjaman 12 bulan via Chart.js, serta daftar peminjaman mendekati/melewati jatuh tempo.
- **Manajemen Master & Kartu Anggota PDF** (`public/kategori.php`, `public/buku.php`, `public/anggota.php`, `public/cetak_kartu.php`, `reports/template_kartu.php`): CRUD kategori, buku (validasi stok & proteksi hapus jika dipinjam), anggota (riwayat pinjam & status), serta cetak Kartu Anggota PDF via Dompdf.
- **Sirkulasi Multi-Buku, Denda, & Struk PDF** (`public/sirkulasi.php`, `public/cetak_struk.php`, `reports/template_struk.php`): Transaksi peminjaman 1–3 buku secara atomik (`BEGIN`/`COMMIT`/`SELECT ... FOR UPDATE`), perpanjangan jatuh tempo, pengembalian parsial/penuh dengan perhitungan otomatis denda keterlambatan dan kondisi (`baik`, `rusak`, `hilang`), auto-close status transaksi, serta cetak Struk PDF.
- **Laporan Periodik & Export PDF** (`public/laporan.php`, `public/laporan_pdf.php`, `includes/laporan_helper.php`, `reports/template_laporan.php`): Pratinjau dan ekspor PDF Laporan Harian, Bulanan, dan Tahunan lengkap dengan kop instansi dinamis, ringkasan KPI, daftar 5 buku terpopuler, dan blok tanda tangan.
- **Administrasi Khusus Admin** (`public/pengaturan.php`, `public/petugas.php`, `public/audit_log.php`): Pengaturan kop PDF & tarif denda/batas pinjam dinamis, kelola akun petugas dengan proteksi *self-deactivation*/*self-demotion*, serta halaman Audit Log *read-only* dengan filter dan pagination 25 baris/halaman.
- **Suite Pengujian Otomatis** (`tests/verify.sh`): Skrip verifikasi regression, E2E (`US-01` s/d `US-09`), keamanan (`.htaccess` 403, CSRF, XSS/SQLi, RBAC), integritas stok, 5 PDF Dompdf, target performa SLO, lint PHP, dan audit nol emoji.

### Fixed
- **Sidebar Mobile & Zoom 200%** (`public/assets/css/app.css`): Memisahkan `z-index` sidebar desktop agar drawer offcanvas mobile berada di atas `.offcanvas-backdrop` dan dapat diklik normal pada layar ponsel maupun zoom browser 200%.

### Security
- Memblokir akses web langsung ke `.env`, berkas dokumentasi, serta direktori `config/`, `includes/`, `reports/`, `sql/`, `tests/`, `vendor/`, dan `.git/` melalui `.htaccess`.
- Mengonfigurasi Dompdf dengan `isRemoteEnabled = false` untuk mencegah SSRF serta sanitasi nama berkas unduhan PDF.
