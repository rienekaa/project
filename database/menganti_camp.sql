-- =========================================================
-- Database: menganti_camp
-- Website Penyewaan Alat Camping "Menganti Camp"
-- Import file ini melalui phpMyAdmin / mysql CLI
-- =========================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

CREATE DATABASE IF NOT EXISTS `menganti_camp` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `menganti_camp`;

-- ---------------------------------------------------------
-- Tabel: admin
-- ---------------------------------------------------------
CREATE TABLE `admin` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(100) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Password default: admin123 (sudah di-hash bcrypt)
INSERT INTO `admin` (`username`, `password`, `nama_lengkap`) VALUES
('admin', '$2b$12$46F8BMLwlYWOGIWOm.KZW.veh74cCqzI0tHDUgSXJR6PlgIok1rcm', 'Admin Menganti Camp');
-- NB: hash di atas adalah hash bcrypt untuk password default "admin123".
-- Login awal -> username: admin | password: admin123 (WAJIB diganti setelah login pertama).

-- ---------------------------------------------------------
-- Tabel: paket
-- ---------------------------------------------------------
CREATE TABLE `paket` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` VARCHAR(20) NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `harga` INT UNSIGNED NOT NULL,
  `fasilitas` TEXT NOT NULL COMMENT 'dipisah dengan | (pipe)',
  `max_orang` INT UNSIGNED NOT NULL DEFAULT 1,
  `jumlah_tenda` INT UNSIGNED NOT NULL DEFAULT 1,
  `jumlah_matras` INT UNSIGNED NOT NULL DEFAULT 1,
  `gambar` VARCHAR(255) DEFAULT NULL,
  `stok` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `paket` (`kode`,`nama`,`harga`,`fasilitas`,`max_orang`,`jumlah_tenda`,`jumlah_matras`,`gambar`,`stok`) VALUES
('A','Paket A',135000,'1 Tenda|3 Matras|Area camp gratis|Bongkar pasang|Stop kontak umum',4,1,3,'paket-a.jpg',10),
('B','Paket B',185000,'1 Tenda|3 Matras|Area camp gratis|Bongkar pasang|Stop kontak umum|Cooking Set & Kompor',4,1,3,'paket-b.jpg',10),
('C','Paket C',215000,'1 Tenda|3 Matras|Area camp gratis|Bongkar pasang|Stop kontak umum|Cooking Set & Kompor|Rol Kabel|Lampu Tenda',4,1,3,'paket-c.jpg',10),
('D','Paket D',295000,'2 Tenda|6 Matras|Area camp gratis|Bongkar pasang|Stop kontak umum|Cooking Set & Kompor|Rol Kabel|Lampu Tenda|Parkir gratis',8,2,6,'paket-d.jpg',5),
('E','Paket E',195000,'1 Tenda|4 Matras',6,1,4,'paket-e.jpg',10),
('SPECIAL','Paket Special',280000,'1 Tenda|4 Matras|Cooking Set & Kompor|Lampu Tenda|Rol Kabel|Area camp gratis|Bongkar pasang|Parkir gratis',6,1,4,'paket-special.jpg',8);

-- ---------------------------------------------------------
-- Tabel: item_sewa (alat sewa satuan)
-- ---------------------------------------------------------
CREATE TABLE `item_sewa` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `harga` INT UNSIGNED NOT NULL,
  `satuan` VARCHAR(30) NOT NULL DEFAULT 'unit/hari',
  `gambar` VARCHAR(255) DEFAULT NULL,
  `stok` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `item_sewa` (`nama`,`harga`,`satuan`,`gambar`,`stok`) VALUES
('Matras',12000,'unit/hari','matras.jpg',20),
('Sleeping Bag',25000,'unit/hari','sleeping-bag.jpg',15),
('Lampu Tenda',10000,'unit/hari','lampu-tenda.jpg',15),
('Kursi Set',50000,'set/hari','kursi-set.jpg',10),
('Tripod',25000,'unit/hari','tripod.jpg',8),
('Kompor Grill',55000,'unit/hari','kompor-grill.jpg',6),
('Cooking Set (Nesting, Kompor, Gas)',55000,'set/hari','cooking-set.jpg',10);

-- ---------------------------------------------------------
-- Tabel: keranjang
-- ---------------------------------------------------------
CREATE TABLE `keranjang` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` VARCHAR(100) NOT NULL,
  `tipe_item` ENUM('paket','item_sewa') NOT NULL,
  `paket_id` INT UNSIGNED DEFAULT NULL,
  `item_sewa_id` INT UNSIGNED DEFAULT NULL,
  `qty` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `session_id` (`session_id`),
  CONSTRAINT `fk_keranjang_paket` FOREIGN KEY (`paket_id`) REFERENCES `paket`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_keranjang_item` FOREIGN KEY (`item_sewa_id`) REFERENCES `item_sewa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------
-- Tabel: transaksi (pemasukan / pemesanan)
-- ---------------------------------------------------------
CREATE TABLE `transaksi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_transaksi` VARCHAR(30) NOT NULL,
  `nama_pelanggan` VARCHAR(100) NOT NULL,
  `no_whatsapp` VARCHAR(20) NOT NULL,
  `catatan` TEXT DEFAULT NULL,
  `tanggal_sewa` DATE NOT NULL,
  `tanggal_kembali` DATE NOT NULL,
  `total_harga` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('pending','lunas','selesai','batal') NOT NULL DEFAULT 'pending',
  `metode_pembayaran` ENUM('cash','transfer','qris','belum_ditentukan') NOT NULL DEFAULT 'belum_ditentukan',
  `bukti_transfer` VARCHAR(255) DEFAULT NULL,
  `stok_dikembalikan` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode_transaksi` (`kode_transaksi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------
-- Tabel: transaksi_detail
-- ---------------------------------------------------------
CREATE TABLE `transaksi_detail` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `transaksi_id` INT UNSIGNED NOT NULL,
  `tipe_item` ENUM('paket','item_sewa') NOT NULL,
  `ref_id` INT UNSIGNED DEFAULT NULL,
  `nama_item` VARCHAR(150) NOT NULL,
  `harga_satuan` INT UNSIGNED NOT NULL,
  `qty` INT UNSIGNED NOT NULL DEFAULT 1,
  `subtotal` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `transaksi_id` (`transaksi_id`),
  CONSTRAINT `fk_detail_transaksi` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------
-- Tabel: pengeluaran
-- ---------------------------------------------------------
CREATE TABLE `pengeluaran` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tanggal` DATE NOT NULL,
  `kategori` VARCHAR(50) NOT NULL,
  `keterangan` VARCHAR(255) NOT NULL,
  `jumlah` INT UNSIGNED NOT NULL,
  `admin_id` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `admin_id` (`admin_id`),
  CONSTRAINT `fk_pengeluaran_admin` FOREIGN KEY (`admin_id`) REFERENCES `admin`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------
-- Tabel: pengaturan (nomor WA, link IG, embed maps)
-- ---------------------------------------------------------
CREATE TABLE `pengaturan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_key` VARCHAR(50) NOT NULL,
  `nama_value` TEXT,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nama_key` (`nama_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `pengaturan` (`nama_key`,`nama_value`) VALUES
('nama_usaha','Menganti Camp'),
('nomor_whatsapp','6281234567890'),
('link_instagram','https://instagram.com/mengganticamp'),
('embed_maps','https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3958.5!2d109.6!3d-7.6!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2sPantai+Menganti!5e0!3m2!1sid!2sid!4v1699999999999'),
('alamat','Pantai Menganti, Kebumen, Jawa Tengah'),
('info_transfer','Bank BCA - 1234567890 a.n. Menganti Camp'),
('info_qris','Scan QRIS di bawah ini untuk membayar.'),
('gambar_qris','qris/qris-default.png');

SET FOREIGN_KEY_CHECKS = 1;
