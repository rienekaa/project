/**
 * Menganti Camp - main.js
 * Menangani tambah ke keranjang via AJAX (fetch API)
 */

document.addEventListener('DOMContentLoaded', function () {
    // Tombol "Tambah ke Keranjang" di halaman dashboard
    document.querySelectorAll('.btn-tambah').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const tipe = btn.dataset.tipe;
            const id = btn.dataset.id;
            const nama = btn.dataset.nama;

            btn.disabled = true;
            const originalText = btn.textContent;
            btn.textContent = 'Menambahkan...';

            fetch('ajax/tambah_keranjang.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'tipe=' + encodeURIComponent(tipe) + '&id=' + encodeURIComponent(id)
            })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    btn.disabled = false;
                    btn.textContent = originalText;
                    if (data.success) {
                        updateCartBadge(data.jumlah_keranjang);
                        showToast(nama + ' ditambahkan ke keranjang ✔️');
                    } else {
                        showToast(data.message || 'Gagal menambahkan item', true);
                    }
                })
                .catch(function () {
                    btn.disabled = false;
                    btn.textContent = originalText;
                    showToast('Terjadi kesalahan jaringan', true);
                });
        });
    });

    // Tombol qty +/- di halaman keranjang
    document.querySelectorAll('.qty-plus, .qty-minus').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = btn.dataset.id;
            const aksi = btn.classList.contains('qty-plus') ? 'tambah' : 'kurang';
            fetch('ajax/update_qty.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'id=' + encodeURIComponent(id) + '&aksi=' + aksi
            })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        showToast(data.message || 'Gagal mengubah jumlah', true);
                    }
                });
        });
    });

    // Tombol hapus item di keranjang
    document.querySelectorAll('.remove-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!confirm('Hapus item ini dari keranjang?')) return;
            const id = btn.dataset.id;
            fetch('ajax/hapus_keranjang.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'id=' + encodeURIComponent(id)
            })
                .then(function (res) { return res.json(); })
                .then(function () { window.location.reload(); });
        });
    });
});

function updateCartBadge(jumlah) {
    let badge = document.getElementById('cartBadge');
    const cartBtn = document.querySelector('.cart-btn');
    if (!badge && cartBtn) {
        badge = document.createElement('span');
        badge.className = 'cart-badge';
        badge.id = 'cartBadge';
        cartBtn.appendChild(badge);
    }
    if (badge) badge.textContent = jumlah;
}

function showToast(message, isError) {
    let toast = document.getElementById('mc-toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'mc-toast';
        toast.style.position = 'fixed';
        toast.style.left = '50%';
        toast.style.bottom = '90px';
        toast.style.transform = 'translateX(-50%)';
        toast.style.padding = '12px 20px';
        toast.style.borderRadius = '30px';
        toast.style.color = '#fff';
        toast.style.fontSize = '14px';
        toast.style.fontWeight = '600';
        toast.style.zIndex = '999';
        toast.style.boxShadow = '0 6px 18px rgba(0,0,0,0.25)';
        toast.style.transition = 'opacity .3s';
        document.body.appendChild(toast);
    }
    toast.style.background = isError ? '#C0392B' : '#1B7A8C';
    toast.textContent = message;
    toast.style.opacity = '1';
    clearTimeout(window.__mcToastTimeout);
    window.__mcToastTimeout = setTimeout(function () {
        toast.style.opacity = '0';
    }, 2200);
}
