<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'Pengeluaran';
$currentPage = 'pengeluaran';

// Tambah pengeluaran
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah') {
    $tanggal    = $_POST['tanggal'] ?? date('Y-m-d');
    $kategori   = trim($_POST['kategori'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');
    $jumlah     = (int) ($_POST['jumlah'] ?? 0);

    if ($kategori !== '' && $keterangan !== '' && $jumlah > 0) {
        $stmt = $pdo->prepare('INSERT INTO pengeluaran (tanggal, kategori, keterangan, jumlah, admin_id) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$tanggal, $kategori, $keterangan, $jumlah, $_SESSION['admin_id']]);
    }
    redirect('pengeluaran.php');
}

// Hapus pengeluaran
if (isset($_GET['hapus'])) {
    $stmt = $pdo->prepare('DELETE FROM pengeluaran WHERE id = ?');
    $stmt->execute([(int) $_GET['hapus']]);
    redirect('pengeluaran.php');
}

$daftarPengeluaran = $pdo->query('SELECT * FROM pengeluaran ORDER BY tanggal DESC, id DESC')->fetchAll();

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="admin-topbar">
    <h1>Pengeluaran</h1>
</div>

<div class="card-panel no-print">
    <h2>Tambah Pengeluaran</h2>
    <form method="POST" class="form-inline">
        <input type="hidden" name="aksi" value="tambah">
        <div class="form-group">
            <label>Tanggal</label>
            <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-group">
            <label>Kategori</label>
            <input type="text" name="kategori" placeholder="Contoh: Perawatan Alat" required>
        </div>
        <div class="form-group" style="flex:2;">
            <label>Keterangan</label>
            <input type="text" name="keterangan" placeholder="Contoh: Beli tabung gas & servis kompor" required>
        </div>
        <div class="form-group">
            <label>Jumlah (Rp)</label>
            <input type="number" name="jumlah" min="1" required>
        </div>
        <button type="submit" class="btn btn-primary">+ Tambah</button>
    </form>
</div>

<div class="card-panel">
    <h2>Daftar Pengeluaran</h2>
    <table>
        <thead>
            <tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th>Jumlah</th><th class="no-print">Aksi</th></tr>
        </thead>
        <tbody>
            <?php if (empty($daftarPengeluaran)): ?>
                <tr><td colspan="5" style="text-align:center; color:var(--text-muted);">Belum ada data pengeluaran.</td></tr>
            <?php endif; ?>
            <?php foreach ($daftarPengeluaran as $p): ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($p['tanggal'])) ?></td>
                    <td><?= e($p['kategori']) ?></td>
                    <td><?= e($p['keterangan']) ?></td>
                    <td><?= formatRupiah($p['jumlah']) ?></td>
                    <td class="no-print">
                        <a href="pengeluaran.php?hapus=<?= (int)$p['id'] ?>" class="btn btn-danger btn-sm"
                           onclick="return confirm('Hapus data pengeluaran ini?')">Hapus</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
