<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';

$bulanIni = date('Y-m');

// Total pemasukan (transaksi lunas/selesai) bulan ini
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_harga),0) FROM transaksi WHERE status IN ('lunas','selesai') AND DATE_FORMAT(created_at, '%Y-%m') = ?");
$stmt->execute([$bulanIni]);
$totalPemasukan = (int) $stmt->fetchColumn();

// Total pengeluaran bulan ini
$stmt = $pdo->prepare("SELECT COALESCE(SUM(jumlah),0) FROM pengeluaran WHERE DATE_FORMAT(tanggal, '%Y-%m') = ?");
$stmt->execute([$bulanIni]);
$totalPengeluaran = (int) $stmt->fetchColumn();

$saldo = $totalPemasukan - $totalPengeluaran;

// Jumlah pesanan pending
$stmt = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE status = 'pending'");
$jumlahPending = (int) $stmt->fetchColumn();

// Transaksi terbaru
$transaksiTerbaru = $pdo->query('SELECT * FROM transaksi ORDER BY created_at DESC LIMIT 6')->fetchAll();

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="admin-topbar">
    <h1>Dashboard</h1>
    <span style="color:var(--text-muted); font-size:13px;">Halo, <?= e($_SESSION['admin_nama'] ?? 'Admin') ?> 👋</span>
</div>

<div class="stat-grid">
    <div class="stat-card income">
        <div class="label">Pemasukan Bulan Ini</div>
        <div class="value"><?= formatRupiah($totalPemasukan) ?></div>
    </div>
    <div class="stat-card expense">
        <div class="label">Pengeluaran Bulan Ini</div>
        <div class="value"><?= formatRupiah($totalPengeluaran) ?></div>
    </div>
    <div class="stat-card balance">
        <div class="label">Saldo Bersih</div>
        <div class="value"><?= formatRupiah($saldo) ?></div>
    </div>
    <div class="stat-card pending">
        <div class="label">Pesanan Pending</div>
        <div class="value"><?= $jumlahPending ?></div>
    </div>
</div>

<div class="card-panel">
    <h2>Transaksi Terbaru</h2>
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Pelanggan</th>
                <th>Tgl Sewa</th>
                <th>Total</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($transaksiTerbaru)): ?>
                <tr><td colspan="5" style="text-align:center; color:var(--text-muted);">Belum ada transaksi.</td></tr>
            <?php endif; ?>
            <?php foreach ($transaksiTerbaru as $t): ?>
                <tr>
                    <td><?= e($t['kode_transaksi']) ?></td>
                    <td><?= e($t['nama_pelanggan']) ?></td>
                    <td><?= date('d/m/Y', strtotime($t['tanggal_sewa'])) ?></td>
                    <td><?= formatRupiah($t['total_harga']) ?></td>
                    <td><span class="status-tag status-<?= e($t['status']) ?>"><?= e(labelStatusTransaksi($t['status'])) ?></span></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p style="margin-top:14px;"><a href="transaksi.php" class="btn btn-outline btn-sm">Lihat Semua Transaksi &rarr;</a></p>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
