# Use Case Diagram & Deskripsi
# Website Menganti Camp

## Aktor
1. **Pengunjung / Calon Penyewa** — publik, tidak perlu akun.
2. **Admin** — pengelola, login menggunakan username & password.

## Diagram (notasi Mermaid)

```mermaid
flowchart LR
    Pengunjung((Pengunjung))
    Admin((Admin))

    subgraph Publik
        UC1[Lihat Daftar Paket & Alat Sewa]
        UC2[Tambah ke Keranjang]
        UC3[Kelola Keranjang - ubah qty / hapus]
        UC4[Checkout / Isi Data Sewa]
        UC5[Diarahkan Chat WhatsApp]
        UC6[Lihat Lokasi via Google Maps]
        UC7[Lihat Instagram]
    end

    subgraph Admin_Panel
        UC8[Login Admin]
        UC9[Lihat Dashboard Ringkasan]
        UC10[Kelola Data Paket & Item Sewa]
        UC11[Kelola Transaksi / Pemasukan]
        UC12[Input & Kelola Pengeluaran]
        UC13[Lihat & Cetak Laporan PDF]
        UC14[Logout]
    end

    Pengunjung --> UC1
    Pengunjung --> UC2
    Pengunjung --> UC3
    Pengunjung --> UC4
    UC4 --> UC5
    Pengunjung --> UC6
    Pengunjung --> UC7

    Admin --> UC8
    UC8 --> UC9
    Admin --> UC10
    Admin --> UC11
    Admin --> UC12
    Admin --> UC13
    Admin --> UC14
```

## Deskripsi Use Case

### UC1 — Lihat Daftar Paket & Alat Sewa
**Aktor:** Pengunjung
**Deskripsi:** Pengunjung membuka dashboard/beranda dan melihat daftar paket camping (A–Special)
beserta daftar alat sewa satuan (matras, sleeping bag, dll) lengkap dengan harga & fasilitas.
**Precondition:** Website dapat diakses.
**Main Flow:**
1. Pengunjung membuka halaman utama (`index.php`).
2. Sistem menampilkan seluruh paket & item sewa aktif dari database.

### UC2 — Tambah ke Keranjang
**Aktor:** Pengunjung
**Main Flow:**
1. Pengunjung menekan tombol "Tambah ke Keranjang" pada paket/item.
2. Sistem (AJAX) menyimpan data ke tabel `keranjang` menggunakan `session_id`.
3. Sistem memperbarui jumlah item di ikon keranjang.

### UC3 — Kelola Keranjang
**Aktor:** Pengunjung
**Main Flow:**
1. Pengunjung membuka halaman `keranjang.php`.
2. Sistem menampilkan seluruh item pada sesi tersebut beserta subtotal.
3. Pengunjung dapat mengubah jumlah (qty) atau menghapus item.
4. Sistem menghitung ulang total secara otomatis.

### UC4 — Checkout / Isi Data Sewa
**Aktor:** Pengunjung
**Precondition:** Keranjang tidak kosong.
**Main Flow:**
1. Pengunjung mengisi form (nama, no. WhatsApp, tanggal sewa, tanggal kembali, catatan).
2. Sistem menyimpan `transaksi` (status: pending) & `transaksi_detail`.
3. Sistem mengosongkan keranjang sesi tersebut.
4. Sistem membentuk pesan otomatis dan mengarahkan ke UC5.

### UC5 — Diarahkan Chat WhatsApp
**Aktor:** Pengunjung
**Main Flow:**
1. Sistem membentuk URL `https://wa.me/62xxxx?text=...` berisi ringkasan pesanan.
2. Browser membuka tab/aplikasi WhatsApp dengan pesan siap kirim ke Admin.

### UC6 — Lihat Lokasi via Google Maps
**Aktor:** Pengunjung
**Main Flow:** Pengunjung men-scroll ke bagian bawah dashboard dan melihat embed peta lokasi Menganti Camp.

### UC7 — Lihat Instagram
**Aktor:** Pengunjung
**Main Flow:** Pengunjung melihat/klik tautan atau embed feed Instagram di bagian bawah dashboard.

### UC8 — Login Admin
**Aktor:** Admin
**Main Flow:**
1. Admin membuka `admin/login.php`, memasukkan username & password.
2. Sistem memverifikasi (password_verify) dan membuat session admin.
**Alternate Flow:** Jika salah, tampilkan pesan error.

### UC9 — Lihat Dashboard Ringkasan
**Aktor:** Admin
**Main Flow:** Sistem menampilkan total pemasukan (dari transaksi lunas), total pengeluaran,
saldo bersih, dan jumlah pesanan pending bulan berjalan.

### UC10 — Kelola Data Paket & Item Sewa
**Aktor:** Admin
**Main Flow:** Admin dapat menambah, mengubah, mengaktif/nonaktifkan, atau menghapus paket & item sewa.

### UC11 — Kelola Transaksi / Pemasukan
**Aktor:** Admin
**Main Flow:** Admin melihat daftar transaksi masuk, membuka detail, dan mengubah status
(pending → lunas/selesai/batal).

### UC12 — Input & Kelola Pengeluaran
**Aktor:** Admin
**Main Flow:** Admin mencatat pengeluaran (tanggal, kategori, keterangan, jumlah). Dapat diedit/dihapus.

### UC13 — Lihat & Cetak Laporan PDF
**Aktor:** Admin
**Main Flow:**
1. Admin membuka menu Laporan, memilih rentang tanggal.
2. Sistem menampilkan tabel pemasukan & pengeluaran serta total/saldo.
3. Admin menekan tombol "Cetak Laporan".
4. Browser membuka dialog print (CSS `@media print` merapikan tampilan) — admin memilih "Save as PDF".

### UC14 — Logout
**Aktor:** Admin
**Main Flow:** Admin menekan tombol logout, sistem menghancurkan session admin dan mengarahkan ke halaman login.
