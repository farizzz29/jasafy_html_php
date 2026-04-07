-- Database setup for Jasafy
-- Run this in phpMyAdmin or MySQL command line

-- Create database if not exists
CREATE DATABASE IF NOT EXISTS dbjasafy;
USE dbjasafy;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id_user INT PRIMARY KEY AUTO_INCREMENT,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer', 'mitra', 'customer_mitra') DEFAULT 'customer',
    no_hp VARCHAR(20),
    alamat TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Mitra table
CREATE TABLE IF NOT EXISTS mitra (
    id_mitra INT PRIMARY KEY AUTO_INCREMENT,
    id_user INT NOT NULL,
    nama_usaha VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    no_hp VARCHAR(20),
    alamat TEXT,
    status ENUM('pending', 'active', 'inactive') DEFAULT 'pending',
    ktp VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
);

-- Layanan table
CREATE TABLE IF NOT EXISTS layanan (
    id_layanan INT PRIMARY KEY AUTO_INCREMENT,
    id_mitra INT NOT NULL,
    judul VARCHAR(100) NOT NULL,
    jenis ENUM('cleaning', 'mobilitas') NOT NULL,
    harga_dasar DECIMAL(10,2) NOT NULL,
    deskripsi TEXT,
    foto VARCHAR(255),
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_mitra) REFERENCES mitra(id_mitra) ON DELETE CASCADE
);

-- Sub layanan table
CREATE TABLE IF NOT EXISTS sub_layanan (
    id_sub INT PRIMARY KEY AUTO_INCREMENT,
    id_layanan INT NOT NULL,
    nama_sub VARCHAR(100) NOT NULL,
    harga_tambahan DECIMAL(10,2) DEFAULT 0,
    FOREIGN KEY (id_layanan) REFERENCES layanan(id_layanan) ON DELETE CASCADE
);

-- Layanan lokasi table
CREATE TABLE IF NOT EXISTS layanan_lokasi (
    id_lokasi INT PRIMARY KEY AUTO_INCREMENT,
    id_layanan INT NOT NULL,
    lokasi VARCHAR(100) NOT NULL,
    FOREIGN KEY (id_layanan) REFERENCES layanan(id_layanan) ON DELETE CASCADE
);

-- Booking table
CREATE TABLE IF NOT EXISTS booking (
    id_booking INT PRIMARY KEY AUTO_INCREMENT,
    id_user INT NOT NULL,
    nama VARCHAR(100) NOT NULL,
    tipe ENUM('cleaning', 'mobilitas') NOT NULL,
    tanggal DATE NOT NULL,
    jam TIME NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    status VARCHAR(20) DEFAULT 'Menunggu',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user)
);

-- Booking detail table
CREATE TABLE IF NOT EXISTS booking_detail (
    id_detail INT PRIMARY KEY AUTO_INCREMENT,
    id_booking INT NOT NULL,
    nama_layanan VARCHAR(100) NOT NULL,
    harga DECIMAL(10,2) NOT NULL,
    jumlah INT DEFAULT 1,
    FOREIGN KEY (id_booking) REFERENCES booking(id_booking) ON DELETE CASCADE
);

-- Booking cleaning table
CREATE TABLE IF NOT EXISTS booking_cleaning (
    id_cleaning INT PRIMARY KEY AUTO_INCREMENT,
    id_booking INT NOT NULL,
    lokasi TEXT,
    catatan TEXT,
    FOREIGN KEY (id_booking) REFERENCES booking(id_booking) ON DELETE CASCADE
);

-- Booking mobilitas table
CREATE TABLE IF NOT EXISTS booking_mobilitas (
    id_mobilitas INT PRIMARY KEY AUTO_INCREMENT,
    id_booking INT NOT NULL,
    pickup TEXT,
    tujuan TEXT,
    catatan TEXT,
    FOREIGN KEY (id_booking) REFERENCES booking(id_booking) ON DELETE CASCADE
);

-- Review table
CREATE TABLE IF NOT EXISTS review (
    id_review INT PRIMARY KEY AUTO_INCREMENT,
    id_booking INT NOT NULL,
    id_layanan INT NOT NULL,
    id_user INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    komentar TEXT,
    komentar_cepat TEXT,
    sembunyikan_username BOOLEAN DEFAULT FALSE,
    tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    FOREIGN KEY (id_booking) REFERENCES booking(id_booking),
    FOREIGN KEY (id_layanan) REFERENCES layanan(id_layanan),
    FOREIGN KEY (id_user) REFERENCES users(id_user)
);

-- Review media table
CREATE TABLE IF NOT EXISTS review_media (
    id_media INT PRIMARY KEY AUTO_INCREMENT,
    id_review INT NOT NULL,
    tipe ENUM('image', 'video') NOT NULL,
    path_file VARCHAR(255) NOT NULL,
    urutan INT DEFAULT 1,
    FOREIGN KEY (id_review) REFERENCES review(id_review) ON DELETE CASCADE
);

-- Insert sample data
-- Sample user
INSERT IGNORE INTO users (id_user, nama, email, password, role, no_hp) VALUES
(1, 'Mitra Test', 'mitra@test.com', '$2y$10$examplehashedpassword', 'customer_mitra', '08123456789');

-- Sample mitra
INSERT IGNORE INTO mitra (id_mitra, id_user, nama_usaha, deskripsi, no_hp, status) VALUES
(1, 1, 'Jasafy Cleaning Pro', 'Layanan cleaning profesional untuk rumah dan kos', '08123456789', 'active');

-- Sample layanan
INSERT IGNORE INTO layanan (id_layanan, id_mitra, judul, jenis, harga_dasar, deskripsi, status) VALUES
(1, 1, 'Deep Cleaning Rumah', 'cleaning', 150000, 'Pembersihan mendalam untuk rumah', 'aktif'),
(2, 1, 'Pindah Kos Express', 'mobilitas', 200000, 'Layanan pindahan kos cepat', 'aktif');

-- Sample sub layanan
INSERT IGNORE INTO sub_layanan (id_layanan, nama_sub, harga_tambahan) VALUES
(1, 'Cuci & Setrika', 50000),
(1, 'Kamar Mandi', 30000),
(2, 'Packing Barang', 75000);

-- Sample lokasi
INSERT IGNORE INTO layanan_lokasi (id_layanan, lokasi) VALUES
(1, 'Jakarta Selatan'),
(1, 'Surabaya'),
(2, 'Jakarta Selatan'),
(2, 'Depok');

-- Sample booking
INSERT IGNORE INTO booking (id_booking, id_user, nama, tipe, tanggal, jam, total, status) VALUES
(1, 1, 'Customer Test', 'cleaning', '2026-04-10', '10:00:00', 150000, 'Selesai'),
(2, 1, 'Customer Test 2', 'mobilitas', '2026-04-15', '14:00:00', 200000, 'Diproses');

-- Sample booking detail
INSERT IGNORE INTO booking_detail (id_booking, nama_layanan, harga, jumlah) VALUES
(1, 'Deep Cleaning Rumah', 150000, 1),
(2, 'Pindah Kos Express', 200000, 1);

-- Sample booking cleaning
INSERT IGNORE INTO booking_cleaning (id_booking, lokasi, catatan) VALUES
(1, 'Jl. Test No. 123', 'Fokus kamar mandi dan dapur');

-- Sample booking mobilitas
INSERT IGNORE INTO booking_mobilitas (id_booking, pickup, tujuan, catatan) VALUES
(2, 'Kos Lama Jl. A', 'Kos Baru Jl. B', 'Ada barang berat');

-- Sample review
INSERT IGNORE INTO review (id_booking, id_layanan, id_user, rating, komentar, status) VALUES
(1, 1, 1, 5, 'Layanan sangat bagus, bersih dan rapi', 'approved'),
(2, 2, 1, 4, 'Cepat dan aman, recommended', 'approved');