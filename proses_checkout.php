<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('keranjang.php');
}

// Data pemesan diambil dari draft session yang dibuat di pembayaran.php,
// bukan dari $_POST langsung, supaya konsisten dengan data yang ditampilkan
// & sudah divalidasi di halaman pembayaran.
$draft = getCheckoutDraft();
if (!$draft) {
    $_SESSION['checkout_error'] = 'Sesi pemesanan sudah tidak berlaku, silakan ulangi.';
    redirect('keranjang.php');
}

$namaPelanggan   = $draft['nama_pelanggan'];
$noWhatsapp      = $draft['no_whatsapp'];
$tanggalSewa     = $draft['tanggal_sewa'];
$tanggalKembali  = $draft['tanggal_kembali'];
$catatan         = $draft['catatan'];

$metodePembayaran = $_POST['metode_pembayaran'] ?? 'belum_ditentukan';
if (!in_array($metodePembayaran, ['cash', 'transfer', 'qris'], true)) {
    $metodePembayaran = 'belum_ditentukan';
}
$labelMetode = [
    'cash'     => 'Cash di lokasi',
    'transfer' => 'Transfer Bank',
    'qris'     => 'QRIS',
    'belum_ditentukan' => 'Belum ditentukan',
][$metodePembayaran];

// ==== VALIDASI ULANG (jaga-jaga kalau keranjang/stok berubah setelah dari halaman pembayaran) ====
$items = getIsiKeranjang($pdo);

if (empty($items)) {
    $_SESSION['checkout_error'] = 'Keranjang kosong, silakan pilih paket/alat terlebih dahulu.';
    redirect('keranjang.php');
}

if ($namaPelanggan === '' || $noWhatsapp === '' || $tanggalSewa === '' || $tanggalKembali === '') {
    $_SESSION['checkout_error'] = 'Mohon lengkapi seluruh data pemesanan.';
    redirect('keranjang.php');
}

if (strtotime($tanggalKembali) < strtotime($tanggalSewa)) {
    $_SESSION['checkout_error'] = 'Tanggal kembali tidak boleh sebelum tanggal sewa.';
    redirect('keranjang.php');
}

$stokError = cekStokKeranjang($items);
if (!empty($stokError)) {
    $_SESSION['checkout_error'] = implode(' ', $stokError);
    redirect('keranjang.php');
}

// Kalau metode transfer, bukti transfer wajib diupload
if ($metodePembayaran === 'transfer' && (empty($_FILES['bukti_transfer']['name']) || $_FILES['bukti_transfer']['error'] === UPLOAD_ERR_NO_FILE)) {
    $_SESSION['checkout_error'] = 'Mohon upload foto bukti transfer terlebih dahulu.';
    redirect('keranjang.php');
}

// Normalisasi nomor WA ke format internasional (62)
$noWaBersih = preg_replace('/[^0-9]/', '', $noWhatsapp);
if (str_starts_with($noWaBersih, '0')) {
    $noWaBersih = '62' . substr($noWaBersih, 1);
} elseif (!str_starts_with($noWaBersih, '62')) {
    $noWaBersih = '62' . $noWaBersih;
}

$total = getTotalKeranjang($pdo);
$kodeTransaksi = buatKodeTransaksi();

// Upload bukti transfer (kalau ada) sebelum data disimpan ke database
$buktiTransfer = null;
if ($metodePembayaran === 'transfer') {
    try {
        $buktiTransfer = uploadBuktiTransfer($_FILES['bukti_transfer'], $kodeTransaksi);
    } catch (RuntimeException $e) {
        $_SESSION['checkout_error'] = $e->getMessage();
        redirect('keranjang.php');
    }
}

try {
    $pdo->beginTransaction();

    $stmtTrx = $pdo->prepare(
        'INSERT INTO transaksi (kode_transaksi, nama_pelanggan, no_whatsapp, catatan, tanggal_sewa, tanggal_kembali, total_harga, status, metode_pembayaran, bukti_transfer)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmtTrx->execute([
        $kodeTransaksi, $namaPelanggan, $noWaBersih, $catatan, $tanggalSewa, $tanggalKembali, $total, 'pending', $metodePembayaran, $buktiTransfer,
    ]);
    $transaksiId = (int) $pdo->lastInsertId();

    $stmtDetail = $pdo->prepare(
        'INSERT INTO transaksi_detail (transaksi_id, tipe_item, ref_id, nama_item, harga_satuan, qty, subtotal)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $ringkasanPesan = [];
    foreach ($items as $it) {
        $subtotal = $it['harga'] * $it['qty'];
        $stmtDetail->execute([
            $transaksiId, $it['tipe_item'], $it['ref_id'], $it['nama_item'], $it['harga'], $it['qty'], $subtotal,
        ]);
        $ringkasanPesan[] = "- {$it['nama_item']} x{$it['qty']} = " . formatRupiah($subtotal);
    }

    // Potong stok sesuai pesanan yang baru dibuat
    potongStokKeranjang($pdo, $items);

    // Kosongkan keranjang sesi ini
    $pdo->prepare('DELETE FROM keranjang WHERE session_id = ?')->execute([CART_SESSION_ID]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['checkout_error'] = 'Gagal memproses pesanan, silakan coba lagi.';
    redirect('keranjang.php');
}

hapusCheckoutDraft();

// ==== BANGUN PESAN WHATSAPP ====
$adminWa = getPengaturan($pdo, 'nomor_whatsapp', '6281234567890');

$pesan  = "Halo Menganti Camp, saya sudah melakukan pemesanan sewa alat camping lewat website.\n\n";
$pesan .= "Kode Pemesanan: {$kodeTransaksi}\n";
$pesan .= "Nama: {$namaPelanggan}\n";
$pesan .= "Tanggal Sewa: " . date('d-m-Y', strtotime($tanggalSewa)) . "\n";
$pesan .= "Tanggal Kembali: " . date('d-m-Y', strtotime($tanggalKembali)) . "\n";
$pesan .= "Metode Pembayaran: {$labelMetode}\n\n";
$pesan .= "Rincian Pesanan:\n" . implode("\n", $ringkasanPesan) . "\n\n";
$pesan .= "Total: " . formatRupiah($total) . "\n";
if ($catatan !== '') {
    $pesan .= "Catatan: {$catatan}\n";
}
if ($metodePembayaran === 'transfer') {
    $pesan .= "\nBukti transfer sudah saya upload di sistem, mohon dicek dan diproses ya kak. Terima kasih!";
} elseif ($metodePembayaran === 'qris') {
    $pesan .= "\nSaya sudah bayar via QRIS, mohon dicek dan diproses ya kak. Terima kasih!";
} else {
    $pesan .= "\nMohon segera diproses ya kak. Terima kasih!";
}

$urlWa = 'https://wa.me/' . $adminWa . '?text=' . rawurlencode($pesan);

redirect($urlWa);
