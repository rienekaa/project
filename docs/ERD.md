# ERD (Entity Relationship Diagram)
# Website Menganti Camp

## Diagram (notasi Mermaid)

```mermaid
erDiagram
    PAKET {
        int id PK
        varchar kode
        varchar nama
        int harga
        text fasilitas
        int max_orang
        int jumlah_tenda
        int jumlah_matras
        varchar gambar
        enum status
        datetime created_at
    }

    ITEM_SEWA {
        int id PK
        varchar nama
        int harga
        varchar satuan
        varchar gambar
        enum status
        datetime created_at
    }

    KERANJANG {
        int id PK
        varchar session_id
        enum tipe_item
        int paket_id FK
        int item_sewa_id FK
        int qty
        date tanggal_sewa
        date tanggal_kembali
        datetime created_at
    }

    TRANSAKSI {
        int id PK
        varchar kode_transaksi
        varchar nama_pelanggan
        varchar no_whatsapp
        text alamat
        date tanggal_sewa
        date tanggal_kembali
        int total_harga
        enum status
        enum metode_pembayaran
        datetime created_at
    }

    TRANSAKSI_DETAIL {
        int id PK
        int transaksi_id FK
        enum tipe_item
        int ref_id
        varchar nama_item
        int harga_satuan
        int qty
        int subtotal
    }

    PENGELUARAN {
        int id PK
        date tanggal
        varchar kategori
        varchar keterangan
        int jumlah
        int admin_id FK
        datetime created_at
    }

    ADMIN {
        int id PK
        varchar username
        varchar password
        varchar nama_lengkap
        datetime created_at
    }

    PENGATURAN {
        int id PK
        varchar nama_key
        text nama_value
    }

    KERANJANG }o--|| PAKET : "opsional referensi"
    KERANJANG }o--|| ITEM_SEWA : "opsional referensi"
    TRANSAKSI ||--o{ TRANSAKSI_DETAIL : "memiliki"
    ADMIN ||--o{ PENGELUARAN : "mencatat"
```

## Penjelasan Entitas

1. **PAKET** — Menyimpan data paket sewa camping (A, B, C, D, E, Special) beserta harga, fasilitas
   (disimpan sebagai teks/JSON sederhana, dipisah koma), kapasitas orang, jumlah tenda & matras.
2. **ITEM_SEWA** — Menyimpan data alat sewa satuan (matras, sleeping bag, lampu tenda, dll).
3. **KERANJANG** — Menyimpan sementara pilihan pengunjung sebelum checkout. Diidentifikasi dengan
   `session_id` (PHP session) karena pengunjung tidak perlu login. `tipe_item` menentukan apakah baris
   ini merujuk ke `PAKET` atau `ITEM_SEWA`.
4. **TRANSAKSI** — Header transaksi/pemesanan setelah pengunjung checkout (data pelanggan, tanggal
   sewa-kembali, total harga, status pemesanan).
5. **TRANSAKSI_DETAIL** — Rincian item per transaksi (bisa berisi campuran paket & item sewa satuan).
6. **PENGELUARAN** — Catatan pengeluaran operasional yang diinput admin (mis. beli gas, servis tenda).
7. **ADMIN** — Akun pengelola website/panel admin.
8. **PENGATURAN** — Menyimpan pengaturan umum seperti nomor WhatsApp admin, link Instagram, dan
   embed Google Maps, supaya mudah diubah tanpa mengedit kode.

## Relasi
- Satu `TRANSAKSI` memiliki banyak `TRANSAKSI_DETAIL` (one-to-many).
- `KERANJANG` merujuk salah satu dari `PAKET` **atau** `ITEM_SEWA` tergantung `tipe_item` (polymorphic
  sederhana, disimpan sebagai FK nullable ganda agar tetap kompatibel dengan MySQL biasa).
- `PENGELUARAN` dicatat oleh `ADMIN` (many-to-one).

> Catatan: struktur tabel final & tipe data lengkap ada di file `database/menganti_camp.sql`.
