<?php
$jumlahKeranjang = getJumlahKeranjang($pdo);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? e($pageTitle) . ' - Menganti Camp' : 'Menganti Camp - Sewa Alat Camping' ?></title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="navbar-inner">
        <a href="index.php" class="brand"><span class="wave-icon">🌊</span> Menganti Camp</a>
        <div class="nav-actions">
            <a href="index.php#paket" class="nav-link">Paket</a>
            <a href="index.php#alat" class="nav-link">Sewa Alat</a>
            <a href="index.php#lokasi" class="nav-link">Lokasi</a>
            <a href="keranjang.php" class="cart-btn">
                🛒 Keranjang
                <?php if ($jumlahKeranjang > 0): ?>
                    <span class="cart-badge" id="cartBadge"><?= $jumlahKeranjang ?></span>
                <?php endif; ?>
            </a>
            <a href="admin/login.php" class="admin-icon-link" title="Login Admin">🔐</a>
        </div>
    </div>
</nav>
