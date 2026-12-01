-- ==========================================================
-- Database perpustakaan (Fase 3) - dipakai oleh aplikasi web Fase 4
-- Cara pakai: import file ini lewat phpMyAdmin (tab Import),
-- atau jalankan: mysql -u root -p < perpustakaan.sql
-- ==========================================================

-- ---------- CREATE ----------
DROP DATABASE IF EXISTS perpustakaan;
CREATE DATABASE perpustakaan;
USE perpustakaan;

-- ==========================================
-- BAGIAN A: TABEL MASTER
-- ==========================================

CREATE TABLE Anggota (
    ID_Anggota   INT AUTO_INCREMENT PRIMARY KEY,
    Nama_Anggota VARCHAR(100) NOT NULL
);

CREATE TABLE Petugas (
    ID_Petugas   INT AUTO_INCREMENT PRIMARY KEY,
    NIK          CHAR(16) NOT NULL UNIQUE,
    Nama_Petugas VARCHAR(100) NOT NULL,
    Jabatan      VARCHAR(50) NOT NULL,
    No_Telepon   VARCHAR(15) NOT NULL
);

CREATE TABLE Buku (
    ISBN         VARCHAR(13) PRIMARY KEY,
    Judul        VARCHAR(200) NOT NULL,
    Pengarang    VARCHAR(100) NOT NULL,
    Penerbit     VARCHAR(100) NOT NULL,
    Tahun_Terbit INT NOT NULL,
    Genre        VARCHAR(50) NOT NULL,
    Kategori     VARCHAR(50) NOT NULL,
    Harga_Pasar  DECIMAL(10,2) NOT NULL,
    CHECK (Tahun_Terbit > 0),
    CHECK (Harga_Pasar >= 0)
);

CREATE TABLE Mahasiswa (
    ID_Anggota    INT PRIMARY KEY,
    NIM           VARCHAR(15) NOT NULL UNIQUE,
    Program_Studi VARCHAR(100) NOT NULL,
    FOREIGN KEY (ID_Anggota) REFERENCES Anggota(ID_Anggota)
);

CREATE TABLE Dosen (
    ID_Anggota INT PRIMARY KEY,
    NIDN       VARCHAR(10) NOT NULL UNIQUE,
    Fakultas   VARCHAR(100) NOT NULL,
    FOREIGN KEY (ID_Anggota) REFERENCES Anggota(ID_Anggota)
);

CREATE TABLE Kopi_Buku (
    ID_Kopi    INT AUTO_INCREMENT PRIMARY KEY,
    ISBN       VARCHAR(13) NOT NULL,
    Nomor_Rak  VARCHAR(10) NOT NULL,
    Status     VARCHAR(15) NOT NULL DEFAULT 'Tersedia',
    FOREIGN KEY (ISBN) REFERENCES Buku(ISBN),
    CHECK (Status IN ('Tersedia', 'Dipinjam', 'Pemeliharaan'))
);

-- ==========================================
-- BAGIAN B: TABEL TRANSAKSI
-- ==========================================

CREATE TABLE Peminjaman (
    ID_Peminjaman     INT AUTO_INCREMENT PRIMARY KEY,
    ID_Anggota        INT NOT NULL,
    ID_Petugas        INT NOT NULL,
    Tgl_Peminjaman    DATE NOT NULL,
    Tgl_Jatuh_Tempo   DATE NOT NULL,
    Status_Peminjaman VARCHAR(20) NOT NULL DEFAULT 'Dipinjam',
    FOREIGN KEY (ID_Anggota) REFERENCES Anggota(ID_Anggota),
    FOREIGN KEY (ID_Petugas) REFERENCES Petugas(ID_Petugas),
    CHECK (Tgl_Jatuh_Tempo >= Tgl_Peminjaman),
    CHECK (Status_Peminjaman IN ('Dipinjam', 'Dikembalikan', 'Terlambat'))
);

CREATE TABLE Detail_Peminjaman (
    ID_Peminjaman INT NOT NULL,
    ID_Kopi       INT NOT NULL,
    PRIMARY KEY (ID_Peminjaman, ID_Kopi),
    FOREIGN KEY (ID_Peminjaman) REFERENCES Peminjaman(ID_Peminjaman),
    FOREIGN KEY (ID_Kopi) REFERENCES Kopi_Buku(ID_Kopi)
);

CREATE TABLE Pengembalian (
    ID_Pengembalian  INT AUTO_INCREMENT PRIMARY KEY,
    ID_Peminjaman    INT NOT NULL UNIQUE,
    ID_Petugas       INT NOT NULL,
    Tgl_Pengembalian DATE NOT NULL,
    FOREIGN KEY (ID_Peminjaman) REFERENCES Peminjaman(ID_Peminjaman),
    FOREIGN KEY (ID_Petugas) REFERENCES Petugas(ID_Petugas)
);

CREATE TABLE Detail_Pengembalian (
    ID_Pengembalian INT NOT NULL,
    ID_Kopi         INT NOT NULL,
    Kondisi_Buku    VARCHAR(20) NOT NULL DEFAULT 'Baik',
    PRIMARY KEY (ID_Pengembalian, ID_Kopi),
    FOREIGN KEY (ID_Pengembalian) REFERENCES Pengembalian(ID_Pengembalian),
    FOREIGN KEY (ID_Kopi) REFERENCES Kopi_Buku(ID_Kopi),
    CHECK (Kondisi_Buku IN ('Baik', 'Rusak Ringan', 'Rusak Berat', 'Hilang'))
);

CREATE TABLE Denda (
    ID_Denda          INT AUTO_INCREMENT PRIMARY KEY,
    ID_Pengembalian   INT NOT NULL,
    ID_Petugas        INT NOT NULL,
    Jenis_Denda       VARCHAR(30) NOT NULL,
    Nominal_Denda     DECIMAL(10,2) NOT NULL,
    Status_Pembayaran VARCHAR(20) NOT NULL DEFAULT 'Belum Lunas',
    FOREIGN KEY (ID_Pengembalian) REFERENCES Pengembalian(ID_Pengembalian),
    FOREIGN KEY (ID_Petugas) REFERENCES Petugas(ID_Petugas),
    CHECK (Jenis_Denda IN ('Keterlambatan', 'Kerusakan', 'Kehilangan')),
    CHECK (Nominal_Denda >= 0),
    CHECK (Status_Pembayaran IN ('Lunas', 'Belum Lunas'))
);

-- ---------- INSERT DATA CONTOH ----------

-- ==========================================
-- BAGIAN A: INSERT DATA MASTER
-- ==========================================

INSERT INTO Anggota (Nama_Anggota) VALUES
('Rina Aulia'),
('Dimas Pratama'),
('Salsa Nabila'),
('Rizki Ramadhan'),
('Putri Maharani'),
('Hadi Wijaya'),
('Lina Marlina'),
('Agus Salim'),
('Rita Dewi'),
('Eko Prasetyo');

INSERT INTO Mahasiswa (ID_Anggota, NIM, Program_Studi) VALUES
(1, 'M0401250011', 'Ilmu Komputer'),
(2, 'M0401250027', 'Statistika dan Sains Data'),
(3, 'M0401250043', 'Ilmu Komputer'),
(4, 'M0401250058', 'Matematika'),
(5, 'M0401250064', 'Statistika dan Sains Data');

INSERT INTO Dosen (ID_Anggota, NIDN, Fakultas) VALUES
(6,  '0012345678', 'FMIPA'),
(7,  '0023456789', 'FMIPA'),
(8,  '0034567890', 'FEM'),
(9,  '0045678901', 'FAPERTA'),
(10, '0056789012', 'FMIPA');

INSERT INTO Petugas (NIK, Nama_Petugas, Jabatan, No_Telepon) VALUES
('3201010101900001', 'Ratna Wulandari',  'Kepala Perpustakaan',  '081211110001'),
('3201010202910002', 'Budi Santoso',     'Supervisor Sirkulasi', '081211110002'),
('3201010303920003', 'Sari Dewi',        'Staf Administrasi',    '081211110003'),
('3201010404930004', 'Andi Firmansyah',  'Staf Administrasi',    '081211110004'),
('3201010505940005', 'Maya Anggraini',   'Staf Administrasi',    '081211110005');

INSERT INTO Buku (ISBN, Judul, Pengarang, Penerbit, Tahun_Terbit, Genre, Kategori, Harga_Pasar) VALUES
('9786020000011', 'Basis Data Lanjut',             'Andi Nugraha',   'Informatika Press', 2021, 'Teknologi', 'Ilmu Komputer', 150000.00),
('9786020000028', 'Statistika Dasar',              'Wulan Hartati',  'Sains Utama',       2019, 'Sains',     'Statistika',    120000.00),
('9786020000035', 'Pemrograman Python Sains Data', 'Bagas Saputra',  'Informatika Press', 2022, 'Teknologi', 'Ilmu Komputer', 135000.00),
('9786020000042', 'Aljabar Linear Terapan',        'Dewi Kartika',   'Sains Utama',       2018, 'Sains',     'Matematika',    110000.00),
('9786020000059', 'Sejarah Indonesia Modern',      'Hendra Gunawan', 'Nusantara Pustaka', 2016, 'Sejarah',   'Humaniora',      95000.00),
('9786020000066', 'Pengantar Machine Learning',    'Fitri Rahayu',   'Informatika Press', 2023, 'Teknologi', 'Ilmu Komputer', 175000.00);

INSERT INTO Kopi_Buku (ISBN, Nomor_Rak, Status) VALUES
('9786020000011', 'A-01', 'Tersedia'),
('9786020000011', 'A-01', 'Pemeliharaan'),
('9786020000028', 'B-03', 'Dipinjam'),
('9786020000028', 'B-03', 'Dipinjam'),
('9786020000035', 'A-02', 'Tersedia'),
('9786020000035', 'A-02', 'Tersedia'),
('9786020000042', 'C-01', 'Tersedia'),
('9786020000059', 'C-02', 'Tersedia'),
('9786020000066', 'D-01', 'Tersedia'),
('9786020000066', 'D-01', 'Tersedia');

-- ==========================================
-- BAGIAN B: INSERT DATA TRANSAKSI
-- ==========================================

INSERT INTO Peminjaman (ID_Anggota, ID_Petugas, Tgl_Peminjaman, Tgl_Jatuh_Tempo, Status_Peminjaman) VALUES
(1, 2, '2026-09-01', '2026-09-08', 'Dikembalikan'),
(6, 3, '2026-09-03', '2026-09-17', 'Dikembalikan'),
(2, 2, '2026-09-05', '2026-09-12', 'Dikembalikan'),
(7, 4, '2026-09-10', '2026-09-24', 'Dikembalikan'),
(3, 3, '2026-09-12', '2026-09-19', 'Dikembalikan'),
(4, 2, '2026-10-01', '2026-10-08', 'Dipinjam'),
(8, 5, '2026-10-02', '2026-10-16', 'Dipinjam');

INSERT INTO Detail_Peminjaman (ID_Peminjaman, ID_Kopi) VALUES
(1, 1),
(1, 5),
(2, 6),
(3, 2),
(4, 7),
(5, 8),
(6, 3),
(7, 4);

INSERT INTO Pengembalian (ID_Peminjaman, ID_Petugas, Tgl_Pengembalian) VALUES
(1, 2, '2026-09-10'),
(2, 3, '2026-09-16'),
(3, 2, '2026-09-15'),
(4, 4, '2026-09-24'),
(5, 5, '2026-09-21');

INSERT INTO Detail_Pengembalian (ID_Pengembalian, ID_Kopi, Kondisi_Buku) VALUES
(1, 1, 'Baik'),
(1, 5, 'Baik'),
(2, 6, 'Baik'),
(3, 2, 'Rusak Ringan'),
(4, 7, 'Rusak Berat'),
(5, 8, 'Baik');

INSERT INTO Denda (ID_Pengembalian, ID_Petugas, Jenis_Denda, Nominal_Denda, Status_Pembayaran) VALUES
(1, 2, 'Keterlambatan', 4000.00,  'Lunas'),
(3, 2, 'Keterlambatan', 6000.00,  'Lunas'),
(3, 2, 'Kerusakan',     25000.00, 'Belum Lunas'),
(4, 4, 'Kerusakan',     55000.00, 'Belum Lunas'),
(5, 5, 'Keterlambatan', 4000.00,  'Lunas');


-- ---------- INDEX ----------
CREATE INDEX idx_buku_judul ON Buku (Judul);
CREATE INDEX idx_kopi_isbn_status ON Kopi_Buku (ISBN, Status);
CREATE INDEX idx_peminjaman_status_tempo ON Peminjaman (Status_Peminjaman, Tgl_Jatuh_Tempo);
CREATE INDEX idx_denda_status ON Denda (Status_Pembayaran);
CREATE INDEX idx_detail_pengembalian_kondisi ON Detail_Pengembalian (Kondisi_Buku);
