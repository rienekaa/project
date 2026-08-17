<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'Transaksi';
$currentPage = 'transaksi';

// Update status transaksi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'update_status') {
    $id = (int) $_POST['id'];
    $status = $_POST['status'];
    if (in_array($status, ['pending', 'lunas', 'selesai', 'batal'], true)) {
        $stmt = $pdo->prepare('UPDATE transaksi SET status = ? WHERE id = ?');
        $stmt->execute([$status, $id]);

        // Kalau dibatalkan ATAU alat sudah dikembalikan, kembalikan stok alat/paket
        // (sekali saja, ditandai stok_dikembalikan supaya tidak dobel nambah stok)
        if (in_array($status, ['batal', 'selesai'], true)) {
            $cek = $pdo->prepare('SELECT stok_dikembalikan FROM transaksi WHERE id = ?');
            $cek->execute([$id]);
            if ((int) $cek->fetchColumn() === 0) {
                kembalikanStokTransaksi($pdo, $id);
                $pdo->prepare('UPDATE transaksi SET stok_dikembalikan = 1 WHERE id = ?')->execute([$id]);
            }
        }
    }
    redirect('transaksi.php');
}

$filterStatus = $_GET['status'] ?? '';
$sql = 'SELECT * FROM transaksi';
$params = [];
if (in_array($filterStatus, ['pending', 'lunas', 'selesai', 'batal'], true)) {
    $sql .= ' WHERE status = ?';
    $params[] = $filterStatus;
}
$sql .= ' ORDER BY created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftarTransaksi = $stmt->fetchAll();

// Detail transaksi jika ada id dipilih
$detailTransaksi = null;
$detailItems = [];
if (!empty($_GET['id'])) {
    $stmt = $pdo->prepare('SELECT * FROM transaksi WHERE id = ?');
    $stmt->execute([(int) $_GET['id']]);
    $detailTransaksi = $stmt->fetch();
    if ($detailTransaksi) {
        $stmt = $pdo->prepare('SELECT * FROM transaksi_detail WHERE transaksi_id = ?');
        $stmt->execute([$detailTransaksi['id']]);
        $detailItems = $stmt->fetchAll();
    }
}

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="admin-topbar">
    <h1>Transaksi (Pemasukan)</h1>
</div>

<div class="card-panel">
    <div class="form-inline no-print">
        <div class="form-group">
            <label>Filter Status</label>
            <select onchange="window.location='transaksi.php?status='+this.value">
                <option value="">Semua</option>
                <option value="pending" <?= $filterStatus === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="lunas" <?= $filterStatus === 'lunas' ? 'selected' : '' ?>>Lunas</option>
                <option value="selesai" <?= $filterStatus === 'selesai' ? 'selected' : '' ?>>Sudah Dikembalikan</option>
                <option value="batal" <?= $filterStatus === 'batal' ? 'selected' : '' ?>>Batal</option>
            </select>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Pelanggan</th>
                <th>No. WA</th>
                <th>Tgl Sewa</th>
                <th>Tgl Kembali</th>
                <th>Total</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($daftarTransaksi)): ?>
                <tr><td colspan="8" style="text-align:center; color:var(--text-muted);">Belum ada transaksi.</td></tr>
            <?php endif; ?>
            <?php foreach ($daftarTransaksi as $t): ?>
                <tr>
                    <td><?= e($t['kode_transaksi']) ?></td>
                    <td><?= e($t['nama_pelanggan']) ?></td>
                    <td><?= e($t['no_whatsapp']) ?></td>
                    <td><?= date('d/m/Y', strtotime($t['tanggal_sewa'])) ?></td>
                    <td><?= date('d/m/Y', strtotime($t['tanggal_kembali'])) ?></td>
                    <td><?= formatRupiah($t['total_harga']) ?></td>
                    <td><span class="status-tag status-<?= e($t['status']) ?>"><?= e(labelStatusTransaksi($t['status'])) ?></span></td>
                    <td style="white-space:nowrap;">
                        <a href="transaksi.php?id=<?= (int)$t['id'] ?>" class="btn btn-outline btn-sm">Detail</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($detailTransaksi): ?>
<div class="card-panel">
    <h2>Detail Transaksi — <?= e($detailTransaksi['kode_transaksi']) ?></h2>
    <p>
        <strong>Pelanggan:</strong> <?= e($detailTransaksi['nama_pelanggan']) ?><br>
        <strong>No. WA:</strong> <?= e($detailTransaksi['no_whatsapp']) ?><br>
        <strong>Tanggal Sewa - Kembali:</strong> <?= date('d/m/Y', strtotime($detailTransaksi['tanggal_sewa'])) ?> s/d <?= date('d/m/Y', strtotime($detailTransaksi['tanggal_kembali'])) ?><br>
        <strong>Metode Pembayaran:</strong> <?= e(ucfirst(str_replace('_', ' ', $detailTransaksi['metode_pembayaran']))) ?><br>
        <strong>Catatan:</strong> <?= e($detailTransaksi['catatan'] ?: '-') ?><br>
        <?php if (in_array($detailTransaksi['status'], ['batal', 'selesai'], true)): ?>
            <strong>Stok:</strong> <?= (int) $detailTransaksi['stok_dikembalikan'] === 1 ? 'Sudah dikembalikan ke stok ✅' : 'Belum dikembalikan' ?>
        <?php endif; ?>
    </p>
    <?php if (!empty($detailTransaksi['bukti_transfer'])): ?>
        <p>
            <strong>Bukti Transfer:</strong><br>
            <a href="../assets/img/bukti_transfer/<?= e($detailTransaksi['bukti_transfer']) ?>" target="_blank">
                <img src="../assets/img/bukti_transfer/<?= e($detailTransaksi['bukti_transfer']) ?>" alt="Bukti Transfer" class="foto-preview" style="width:160px; height:160px;">
            </a>
        </p>
    <?php endif; ?>
    <table>
        <thead>
            <tr><th>Item</th><th>Tipe</th><th>Harga</th><th>Qty</th><th>Subtotal</th></tr>
        </thead>
        <tbody>
            <?php foreach ($detailItems as $d): ?>
                <tr>
                    <td><?= e($d['nama_item']) ?></td>
                    <td><?= $d['tipe_item'] === 'paket' ? 'Paket' : 'Alat Sewa' ?></td>
                    <td><?= formatRupiah($d['harga_satuan']) ?></td>
                    <td><?= (int)$d['qty'] ?></td>
                    <td><?= formatRupiah($d['subtotal']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p style="font-weight:800; font-size:16px; margin-top:10px;">Total: <?= formatRupiah($detailTransaksi['total_harga']) ?></p>

    <form method="POST" class="form-inline no-print" style="margin-top:16px;">
        <input type="hidden" name="aksi" value="update_status">
        <input type="hidden" name="id" value="<?= (int)$detailTransaksi['id'] ?>">
        <div class="form-group">
            <label>Ubah Status</label>
            <select name="status">
                <option value="pending" <?= $detailTransaksi['status']==='pending'?'selected':'' ?>>Pending</option>
                <option value="lunas" <?= $detailTransaksi['status']==='lunas'?'selected':'' ?>>Lunas</option>
                <option value="selesai" <?= $detailTransaksi['status']==='selesai'?'selected':'' ?>>Sudah Dikembalikan</option>
                <option value="batal" <?= $detailTransaksi['status']==='batal'?'selected':'' ?>>Batal</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Simpan Status</button>
    </form>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
