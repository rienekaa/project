<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'Kelola Paket';
$currentPage = 'paket';

// Tambah / Edit paket
$uploadError = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'simpan') {
    $id           = (int) ($_POST['id'] ?? 0);
    $kode         = strtoupper(trim($_POST['kode'] ?? ''));
    $nama         = trim($_POST['nama'] ?? '');
    $harga        = (int) ($_POST['harga'] ?? 0);
    $fasilitas    = trim($_POST['fasilitas'] ?? '');
    $maxOrang     = (int) ($_POST['max_orang'] ?? 1);
    $jumlahTenda  = (int) ($_POST['jumlah_tenda'] ?? 1);
    $jumlahMatras = (int) ($_POST['jumlah_matras'] ?? 1);
    $stok         = max(0, (int) ($_POST['stok'] ?? 0));
    $status       = ($_POST['status'] ?? 'aktif') === 'aktif' ? 'aktif' : 'nonaktif';
    $gambarLama   = trim($_POST['gambar_lama'] ?? '');

    if ($kode !== '' && $nama !== '' && $harga > 0) {
        try {
            $gambar = $gambarLama ?: null;
            if (!empty($_FILES['gambar']['name'])) {
                $namaFileBaru = uploadGambarProduk($_FILES['gambar'], __DIR__ . '/../assets/img', $kode);
                if ($namaFileBaru) {
                    $gambar = $namaFileBaru;
                }
            }

            if ($id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE paket SET kode=?, nama=?, harga=?, fasilitas=?, max_orang=?, jumlah_tenda=?, jumlah_matras=?, gambar=?, stok=?, status=? WHERE id=?'
                );
                $stmt->execute([$kode, $nama, $harga, $fasilitas, $maxOrang, $jumlahTenda, $jumlahMatras, $gambar, $stok, $status, $id]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO paket (kode, nama, harga, fasilitas, max_orang, jumlah_tenda, jumlah_matras, gambar, stok, status) VALUES (?,?,?,?,?,?,?,?,?,?)'
                );
                $stmt->execute([$kode, $nama, $harga, $fasilitas, $maxOrang, $jumlahTenda, $jumlahMatras, $gambar, $stok, $status]);
            }
            redirect('paket.php');
        } catch (RuntimeException $e) {
            $uploadError = $e->getMessage();
        }
    }
}

if (isset($_GET['hapus'])) {
    $pdo->prepare('DELETE FROM paket WHERE id = ?')->execute([(int) $_GET['hapus']]);
    redirect('paket.php');
}

$editPaket = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM paket WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $editPaket = $stmt->fetch();
}

$daftarPaket = $pdo->query('SELECT * FROM paket ORDER BY harga ASC')->fetchAll();

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="admin-topbar">
    <h1>Kelola Paket Camping</h1>
</div>

<div class="card-panel no-print">
    <h2><?= $editPaket ? 'Edit Paket: ' . e($editPaket['nama']) : 'Tambah Paket Baru' ?></h2>
    <?php if ($uploadError): ?>
        <div class="alert alert-error"><?= e($uploadError) ?></div>
    <?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="id" value="<?= $editPaket['id'] ?? 0 ?>">
        <input type="hidden" name="gambar_lama" value="<?= e($editPaket['gambar'] ?? '') ?>">
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px,1fr)); gap:14px;">
            <div class="form-group">
                <label>Kode Paket</label>
                <input type="text" name="kode" required value="<?= e($editPaket['kode'] ?? '') ?>" placeholder="A / B / C / SPECIAL">
            </div>
            <div class="form-group">
                <label>Nama Paket</label>
                <input type="text" name="nama" required value="<?= e($editPaket['nama'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Harga (Rp / malam)</label>
                <input type="number" name="harga" required min="1" value="<?= e($editPaket['harga'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Stok Tersedia</label>
                <input type="number" name="stok" required min="0" value="<?= e($editPaket['stok'] ?? 0) ?>">
            </div>
            <div class="form-group">
                <label>Maks Orang</label>
                <input type="number" name="max_orang" required min="1" value="<?= e($editPaket['max_orang'] ?? 1) ?>">
            </div>
            <div class="form-group">
                <label>Jumlah Tenda</label>
                <input type="number" name="jumlah_tenda" required min="1" value="<?= e($editPaket['jumlah_tenda'] ?? 1) ?>">
            </div>
            <div class="form-group">
                <label>Jumlah Matras</label>
                <input type="number" name="jumlah_matras" required min="1" value="<?= e($editPaket['jumlah_matras'] ?? 1) ?>">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="aktif" <?= (($editPaket['status'] ?? 'aktif') === 'aktif') ? 'selected' : '' ?>>Aktif</option>
                    <option value="nonaktif" <?= (($editPaket['status'] ?? '') === 'nonaktif') ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </div>
            <div class="form-group">
                <label>Foto Paket</label>
                <input type="file" name="gambar" accept="image/jpeg,image/png,image/webp">
                <small style="color:var(--text-muted);">JPG/PNG/WEBP, maks 2MB. Kosongkan kalau tidak ganti foto.</small>
                <?php if (!empty($editPaket['gambar']) && file_exists(__DIR__ . '/../assets/img/' . $editPaket['gambar'])): ?>
                    <img src="../assets/img/<?= e($editPaket['gambar']) ?>" alt="Foto saat ini" class="foto-preview">
                <?php endif; ?>
            </div>
        </div>
        <div class="form-group" style="margin-top:14px;">
            <label>Fasilitas (pisahkan dengan tanda | )</label>
            <textarea name="fasilitas" rows="2" placeholder="1 Tenda|3 Matras|Area camp gratis|..." required><?= e($editPaket['fasilitas'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary"><?= $editPaket ? 'Update Paket' : '+ Tambah Paket' ?></button>
        <?php if ($editPaket): ?><a href="paket.php" class="btn btn-outline">Batal</a><?php endif; ?>
    </form>
</div>

<div class="card-panel">
    <h2>Daftar Paket</h2>
    <table>
        <thead>
            <tr><th>Kode</th><th>Nama</th><th>Harga</th><th>Stok</th><th>Maks Orang</th><th>Status</th><th class="no-print">Aksi</th></tr>
        </thead>
        <tbody>
            <?php foreach ($daftarPaket as $p): ?>
                <tr>
                    <td><?= e($p['kode']) ?></td>
                    <td><?= e($p['nama']) ?></td>
                    <td><?= formatRupiah($p['harga']) ?></td>
                    <td><?= (int)$p['stok'] === 0 ? '<span class="status-tag status-batal">Kosong</span>' : (int)$p['stok'] ?></td>
                    <td><?= (int)$p['max_orang'] ?></td>
                    <td><span class="status-tag <?= $p['status']==='aktif'?'status-lunas':'status-batal' ?>"><?= ucfirst($p['status']) ?></span></td>
                    <td class="no-print" style="white-space:nowrap;">
                        <a href="paket.php?edit=<?= (int)$p['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                        <a href="paket.php?hapus=<?= (int)$p['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus paket ini?')">Hapus</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
