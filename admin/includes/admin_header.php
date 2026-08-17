<?php
$currentPage = $currentPage ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? e($pageTitle) . ' - Admin Menganti Camp' : 'Admin Menganti Camp' ?></title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar">
        <div class="brand">🌊 Menganti Camp<br><small style="font-weight:400;opacity:.7;">Admin Panel</small></div>
        <a href="index.php" class="<?= $currentPage === 'dashboard' ? 'active' : '' ?>">📊 Dashboard</a>
        <a href="transaksi.php" class="<?= $currentPage === 'transaksi' ? 'active' : '' ?>">🧾 Transaksi (Pemasukan)</a>
        <a href="pengeluaran.php" class="<?= $currentPage === 'pengeluaran' ? 'active' : '' ?>">💸 Pengeluaran</a>
        <a href="paket.php" class="<?= $currentPage === 'paket' ? 'active' : '' ?>">⛺ Kelola Paket</a>
        <a href="item_sewa.php" class="<?= $currentPage === 'item_sewa' ? 'active' : '' ?>">🎒 Kelola Alat Sewa</a>
        <a href="laporan.php" class="<?= $currentPage === 'laporan' ? 'active' : '' ?>">🖨️ Laporan / Cetak</a>
        <a href="../index.php" target="_blank">🌐 Lihat Website</a>
        <a href="logout.php">🚪 Logout</a>
    </aside>
    <main class="admin-main">
