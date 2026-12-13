-- Wedora – skema (10 tabel, sesuai kamus data) + data contoh
-- Jalankan di phpMyAdmin (tab SQL) atau: mysql -u root < database/wedora.sql
-- Butuh MySQL 8+ / MariaDB 10.2+ (memakai WITH RECURSIVE)
CREATE DATABASE IF NOT EXISTS wedora CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE wedora;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS notifikasi, pembayaran, booking, jadwal_ketersediaan, gambar, detail_layanan, layanan, vendor, pengguna, admin;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE admin (
  id_admin INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  peran VARCHAR(20) NOT NULL DEFAULT 'admin',
  telepon VARCHAR(20)
) ENGINE=InnoDB;

CREATE TABLE pengguna (
  id_pengguna INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  telepon VARCHAR(20)
) ENGINE=InnoDB;

CREATE TABLE vendor (
  id_vendor INT AUTO_INCREMENT PRIMARY KEY,
  id_pengguna INT NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  deskripsi TEXT,
  alamat TEXT,
  foto_profil VARCHAR(255),
  telepon VARCHAR(20),
  tanggal_dibuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna)
) ENGINE=InnoDB;

CREATE TABLE layanan (
  id_layanan INT AUTO_INCREMENT PRIMARY KEY,
  id_vendor INT NOT NULL,
  nama VARCHAR(100) NOT NULL,
  kategori VARCHAR(50) NOT NULL,
  tipe_sewa VARCHAR(30) NOT NULL,
  status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  tanggal_dibuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_vendor) REFERENCES vendor(id_vendor)
) ENGINE=InnoDB;

CREATE TABLE detail_layanan (
  id_detail_layanan INT AUTO_INCREMENT PRIMARY KEY,
  id_layanan INT NOT NULL,
  nama_paket VARCHAR(100) NOT NULL,
  deskripsi TEXT,
  harga DECIMAL(12,2) NOT NULL,
  durasi VARCHAR(50),
  status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  FOREIGN KEY (id_layanan) REFERENCES layanan(id_layanan)
) ENGINE=InnoDB;

CREATE TABLE gambar (
  id_gambar INT AUTO_INCREMENT PRIMARY KEY,
  id_layanan INT NULL,
  id_detail_layanan INT NULL,
  url_gambar VARCHAR(255) NOT NULL,
  tanggal_dibuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_layanan) REFERENCES layanan(id_layanan),
  FOREIGN KEY (id_detail_layanan) REFERENCES detail_layanan(id_detail_layanan)
) ENGINE=InnoDB;

CREATE TABLE jadwal_ketersediaan (
  id_jadwal INT AUTO_INCREMENT PRIMARY KEY,
  id_vendor INT NOT NULL,
  tanggal DATE NOT NULL,
  waktu_mulai TIME NOT NULL,
  waktu_akhir TIME NOT NULL,
  status_aktif TINYINT(1) NOT NULL DEFAULT 1,
  INDEX (id_vendor, tanggal),
  FOREIGN KEY (id_vendor) REFERENCES vendor(id_vendor)
) ENGINE=InnoDB;

CREATE TABLE booking (
  id_booking INT AUTO_INCREMENT PRIMARY KEY,
  id_pengguna INT NOT NULL,
  id_detail_layanan INT NOT NULL,
  id_jadwal INT NOT NULL,
  nama_pemesan VARCHAR(100) NOT NULL,
  telepon VARCHAR(20) NOT NULL,
  tanggal_booking DATE NOT NULL,
  total_harga DECIMAL(12,2) NOT NULL,
  jumlah_dp DECIMAL(12,2) NOT NULL,
  sisa_pembayaran DECIMAL(12,2) NOT NULL,
  status_booking ENUM('pending','dikonfirmasi','dibatalkan','selesai') NOT NULL DEFAULT 'pending',
  tanggal_dibuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna),
  FOREIGN KEY (id_detail_layanan) REFERENCES detail_layanan(id_detail_layanan),
  FOREIGN KEY (id_jadwal) REFERENCES jadwal_ketersediaan(id_jadwal)
) ENGINE=InnoDB;

CREATE TABLE pembayaran (
  id_pembayaran INT AUTO_INCREMENT PRIMARY KEY,
  id_booking INT NOT NULL,
  jenis_pembayaran ENUM('DP','pelunasan') NOT NULL,
  metode_pembayaran VARCHAR(50),
  jumlah DECIMAL(12,2) NOT NULL,
  status ENUM('pending','berhasil','gagal') NOT NULL DEFAULT 'pending',
  tanggal_dibuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_booking) REFERENCES booking(id_booking)
) ENGINE=InnoDB;

CREATE TABLE notifikasi (
  id_notifikasi INT AUTO_INCREMENT PRIMARY KEY,
  id_pengguna INT NOT NULL,
  id_booking INT NULL,
  judul VARCHAR(100) NOT NULL,
  pesan TEXT,
  status_dibaca TINYINT(1) NOT NULL DEFAULT 0,
  tanggal_dibuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna),
  FOREIGN KEY (id_booking) REFERENCES booking(id_booking)
) ENGINE=InnoDB;

-- ================= DATA CONTOH =================
-- Semua password contoh = "password" (bcrypt)
SET @pw = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

INSERT INTO admin (nama,email,password,peran,telepon) VALUES
 ('Admin Utama','admin@wedora.id',@pw,'superadmin','0811-0000-001'),
 ('Admin Data','data@wedora.id',@pw,'admin','0811-0000-002');

INSERT INTO pengguna (id_pengguna,nama,email,password,telepon) VALUES
 (1,'Rina Safitri','rina@mail.com',@pw,'0812-3456-7890'),
 (2,'Sari Wulan','sari@mail.com',@pw,'0813-1111-2222'),
 (3,'Tia Amelia','tia@mail.com',@pw,'0857-3333-4444'),
 (4,'Pemilik Aurora','aurora@mail.com',@pw,'0812-3456-7890'),
 (5,'Pemilik Dapur','dapur@mail.com',@pw,'0813-1111-2222'),
 (6,'Pemilik Lensa','lensa@mail.com',@pw,'0857-3333-4444'),
 (7,'Pemilik MUA','ayu@mail.com',@pw,'0821-5555-6666'),
 (8,'Pemilik Gedung','mawar@mail.com',@pw,'0878-7777-8888');

INSERT INTO vendor (id_vendor,id_pengguna,nama,deskripsi,alamat,telepon) VALUES
 (1,4,'Aurora Dekorasi','Spesialis dekorasi pelaminan dan venue bertema rustic, modern, dan adat.','Jl. Pemuda No. 12, Semarang','0812-3456-7890'),
 (2,5,'Dapur Nusantara','Katering pernikahan menu nusantara.','Jl. Pandanaran No. 8, Semarang','0813-1111-2222'),
 (3,6,'Lensa Kasih','Foto dan video pernikahan.','Jl. Veteran No. 3, Semarang','0857-3333-4444'),
 (4,7,'MUA Ayu','Rias pengantin akad dan resepsi.','Jl. Gajah Mada No. 5, Semarang','0821-5555-6666'),
 (5,8,'Gedung Mawar','Gedung serbaguna kapasitas 800 tamu.','Jl. Pahlawan No. 1, Semarang','0878-7777-8888');

INSERT INTO layanan (id_layanan,id_vendor,nama,kategori,tipe_sewa,status) VALUES
 (1,1,'Dekorasi Pelaminan','Dekorasi','per paket','aktif'),
 (2,2,'Katering Prasmanan','Katering','per paket','aktif'),
 (3,3,'Foto & Video Pernikahan','Fotografi','per hari','aktif'),
 (4,4,'Rias Pengantin','MUA','per paket','aktif'),
 (5,5,'Sewa Gedung Serbaguna','Gedung','per hari','aktif'),
 (6,1,'Dekorasi Gedung','Dekorasi','per hari','aktif'),
 (7,2,'Katering Snack Box','Katering','per paket','aktif'),
 (8,3,'Prewedding Outdoor','Fotografi','per paket','aktif'),
 (9,4,'Rias Pengantin Adat','MUA','per paket','aktif');

INSERT INTO detail_layanan (id_layanan,nama_paket,deskripsi,harga,durasi) VALUES
 (1,'Paket Silver','pelaminan + bunga',8000000,'6 jam'),
 (1,'Paket Gold','+ lighting & photobooth',15000000,'8 jam'),
 (1,'Paket Platinum','+ dekorasi gedung',25000000,'12 jam'),
 (2,'Paket 100 pax','prasmanan 8 menu',15000000,'6 jam'),
 (2,'Paket 300 pax','prasmanan 10 menu + dessert',45000000,'6 jam'),
 (2,'Paket 500 pax','prasmanan 12 menu + live station',70000000,'8 jam'),
 (3,'Paket Foto A','1 fotografer',4000000,'6 jam'),
 (3,'Paket Foto + Video','foto & video highlight',9000000,'8 jam'),
 (3,'Paket Cinematic','2 tim + drone',16000000,'12 jam'),
 (4,'Paket Akad','rias pengantin',3500000,'3 jam'),
 (4,'Paket Resepsi','rias + busana',6000000,'5 jam'),
 (4,'Paket Full Day','akad + resepsi',9500000,'10 jam'),
 (5,'Paket Hall','kapasitas 500',30000000,'8 jam'),
 (5,'Paket Hall + Sound','+ tata suara',38000000,'10 jam'),
 (5,'Paket Grand','kapasitas 800',55000000,'12 jam'),
 (6,'Paket Silver','dekorasi dasar',12000000,'6 jam'),
 (6,'Paket Gold','dekorasi lengkap',20000000,'8 jam'),
 (6,'Paket Platinum','dekorasi eksklusif',32000000,'12 jam'),
 (7,'Paket 50 box','snack box 3 item',2500000,'-'),
 (7,'Paket 150 box','snack box 4 item',7000000,'-'),
 (7,'Paket Tumpeng','tumpeng 20 porsi',3000000,'-'),
 (8,'Paket Basic','1 lokasi',3000000,'3 jam'),
 (8,'Paket Plus','2 lokasi',5500000,'5 jam'),
 (8,'Paket Premium','3 lokasi + album',8500000,'8 jam'),
 (9,'Paket Adat','rias + busana',5000000,'4 jam'),
 (9,'Paket Adat Lengkap','+ keluarga inti',8000000,'6 jam'),
 (9,'Paket Royal','+ paes agung',12000000,'10 jam');

-- Jadwal Februari 2027 untuk semua vendor: 2 slot per hari; tgl 6, 7, 28 nonaktif
INSERT INTO jadwal_ketersediaan (id_vendor,tanggal,waktu_mulai,waktu_akhir,status_aktif)
WITH RECURSIVE d(n) AS (SELECT 1 UNION ALL SELECT n+1 FROM d WHERE n < 28)
SELECT v.id_vendor, DATE_ADD('2027-02-01', INTERVAL d.n-1 DAY), s.m, s.a, IF(d.n IN (6,7,28),0,1)
FROM d CROSS JOIN vendor v
CROSS JOIN (SELECT '08:00:00' AS m, '12:00:00' AS a UNION ALL SELECT '13:00:00','17:00:00') s;

-- Booking contoh Aurora Dekorasi (tgl 13, 14, 27 Feb terisi)
INSERT INTO booking (id_pengguna,id_detail_layanan,id_jadwal,nama_pemesan,telepon,tanggal_booking,total_harga,jumlah_dp,sisa_pembayaran,status_booking)
SELECT 3, 2, j.id_jadwal, 'Tia Amelia','0857-3333-4444', j.tanggal, 15000000, 4500000, 15000000, 'dikonfirmasi'
FROM jadwal_ketersediaan j WHERE j.id_vendor=1 AND j.waktu_mulai='08:00:00' AND j.tanggal IN ('2027-02-13','2027-02-14','2027-02-27');
