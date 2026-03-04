-- Database untuk Aplikasi Peminjaman Alat
-- Created: 2026-02-10

-- Create database
CREATE DATABASE IF NOT EXISTS db_peminjaman_alat;
USE db_peminjaman_alat;

-- Tabel Users
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    nomor_telepon VARCHAR(15),
    role ENUM('admin', 'petugas', 'peminjam') NOT NULL DEFAULT 'peminjam',
    status ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabel Kategori
CREATE TABLE kategori (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_kategori VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabel Alat
CREATE TABLE alat (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_alat VARCHAR(50) UNIQUE NOT NULL,
    nama_alat VARCHAR(100) NOT NULL,
    id_kategori INT NOT NULL,
    deskripsi TEXT,
    stok INT NOT NULL DEFAULT 0,
    stok_tersedia INT NOT NULL DEFAULT 0,
    kondisi ENUM('baik', 'rusak_ringan', 'rusak_berat') NOT NULL DEFAULT 'baik',
    foto VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_kategori) REFERENCES kategori(id) ON DELETE CASCADE
);

-- Tabel Peminjaman
CREATE TABLE peminjaman (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_peminjaman VARCHAR(50) UNIQUE NOT NULL,
    id_user INT NOT NULL,
    id_alat INT NOT NULL,
    jumlah_pinjam INT NOT NULL DEFAULT 1,
    tanggal_pinjam DATE NOT NULL,
    tanggal_kembali DATE,
    tanggal_pengembalian DATE,
    status ENUM('pending', 'disetujui', 'dikembalikan', 'ditolak') NOT NULL DEFAULT 'pending',
    keterangan TEXT,
    id_petugas INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (id_alat) REFERENCES alat(id) ON DELETE CASCADE,
    FOREIGN KEY (id_petugas) REFERENCES users(id) ON DELETE SET NULL
);

-- Tabel Pengajuan Pengembalian
CREATE TABLE pengajuan_pengembalian (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_peminjaman INT NOT NULL,
    id_user INT NOT NULL,
    alasan TEXT NOT NULL,
    kondisi_sekarang ENUM('baik', 'rusak_ringan', 'rusak_berat', 'hilang') NOT NULL,
    status ENUM('pending', 'disetujui', 'ditolak') NOT NULL DEFAULT 'pending',
    id_petugas INT,
    tanggal_proses TIMESTAMP NULL,
    catatan_petugas TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_peminjaman) REFERENCES peminjaman(id) ON DELETE CASCADE,
    FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (id_petugas) REFERENCES users(id) ON DELETE SET NULL
);

-- Tabel Detail Peminjaman (untuk multiple items dalam satu peminjaman)
CREATE TABLE detail_peminjaman (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_peminjaman INT NOT NULL,
    id_alat INT NOT NULL,
    jumlah INT NOT NULL DEFAULT 1,
    kondisi_pinjam ENUM('baik', 'rusak_ringan', 'rusak_berat') NOT NULL DEFAULT 'baik',
    kondisi_kembali ENUM('baik', 'rusak_ringan', 'rusak_berat', 'hilang'),
    catatan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_peminjaman) REFERENCES peminjaman(id) ON DELETE CASCADE,
    FOREIGN KEY (id_alat) REFERENCES alat(id) ON DELETE CASCADE
);

-- Insert data admin
INSERT INTO users (username, password, nama_lengkap, email, nomor_telepon, role, status) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@peminjaman.com', '08123456789', 'admin', 'aktif');

-- Insert sample kategori
INSERT INTO kategori (nama_kategori, deskripsi) VALUES 
('Elektronik', 'Alat-alat elektronik seperti laptop, projector, dll'),
('Peralatan Kantor', 'Peralatan kantor seperti printer, scanner, dll'),
('Olahraga', 'Peralatan olahraga seperti bola, raket, dll'),
('Laboratorium', 'Alat-alat laboratorium untuk praktikum');

-- Insert sample alat
INSERT INTO alat (kode_alat, nama_alat, id_kategori, deskripsi, stok, stok_tersedia, kondisi) VALUES 
('EL001', 'Laptop ASUS', 1, 'Laptop ASUS ROG untuk presentasi', 5, 5, 'baik'),
('EL002', 'Projector Epson', 1, 'Projector untuk presentasi', 3, 3, 'baik'),
('PK001', 'Printer HP', 2, 'Printer HP LaserJet', 2, 2, 'baik'),
('OR001', 'Bola Basket', 3, 'Bola basket merk Molten', 10, 10, 'baik'),
('LB001', 'Mikroskop', 4, 'Mikroskop untuk praktikum biologi', 5, 5, 'baik');

-- Create indexes for better performance
CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_alat_kode ON alat(kode_alat);
CREATE INDEX idx_alat_kategori ON alat(id_kategori);
CREATE INDEX idx_peminjaman_kode ON peminjaman(kode_peminjaman);
CREATE INDEX idx_peminjaman_user ON peminjaman(id_user);
CREATE INDEX idx_peminjaman_alat ON peminjaman(id_alat);
CREATE INDEX idx_peminjaman_status ON peminjaman(status);
CREATE INDEX idx_peminjaman_tanggal ON peminjaman(tanggal_pinjam);

-- Create view untuk statistik
CREATE VIEW v_statistik_peminjaman AS
SELECT 
    COUNT(*) as total_peminjaman,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) as disetujui,
    SUM(CASE WHEN status = 'dikembalikan' THEN 1 ELSE 0 END) as dikembalikan,
    SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) as ditolak
FROM peminjaman;

-- Create view untuk alat yang tersedia
CREATE VIEW v_alat_tersedia AS
SELECT 
    a.*,
    k.nama_kategori,
    (a.stok - a.stok_tersedia) as sedang_dipinjam
FROM alat a
JOIN kategori k ON a.id_kategori = k.id
WHERE a.stok_tersedia > 0;
