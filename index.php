<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Beranda';

// Ambil data paket aktif
$stmtPaket = $pdo->query("SELECT * FROM paket WHERE status = 'aktif' ORDER BY harga ASC");
$daftarPaket = $stmtPaket->fetchAll();

// Ambil data item sewa aktif
$stmtItem = $pdo->query("SELECT * FROM item_sewa WHERE status = 'aktif' ORDER BY harga ASC");
$daftarItem = $stmtItem->fetchAll();

// Ikon sederhana untuk item sewa (berdasarkan nama)
function iconItem(string $nama): string
{
    $nama = mb_strtolower($nama);
    if (str_contains($nama, 'matras')) return '🛏️';
    if (str_contains($nama, 'sleeping')) return '🛌';
    if (str_contains($nama, 'lampu')) return '💡';
    if (str_contains($nama, 'kursi')) return '🪑';
    if (str_contains($nama, 'tripod')) return '📷';
    if (str_contains($nama, 'grill')) return '🔥';
    if (str_contains($nama, 'cooking') || str_contains($nama, 'kompor')) return '🍳';
    return '🎒';
}

// Foto produk untuk item sewa: pakai foto yang diupload admin (kolom gambar) kalau ada,
// fallback ke tebakan nama file lama supaya data awal tetap tampil fotonya.
function fotoItem(array $item): ?string
{
    if (!empty($item['gambar'])) {
        return $item['gambar'];
    }
    $nama = mb_strtolower($item['nama']);
    if (str_contains($nama, 'matras')) return 'matras.jpg';
    if (str_contains($nama, 'sleeping')) return 'sleeping-bag.jpg';
    if (str_contains($nama, 'lampu')) return 'lampu-tenda.jpg';
    if (str_contains($nama, 'kursi')) return 'kursi-set.jpg';
    if (str_contains($nama, 'tripod')) return 'tripod.jpg';
    if (str_contains($nama, 'cooking')) return 'cooking-set.jpg';
    if (str_contains($nama, 'kompor')) return 'kompor.jpg';
    return null;
}

require_once __DIR__ . '/includes/header.php';
?>

<header class="hero">
    <div class="container">
        <h1>Camping Nyaman di Menganti, Tanpa Ribet</h1>
        <p>Sewa tenda, matras, dan perlengkapan camping lengkap. Tinggal booking, alat siap dipasang,
           kamu tinggal menikmati suasana pantai & malam berbintang.</p>
        <div class="hero-badges">
            <span class="badge-pill">✔️ Bongkar Pasang Gratis</span>
            <span class="badge-pill">✔️ Area Camp Nyaman</span>
            <span class="badge-pill">✔️ Booking via WhatsApp</span>
        </div>
    </div>
</header>

<section class="section" id="paket">
    <div class="container">
        <h2 class="section-title">Paket Sewa Camping</h2>
        <p class="section-subtitle">Pilih paket sesuai jumlah rombongan & kebutuhanmu</p>

        <div class="paket-grid">
            <?php foreach ($daftarPaket as $p): ?>
                <?php
                    $fasilitas = array_filter(array_map('trim', explode('|', $p['fasilitas'])));
                    $isSpecial = ($p['kode'] === 'SPECIAL');
                ?>
                <div class="paket-card <?= $isSpecial ? 'special' : '' ?>">
                    <?php if ($isSpecial): ?><div class="paket-ribbon">FAVORIT</div><?php endif; ?>
                    <div class="paket-media">
                        <?php
                            $gambarFile = $p['gambar'] ?? '';
                            $gambarPath = __DIR__ . '/assets/img/' . $gambarFile;
                        ?>
                        <?php if ($gambarFile && file_exists($gambarPath)): ?>
                            <img src="assets/img/<?= e($gambarFile) ?>" alt="<?= e($p['nama']) ?>" loading="lazy">
                        <?php else: ?>
                            ⛺
                        <?php endif; ?>
                    </div>
                    <div class="paket-body">
                        <h3 class="paket-name"><?= e($p['nama']) ?></h3>
                        <div class="paket-price"><?= formatRupiah($p['harga']) ?> <span>/ malam</span></div>
                        <div class="paket-cap">👥 Maks <?= (int)$p['max_orang'] ?> orang</div>
                        <ul class="paket-fasilitas">
                            <?php foreach ($fasilitas as $f): ?>
                                <li><?= e($f) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <?php $stokP = (int) $p['stok']; ?>
                        <div class="stok-info <?= $stokP <= 0 ? 'stok-kosong' : ($stokP <= 3 ? 'stok-menipis' : '') ?>">
                            <?= $stokP <= 0 ? 'Stok kosong' : 'Tersedia ' . $stokP . ' paket' ?>
                        </div>
                        <?php if ($stokP <= 0): ?>
                            <button class="btn btn-primary btn-block" disabled>Stok kosong</button>
                        <?php else: ?>
                            <button class="btn btn-primary btn-block btn-tambah"
                                    data-tipe="paket" data-id="<?= (int)$p['id'] ?>" data-nama="<?= e($p['nama']) ?>">
                                + Tambah ke Keranjang
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" id="alat" style="background:var(--foam)">
    <div class="container">
        <h2 class="section-title">Sewa Alat Tambahan</h2>
        <p class="section-subtitle">Butuh alat satuan? Sewa terpisah sesuai kebutuhanmu</p>

        <div class="item-grid">
            <?php foreach ($daftarItem as $it): ?>
                <?php
                    $fotoFile = fotoItem($it);
                    $fotoPath = $fotoFile ? __DIR__ . '/assets/img/items/' . $fotoFile : null;
                    $stokI = (int) $it['stok'];
                ?>
                <div class="item-card">
                    <div class="stok-badge <?= $stokI <= 0 ? 'stok-habis' : ($stokI <= 3 ? 'stok-menipis' : '') ?>">
                        <?= $stokI <= 0 ? 'Habis' : 'Stok: ' . $stokI ?>
                    </div>
                    <div class="item-icon">
                        <?php if ($fotoFile && file_exists($fotoPath)): ?>
                            <img src="assets/img/items/<?= e($fotoFile) ?>" alt="<?= e($it['nama']) ?>" loading="lazy">
                        <?php else: ?>
                            <?= iconItem($it['nama']) ?>
                        <?php endif; ?>
                    </div>
                    <div class="item-name"><?= e($it['nama']) ?></div>
                    <div class="item-price"><?= formatRupiah($it['harga']) ?> <span>/ <?= e($it['satuan']) ?></span></div>
                    <?php if ($stokI <= 0): ?>
                        <button class="btn btn-outline btn-block btn-sm" disabled>Stok kosong</button>
                    <?php else: ?>
                        <button class="btn btn-outline btn-block btn-sm btn-tambah"
                                data-tipe="item_sewa" data-id="<?= (int)$it['id'] ?>" data-nama="<?= e($it['nama']) ?>">
                            + Tambah
                        </button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="info-section" id="lokasi">
    <div class="container">
        <h2 class="section-title">Lokasi & Sosial Media</h2>
        <p class="section-subtitle">Kunjungi lokasi kami atau lihat keseruan camping di Instagram</p>

        <div class="info-grid">
            <div class="info-card">
                <div class="info-card-header">📍 Lokasi Menganti Camp</div>
                <iframe src="<?= e(getPengaturan($pdo, 'embed_maps')) ?>" loading="lazy" allowfullscreen></iframe>
            </div>
            <div class="info-card">
                <div class="info-card-header">📸 Instagram Kami</div>
                <div class="ig-box">
                    <div class="ig-icon">📷</div>
                    <p>Lihat galeri suasana camping & testimoni pengunjung di Instagram resmi kami.</p>
                    <a class="btn btn-primary" href="<?= e(getPengaturan($pdo, 'link_instagram', '#')) ?>" target="_blank">
                        Kunjungi Instagram
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
