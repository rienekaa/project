<?php
/**
 * Konfigurasi Database & Sesi Global
 * Menganti Camp
 *
 * Sesuaikan DB_HOST, DB_NAME, DB_USER, DB_PASS dengan environment Anda
 * setelah meng-import file database/menganti_camp.sql
 */

// ==== KONFIGURASI DATABASE ====
define('DB_HOST', 'localhost');
define('DB_NAME', 'menganti_camp');
define('DB_USER', 'root');
define('DB_PASS', '');

// ==== KONEKSI PDO ====
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Koneksi database gagal. Pastikan database sudah diimport & konfigurasi di includes/config.php sudah benar. (' . $e->getMessage() . ')');
}

// ==== SESSION ====
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Session ID untuk keranjang pengunjung (tanpa login)
if (empty($_SESSION['cart_session_id'])) {
    $_SESSION['cart_session_id'] = bin2hex(random_bytes(16));
}

define('CART_SESSION_ID', $_SESSION['cart_session_id']);

// ==== ZONA WAKTU ====
date_default_timezone_set('Asia/Jakarta');
