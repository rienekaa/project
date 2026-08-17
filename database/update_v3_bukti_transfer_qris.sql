-- =========================================================
-- Migrasi Update v3 — Menganti Camp
-- Jalankan file ini HANYA jika database `menganti_camp` sudah pernah
-- diimport sebelumnya (sudah pakai update_v2). Kalau baru mau install
-- dari nol, cukup import `menganti_camp.sql` saja (sudah termasuk v3).
--
-- Isi migrasi:
-- 1. Kolom `bukti_transfer` di tabel transaksi -> menyimpan nama file
--    foto bukti transfer yang diupload penyewa saat metode = transfer.
-- 2. Pengaturan `gambar_qris` -> nama file gambar QRIS/barcode yang
--    ditampilkan di halaman pembayaran saat metode = QRIS.
--
-- Import lewat phpMyAdmin (tab Import) atau mysql CLI:
--   mysql -u root -p menganti_camp < database/update_v3_bukti_transfer_qris.sql
-- =========================================================

USE `menganti_camp`;

ALTER TABLE `transaksi`
  ADD COLUMN `bukti_transfer` VARCHAR(255) DEFAULT NULL AFTER `metode_pembayaran`;

INSERT IGNORE INTO `pengaturan` (`nama_key`, `nama_value`) VALUES
('gambar_qris', 'qris/qris-default.png');
