<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Keranjang';
$items = getIsiKeranjang($pdo);
$total = getTotalKeranjang($pdo);

$errorMsg = $_SESSION['checkout_error'] ?? null;
unset($_SESSION['checkout_error']);

require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <h2 class="section-title">Keranjang Sewa</h2>
        <p class="section-subtitle">Periksa kembali pilihanmu sebelum melakukan pemesanan</p>

        <?php if ($errorMsg): ?>
            <div class="alert alert-error"><?= e($errorMsg) ?></div>
        <?php endif; ?>

        <?php if (empty($items)): ?>
            <div class="empty-cart">
                <div class="icon">🛒</div>
                <h3>Keranjang masih kosong</h3>
                <p>Yuk pilih paket atau alat sewa dulu di halaman utama.</p>
                <a href="index.php" class="btn btn-primary">Lihat Paket</a>
            </div>
        <?php else: ?>
            <div class="cart-wrap">
                <div class="cart-list">
                    <?php foreach ($items as $it): ?>
                        <div class="cart-item">
                            <div>
                                <div class="cart-item-name">
                                    <?= e($it['nama_item']) ?>
                                    <span class="cart-item-type"><?= $it['tipe_item'] === 'paket' ? 'Paket' : 'Alat Sewa' ?></span>
                                </div>
                                <div class="cart-item-price"><?= formatRupiah($it['harga']) ?> / malam &times; <?= (int)$it['qty'] ?> = <strong><?= formatRupiah($it['harga'] * $it['qty']) ?></strong></div>
                                <?php if ((int) $it['qty'] > (int) $it['stok']): ?>
                                    <div class="stok-info stok-kosong">⚠️ Stok tersisa <?= (int) $it['stok'] ?>, kurangi jumlah sebelum checkout.</div>
                                <?php endif; ?>
                            </div>
                            <div style="display:flex; align-items:center; gap:14px;">
                                <div class="qty-control">
                                    <button type="button" class="qty-minus" data-id="<?= (int)$it['id'] ?>">-</button>
                                    <span><?= (int)$it['qty'] ?></span>
                                    <button type="button" class="qty-plus" data-id="<?= (int)$it['id'] ?>">+</button>
                                </div>
                                <button type="button" class="remove-btn" data-id="<?= (int)$it['id'] ?>" title="Hapus">🗑️</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="cart-summary">
                    <h3>Ringkasan & Data Pemesan</h3>
                    <div class="summary-row"><span>Total Item</span><span><?= count($items) ?> jenis</span></div>
                    <div class="summary-row summary-total"><span>Total Harga</span><span><?= formatRupiah($total) ?></span></div>

                    <form action="pembayaran.php" method="POST" style="margin-top:18px;">
                        <div class="form-group">
                            <label>Nama Lengkap</label>
                            <input type="text" name="nama_pelanggan" required placeholder="Nama kamu" value="<?= e($_SESSION['checkout_draft']['nama_pelanggan'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Nomor WhatsApp</label>
                            <input type="text" name="no_whatsapp" required placeholder="08xxxxxxxxxx" value="<?= e($_SESSION['checkout_draft']['no_whatsapp'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Tanggal Sewa</label>
                            <input type="date" name="tanggal_sewa" required min="<?= date('Y-m-d') ?>" value="<?= e($_SESSION['checkout_draft']['tanggal_sewa'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Tanggal Kembali</label>
                            <input type="date" name="tanggal_kembali" required min="<?= date('Y-m-d') ?>" value="<?= e($_SESSION['checkout_draft']['tanggal_kembali'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Catatan (opsional)</label>
                            <textarea name="catatan" rows="2" placeholder="Contoh: titik lokasi camp, permintaan khusus, dll"><?= e($_SESSION['checkout_draft']['catatan'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Lanjut ke Pembayaran →</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
