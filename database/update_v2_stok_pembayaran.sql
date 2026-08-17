-- =========================================================
-- Migrasi Update v2 — Menganti Camp
-- Jalankan file ini HANYA jika database `menganti_camp` sudah pernah
-- diimport sebelumnya (sudah ada data paket/alat/transaksi yang mau
-- dipertahankan). Kalau baru mau install dari nol, cukup import
-- `menganti_camp.sql` saja, TIDAK perlu jalankan file ini.
--
-- Import lewat phpMyAdmin (tab Import) atau mysql CLI:
--   mysql -u root -p menganti_camp < database/update_v2_stok_pembayaran.sql
-- =========================================================

USE `menganti_camp`;

-- Tambah kolom stok ke tabel paket & item_sewa (kalau belum ada)
ALTER TABLE `paket`
  ADD COLUMN `stok` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `gambar`;

ALTER TABLE `item_sewa`
  ADD COLUMN `stok` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `gambar`;

-- Isi stok awal (silakan ubah angkanya sesuai jumlah alat asli di lapangan)
UPDATE `paket` SET `stok` = 10 WHERE `stok` = 0;
UPDATE `item_sewa` SET `stok` = 15 WHERE `stok` = 0;

-- Tandai apakah stok transaksi yang batal sudah dikembalikan (anti dobel restock)
ALTER TABLE `transaksi`
  ADD COLUMN `stok_dikembalikan` TINYINT(1) NOT NULL DEFAULT 0 AFTER `metode_pembayaran`;

-- Tambah pengaturan info transfer & QRIS untuk halaman pembayaran (kalau belum ada)
INSERT IGNORE INTO `pengaturan` (`nama_key`, `nama_value`) VALUES
('info_transfer', 'Bank BCA - 1234567890 a.n. Menganti Camp'),
('info_qris', 'Scan QRIS di lokasi admin / minta gambar QRIS lewat chat WhatsApp sebelum transfer.');
