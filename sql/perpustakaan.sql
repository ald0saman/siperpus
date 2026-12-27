-- ============================================================================
-- SIPERPUS — Sistem Informasi Perpustakaan Ruang Baca Prodi
-- Skema Database Relasional (8 Tabel InnoDB), 5 Indeks Komposit, & Seeder Awal
-- ============================================================================

CREATE DATABASE IF NOT EXISTS perpustakaan_web
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE perpustakaan_web;

-- Hapus tabel lama dari child ke parent agar impor ulang bersih dan reproduksibel
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS detail_peminjaman;
DROP TABLE IF EXISTS peminjaman;
DROP TABLE IF EXISTS pengaturan;
DROP TABLE IF EXISTS anggota;
DROP TABLE IF EXISTS buku;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Tabel users (Admin & Petugas)
-- ----------------------------------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'petugas') NOT NULL DEFAULT 'petugas',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabel kategori
-- ----------------------------------------------------------------------------
CREATE TABLE kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL UNIQUE,
    kode_rak VARCHAR(20) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabel buku
-- ----------------------------------------------------------------------------
CREATE TABLE buku (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(20) NOT NULL UNIQUE,
    isbn VARCHAR(30) NOT NULL DEFAULT '',
    judul VARCHAR(200) NOT NULL,
    penulis VARCHAR(120) NOT NULL,
    penerbit VARCHAR(120) NOT NULL DEFAULT '',
    tahun_terbit SMALLINT UNSIGNED NULL,
    kategori_id INT NOT NULL,
    lokasi_rak VARCHAR(50) NOT NULL DEFAULT '',
    harga INT UNSIGNED NOT NULL DEFAULT 0,
    stok_total INT UNSIGNED NOT NULL DEFAULT 0,
    stok_tersedia INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_buku_stok CHECK (stok_tersedia <= stok_total),
    CONSTRAINT fk_buku_kategori
        FOREIGN KEY (kategori_id) REFERENCES kategori(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_buku_judul (judul)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Tabel anggota
-- ----------------------------------------------------------------------------
CREATE TABLE anggota (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nomor_anggota VARCHAR(30) NOT NULL UNIQUE,
    nama VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    telepon VARCHAR(30) NOT NULL DEFAULT '',
    prodi VARCHAR(100) NOT NULL DEFAULT '',
    status ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Tabel peminjaman (Header Transaksi Multi-Buku)
-- ----------------------------------------------------------------------------
CREATE TABLE peminjaman (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_transaksi VARCHAR(30) NOT NULL UNIQUE,
    anggota_id INT NOT NULL,
    petugas_id INT NOT NULL,
    tanggal_pinjam DATE NOT NULL,
    status ENUM('berjalan', 'selesai') NOT NULL DEFAULT 'berjalan',
    catatan TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_peminjaman_anggota
        FOREIGN KEY (anggota_id) REFERENCES anggota(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_peminjaman_petugas
        FOREIGN KEY (petugas_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_peminjaman_tanggal (tanggal_pinjam)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Tabel detail_peminjaman (Item Buku per Transaksi)
-- ----------------------------------------------------------------------------
CREATE TABLE detail_peminjaman (
    id INT AUTO_INCREMENT PRIMARY KEY,
    peminjaman_id INT NOT NULL,
    buku_id INT NOT NULL,
    tanggal_jatuh_tempo DATE NOT NULL,
    tanggal_kembali DATE NULL,
    jumlah_perpanjangan TINYINT UNSIGNED NOT NULL DEFAULT 0,
    kondisi_kembali ENUM('baik', 'rusak', 'hilang') NULL,
    denda_terlambat INT UNSIGNED NOT NULL DEFAULT 0,
    denda_kondisi INT UNSIGNED NOT NULL DEFAULT 0,
    total_denda INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('dipinjam', 'kembali') NOT NULL DEFAULT 'dipinjam',
    CONSTRAINT fk_detail_peminjaman
        FOREIGN KEY (peminjaman_id) REFERENCES peminjaman(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detail_buku
        FOREIGN KEY (buku_id) REFERENCES buku(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    UNIQUE KEY uq_detail_peminjaman_buku (peminjaman_id, buku_id),
    INDEX idx_detail_status_jatuh_tempo (status, tanggal_jatuh_tempo),
    INDEX idx_detail_kembali (tanggal_kembali)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Tabel pengaturan (Konfigurasi Dinamis Sistem & Kop PDF)
-- ----------------------------------------------------------------------------
CREATE TABLE pengaturan (
    kunci VARCHAR(64) PRIMARY KEY,
    nilai VARCHAR(255) NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Tabel audit_logs (Jejak Audit Aktivitas Kritikal)
-- ----------------------------------------------------------------------------
CREATE TABLE audit_logs (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    aksi VARCHAR(50) NOT NULL,
    entitas VARCHAR(50) NOT NULL,
    entitas_id INT NULL,
    detail TEXT NOT NULL,
    ip_address VARCHAR(45) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA SEEDER AWAL
-- ============================================================================

-- 1. Users (Akun awal admin & petugas; wajib segera ganti password setelah deploy non-lokal)
INSERT INTO users (id, nama, username, password_hash, role, is_active, created_at) VALUES
(1, 'Administrator Ruang Baca', 'admin', '$2y$10$uu6dYODMeJNYaoECiELVze5Tn2Ts0tf.brLKZJtKIhKlA3xIHMpAW', 'admin', 1, '2025-10-01 08:00:00'),
(2, 'Siti Rahmawati', 'petugas', '$2y$10$qV9ZclONnOiIYhVhg12xnuPRy7JJgMoYnqU2vdsrWKVD6WCsKg0kG', 'petugas', 1, '2025-10-01 08:05:00');

-- 2. Kategori (5 kategori)
INSERT INTO kategori (id, nama, kode_rak) VALUES
(1, 'Pemrograman & Rekayasa Perangkat Lunak', 'RAK-A1'),
(2, 'Basis Data & Sistem Informasi', 'RAK-A2'),
(3, 'Jaringan Komputer & Keamanan Siber', 'RAK-B1'),
(4, 'Kecerdasan Buatan & Sains Data', 'RAK-B2'),
(5, 'Metodologi Penelitian & Manajemen TI', 'RAK-C1');

-- 3. Buku (12 judul; stok_tersedia konsisten 100% dengan item berstatus dipinjam)
INSERT INTO buku (id, kode, isbn, judul, penulis, penerbit, tahun_terbit, kategori_id, lokasi_rak, harga, stok_total, stok_tersedia) VALUES
(1,  'BK-001', '978-602-6232-11-3', 'Pemrograman Web Modern dengan PHP 8 & MySQL', 'Budi Santoso', 'Informatika Press', 2024, 1, 'RAK-A1-01', 95000, 5, 5),
(2,  'BK-002', '978-602-6232-24-3', 'Dasar-Dasar Basis Data Relasional & SQL', 'Siti Aminah', 'Pustaka Teknologi', 2023, 2, 'RAK-A2-01', 85000, 4, 3),
(3,  'BK-003', '978-623-0104-18-9', 'Keamanan Aplikasi Web & Mitigasi OWASP', 'Andi Pratama', 'Media Kode', 2024, 3, 'RAK-B1-01', 110000, 4, 3),
(4,  'BK-004', '978-602-1514-89-4', 'Algoritma, Struktur Data, dan Analisis Kompleksitas', 'Rinaldi Munir', 'Informatika Bandung', 2022, 1, 'RAK-A1-02', 120000, 3, 2),
(5,  'BK-005', '978-623-2091-45-2', 'Perancangan Sistem Informasi Akademik Terintegrasi', 'Jogiyanto Hartono', 'Andi Publisher', 2023, 2, 'RAK-A2-02', 90000, 4, 3),
(6,  'BK-006', '978-623-7131-62-5', 'Jaringan Komputer: TCP/IP, Routing, & Administrasi Server', 'Iwan Sofana', 'Informatika Bandung', 2022, 3, 'RAK-B1-02', 135000, 3, 2),
(7,  'BK-007', '978-623-0109-77-1', 'Pengantar Machine Learning untuk Sains Data', 'Suyanto', 'Informatika Press', 2024, 4, 'RAK-B2-01', 145000, 1, 0),
(8,  'BK-008', '978-602-4449-12-4', 'Deep Learning & Pemrosesan Bahasa Alami', 'Darma Putra', 'Andi Publisher', 2023, 4, 'RAK-B2-02', 150000, 3, 3),
(9,  'BK-009', '978-602-2895-33-6', 'Metodologi Penelitian Sistem Informasi & Skripsi', 'Sugiyono', 'Alfabeta', 2023, 5, 'RAK-C1-01', 80000, 5, 4),
(10, 'BK-010', '978-623-2098-11-6', 'Tata Kelola Teknologi Informasi Berbasis COBIT', 'Richardus Eko Indrajit', 'Pustaka Kampus', 2022, 5, 'RAK-C1-02', 105000, 4, 4),
(11, 'BK-011', '978-623-0112-40-5', 'Rekayasa Perangkat Lunak Berorientasi Objek', 'Rosa A. S. & M. Shalahuddin', 'Informatika Bandung', 2023, 1, 'RAK-A1-03', 115000, 3, 3),
(12, 'BK-012', '978-623-7131-99-1', 'Data Warehouse & Business Intelligence', 'Arief Ramadhan', 'Media Kode', 2024, 2, 'RAK-A2-03', 125000, 3, 2);

-- 4. Anggota (8 mahasiswa: 7 aktif, 1 nonaktif)
INSERT INTO anggota (id, nomor_anggota, nama, email, telepon, prodi, status) VALUES
(1, '531422001', 'Rina Wijaya', 'rina.wijaya@mahasiswa.ung.ac.id', '085240110001', 'Teknologi Rekayasa Perangkat Lunak', 'aktif'),
(2, '531422002', 'Doni Kurniawan', 'doni.kurniawan@mahasiswa.ung.ac.id', '085240110002', 'Teknologi Rekayasa Perangkat Lunak', 'aktif'),
(3, '531422003', 'Nadia Putri Lamusu', 'nadia.lamusu@mahasiswa.ung.ac.id', '085240110003', 'Teknik Informatika', 'aktif'),
(4, '531422004', 'Fajar Ramadhan Mohi', 'fajar.mohi@mahasiswa.ung.ac.id', '085240110004', 'Teknologi Rekayasa Perangkat Lunak', 'aktif'),
(5, '531422005', 'Aulia Rahman Gobel', 'aulia.gobel@mahasiswa.ung.ac.id', '085240110005', 'Pendidikan Teknologi Informasi', 'aktif'),
(6, '531422006', 'Salsa Nabila Yunus', 'salsa.yunus@mahasiswa.ung.ac.id', '085240110006', 'Teknik Informatika', 'aktif'),
(7, '531422007', 'Rizky Pratama Daud', 'rizky.daud@mahasiswa.ung.ac.id', '085240110007', 'Teknologi Rekayasa Perangkat Lunak', 'aktif'),
(8, '531421099', 'Ilham Saputra (Alumni)', 'ilham.saputra@mahasiswa.ung.ac.id', '085240110099', 'Teknologi Rekayasa Perangkat Lunak', 'nonaktif');

-- 5. Pengaturan Default (Sesuai PRD FR-08 & DESIGN.md)
INSERT INTO pengaturan (kunci, nilai) VALUES
('nama_perpustakaan', 'Ruang Baca Program Studi Teknologi Rekayasa Perangkat Lunak UNG'),
('alamat_perpustakaan', 'Jl. Prof. Dr. Ing. B. J. Habibie, Tilongkabila, Bone Bolango, Gorontalo'),
('kepala_perpustakaan', 'Dr. Moh. Hidayat Koniyo, S.T., M.Kom.'),
('lama_pinjam_hari', '7'),
('max_pinjam_buku', '3'),
('max_perpanjangan', '1'),
('denda_per_hari', '1000'),
('denda_rusak_default', '25000'),
('denda_hilang_default', '75000');

-- 6. Peminjaman (18 transaksi multi-buku lintas tahun 2025-2026 dan lintas 12 bulan)
INSERT INTO peminjaman (id, kode_transaksi, anggota_id, petugas_id, tanggal_pinjam, status, catatan, created_at) VALUES
(1,  'TRX-20251015-0001', 1, 2, '2025-10-15', 'selesai',  'Pinjam referensi praktikum semester ganjil', '2025-10-15 09:15:00'),
(2,  'TRX-20251112-0001', 2, 2, '2025-11-12', 'selesai',  'Referensi tugas basis data', '2025-11-12 10:20:00'),
(3,  'TRX-20251208-0001', 3, 1, '2025-12-08', 'selesai',  'Persiapan UAS akhir tahun', '2025-12-08 13:45:00'),
(4,  'TRX-20260114-0001', 4, 2, '2026-01-14', 'selesai',  'Referensi awal semester genap', '2026-01-14 08:30:00'),
(5,  'TRX-20260218-0001', 5, 2, '2026-02-18', 'selesai',  'Pinjam multi-buku metodologi & AI', '2026-02-18 11:10:00'),
(6,  'TRX-20260310-0001', 6, 1, '2026-03-10', 'selesai',  'Referensi keamanan jaringan', '2026-03-10 14:00:00'),
(7,  'TRX-20260416-0001', 7, 2, '2026-04-16', 'selesai',  'Persiapan UTS genap', '2026-04-16 09:50:00'),
(8,  'TRX-20260520-0001', 1, 2, '2026-05-20', 'selesai',  'Perpanjangan 1x untuk tugas akhir mata kuliah', '2026-05-20 10:05:00'),
(9,  'TRX-20260611-0001', 2, 1, '2026-06-11', 'selesai',  '1 buku dikembalikan dalam kondisi rusak ringan', '2026-06-11 15:20:00'),
(10, 'TRX-20260709-0001', 3, 2, '2026-07-09', 'selesai',  'Referensi kerja praktik', '2026-07-09 09:00:00'),
(11, 'TRX-20260819-0001', 4, 2, '2026-08-19', 'selesai',  '1 buku dilaporkan hilang dan dikenai denda ganti', '2026-08-19 11:30:00'),
(12, 'TRX-20260914-0001', 5, 1, '2026-09-14', 'selesai',  'Referensi awal semester ganjil 2026', '2026-09-14 08:45:00'),
(13, 'TRX-20261012-0001', 6, 2, '2026-10-12', 'selesai',  'Referensi data warehouse & pemrograman', '2026-10-12 13:15:00'),
(14, 'TRX-20261105-0001', 7, 2, '2026-11-05', 'selesai',  'Pinjam 3 buku untuk proposal skripsi', '2026-11-05 10:40:00'),
(15, 'TRX-20261120-0001', 1, 2, DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'berjalan', 'Pengembalian parsial: 1 buku kembali, 1 terlambat', NOW()),
(16, 'TRX-20261124-0001', 2, 1, DATE_SUB(CURDATE(), INTERVAL 11 DAY), 'berjalan', 'Jatuh tempo terlewati (terlambat)', NOW()),
(17, 'TRX-20261202-0001', 3, 2, DATE_SUB(CURDATE(), INTERVAL 3 DAY),  'berjalan', 'Peminjaman aktif berjalan', NOW()),
(18, 'TRX-20261205-0001', 4, 2, CURDATE(),                            'berjalan', 'Peminjaman multi-buku 3 eksemplar hari ini', NOW());

-- 7. Detail Peminjaman (Item buku per transaksi; tarif denda Rp 1.000/hari, rusak Rp 25.000, hilang Rp 75.000)
INSERT INTO detail_peminjaman (
    id, peminjaman_id, buku_id, tanggal_jatuh_tempo, tanggal_kembali,
    jumlah_perpanjangan, kondisi_kembali, denda_terlambat, denda_kondisi, total_denda, status
) VALUES
-- 2025 (Transaksi 1-3)
(1,  1,  1,  '2025-10-22', '2025-10-21', 0, 'baik',   0,     0,     0,     'kembali'),
(2,  1,  2,  '2025-10-22', '2025-10-24', 0, 'baik',   2000,  0,     2000,  'kembali'),
(3,  2,  5,  '2025-11-19', '2025-11-19', 0, 'baik',   0,     0,     0,     'kembali'),
(4,  2,  12, '2025-11-19', '2025-11-22', 0, 'rusak',  3000,  25000, 28000, 'kembali'),
(5,  3,  3,  '2025-12-15', '2025-12-14', 0, 'baik',   0,     0,     0,     'kembali'),
(6,  3,  4,  '2025-12-15', '2025-12-15', 0, 'baik',   0,     0,     0,     'kembali'),

-- Jan-Nov 2026 Selesai (Transaksi 4-14)
(7,  4,  1,  '2026-01-21', '2026-01-20', 0, 'baik',   0,     0,     0,     'kembali'),
(8,  4,  11, '2026-01-21', '2026-01-21', 0, 'baik',   0,     0,     0,     'kembali'),
(9,  5,  7,  '2026-02-25', '2026-02-28', 0, 'baik',   3000,  0,     3000,  'kembali'),
(10, 5,  9,  '2026-02-25', '2026-02-25', 0, 'baik',   0,     0,     0,     'kembali'),
(11, 6,  3,  '2026-03-17', '2026-03-16', 0, 'baik',   0,     0,     0,     'kembali'),
(12, 6,  6,  '2026-03-17', '2026-03-17', 0, 'baik',   0,     0,     0,     'kembali'),
(13, 7,  2,  '2026-04-23', '2026-04-27', 0, 'baik',   4000,  0,     4000,  'kembali'),
(14, 7,  5,  '2026-04-23', '2026-04-23', 0, 'baik',   0,     0,     0,     'kembali'),
(15, 8,  1,  '2026-06-03', '2026-06-02', 1, 'baik',   0,     0,     0,     'kembali'),
(16, 8,  4,  '2026-06-03', '2026-06-03', 1, 'baik',   0,     0,     0,     'kembali'),
(17, 9,  8,  '2026-06-18', '2026-06-18', 0, 'baik',   0,     0,     0,     'kembali'),
(18, 9,  10, '2026-06-18', '2026-06-20', 0, 'rusak',  2000,  25000, 27000, 'kembali'),
(19, 10, 9,  '2026-07-16', '2026-07-15', 0, 'baik',   0,     0,     0,     'kembali'),
(20, 10, 12, '2026-07-16', '2026-07-16', 0, 'baik',   0,     0,     0,     'kembali'),
(21, 11, 6,  '2026-08-26', '2026-08-26', 0, 'baik',   0,     0,     0,     'kembali'),
(22, 11, 7,  '2026-08-26', '2026-08-29', 0, 'hilang', 3000,  75000, 78000, 'kembali'),
(23, 12, 1,  '2026-09-21', '2026-09-21', 0, 'baik',   0,     0,     0,     'kembali'),
(24, 12, 2,  '2026-09-21', '2026-09-23', 0, 'baik',   2000,  0,     2000,  'kembali'),
(25, 13, 11, '2026-10-19', '2026-10-18', 0, 'baik',   0,     0,     0,     'kembali'),
(26, 13, 12, '2026-10-19', '2026-10-19', 0, 'baik',   0,     0,     0,     'kembali'),
(27, 14, 1,  '2026-11-12', '2026-11-12', 0, 'baik',   0,     0,     0,     'kembali'),
(28, 14, 9,  '2026-11-12', '2026-11-15', 0, 'baik',   3000,  0,     3000,  'kembali'),
(29, 14, 10, '2026-11-12', '2026-11-12', 0, 'baik',   0,     0,     0,     'kembali'),

-- Berjalan & Terlambat (Transaksi 15-16; jatuh tempo relatif < CURDATE())
(30, 15, 1,  DATE_SUB(CURDATE(), INTERVAL 8 DAY), DATE_SUB(CURDATE(), INTERVAL 9 DAY), 0, 'baik',   0,     0,     0,     'kembali'),
(31, 15, 4,  DATE_SUB(CURDATE(), INTERVAL 8 DAY), NULL,         0, NULL,     0,     0,     0,     'dipinjam'),
(32, 16, 2,  DATE_SUB(CURDATE(), INTERVAL 4 DAY), NULL,         0, NULL,     0,     0,     0,     'dipinjam'),
(33, 16, 7,  DATE_SUB(CURDATE(), INTERVAL 4 DAY), NULL,         0, NULL,     0,     0,     0,     'dipinjam'),

-- Berjalan Aktif Belum Jatuh Tempo (Transaksi 17-18; jatuh tempo relatif >= CURDATE())
(34, 17, 3,  DATE_ADD(CURDATE(), INTERVAL 4 DAY), NULL,         0, NULL,     0,     0,     0,     'dipinjam'),
(35, 17, 5,  DATE_ADD(CURDATE(), INTERVAL 4 DAY), NULL,         0, NULL,     0,     0,     0,     'dipinjam'),
(36, 18, 6,  DATE_ADD(CURDATE(), INTERVAL 7 DAY), NULL,         0, NULL,     0,     0,     0,     'dipinjam'),
(37, 18, 9,  DATE_ADD(CURDATE(), INTERVAL 7 DAY), NULL,         0, NULL,     0,     0,     0,     'dipinjam'),
(38, 18, 12, DATE_ADD(CURDATE(), INTERVAL 7 DAY), NULL,         0, NULL,     0,     0,     0,     'dipinjam');

-- 8. Audit Logs (Sampel awal aktivitas sistem)
INSERT INTO audit_logs (user_id, aksi, entitas, entitas_id, detail, ip_address, created_at) VALUES
(1, 'LOGIN',  'users',      1,  'Admin masuk ke sistem SIPERPUS', '127.0.0.1', '2026-12-01 08:00:12'),
(1, 'UPDATE', 'pengaturan', NULL, 'Memperbarui konfigurasi default denda (terlambat Rp 1.000/hari, rusak Rp 25.000, hilang Rp 75.000)', '127.0.0.1', '2026-12-01 08:10:45'),
(2, 'LOGIN',  'users',      2,  'Petugas Siti Rahmawati masuk ke sistem', '127.0.0.1', '2026-12-02 09:55:00'),
(2, 'CREATE', 'peminjaman', 17, 'Mencatat transaksi TRX-20261202-0001 (2 buku) untuk anggota 531422003', '127.0.0.1', '2026-12-02 10:00:05'),
(2, 'CREATE', 'peminjaman', 18, 'Mencatat transaksi TRX-20261205-0001 (3 buku) untuk anggota 531422004', '127.0.0.1', '2026-12-05 09:20:10');
