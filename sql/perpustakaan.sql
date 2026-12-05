CREATE DATABASE IF NOT EXISTS perpustakaan_web
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE perpustakaan_web;

CREATE TABLE IF NOT EXISTS buku (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(20) NOT NULL UNIQUE,
    judul VARCHAR(150) NOT NULL,
    penulis VARCHAR(100) NOT NULL,
    penerbit VARCHAR(100) NOT NULL DEFAULT '',
    stok INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS anggota (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data awal agar aplikasi langsung bisa diuji
INSERT IGNORE INTO buku (kode, judul, penulis, penerbit, stok) VALUES
('BK-001', 'Pemrograman Web dengan PHP & MySQL', 'Budi Santoso', 'Informatika Press', 5),
('BK-002', 'Dasar-Dasar Basis Data Relasional', 'Siti Aminah', 'Pustaka Teknologi', 3),
('BK-003', 'Keamanan Aplikasi Web Modern', 'Andi Pratama', 'Media Kode', 4);

INSERT IGNORE INTO anggota (nama, email) VALUES
('Rina Wijaya', 'rina@example.com'),
('Doni Kurniawan', 'doni@example.com');
