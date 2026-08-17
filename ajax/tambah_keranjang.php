<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$tipe = $_POST['tipe'] ?? '';
$id   = (int) ($_POST['id'] ?? 0);

if (!in_array($tipe, ['paket', 'item_sewa'], true) || $id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
    exit;
}

// Pastikan item/paket ada, aktif, & ambil stoknya
if ($tipe === 'paket') {
    $cek = $pdo->prepare("SELECT id, stok FROM paket WHERE id = ? AND status = 'aktif'");
} else {
    $cek = $pdo->prepare("SELECT id, stok FROM item_sewa WHERE id = ? AND status = 'aktif'");
}
$cek->execute([$id]);
$produk = $cek->fetch();
if (!$produk) {
    echo json_encode(['success' => false, 'message' => 'Item tidak ditemukan']);
    exit;
}

$stok = (int) $produk['stok'];
if ($stok <= 0) {
    echo json_encode(['success' => false, 'message' => 'Maaf, stok item ini sedang kosong.']);
    exit;
}

// Cek apakah item sudah ada di keranjang sesi ini -> tambah qty
$kolom = $tipe === 'paket' ? 'paket_id' : 'item_sewa_id';
$stmtCek = $pdo->prepare("SELECT id, qty FROM keranjang WHERE session_id = ? AND tipe_item = ? AND {$kolom} = ?");
$stmtCek->execute([CART_SESSION_ID, $tipe, $id]);
$row = $stmtCek->fetch();

$qtySekarang = $row ? (int) $row['qty'] : 0;
if ($qtySekarang + 1 > $stok) {
    echo json_encode(['success' => false, 'message' => "Stok tidak mencukupi (tersisa {$stok})."]);
    exit;
}

if ($row) {
    $stmtUpdate = $pdo->prepare('UPDATE keranjang SET qty = qty + 1 WHERE id = ?');
    $stmtUpdate->execute([$row['id']]);
} else {
    $stmtInsert = $pdo->prepare("INSERT INTO keranjang (session_id, tipe_item, {$kolom}, qty) VALUES (?, ?, ?, 1)");
    $stmtInsert->execute([CART_SESSION_ID, $tipe, $id]);
}

echo json_encode([
    'success' => true,
    'jumlah_keranjang' => getJumlahKeranjang($pdo),
]);
