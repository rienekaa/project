# Menganti Camp — Website Penyewaan Alat Camping

Website untuk usaha penyewaan alat camping dengan tema warna laut, lengkap dengan
dashboard publik (paket sewa, keranjang, chat ke WhatsApp, maps, Instagram) dan
panel admin (kelola paket, transaksi/pemasukan, pengeluaran, laporan cetak PDF).

## 📁 Struktur Folder
```
menganti_camp/
├── docs/                 -> PRD.md, ERD.md, USE_CASE.md
├── database/             -> menganti_camp.sql (import manual)
├── admin/                -> Panel admin (login, dashboard, CRUD, laporan)
├── ajax/                 -> Endpoint AJAX untuk keranjang
├── includes/             -> config.php, functions.php, header.php, footer.php
├── css/style.css
├── js/main.js
├── index.php             -> Dashboard publik
├── keranjang.php
├── proses_checkout.php
└── README.md
```

## 🚀 Cara Instalasi
1. **Copy folder** `menganti_camp/` ke dalam htdocs (XAMPP/Laragon) atau document root PHP Anda.
2. **Import database**:
   - **Instalasi baru** (belum pernah punya data): buka phpMyAdmin, import file
     `database/menganti_camp.sql`. File ini otomatis membuat database `menganti_camp` beserta
     seluruh tabel & data awal (paket A–Special, daftar alat sewa, akun admin default, stok awal).
   - **Sudah pernah install sebelumnya** (mau pertahankan data paket/alat/transaksi yang ada):
     import `database/update_v2_stok_pembayaran.sql` (kolom stok & metode pembayaran), lalu
     import juga `database/update_v3_bukti_transfer_qris.sql` (kolom bukti transfer & pengaturan
     gambar QRIS). Kedua file ini tidak menghapus data lama.
   - **Gambar QRIS**: ganti file `assets/img/qris/qris-default.png` dengan gambar QRIS asli
     Menganti Camp (atau upload dengan nama lain lalu update value pengaturan `gambar_qris` di
     tabel `pengaturan`), supaya barcode yang tampil di halaman pembayaran sesuai aslinya.
3. **Atur koneksi database** di `includes/config.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'menganti_camp');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```
4. Jalankan lewat browser: `http://localhost/menganti_camp/`

## 🔑 Login Admin Default
- URL: `http://localhost/menganti_camp/admin/login.php`
- Username: `admin`
- Password: `admin123`

⚠️ **Segera ganti password** setelah login pertama (update manual lewat phpMyAdmin dengan
`password_hash()` PHP, atau tambahkan fitur ganti password sesuai kebutuhan).

## ⚙️ Pengaturan Nomor WhatsApp, Instagram & Maps
Data ini disimpan di tabel `pengaturan`. Bisa diubah langsung lewat phpMyAdmin pada baris:
- `nomor_whatsapp` — nomor WA admin format `62xxxxxxxxxx` (tanpa tanda + atau 0 di depan)
- `link_instagram` — URL profil Instagram
- `embed_maps` — URL embed dari Google Maps (Share > Embed a map > copy src iframe)
- `alamat` — alamat lokasi camp
- `info_transfer` — teks info rekening bank yang ditampilkan di halaman Pembayaran (metode Transfer)
- `info_qris` — teks info QRIS yang ditampilkan di halaman Pembayaran (metode QRIS)

## 🛒 Alur Website
1. **Dashboard** (`index.php`) — pengunjung melihat paket & alat sewa beserta stok yang tersedia,
   bisa klik "Tambah ke Keranjang" (tombol otomatis nonaktif kalau stok habis).
2. **Keranjang** (`keranjang.php`) — atur qty, isi data diri & tanggal sewa.
3. **Pembayaran** (`pembayaran.php`) — pilih metode pembayaran (Cash / Transfer / QRIS), lihat
   info rekening/QRIS, lalu kirim pesanan.
4. **Checkout** (`proses_checkout.php`) — data disimpan ke database (status `pending`, stok alat
   otomatis dipotong sesuai qty) lalu diarahkan otomatis ke WhatsApp Admin dengan pesan berisi
   ringkasan pesanan + metode pembayaran yang dipilih.
5. **Chat cepat** — tombol WhatsApp mengambang di seluruh halaman.
6. **Maps & Instagram** — ditampilkan di bagian bawah dashboard.

## 📦 Stok Alat & Paket
- Setiap paket dan alat sewa punya kolom **Stok** yang diatur admin lewat Kelola Paket / Kelola
  Alat Sewa.
- Di beranda, jumlah stok tersedia ditampilkan di tiap kartu. Kalau stok habis, tombol "+ Tambah"
  otomatis nonaktif dan berubah jadi "Stok Habis".
- Sistem juga mengecek ulang stok di server (tidak bisa dicurangi lewat AJAX) supaya pelanggan
  tidak bisa memasukkan jumlah melebihi stok yang ada.
- Stok otomatis **terpotong** saat pelanggan checkout, dan otomatis **dikembalikan** kalau admin
  mengubah status transaksi tersebut menjadi `batal` di menu Transaksi.

## 🖼️ Upload Foto Produk
- Saat menambah/mengedit paket atau alat sewa di panel admin, sekarang ada kolom upload foto
  (JPG/PNG/WEBP, maks 2MB). Foto otomatis tersimpan ke `assets/img/` (paket) atau
  `assets/img/items/` (alat) dan langsung tampil di beranda.
- Kalau tidak upload foto baru saat edit, foto lama tetap dipakai.

## 🛠️ Alur Admin
1. Login di `admin/login.php`.
2. **Dashboard** — ringkasan pemasukan, pengeluaran, saldo, & pesanan pending bulan berjalan.
3. **Transaksi** — lihat detail pesanan masuk & ubah status (pending/lunas/selesai/batal).
4. **Pengeluaran** — catat pengeluaran operasional (kategori, keterangan, jumlah).
5. **Kelola Paket / Alat Sewa** — tambah, edit, nonaktifkan, atau hapus data.
6. **Laporan** — filter rentang tanggal, lihat rekap pemasukan vs pengeluaran, klik
   **"Cetak / Simpan PDF"** untuk membuka dialog print browser (pilih *Save as PDF* / gunakan
   printer PDF Windows).

## 🎨 Tema Warna (Laut)
| Warna | Kode |
|-------|------|
| Deep Navy | `#06283D` |
| Ocean Blue | `#0A4C6A` |
| Teal | `#1B7A8C` |
| Aqua | `#47B5C4` |
| Light Aqua | `#B4E4E9` |
| Foam (background) | `#EAF7F8` |

## 📄 Dokumentasi
Lihat folder `docs/` untuk:
- `PRD.md` — Product Requirement Document
- `ERD.md` — Entity Relationship Diagram (notasi Mermaid + penjelasan)
- `USE_CASE.md` — Use Case Diagram (notasi Mermaid) + deskripsi tiap use case

## 📝 Catatan Teknis
- Database **tidak** dibuat lewat kode PHP (tidak ada `CREATE TABLE` di PHP) — struktur sudah
  disiapkan penuh di `database/menganti_camp.sql`, tinggal diimpor.
- Keranjang menggunakan PHP session (`session_id` acak per pengunjung), tidak perlu login untuk
  memesan.
- Laporan PDF memanfaatkan fitur **print bawaan browser** (`window.print()`) dengan CSS
  `@media print` supaya tampilan rapi tanpa sidebar/tombol saat dicetak — tidak ada library PDF
  tambahan yang perlu diinstal.
- Requirement server: PHP 8.x + ekstensi `pdo_mysql`, MySQL/MariaDB.
