<?php
$noWa = getPengaturan($pdo, 'nomor_whatsapp', '6281234567890');
$pesanDefault = rawurlencode('Halo Menganti Camp, saya mau tanya-tanya tentang sewa alat camping.');
?>

<footer class="site-footer">
    <div class="container">
        <p>&copy; <?= date('Y') ?> Menganti Camp — Sewa alat camping nyaman & terpercaya.</p>
        <p>Ikuti kami di <a href="<?= e(getPengaturan($pdo, 'link_instagram', '#')) ?>" target="_blank">Instagram</a> |
           Chat kami di <a href="https://wa.me/<?= e($noWa) ?>?text=<?= $pesanDefault ?>" target="_blank">WhatsApp</a></p>
    </div>
</footer>

<a class="wa-float" href="https://wa.me/<?= e($noWa) ?>?text=<?= $pesanDefault ?>" target="_blank" title="Chat via WhatsApp">💬</a>

<script src="js/main.js"></script>
</body>
</html>
