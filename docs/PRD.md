# PRD (Product Requirement Document)
# Website Penyewaan Alat Camping "Menganti Camp"

## 1. Latar Belakang
Menganti Camp adalah usaha penyewaan alat camping (tenda, matras, perlengkapan tambahan) di area Menganti.
Saat ini transaksi & informasi paket masih manual. Dibutuhkan website sebagai etalase paket sewa,
keranjang pemesanan, dan kanal komunikasi cepat ke WhatsApp, serta panel admin untuk mencatat
pemasukan (transaksi sewa) dan pengeluaran (operasional) dalam bentuk laporan yang bisa dicetak (PDF via print browser).

## 2. Tujuan Produk
1. Memberikan informasi paket sewa camping secara online (nama paket, harga, fasilitas, kapasitas).
2. Memungkinkan calon penyewa memilih paket/alat tambahan ke dalam keranjang sebelum memesan.
3. Mengarahkan proses pemesanan ke WhatsApp Admin dengan pesan otomatis (nama, paket, tanggal, total harga).
4. Menyediakan integrasi Google Maps (lokasi) dan Instagram (galeri/promosi) di halaman utama.
5. Menyediakan panel admin untuk:
   - Melihat & mengelola paket dan alat sewa.
   - Mencatat transaksi (pemasukan) dari penyewa.
   - Mencatat pengeluaran operasional.
   - Membuat laporan keuangan (pemasukan vs pengeluaran) yang dapat dicetak menjadi PDF melalui fitur print browser (Ctrl+P > Save as PDF).

## 3. Target Pengguna
- **Pengunjung/Calon Penyewa**: masyarakat umum yang ingin camping, browsing lewat HP/laptop.
- **Admin**: pemilik/pengelola Menganti Camp yang mengurus pemesanan & laporan keuangan.

## 4. Ruang Lingkup (Scope)

### 4.1 Fitur Publik (Front-End)
- Dashboard/Beranda: hero section, daftar paket camping, daftar sewa alat satuan.
- Keranjang: tambah/kurang/hapus item, ringkasan total harga, form checkout (nama, no WA, tanggal sewa, tanggal kembali).
- Checkout -> generate pesan otomatis & redirect ke WhatsApp Admin (wa.me).
- Chat cepat: tombol floating WhatsApp di semua halaman.
- Peta lokasi (embed Google Maps).
- Link/embed Instagram.

### 4.2 Fitur Admin (Back-End)
- Login admin (username & password, hashed).
- Dashboard ringkasan: total pemasukan, total pengeluaran, saldo, jumlah transaksi bulan berjalan.
- Kelola Paket: tambah/edit/hapus/nonaktifkan paket & alat sewa satuan.
- Kelola Transaksi (Pemasukan): lihat daftar pemesanan masuk, ubah status (pending/lunas/selesai/batal).
- Kelola Pengeluaran: catat pengeluaran operasional (belanja, perawatan alat, dll).
- Laporan: filter berdasarkan rentang tanggal, tampilkan tabel pemasukan & pengeluaran + total,
  tombol "Cetak / Simpan PDF" (menggunakan window.print() dengan CSS khusus print).

## 5. Daftar Paket (Data Awal)
| Kode | Nama Paket | Harga | Fasilitas | Maks Orang |
|------|------------|-------|-----------|------------|
| A | Paket A | Rp135.000 | 1 Tenda, 3 Matras, Area camp gratis, Bongkar pasang, Stop kontak umum | 4 |
| B | Paket B | Rp185.000 | Sama seperti Paket A + Cooking Set & Kompor | 4 |
| C | Paket C | Rp215.000 | Sama seperti Paket B + Rol Kabel, Lampu Tenda | 4 |
| D | Paket D | Rp295.000 | Sama seperti Paket C + Parkir gratis, 2 Tenda, 6 Matras | 8 |
| E | Paket E | Rp195.000 | 1 Tenda, 4 Matras | 6 |
| Special | Paket Special | Rp280.000 | 1 Tenda, 4 Matras, Cooking Set & Kompor, Lampu Tenda, Rol Kabel, Area camp gratis, Bongkar pasang, Parkir gratis | 6 |

## 6. Daftar Sewa Alat Satuan (Data Awal)
| Alat | Harga |
|------|-------|
| Matras | Rp12.000 |
| Sleeping Bag | Rp25.000 |
| Lampu Tenda | Rp10.000 |
| Kursi Set | Rp50.000 |
| Tripod | Rp25.000 |
| Kompor Grill | Rp55.000 |
| Cooking Set (nesting, kompor, gas) | Rp55.000 |

## 7. Alur Pengguna (High Level)
1. Pengunjung membuka Dashboard -> melihat paket & alat sewa.
2. Menambahkan pilihan ke Keranjang.
3. Membuka Keranjang -> mengisi data diri & tanggal sewa -> klik "Pesan via WhatsApp".
4. Sistem menyimpan transaksi (status: pending) ke database & mengarahkan ke WhatsApp Admin dengan pesan otomatis.
5. Admin menerima chat, mengonfirmasi, lalu mengubah status transaksi di panel admin (mis. menjadi "Lunas").
6. Admin mencatat pengeluaran operasional bila ada.
7. Admin membuka menu Laporan untuk melihat rekap & mencetak sebagai PDF.

## 8. Non-Fungsional
- Responsive (mobile-first, mayoritas pengunjung akan mengakses lewat HP).
- Skema warna bertema "laut" (biru tua, teal, biru muda/aqua, putih/krem sebagai aksen).
- Tidak ada pembuatan struktur database lewat kode PHP (CREATE TABLE) — database disediakan dalam
  bentuk file `.sql` untuk diimpor manual oleh developer/admin melalui phpMyAdmin/CLI.
- Autentikasi admin sederhana menggunakan session PHP + password hash (bcrypt).

## 9. Teknologi
- Front-end: HTML5, CSS3 (custom, tanpa framework berat), Vanilla JS (fetch API untuk keranjang).
- Back-end: PHP native (PDO MySQL).
- Database: MySQL/MariaDB (file `database/menganti_camp.sql`).

## 10. Kriteria Sukses
- Pengunjung dapat memilih paket, menambah ke keranjang, dan checkout ke WhatsApp tanpa error.
- Admin dapat login, melihat transaksi masuk, mencatat pengeluaran, dan mencetak laporan PDF rapi.
