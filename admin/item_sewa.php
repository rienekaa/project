<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'Kelola Alat Sewa';
$currentPage = 'item_sewa';

$uploadError = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'simpan') {
    $id      = (int) ($_POST['id'] ?? 0);
    $nama    = trim($_POST['nama'] ?? '');
    $harga   = (int) ($_POST['harga'] ?? 0);
    $satuan  = trim($_POST['satuan'] ?? 'unit/hari');
    $stok    = max(0, (int) ($_POST['stok'] ?? 0));
    $status  = ($_POST['status'] ?? 'aktif') === 'aktif' ? 'aktif' : 'nonaktif';
    $gambarLama = trim($_POST['gambar_lama'] ?? '');

    if ($nama !== '' && $harga > 0) {
        try {
            $gambar = $gambarLama ?: null;
            if (!empty($_FILES['gambar']['name'])) {
                $namaFileBaru = uploadGambarProduk($_FILES['gambar'], __DIR__ . '/../assets/img/items', $nama);
                if ($namaFileBaru) {
                    $gambar = $namaFileBaru;
                }
            }

            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE item_sewa SET nama=?, harga=?, satuan=?, gambar=?, stok=?, status=? WHERE id=?');
                $stmt->execute([$nama, $harga, $satuan, $gambar, $stok, $status, $id]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO item_sewa (nama, harga, satuan, gambar, stok, status) VALUES (?,?,?,?,?,?)');
                $stmt->execute([$nama, $harga, $satuan, $gambar, $stok, $status]);
            }
            redirect('item_sewa.php');
        } catch (RuntimeException $e) {
            $uploadError = $e->getMessage();
        }
    }
}

if (isset($_GET['hapus'])) {
    $pdo->prepare('DELETE FROM item_sewa WHERE id = ?')->execute([(int) $_GET['hapus']]);
    redirect('item_sewa.php');
}

$editItem = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM item_sewa WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $editItem = $stmt->fetch();
}

$daftarItem = $pdo->query('SELECT * FROM item_sewa ORDER BY harga ASC')->fetchAll();

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="admin-topbar">
    <h1>Kelola Alat Sewa Satuan</h1>
</div>

<div class="card-panel no-print">
    <h2><?= $editItem ? 'Edit Alat: ' . e($editItem['nama']) : 'Tambah Alat Baru' ?></h2>
    <?php if ($uploadError): ?>
        <div class="alert alert-error"><?= e($uploadError) ?></div>
    <?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="id" value="<?= $editItem['id'] ?? 0 ?>">
        <input type="hidden" name="gambar_lama" value="<?= e($editItem['gambar'] ?? '') ?>">
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px,1fr)); gap:14px;">
            <div class="form-group">
                <label>Nama Alat</label>
                <input type="text" name="nama" required value="<?= e($editItem['nama'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Harga (Rp)</label>
                <input type="number" name="harga" required min="1" value="<?= e($editItem['harga'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Stok Tersedia</label>
                <input type="number" name="stok" required min="0" value="<?= e($editItem['stok'] ?? 0) ?>">
            </div>
            <div class="form-group">
                <label>Satuan</label>
                <input type="text" name="satuan" value="<?= e($editItem['satuan'] ?? 'unit/hari') ?>">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="aktif" <?= (($editItem['status'] ?? 'aktif') === 'aktif') ? 'selected' : '' ?>>Aktif</option>
                    <option value="nonaktif" <?= (($editItem['status'] ?? '') === 'nonaktif') ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </div>
            <div class="form-group">
                <label>Foto Alat</label>
                <input type="file" name="gambar" accept="image/jpeg,image/png,image/webp">
                <small style="color:var(--text-muted);">JPG/PNG/WEBP, maks 2MB. Kosongkan kalau tidak ganti foto.</small>
                <?php if (!empty($editItem['gambar']) && file_exists(__DIR__ . '/../assets/img/items/' . $editItem['gambar'])): ?>
                    <img src="../assets/img/items/<?= e($editItem['gambar']) ?>" alt="Foto saat ini" class="foto-preview">
                <?php endif; ?>
            </div>
        </div>
        <button type="submit" class="btn btn-primary" style="margin-top:14px;"><?= $editItem ? 'Update Alat' : '+ Tambah Alat' ?></button>
        <?php if ($editItem): ?><a href="item_sewa.php" class="btn btn-outline">Batal</a><?php endif; ?>
    </form>
</div>

<div class="card-panel">
    <h2>Daftar Alat Sewa</h2>
    <table>
        <thead>
            <tr><th>Nama</th><th>Harga</th><th>Stok</th><th>Satuan</th><th>Status</th><th class="no-print">Aksi</th></tr>
        </thead>
        <tbody>
            <?php foreach ($daftarItem as $it): ?>
                <tr>
                    <td><?= e($it['nama']) ?></td>
                    <td><?= formatRupiah($it['harga']) ?></td>
                    <td><?= (int)$it['stok'] === 0 ? '<span class="status-tag status-batal">Kosong</span>' : (int)$it['stok'] ?></td>
                    <td><?= e($it['satuan']) ?></td>
                    <td><span class="status-tag <?= $it['status']==='aktif'?'status-lunas':'status-batal' ?>"><?= ucfirst($it['status']) ?></span></td>
                    <td class="no-print" style="white-space:nowrap;">
                        <a href="item_sewa.php?edit=<?= (int)$it['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                        <a href="item_sewa.php?hapus=<?= (int)$it['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus alat ini?')">Hapus</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
