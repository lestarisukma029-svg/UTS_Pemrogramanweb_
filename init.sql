-- 1. PEMBUATAN DATABASE
CREATE DATABASE IF NOT EXISTS db_office_smart;
USE db_office_smart;

-- 2. RESET HAK AKSES USER ROOT DOCKER
-- (Pastikan ini dijalankan sebagai user dengan hak akses root/superadmin)
ALTER USER 'root'@'%' IDENTIFIED WITH mysql_native_password BY 'root_password'; 
GRANT ALL PRIVILEGES ON db_office_smart.* TO 'root'@'%';
FLUSH PRIVILEGES;

-- 3. HAPUS TABEL LAMA JIKA ADA (BIAR FRESH)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS t_log_aktivitas;
DROP TABLE IF EXISTS t_booking;
DROP TABLE IF EXISTS m_karyawan;
DROP TABLE IF EXISTS m_ruangan;
SET FOREIGN_KEY_CHECKS = 1;

-- 4. TABLE RUANGAN
CREATE TABLE m_ruangan (
    id_ruangan INT AUTO_INCREMENT PRIMARY KEY,
    nama_ruangan VARCHAR(50) NOT NULL,
    kapasitas INT,
    fasilitas TEXT
) ENGINE=InnoDB;

-- 5. TABLE KARYAWAN
CREATE TABLE m_karyawan (
    id_karyawan INT AUTO_INCREMENT PRIMARY KEY,
    nik VARCHAR(20) UNIQUE NOT NULL,
    nama_karyawan VARCHAR(100) NOT NULL,
    divisi VARCHAR(50)
) ENGINE=InnoDB;

-- 6. TABLE BOOKING
CREATE TABLE t_booking (
    id_booking INT AUTO_INCREMENT PRIMARY KEY,
    id_karyawan INT NOT NULL,
    id_ruang INT NOT NULL, -- Kolom ini namanya id_ruang
    tanggal_rapat DATE NOT NULL,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NOT NULL,
    agenda VARCHAR(255) NOT NULL,
    status TEXT,
    FOREIGN KEY (id_karyawan) REFERENCES m_karyawan(id_karyawan) ON DELETE CASCADE,
    FOREIGN KEY (id_ruang) REFERENCES m_ruangan(id_ruangan) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. TABLE LOG
CREATE TABLE t_log_aktivitas (
    id_log INT AUTO_INCREMENT PRIMARY KEY,
    keterangan TEXT,
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 8. INJEKSI DATA SIMULASI (DUMMY DATA)
INSERT INTO m_ruangan (nama_ruangan, kapasitas, fasilitas) VALUES 
('Ruang Garuda (Lantai 2)', 15, 'Proyektor, AC, Sound System'),
('Ruang Merpati (Lantai 1)', 8, 'Whiteboard, AC, Wi-Fi');

INSERT INTO m_karyawan (nik, nama_karyawan, divisi) VALUES 
('202601001', 'Budi Santoso', 'IT Developer'),
('202601002', 'Siti Aminah', 'Human Resources');

-- DIPERBAIKI: Menggunakan 'id_ruang' agar sesuai dengan definisi tabel di atas
INSERT INTO t_booking (id_karyawan, id_ruang, tanggal_rapat, jam_mulai, jam_selesai, agenda, status) VALUES 
(1, 1, CURDATE(), '09:00:00', '11:00:00', 'Koordinasi Project Web Rapat', 'Disetujui'),
(2, 2, CURDATE(), '13:00:00', '14:30:00', 'Interview Karyawan Baru', 'Disetujui');