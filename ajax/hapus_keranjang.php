<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['success' => false]);
    exit;
}

$stmt = $pdo->prepare('DELETE FROM keranjang WHERE id = ? AND session_id = ?');
$stmt->execute([$id, CART_SESSION_ID]);

echo json_encode(['success' => true, 'jumlah_keranjang' => getJumlahKeranjang($pdo)]);
