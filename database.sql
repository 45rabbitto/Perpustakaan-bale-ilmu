CREATE DATABASE IF NOT EXISTS perpustakaan_desa
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE perpustakaan_desa;

-- Tabel users (untuk login)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100),
    role ENUM('admin','petugas') DEFAULT 'petugas',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel buku
CREATE TABLE IF NOT EXISTS buku (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barcode VARCHAR(30) UNIQUE NOT NULL,
    judul VARCHAR(200) NOT NULL,
    pengarang VARCHAR(150),
    penerbit VARCHAR(150),
    tahun YEAR,
    kategori VARCHAR(80),
    stok INT DEFAULT 1,
    tersedia INT DEFAULT 1,
    tanggal_masuk DATE,
    INDEX idx_barcode (barcode),
    INDEX idx_judul (judul)
);

-- Tabel peminjaman
CREATE TABLE IF NOT EXISTS peminjaman (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barcode_buku VARCHAR(30) NOT NULL,
    nama_peminjam VARCHAR(100) NOT NULL,
    no_hp VARCHAR(20),
    tanggal_pinjam DATE NOT NULL,
    tanggal_harus_kembali DATE NOT NULL,
    tanggal_kembali DATE NULL,
    status ENUM('DIPINJAM','DIKEMBALIKAN') DEFAULT 'DIPINJAM',
    denda INT DEFAULT 0,
    INDEX idx_status (status),
    INDEX idx_barcode (barcode_buku)
);