<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$id   = (int) ($_POST['id'] ?? 0);
$aksi = $_POST['aksi'] ?? '';

if ($id <= 0 || !in_array($aksi, ['tambah', 'kurang'], true)) {
    echo json_encode(['success' => false]);
    exit;
}

// Pastikan item milik sesi ini, sekalian ambil stok produk terkait
$stmt = $pdo->prepare(
    "SELECT k.qty, k.tipe_item,
            CASE WHEN k.tipe_item = 'paket' THEN p.stok ELSE i.stok END AS stok
     FROM keranjang k
     LEFT JOIN paket p ON k.tipe_item = 'paket' AND k.paket_id = p.id
     LEFT JOIN item_sewa i ON k.tipe_item = 'item_sewa' AND k.item_sewa_id = i.id
     WHERE k.id = ? AND k.session_id = ?"
);
$stmt->execute([$id, CART_SESSION_ID]);
$row = $stmt->fetch();

if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Item tidak ditemukan']);
    exit;
}

if ($aksi === 'tambah') {
    if ((int) $row['qty'] + 1 > (int) $row['stok']) {
        echo json_encode(['success' => false, 'message' => 'Stok tidak mencukupi.', 'jumlah_keranjang' => getJumlahKeranjang($pdo)]);
        exit;
    }
    $pdo->prepare('UPDATE keranjang SET qty = qty + 1 WHERE id = ?')->execute([$id]);
} else {
    if ($row['qty'] <= 1) {
        $pdo->prepare('DELETE FROM keranjang WHERE id = ?')->execute([$id]);
    } else {
        $pdo->prepare('UPDATE keranjang SET qty = qty - 1 WHERE id = ?')->execute([$id]);
    }
}

echo json_encode(['success' => true, 'jumlah_keranjang' => getJumlahKeranjang($pdo)]);
