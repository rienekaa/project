<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'Laporan';
$currentPage = 'laporan';

$tanggalAwal = $_GET['dari'] ?? date('Y-m-01');
$tanggalAkhir = $_GET['sampai'] ?? date('Y-m-d');

// Pemasukan (transaksi lunas/selesai) dalam rentang tanggal (berdasarkan created_at)
$stmt = $pdo->prepare(
    "SELECT * FROM transaksi
     WHERE status IN ('lunas','selesai') AND DATE(created_at) BETWEEN ? AND ?
     ORDER BY created_at ASC"
);
$stmt->execute([$tanggalAwal, $tanggalAkhir]);
$daftarPemasukan = $stmt->fetchAll();
$totalPemasukan = array_sum(array_column($daftarPemasukan, 'total_harga'));

// Pengeluaran dalam rentang tanggal
$stmt = $pdo->prepare('SELECT * FROM pengeluaran WHERE tanggal BETWEEN ? AND ? ORDER BY tanggal ASC');
$stmt->execute([$tanggalAwal, $tanggalAkhir]);
$daftarPengeluaran = $stmt->fetchAll();
$totalPengeluaran = array_sum(array_column($daftarPengeluaran, 'jumlah'));

$saldo = $totalPemasukan - $totalPengeluaran;
$namaUsaha = getPengaturan($pdo, 'nama_usaha', 'Menganti Camp');

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="admin-topbar">
    <h1>Laporan Keuangan</h1>
    <button onclick="window.print()" class="btn btn-primary no-print">🖨️ Cetak / Simpan PDF</button>
</div>

<div class="print-header">
    <h1><?= e($namaUsaha) ?> — Laporan Keuangan</h1>
    <p>Periode: <?= date('d/m/Y', strtotime($tanggalAwal)) ?> s/d <?= date('d/m/Y', strtotime($tanggalAkhir)) ?></p>
    <p>Dicetak pada: <?= date('d/m/Y H:i') ?> WIB</p>
</div>

<div class="card-panel no-print">
    <form method="GET" class="form-inline">
        <div class="form-group">
            <label>Dari Tanggal</label>
            <input type="date" name="dari" value="<?= e($tanggalAwal) ?>">
        </div>
        <div class="form-group">
            <label>Sampai Tanggal</label>
            <input type="date" name="sampai" value="<?= e($tanggalAkhir) ?>">
        </div>
        <button type="submit" class="btn btn-outline">Terapkan Filter</button>
    </form>
</div>

<div class="stat-grid">
    <div class="stat-card income">
        <div class="label">Total Pemasukan</div>
        <div class="value"><?= formatRupiah($totalPemasukan) ?></div>
    </div>
    <div class="stat-card expense">
        <div class="label">Total Pengeluaran</div>
        <div class="value"><?= formatRupiah($totalPengeluaran) ?></div>
    </div>
    <div class="stat-card balance">
        <div class="label">Saldo Bersih</div>
        <div class="value"><?= formatRupiah($saldo) ?></div>
    </div>
</div>

<div class="card-panel">
    <h2>Rincian Pemasukan (Transaksi Lunas / Selesai)</h2>
    <table>
        <thead>
            <tr><th>Tanggal</th><th>Kode</th><th>Pelanggan</th><th>Status</th><th>Total</th></tr>
        </thead>
        <tbody>
            <?php if (empty($daftarPemasukan)): ?>
                <tr><td colspan="5" style="text-align:center; color:var(--text-muted);">Tidak ada data pada periode ini.</td></tr>
            <?php endif; ?>
            <?php foreach ($daftarPemasukan as $t): ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($t['created_at'])) ?></td>
                    <td><?= e($t['kode_transaksi']) ?></td>
                    <td><?= e($t['nama_pelanggan']) ?></td>
                    <td><span class="status-tag status-<?= e($t['status']) ?>"><?= e(labelStatusTransaksi($t['status'])) ?></span></td>
                    <td><?= formatRupiah($t['total_harga']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr><td colspan="4" style="text-align:right; font-weight:700;">Total Pemasukan</td><td style="font-weight:800; color:var(--success);"><?= formatRupiah($totalPemasukan) ?></td></tr>
        </tfoot>
    </table>
</div>

<div class="card-panel">
    <h2>Rincian Pengeluaran</h2>
    <table>
        <thead>
            <tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th>Jumlah</th></tr>
        </thead>
        <tbody>
            <?php if (empty($daftarPengeluaran)): ?>
                <tr><td colspan="4" style="text-align:center; color:var(--text-muted);">Tidak ada data pada periode ini.</td></tr>
            <?php endif; ?>
            <?php foreach ($daftarPengeluaran as $p): ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($p['tanggal'])) ?></td>
                    <td><?= e($p['kategori']) ?></td>
                    <td><?= e($p['keterangan']) ?></td>
                    <td><?= formatRupiah($p['jumlah']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr><td colspan="3" style="text-align:right; font-weight:700;">Total Pengeluaran</td><td style="font-weight:800; color:var(--danger);"><?= formatRupiah($totalPengeluaran) ?></td></tr>
        </tfoot>
    </table>
</div>

<div class="card-panel">
    <h2 style="margin-bottom:6px;">Ringkasan Akhir</h2>
    <p style="font-size:16px;">Saldo Bersih Periode Ini: <strong style="color:var(--teal); font-size:20px;"><?= formatRupiah($saldo) ?></strong></p>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
