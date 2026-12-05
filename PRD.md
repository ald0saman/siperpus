---
type: prd
for: product-requirements-document
usage: Blueprint utama proyek SIPERPUS sebelum dan selama proses pengembangan
---

# PRD — SIPERPUS (Sistem Informasi Perpustakaan Ruang Baca Prodi)

> **Status:** Approved | **Author:** Muhammad Reynald Saman | **Last updated:** 2026-12-05

## Purpose

PRD ini mendefinisikan **apa** yang dibangun, **untuk siapa**, dan **kenapa** itu penting, sekaligus menetapkan arsitektur teknis, standar performa (SLA/SLO), dan rekomendasi *tech stack* berstandar *production-grade* namun realistis untuk skala ruang baca program studi. Dokumen ini menjadi sumber kebenaran tunggal (*single source of truth*) sebelum dan selama proses pengembangan serta evaluasi UAS.

---

## Function

### 1. Problem Statement
- **Akar Masalah**: Pengelolaan ruang baca prodi/perpustakaan mini kampus masih sering mengandalkan buku log manual atau spreadsheet terpisah sehingga pencatatan sirkulasi multi-buku, perhitungan denda (keterlambatan, kerusakan, kehilangan), dan penyusunan laporan periodik (harian, bulanan, tahunan) tidak terintegrasi.
- **Kondisi Saat Ini (Pain Points)**:
  - Petugas harus mengecek stok buku dan riwayat pinjam mahasiswa secara manual, rawan terjadi selisih stok (*stock discrepancy*) ketika satu mahasiswa meminjam beberapa buku sekaligus.
  - Perhitungan denda keterlambatan dan denda kondisi buku (rusak/hilang) dilakukan manual sehingga rawan salah hitung dan tidak konsisten.
  - Pembuatan rekap laporan harian, bulanan, dan tahunan dalam format siap cetak (PDF) untuk kaprodi/fakultas memakan waktu lama karena harus menyalin dan menjumlah ulang data.
  - Mahasiswa tidak bisa mengecek ketersediaan buku sebelum datang ke ruang baca.
- **Dampak Masalah**: Tingginya potensi kehilangan koleksi, lambatnya layanan sirkulasi di meja petugas, keterlambatan pelaporan manajerial, dan tidak adanya jejak audit (*audit trail*) atas perubahan data.

### 2. Goals & Success Metrics
- **Tujuan Utama Produk**: Menghadirkan aplikasi web perpustakaan ruang baca prodi yang siap pakai, aman, cepat, mendukung transaksi sirkulasi multi-buku beserta denda otomatis, serta menghasilkan laporan harian, bulanan, dan tahunan dalam format PDF sekali klik.
- **Metrik Keberhasilan (Terukur)**:
  - **Efisiensi Layanan Sirkulasi**: Waktu proses 1 transaksi peminjaman multi-buku (1–3 buku) ≤ **45 detik**; waktu proses pengembalian + hitung denda otomatis ≤ **30 detik**.
  - **Kecepatan Pelaporan Manajerial**: Waktu dari pemilihan periode hingga file PDF Laporan Harian, Bulanan, atau Tahunan terunduh ≤ **3 detik** (p95) pada beban hingga 5.000 baris transaksi.
  - **Akurasi & Integritas Stok**: **100%** konsistensi antara `stok_tersedia` buku dengan jumlah eksemplar yang sedang dipinjam (0 selisih stok melalui transaksi atomik database).
  - **Throughput & Konkurensi**: Mampu menangani minimal **20 pengguna bersamaan** (*concurrent users*) dan **≥ 100 transaksi sirkulasi/hari** tanpa kegagalan transaksi (*error rate* < 0,5%).
  - **Tingkat Penyelesaian Tugas Demo UAS**: **100%** skenario utama (OPAC, Login RBAC, CRUD Master, Pinjam Multi-Buku, Perpanjang, Kembali + Denda, Cetak Kartu/Struk PDF, Export 3 Jenis Laporan PDF, Audit Log) lulus uji tanpa error PHP/SQL.

### 3. Target Users
- **End User (Pengguna Akhir)**:
  - **Pengunjung / Mahasiswa Prodi** (300–1.000 orang): Mengakses OPAC tanpa login untuk mencari buku dan mengecek ketersediaan stok secara cepat dari ponsel maupun laptop.
  - **Petugas Ruang Baca** (1–5 orang): Mengelola katalog buku, anggota, transaksi sirkulasi harian (pinjam multi-buku, perpanjang, kembali, denda), mencetak struk/kartu anggota, dan mengunduh laporan PDF.
- **Admin / Stakeholder**:
  - **Admin Perpustakaan / Kepala Ruang Baca**: Memiliki akses penuh termasuk manajemen akun petugas, pengaturan aturan sirkulasi/denda/kop PDF, dan pemantauan Audit Log serta laporan tahunan.
  - **Dosen Penguji UAS**: Mengevaluasi kelengkapan fungsionalitas, kualitas antarmuka, dan akurasi laporan PDF saat demo.
- **AI / Developer**: Pengembang solo (mahasiswa Pemrograman Web) bersama AI assistant yang merancang, membangun, menguji, dan memelihara kode secara modular dan siap deploy.

### 4. User Stories & Acceptance Criteria

| ID | User Story (*Sebagai... saya mau... supaya...*) | Acceptance Criteria (Syarat Lulus Uji) |
| :--- | :--- | :--- |
| **US-01** | Sebagai **Pengunjung/Mahasiswa**, saya mau mencari buku berdasarkan judul, penulis, kode, atau kategori di OPAC tanpa login, supaya saya tahu apakah buku tersedia dan di rak mana letaknya sebelum datang. | 1. Halaman `index.php` dapat diakses tanpa autentikasi.<br>2. Pencarian dan filter kategori mengembalikan hasil akurat dalam < 1 detik.<br>3. Menampilkan lokasi rak dan badge status (`Tersedia (N)` atau `Habis`). |
| **US-02** | Sebagai **Admin/Petugas**, saya mau login dengan username dan password yang aman sesuai peran saya, supaya akses operasional dan pengaturan sistem terlindungi. | 1. Password diverifikasi via `password_verify()` dan session diregenerasi (`session_regenerate_id(true)`).<br>2. Akun nonaktif ditolak login.<br>3. Petugas tidak bisa mengakses halaman khusus Admin (`petugas.php`, `pengaturan.php`, `audit_log.php` mengembalikan 403/redirect). |
| **US-03** | Sebagai **Petugas**, saya mau melihat ringkasan KPI dan grafik tren peminjaman 12 bulan di Dashboard, supaya saya cepat memantau kondisi ruang baca dan buku yang jatuh tempo. | 1. Menampilkan 5 kartu KPI (Total Buku, Anggota Aktif, Eksemplar Dipinjam, Terlambat, Denda Bulan Ini) memakai Bootstrap Icons tanpa emoji.<br>2. Grafik Chart.js menampilkan data agregasi riil dari database.<br>3. Daftar peminjaman jatuh tempo/terlambat tampil dengan tautan cepat ke pengembalian. |
| **US-04** | Sebagai **Petugas**, saya mau mengelola data kategori dan buku (tambah, ubah, hapus, cari, filter, pagination), supaya katalog ruang baca selalu akurat. | 1. Validasi server-side menolak kode duplikat atau stok negatif (HTTP 422/flash error).<br>2. Buku yang sedang memiliki item dipinjam tidak dapat dihapus.<br>3. Perubahan tercatat di `audit_logs`. |
| **US-05** | Sebagai **Petugas**, saya mau mengelola data anggota mahasiswa dan mencetak Kartu Anggota dalam format PDF, supaya anggota terdaftar resmi dan memiliki identitas peminjaman. | 1. Validasi email unik dan nomor anggota (NIM) unik.<br>2. Riwayat peminjaman per anggota dapat dilihat.<br>3. Tombol Cetak Kartu menghasilkan file `.pdf` valid berisi kop perpustakaan, NIM, nama, prodi, dan status. |
| **US-06** | Sebagai **Petugas**, saya mau mencatat peminjaman **multi-buku** (1–3 buku dalam 1 kode transaksi) untuk anggota aktif dan mencetak Struk PDF, supaya transaksi cepat dan stok langsung berkurang secara konsisten. | 1. Sistem menolak jika anggota nonaktif, total buku dipinjam melebihi batas (`max_pinjam`), buku duplikat dalam 1 transaksi, atau `stok_tersedia < 1`.<br>2. Pengurangan `stok_tersedia` dan insert `peminjaman` + `detail_peminjaman` dieksekusi dalam 1 transaksi database atomik (`BEGIN/COMMIT`).<br>3. Tombol Cetak Struk menghasilkan PDF bukti transaksi lengkap dengan daftar buku dan jatuh tempo. |
| **US-07** | Sebagai **Petugas**, saya mau memproses perpanjangan dan pengembalian per buku (termasuk pengembalian parsial) dengan perhitungan otomatis denda keterlambatan, rusak, atau hilang, supaya pencatatan denda adil dan stok kembali tepat. | 1. Perpanjangan menambah jatuh tempo sesuai pengaturan (maks. 1x, hanya jika belum terlambat).<br>2. Pengembalian menghitung denda keterlambatan (`hari_terlambat * tarif_denda`) + denda tambahan bila kondisi dipilih `rusak` atau `hilang`.<br>3. Kondisi `baik`/`rusak` menambah `stok_tersedia` (+1); kondisi `hilang` mengurangi `stok_total` (-1) tanpa menambah `stok_tersedia`.<br>4. Status transaksi header otomatis berubah ke `selesai` jika seluruh item sudah dikembalikan. |
| **US-08** | Sebagai **Petugas/Admin**, saya mau melihat pratinjau dan mengunduh **Laporan Harian, Bulanan, dan Tahunan dalam format PDF**, supaya pelaporan ke kaprodi cepat dan siap cetak. | 1. Filter Harian (tanggal), Bulanan (bulan & tahun), dan Tahunan (tahun) menampilkan data akurat di layar.<br>2. Export PDF menghasilkan file `.pdf` valid melalui Dompdf lengkap dengan kop instansi dinamis, periode, ringkasan KPI, tabel detail/rekap, total denda (terlambat/rusak/hilang), tanggal cetak, dan blok tanda tangan.<br>3. Laporan Bulanan & Tahunan menyertakan daftar 5 buku terpopuler. |
| **US-09** | Sebagai **Admin**, saya mau mengelola akun petugas, mengubah pengaturan sistem (kop PDF, tarif denda, batas pinjam), dan memantau Audit Log, supaya operasional tetap terkendali tanpa mengedit kode. | 1. Perubahan di `pengaturan.php` langsung berlaku pada transaksi baru dan kop PDF berikutnya.<br>2. Setiap aksi kritikal (login, CRUD buku/anggota/petugas, pinjam, kembali, ubah pengaturan) tersimpan di `audit_logs` lengkap dengan user, aksi, target, detail, dan timestamp. |

### 5. Functional Requirements (MVP)
- **FR-01 (Katalog Publik / OPAC)**: Pencarian buku, filter kategori, tampilan lokasi rak, dan status ketersediaan stok tanpa login.
- **FR-02 (Autentikasi & RBAC)**: Login/logout berbasis session aman, hashing password (`bcrypt`/`argon2`), proteksi CSRF di seluruh form `POST`, dan pemisahan hak akses `admin` vs `petugas`.
- **FR-03 (Dashboard & Visualisasi)**: Kartu KPI operasional, grafik tren peminjaman 12 bulan (Chart.js), dan daftar peminjaman mendekati/melewati jatuh tempo.
- **FR-04 (Manajemen Koleksi & Kategori)**: CRUD kategori & buku (`kode`, `isbn`, `judul`, `penulis`, `penerbit`, `tahun_terbit`, `kategori_id`, `lokasi_rak`, `stok_total`, `stok_tersedia`), pencarian, filter, pagination, dan proteksi hapus.
- **FR-05 (Manajemen Anggota & Kartu PDF)**: CRUD anggota (`nomor_anggota`, `nama`, `email`, `telepon`, `prodi`, `status`), riwayat peminjaman anggota, dan cetak Kartu Anggota PDF.
- **FR-06 (Sirkulasi Multi-Buku & Denda)**: Peminjaman multi-buku (`peminjaman` + `detail_peminjaman`) secara atomik, cetak Struk Peminjaman PDF, perpanjangan jatuh tempo, pengembalian per item/sekaligus, perhitungan denda keterlambatan otomatis, serta pencatatan kondisi buku (`baik`, `rusak`, `hilang`) beserta nominal denda kondisi.
- **FR-07 (Laporan Periodik & Export PDF)**: Pratinjau web dan unduh PDF untuk Laporan Harian, Laporan Bulanan, dan Laporan Tahunan dengan kop dinamis dan blok tanda tangan.
- **FR-08 (Pengaturan Dinamis & Manajemen Petugas — Admin)**: Pengelolaan akun petugas dan konfigurasi aturan perpustakaan (nama instansi, alamat, kepala perpustakaan, lama pinjam `7 hari`, maksimal buku `3`, tarif denda keterlambatan `Rp 1.000/hari`, denda default rusak `Rp 25.000`, denda default hilang `Rp 75.000`, batas perpanjangan `1x`).
- **FR-09 (Audit Log)**: Pencatatan otomatis aktivitas petugas/admin (aktor, jenis aksi, entitas, ringkasan, waktu, IP) dengan halaman peninjauan dan filter untuk Admin.
- **FR-10 (Kesiapan Deploy)**: Konfigurasi berbasis `.env`, proteksi `.htaccess`, mode error `local`/`production`, dan skrip/panduan backup database (`mysqldump`).
- **Catatan Batasan Teknis MVP**: Dibangun menggunakan PHP 8.3 Native + PDO + MySQL (tanpa framework backend berat), tampilan menggunakan Bootstrap 5.3 + Bootstrap Icons (tanpa emoji), PDF menggunakan Dompdf.

### 6. Non-Functional Requirements
- **Performa & Kecepatan**: Lihat target terukur pada Bagian 2 (Standar Performa Teknis SLA/SLO).
- **Keamanan & Privasi Data**:
  - 100% *prepared statements* PDO (`PDO::ATTR_EMULATE_PREPARES => false`) untuk mencegah SQL Injection.
  - Sanitasi output HTML via `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` untuk mencegah XSS.
  - Validasi token CSRF pada seluruh endpoint mutasi (`POST`).
  - Session `HttpOnly`, `SameSite=Lax`, `use_strict_mode=1`, dan `Secure` otomatis aktif pada HTTPS.
  - Kredensial disimpan di `.env` (di luar akses publik melalui `.htaccess` dan `.gitignore`).
  - Audit Log untuk ketertelusuran aksi petugas terhadap data pribadi mahasiswa dan aset buku.
- **Kompatibilitas, UI, & Responsivitas**: Responsif pada layar desktop (1280px+) dan mobile (360px+), diuji pada Chrome/Firefox/Edge modern. Seluruh ikon memakai **Bootstrap Icons**; tidak ada penggunaan emoji pada UI maupun PDF.
- **Keandalan & Backup (Reliability)**: Transaksi database atomik untuk sirkulasi stok, penanganan error ramah pengguna (`display_errors=0` di produksi), serta prosedur backup database harian via `mysqldump` (RPO ≤ 24 jam, RTO ≤ 1 jam).

### 7. Scope & Living Document Log
- **In Scope (Rilis Pertama — Fase MVP + Polesan UAS)**:
  - OPAC Publik, Auth + RBAC (Admin & Petugas), Dashboard KPI + Chart.js, CRUD Kategori & Buku, CRUD Anggota + Kartu Anggota PDF, Sirkulasi Multi-Buku + Perpanjangan + Pengembalian Parsial + Denda (Terlambat/Rusak/Hilang) + Struk PDF, Laporan Harian/Bulanan/Tahunan (Web + PDF), Pengaturan Dinamis, Kelola Petugas, Audit Log, dan arsitektur siap-deploy (`.env`, `.htaccess`).
- **Out of Scope (Sengaja Ditunda di Luar Rilis Ini)**:
  - **Standar katalogisasi MARC21 / Z39.50 & Stock Opname barcode scanner**: Tidak relevan untuk ruang baca prodi kecil dan menambah kompleksitas input.
  - **Integrasi SSO / SIAKAD Kampus**: Memerlukan API resmi universitas yang tidak tersedia untuk proyek mandiri.
  - **Notifikasi otomatis WhatsApp / Email / SMS**: Membutuhkan gateway pihak ketiga berbayar dan rawan gagal saat demo localhost.
  - **Akun Login Mahasiswa (Self-Checkout / Booking Online)**: Menambah permukaan serangan dan alur moderasi antrean di luar prioritas utama laporan & sirkulasi petugas.
  - **Multi-Cabang / Multi-Tenant Perpustakaan**: Fokus rilis ini adalah 1 ruang baca prodi.
- **Catatan Perubahan (*Living Doc Changelog*)**:
  - `2026-12-05`: Finalisasi `PRD.md` v1.0 berdasarkan riset kompetitor, `PRD_TEMPLATE.md`, keputusan multi-buku + denda rusak/hilang, Audit Log, aturan tanpa emoji (Bootstrap Icons), dan standar siap-deploy.
  - `2026-12-05`: Konfirmasi ketersediaan `composer`, `php` 8.3, `mysql`, dan `mysqldump` di lingkungan lokal; finalisasi `AGENTS.md` (konvensi PSR-12, perintah lint/test/backup, dan batasan teknis) sebagai panduan implementasi.
  - `2026-12-05`: Finalisasi `DESIGN.md` dengan arah visual Editorial Archival Utility berbasis palet merah marun identitas UNG (`#7B112C`), tipografi Source Serif 4 + IBM Plex Sans/Mono, dan standar WCAG 2.2 AA.
  - `2026-12-05`: Pre-flight audit selesai — mengunci nominal default denda (`Rp 1.000/hari` terlambat, `Rp 25.000` rusak, `Rp 75.000` hilang), menyinkronkan folder `tests/` di `AGENTS.md` & `.htaccess`, serta mengonfirmasi ekstensi PHP (`dom`, `gd`, `mbstring`, `xml`, `zip`, `intl`, `pdo_mysql`) siap untuk Dompdf.

---

## Bagian 2: Arsitektur Sistem, Komparasi Tech Stack & SLA/SLO

### 1. Arsitektur Sistem & Desain Database

#### Arsitektur Aplikasi (Modular Layered PHP Native)
```mermaid
flowchart LR
    User["Browser (Mahasiswa / Petugas / Admin)"] --> Apache["Apache Web Server (.htaccess)"]
    Apache --> Public["Public Layer (public/*.php)"]
    Public --> MW["Middleware & Helpers (includes/: init, auth, csrf, settings, audit)"]
    MW --> DB[("MySQL / MariaDB (InnoDB + Transactions)")]
    Public --> PDF["PDF Engine (Dompdf + reports/*.php)"]
    PDF --> User
    Cron["Backup Script (mysqldump harian)"] --> DB
```

#### Skema Database Relasional (ERD — Multi-Buku + Audit Log)
```mermaid
erDiagram
    users ||--o{ peminjaman : "mencatat"
    users ||--o{ audit_logs : "melakukan"
    kategori ||--o{ buku : "mengelompokkan"
    anggota ||--o{ peminjaman : "meminjam"
    peminjaman ||--|{ detail_peminjaman : "memuat"
    buku ||--o{ detail_peminjaman : "dipinjam_dalam"

    users {
        int id PK
        varchar nama
        varchar username UK
        varchar password_hash
        enum role "admin, petugas"
        tinyint is_active
        timestamp created_at
    }

    kategori {
        int id PK
        varchar nama UK
        varchar kode_rak
        timestamp created_at
    }

    buku {
        int id PK
        varchar kode UK
        varchar isbn
        varchar judul
        varchar penulis
        varchar penerbit
        smallint tahun_terbit
        int kategori_id FK
        varchar lokasi_rak
        int stok_total
        int stok_tersedia
        timestamp created_at
    }

    anggota {
        int id PK
        varchar nomor_anggota UK
        varchar nama
        varchar email UK
        varchar telepon
        varchar prodi
        enum status "aktif, nonaktif"
        timestamp created_at
    }

    peminjaman {
        int id PK
        varchar kode_transaksi UK
        int anggota_id FK
        int petugas_id FK
        date tanggal_pinjam
        enum status "berjalan, selesai"
        text catatan
        timestamp created_at
    }

    detail_peminjaman {
        int id PK
        int peminjaman_id FK
        int buku_id FK
        date tanggal_jatuh_tempo
        date tanggal_kembali
        tinyint jumlah_perpanjangan
        enum kondisi_kembali "baik, rusak, hilang"
        int denda_terlambat
        int denda_kondisi
        int total_denda
        enum status "dipinjam, kembali"
    }

    pengaturan {
        varchar kunci PK
        varchar nilai
        timestamp updated_at
    }

    audit_logs {
        bigint id PK
        int user_id FK
        varchar aksi
        varchar entitas
        int entitas_id
        text detail
        varchar ip_address
        timestamp created_at
    }
```

*Indeks kritikal yang wajib dipasang:* `idx_detail_status_jatuh_tempo (status, tanggal_jatuh_tempo)`, `idx_peminjaman_tanggal (tanggal_pinjam)`, `idx_detail_kembali (tanggal_kembali)`, `idx_buku_judul (judul)`, `idx_audit_created (created_at)`.

---

### 2. Komparasi Tech Stack per Layer

Acuan *workload*: Ruang baca prodi (500–2.000 judul buku, 300–1.000 anggota, ≤ 20 pengguna bersamaan, ~50–100 transaksi/hari).

#### A. Layer Frontend

| Kriteria | Opsi 1: Server-Rendered PHP + Bootstrap 5.3 + Bootstrap Icons + Chart.js (CDN) | Opsi 2: React / Next.js SPA + Tailwind CSS |
| :--- | :--- | :--- |
| **Skalabilitas, Performa, & Reliability** | Sangat cepat untuk aplikasi CRUD & tabel (HTML langsung dirender server, minim JS bundle). Andal jangka panjang tanpa *build step* atau ketergantungan versi npm yang cepat usang. | Sangat kuat untuk UI sangat interaktif/kompleks, namun *overkill* untuk 10–12 halaman CRUD ruang baca; butuh manajemen state, API terpisah, dan *build pipeline*. |
| **Ekosistem, Keamanan, & Integrasi** | Ekosistem Bootstrap sangat matang, dokumentasi lengkap, konsisten dengan Bootstrap Icons, mudah diintegrasikan dengan CSRF token berbasis session server. | Ekosistem besar, tapi menambah kompleksitas keamanan (CORS, JWT/cookie auth, XSS pada client rendering). |
| **Estimasi Biaya Infrastruktur / Bulan (IDR)** | **Rp 0** (tergabung dengan server PHP, tidak perlu hosting frontend terpisah). | **Rp 0 – Rp 150.000/bln** (Vercel/Cloudflare free tier atau perlu VPS Node.js jika SSR mandiri). |

#### B. Layer Backend

| Kriteria | Opsi 1: PHP 8.3 Native Modular + PDO + Dompdf | Opsi 2: Laravel 11 (PHP) + Dompdf | Opsi 3: Node.js (Express/Fastify) + Puppeteer |
| :--- | :--- | :--- | :--- |
| **Skalabilitas, Performa, & Reliability** | Sangat ringan (overhead memori rendah per request), mampu menangani puluhan pengguna bersamaan dengan mudah di shared hosting murah. Risiko utama hanya disiplin struktur folder (dimitigasi arsitektur modular `config/`, `includes/`, `reports/`, `public/`). | Sangat terstruktur (MVC, Eloquent, migrasi, middleware bawaan) dan sangat kuat untuk tim besar atau sistem jangka panjang bertahun-tahun. | Performa I/O tinggi, tapi generate PDF dengan Puppeteer (headless Chrome) memakan RAM besar (≥ 512 MB–1 GB hanya untuk render PDF). |
| **Ekosistem, Keamanan, & Integrasi** | Dukungan PDO, `password_hash()`, dan Composer (Dompdf) sangat stabil di PHP 8.3. Proteksi CSRF/RBAC perlu ditulis sebagai helper internal (ringkas, ~100 baris). | Keamanan bawaan sangat lengkap (CSRF, Auth, Gate/Policy, Rate Limiter). Kurva setup lebih panjang bila proyek berasal dari modul PHP native. | Ekosistem npm sangat luas, namun keamanan auth/CSRF/validasi harus dirakit dari banyak paket terpisah. |
| **Estimasi Biaya Infrastruktur / Bulan (IDR)** | **Rp 0** (localhost) atau **Rp 25.000 – Rp 75.000/bln** (shared hosting PHP lokal) / **Rp 100.000 – Rp 150.000/bln** (VPS 1–2 GB RAM). | **Rp 40.000 – Rp 100.000/bln** (shared hosting dengan akses SSH/Composer) / **Rp 120.000 – Rp 200.000/bln** (VPS 2 GB RAM). | **Rp 120.000 – Rp 250.000/bln** (wajib VPS minimal 2 GB RAM untuk Node.js + Chromium/Puppeteer). |

#### C. Layer Database

| Kriteria | Opsi 1: MySQL 8 / MariaDB 10.11 (InnoDB) | Opsi 2: PostgreSQL 16 |
| :--- | :--- | :--- |
| **Skalabilitas, Performa, & Reliability** | InnoDB mendukung penuh ACID transaction (`BEGIN/COMMIT/ROLLBACK`), row-level locking (`SELECT ... FOR UPDATE`), dan sangat cepat untuk query agregasi laporan skala ribuan–ratusan ribu baris. | Unggul untuk query analitik sangat kompleks, JSONB, dan konkurensi tulis ekstrem; juga ACID-compliant penuh. |
| **Ekosistem, Keamanan, & Integrasi** | Standar de facto di hampir semua shared hosting Indonesia & lingkungan praktikum PHP; dukungan `pdo_mysql` dan phpMyAdmin tersedia di mana-mana. | Dukungan `pdo_pgsql` sangat baik, tetapi ketersediaan di shared hosting ekonomis Indonesia lebih terbatas dibanding MySQL/MariaDB. |
| **Estimasi Biaya Infrastruktur / Bulan (IDR)** | **Rp 0** (sudah termasuk di localhost, shared hosting, maupun VPS yang sama). | **Rp 0** (jika self-host di VPS) atau **Rp 150.000 – Rp 300.000/bln** (managed database terpisah). |

---

### 3. Standar Performa Teknis (SLA / SLO)

Target berikut berlaku untuk beban kerja ruang baca prodi (≤ 20 pengguna bersamaan, ≤ 5.000 baris transaksi):

| Kategori | Metrik | Target SLO (Production / Deploy) | Cara Verifikasi |
| :--- | :--- | :--- | :--- |
| **Backend / API Latency** | Halaman CRUD & OPAC (`p95`) | **≤ 200 ms** | DevTools Network / `curl` timing |
| **Backend / API Latency** | Halaman CRUD & OPAC (`p99`) | **≤ 500 ms** | Pengujian beban ringan (20 concurrent) |
| **PDF Generation** | Export PDF Harian & Bulanan (`p95`) | **≤ 1.500 ms (1,5 detik)** | Pengukuran response time `laporan_pdf.php` |
| **PDF Generation** | Export PDF Tahunan (`p95`) | **≤ 3.000 ms (3 detik)** | Uji dengan ≥ 500 baris transaksi setahun |
| **Frontend (Core Web Vitals)** | TTFB (*Time to First Byte*) | **≤ 500 ms** | Chrome Lighthouse / DevTools |
| **Frontend (Core Web Vitals)** | LCP (*Largest Contentful Paint*) | **≤ 2,5 detik** | Chrome Lighthouse (Mobile & Desktop) |
| **Frontend (Core Web Vitals)** | CLS (*Cumulative Layout Shift*) | **≤ 0,1** | Chrome Lighthouse |
| **Frontend (Core Web Vitals)** | INP (*Interaction to Next Paint*) | **≤ 200 ms** | Chrome Lighthouse |
| **Ketersediaan (Uptime)** | Jam Operasional Kampus (07.00–18.00) | **≥ 99,5%** (maks. downtime ~1,6 jam/bulan) | Uptime monitor (mis. UptimeRobot free) |
| **Ketersediaan (Uptime)** | Ketersediaan 24/7 | **≥ 99,0%** | Uptime monitor |
| **Pemulihan Data** | RPO / RTO | **RPO ≤ 24 jam** (backup harian), **RTO ≤ 1 jam** | Uji restore file `.sql` hasil `mysqldump` |

---

### 4. Rekomendasi Final Tech Stack & Justifikasi

**Rekomendasi Final:**
- **Frontend:** Server-Rendered PHP + **Bootstrap 5.3** + **Bootstrap Icons** + **Chart.js** (tanpa emoji)
- **Backend:** **PHP 8.3 Native** berarsitektur modular (`config/`, `includes/`, `reports/`, `public/`) + **PDO**
- **PDF Engine:** **Dompdf** (via Composer; fallback FPDF hanya jika Composer tidak tersedia)
- **Database:** **MySQL / MariaDB (InnoDB)** dengan transaksi atomik & indeks komposit
- **Deployment Readiness:** `.env` + `.env.example`, proteksi `.htaccess`, HTTPS-aware session, dan backup `mysqldump`

**Justifikasi Teknis:**
1. **Pas dengan kapasitas & workload:** Untuk 500–2.000 buku dan ≤ 20 pengguna bersamaan, PHP 8.3 Native + MySQL InnoDB dengan indeks yang tepat mampu menjaga latency p95 di bawah 200 ms tanpa overhead framework berat.
2. **Integritas data terjamin:** Skema terpisah `peminjaman` + `detail_peminjaman` dengan transaksi ACID PDO mencegah selisih stok saat peminjaman multi-buku maupun pengembalian parsial/rusak/hilang.
3. **PDF cepat dan mudah dirawat:** Dompdf menerima HTML+CSS tabel standar sehingga kop dinamis, ringkasan KPI, tabel rekap harian/bulanan/tahunan, kartu anggota, dan struk bisa dirancang presisi tanpa repot menghitung koordinat piksel manual.

**Justifikasi Bisnis & Proyek (UAS):**
1. **Selaras dengan brief & deadline (14 Desember):** Meng-upgrade langsung fondasi praktikum `perpustakaan_web` memangkas waktu setup sehingga seluruh fokus diarahkan ke fitur bernilai tinggi (sirkulasi multi-buku, denda, laporan PDF, dashboard grafik, dan audit log).
2. **Mudah dijelaskan saat presentasi:** Karena arsitekturnya bersih dan modular tanpa "sihir" framework yang berlapis, kamu bisa menjelaskan alur data, keamanan, dan transaksi database dengan percaya diri di depan dosen.
3. **Biaya Rp 0 saat ini & sangat murah jika di-deploy:** Berjalan sempurna di `localhost` sekarang, dan jika sewaktu-waktu ingin di-deploy online, cukup diunggah ke shared hosting PHP Rp 25.000–Rp 75.000/bulan dan mengubah 1 file `.env`.
