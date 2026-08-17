<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Pembayaran';

// ==== Datang dari form keranjang.php (POST) -> validasi lalu simpan draft ke session ====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaPelanggan  = trim($_POST['nama_pelanggan'] ?? '');
    $noWhatsapp     = trim($_POST['no_whatsapp'] ?? '');
    $tanggalSewa    = $_POST['tanggal_sewa'] ?? '';
    $tanggalKembali = $_POST['tanggal_kembali'] ?? '';
    $catatan        = trim($_POST['catatan'] ?? '');

    $items = getIsiKeranjang($pdo);

    if (empty($items)) {
        $_SESSION['checkout_error'] = 'Keranjang kosong, silakan pilih paket/alat terlebih dahulu.';
        redirect('keranjang.php');
    }
    if ($namaPelanggan === '' || $noWhatsapp === '' || $tanggalSewa === '' || $tanggalKembali === '') {
        $_SESSION['checkout_error'] = 'Mohon lengkapi seluruh data pemesanan.';
        redirect('keranjang.php');
    }
    if (strtotime($tanggalKembali) < strtotime($tanggalSewa)) {
        $_SESSION['checkout_error'] = 'Tanggal kembali tidak boleh sebelum tanggal sewa.';
        redirect('keranjang.php');
    }

    $stokError = cekStokKeranjang($items);
    if (!empty($stokError)) {
        $_SESSION['checkout_error'] = implode(' ', $stokError);
        redirect('keranjang.php');
    }

    simpanCheckoutDraft([
        'nama_pelanggan'  => $namaPelanggan,
        'no_whatsapp'     => $noWhatsapp,
        'tanggal_sewa'    => $tanggalSewa,
        'tanggal_kembali' => $tanggalKembali,
        'catatan'         => $catatan,
    ]);

    redirect('pembayaran.php');
}

// ==== Akses langsung (GET) -> ambil draft dari session ====
$draft = getCheckoutDraft();
$items = getIsiKeranjang($pdo);

if (!$draft || empty($items)) {
    redirect('keranjang.php');
}

$stokError = cekStokKeranjang($items);
if (!empty($stokError)) {
    $_SESSION['checkout_error'] = implode(' ', $stokError);
    hapusCheckoutDraft();
    redirect('keranjang.php');
}

$total = getTotalKeranjang($pdo);
$infoTransfer = getPengaturan($pdo, 'info_transfer', '-');
$infoQris     = getPengaturan($pdo, 'info_qris', '-');
$gambarQris   = getPengaturan($pdo, 'gambar_qris', 'qris/qris-default.png');

require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <h2 class="section-title">Pembayaran</h2>
        <p class="section-subtitle">Pilih metode pembayaran, lalu kirim pesanan ke Admin lewat WhatsApp</p>

        <div class="cart-wrap">
            <div class="cart-list">
                <?php foreach ($items as $it): ?>
                    <div class="cart-item">
                        <div>
                            <div class="cart-item-name">
                                <?= e($it['nama_item']) ?>
                                <span class="cart-item-type"><?= $it['tipe_item'] === 'paket' ? 'Paket' : 'Alat Sewa' ?></span>
                            </div>
                            <div class="cart-item-price"><?= formatRupiah($it['harga']) ?> &times; <?= (int)$it['qty'] ?> = <strong><?= formatRupiah($it['harga'] * $it['qty']) ?></strong></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="cart-summary">
                <h3>Ringkasan Pemesan</h3>
                <div class="summary-row"><span>Nama</span><span><?= e($draft['nama_pelanggan']) ?></span></div>
                <div class="summary-row"><span>WhatsApp</span><span><?= e($draft['no_whatsapp']) ?></span></div>
                <div class="summary-row"><span>Tanggal Sewa</span><span><?= date('d/m/Y', strtotime($draft['tanggal_sewa'])) ?></span></div>
                <div class="summary-row"><span>Tanggal Kembali</span><span><?= date('d/m/Y', strtotime($draft['tanggal_kembali'])) ?></span></div>
                <div class="summary-row summary-total"><span>Total Harga</span><span><?= formatRupiah($total) ?></span></div>

                <form action="proses_checkout.php" method="POST" enctype="multipart/form-data" style="margin-top:18px;">
                    <div class="form-group">
                        <label>Metode Pembayaran</label>
                        <div class="metode-bayar-list">
                            <label class="metode-bayar-opsi">
                                <input type="radio" name="metode_pembayaran" value="cash" checked>
                                <span>💵 Cash di lokasi</span>
                            </label>
                            <label class="metode-bayar-opsi">
                                <input type="radio" name="metode_pembayaran" value="transfer">
                                <span>🏦 Transfer Bank</span>
                            </label>
                            <label class="metode-bayar-opsi">
                                <input type="radio" name="metode_pembayaran" value="qris">
                                <span>📱 QRIS</span>
                            </label>
                        </div>
                    </div>

                    <div class="metode-bayar-info" data-untuk="cash">
                        Bayar langsung ke admin saat pengambilan alat / check-in lokasi camp.
                    </div>
                    <div class="metode-bayar-info" data-untuk="transfer" style="display:none;">
                        <?= e($infoTransfer) ?>
                        <div class="form-group" style="margin-top:12px; margin-bottom:0;">
                            <label>Upload Bukti Transfer</label>
                            <input type="file" name="bukti_transfer" id="buktiTransferInput" accept="image/jpeg,image/png,image/webp">
                            <small style="display:block; margin-top:4px; color:var(--text-muted);">Setelah transfer, foto/screenshot bukti pembayaran wajib diupload di sini. Format JPG/PNG/WEBP, maks 2MB.</small>
                        </div>
                    </div>
                    <div class="metode-bayar-info" data-untuk="qris" style="display:none;">
                        <img src="assets/img/<?= e($gambarQris) ?>" alt="QRIS Menganti Camp" class="qris-image">
                        <div style="margin-top:8px;"><?= e($infoQris) ?></div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block" style="margin-top:16px;">Pesan via WhatsApp 💬</button>
                    <a href="keranjang.php" class="btn btn-outline btn-block" style="margin-top:10px;">← Kembali ke Keranjang</a>
                </form>
            </div>
        </div>
    </div>
</section>

<script>
document.querySelectorAll('input[name="metode_pembayaran"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
        document.querySelectorAll('.metode-bayar-info').forEach(function (panel) {
            panel.style.display = (panel.dataset.untuk === radio.value) ? 'block' : 'none';
        });
        var buktiInput = document.getElementById('buktiTransferInput');
        if (buktiInput) {
            buktiInput.required = (radio.value === 'transfer');
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
