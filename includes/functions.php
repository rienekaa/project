<?php
/**
 * Fungsi-fungsi bantu (helper) untuk Menganti Camp
 */

/** Format angka menjadi Rupiah, contoh: 135000 -> Rp135.000 */
function formatRupiah($angka)
{
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}

/** Ambil satu baris pengaturan berdasarkan key */
function getPengaturan(PDO $pdo, string $key, string $default = ''): string
{
    static $cache = [];
    if (isset($cache[$key])) {
        return $cache[$key];
    }
    $stmt = $pdo->prepare('SELECT nama_value FROM pengaturan WHERE nama_key = ? LIMIT 1');
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();
    $cache[$key] = ($val !== false) ? $val : $default;
    return $cache[$key];
}

/** Ambil seluruh pengaturan sebagai array asosiatif */
function getAllPengaturan(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT nama_key, nama_value FROM pengaturan');
    $result = [];
    foreach ($stmt->fetchAll() as $row) {
        $result[$row['nama_key']] = $row['nama_value'];
    }
    return $result;
}

/** Hitung jumlah item unik pada keranjang sesi ini */
function getJumlahKeranjang(PDO $pdo): int
{
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(qty),0) FROM keranjang WHERE session_id = ?');
    $stmt->execute([CART_SESSION_ID]);
    return (int) $stmt->fetchColumn();
}

/** Ambil isi keranjang lengkap (join ke paket / item_sewa) untuk sesi ini */
function getIsiKeranjang(PDO $pdo): array
{
    $sql = "SELECT k.id, k.tipe_item, k.qty, k.paket_id, k.item_sewa_id,
                CASE WHEN k.tipe_item = 'paket' THEN p.nama ELSE i.nama END AS nama_item,
                CASE WHEN k.tipe_item = 'paket' THEN p.harga ELSE i.harga END AS harga,
                CASE WHEN k.tipe_item = 'paket' THEN p.kode ELSE NULL END AS kode_paket,
                CASE WHEN k.tipe_item = 'paket' THEN p.fasilitas ELSE NULL END AS fasilitas,
                CASE WHEN k.tipe_item = 'paket' THEN p.max_orang ELSE NULL END AS max_orang,
                CASE WHEN k.tipe_item = 'paket' THEN p.stok ELSE i.stok END AS stok,
                CASE WHEN k.tipe_item = 'paket' THEN p.id ELSE i.id END AS ref_id
            FROM keranjang k
            LEFT JOIN paket p ON k.tipe_item = 'paket' AND k.paket_id = p.id
            LEFT JOIN item_sewa i ON k.tipe_item = 'item_sewa' AND k.item_sewa_id = i.id
            WHERE k.session_id = ?
            ORDER BY k.id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([CART_SESSION_ID]);
    return $stmt->fetchAll();
}

/**
 * Cek apakah semua item di keranjang masih cukup stoknya (dicek ulang saat checkout
 * supaya tidak kejual melebihi stok kalau ada pesanan lain masuk lebih dulu).
 * Return: [] kalau semua aman, atau array pesan error kalau ada yang kurang.
 */
function cekStokKeranjang(array $items): array
{
    $pesanError = [];
    foreach ($items as $it) {
        if ((int) $it['qty'] > (int) $it['stok']) {
            $pesanError[] = "Stok \"{$it['nama_item']}\" tinggal {$it['stok']}, tapi di keranjang ada {$it['qty']}.";
        }
    }
    return $pesanError;
}

/** Kurangi stok paket/item_sewa sesuai isi keranjang (dipanggil saat checkout berhasil) */
function potongStokKeranjang(PDO $pdo, array $items): void
{
    $stmtPaket = $pdo->prepare('UPDATE paket SET stok = GREATEST(stok - ?, 0) WHERE id = ?');
    $stmtItem  = $pdo->prepare('UPDATE item_sewa SET stok = GREATEST(stok - ?, 0) WHERE id = ?');
    foreach ($items as $it) {
        if ($it['tipe_item'] === 'paket' && $it['paket_id']) {
            $stmtPaket->execute([$it['qty'], $it['paket_id']]);
        } elseif ($it['tipe_item'] === 'item_sewa' && $it['item_sewa_id']) {
            $stmtItem->execute([$it['qty'], $it['item_sewa_id']]);
        }
    }
}

/** Kembalikan stok dari sebuah transaksi yang dibatalkan (pakai transaksi_detail) */
function kembalikanStokTransaksi(PDO $pdo, int $transaksiId): void
{
    $stmt = $pdo->prepare('SELECT * FROM transaksi_detail WHERE transaksi_id = ?');
    $stmt->execute([$transaksiId]);
    $details = $stmt->fetchAll();

    $stmtPaket = $pdo->prepare('UPDATE paket SET stok = stok + ? WHERE id = ?');
    $stmtItem  = $pdo->prepare('UPDATE item_sewa SET stok = stok + ? WHERE id = ?');
    foreach ($details as $d) {
        if (empty($d['ref_id'])) {
            continue;
        }
        if ($d['tipe_item'] === 'paket') {
            $stmtPaket->execute([$d['qty'], $d['ref_id']]);
        } else {
            $stmtItem->execute([$d['qty'], $d['ref_id']]);
        }
    }
}

/**
 * Upload gambar produk (paket / alat sewa) dari input file.
 * $targetDir = folder tujuan absolut (assets/img atau assets/img/items).
 * $prefix    = awalan nama file (mis. kode paket / slug nama alat).
 * Return nama file baru, atau null kalau tidak ada file yang diupload.
 * Melempar Exception kalau file tidak valid (tipe/ukuran).
 */
function uploadGambarProduk(array $file, string $targetDir, string $prefix): ?string
{
    if (empty($file['name']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload gambar gagal, silakan coba lagi.');
    }

    $izinTipe = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $tipeAsli = mime_content_type($file['tmp_name']);
    if (!isset($izinTipe[$tipeAsli])) {
        throw new RuntimeException('Format gambar harus JPG, PNG, atau WEBP.');
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran gambar maksimal 2MB.');
    }

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $slug = preg_replace('/[^a-z0-9]+/', '-', mb_strtolower($prefix));
    $slug = trim($slug, '-') ?: 'produk';
    $namaFile = $slug . '-' . time() . '.' . $izinTipe[$tipeAsli];

    if (!move_uploaded_file($file['tmp_name'], rtrim($targetDir, '/') . '/' . $namaFile)) {
        throw new RuntimeException('Gagal menyimpan gambar ke server.');
    }

    return $namaFile;
}

/**
 * Upload foto bukti transfer dari penyewa saat checkout (metode pembayaran = transfer).
 * $file      = elemen $_FILES['bukti_transfer'].
 * $kodeTransaksi = dipakai sebagai awalan nama file supaya mudah ditelusuri di admin.
 * Return nama file yang tersimpan (relatif ke assets/img/bukti_transfer/), atau null
 * kalau tidak ada file yang diupload.
 * Melempar Exception kalau file tidak valid (tipe/ukuran/gagal upload).
 */
function uploadBuktiTransfer(array $file, string $kodeTransaksi): ?string
{
    if (empty($file['name']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload bukti transfer gagal, silakan coba lagi.');
    }

    $izinTipe = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $tipeAsli = mime_content_type($file['tmp_name']);
    if (!isset($izinTipe[$tipeAsli])) {
        throw new RuntimeException('Format bukti transfer harus JPG, PNG, atau WEBP.');
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran bukti transfer maksimal 2MB.');
    }

    $targetDir = __DIR__ . '/../assets/img/bukti_transfer';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $slug = preg_replace('/[^a-z0-9]+/', '-', mb_strtolower($kodeTransaksi));
    $slug = trim($slug, '-') ?: 'bukti';
    $namaFile = $slug . '-' . time() . '.' . $izinTipe[$tipeAsli];

    if (!move_uploaded_file($file['tmp_name'], $targetDir . '/' . $namaFile)) {
        throw new RuntimeException('Gagal menyimpan bukti transfer ke server.');
    }

    return $namaFile;
}

/** Simpan draft data pemesan (dari keranjang.php) ke session sebelum ke halaman pembayaran */
function simpanCheckoutDraft(array $data): void
{
    $_SESSION['checkout_draft'] = $data;
}

/** Ambil draft data pemesan dari session (null kalau belum ada / sudah dipakai) */
function getCheckoutDraft(): ?array
{
    return $_SESSION['checkout_draft'] ?? null;
}

/** Hapus draft data pemesan dari session */
function hapusCheckoutDraft(): void
{
    unset($_SESSION['checkout_draft']);
}

/** Hitung total harga keranjang sesi ini */
function getTotalKeranjang(PDO $pdo): int
{
    $items = getIsiKeranjang($pdo);
    $total = 0;
    foreach ($items as $it) {
        $total += ((int) $it['harga']) * ((int) $it['qty']);
    }
    return $total;
}

/** Buat kode transaksi unik, contoh: MC-20260813-4F3A */
function buatKodeTransaksi(): string
{
    return 'MC-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
}

/** Label tampilan untuk status transaksi (nilai enum di DB tetap sama, cuma labelnya beda) */
function labelStatusTransaksi(string $status): string
{
    $label = [
        'pending' => 'Pending',
        'lunas'   => 'Lunas',
        'selesai' => 'Sudah Dikembalikan',
        'batal'   => 'Batal',
    ];
    return $label[$status] ?? ucfirst($status);
}

/** Escape output HTML singkat */
function e($string): string
{
    return htmlspecialchars((string) $string, ENT_QUOTES, 'UTF-8');
}

/** Redirect helper */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Cek apakah admin sedang login */
function isAdminLoggedIn(): bool
{
    return !empty($_SESSION['admin_id']);
}

/** Wajibkan login admin, redirect ke login jika belum */
function requireAdmin(): void
{
    if (!isAdminLoggedIn()) {
        redirect('login.php');
    }
}
