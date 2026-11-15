<?php
/* 
 config/config.php  semua konfigurasi global untuk aplikasi pcstore
*/

// Database (default XAMPP: user "root", password kosong)
define('DB_HOST', 'localhost');
define('DB_NAME', 'pcstore');
define('DB_USER', 'root');
define('DB_PASS', '');

// Identitas toko 
define('SITE_NAME',    'RakitKu');
define('SITE_TAGLINE', 'Part PC original, rakit sesukamu');
define('SITE_EMAIL',   'halo@rakitku.test');
define('SITE_PHONE',   '0812-0000-0000');
define('SITE_ADDRESS', 'Jl. Slamet Riyadi No. 1, Surakarta, Jawa Tengah');

// URL dasar 
// Jika folder project  bernama "pcstore" di htdocs, biarkan '/pcstore'.
// Jika  mengganti nama foldernya, ubah di sini (tanpa garis miring di akhir).
define('BASE_URL', '/pcstore');

// Katalog 
define('PER_PAGE', 12);                 // jumlah produk per halaman di products.php

// Ongkir & pembayaran
define('FREE_SHIPPING_MIN', 5000000);   // belanja >= nilai ini, ongkir gratis (kecuali ambil di toko = selalu gratis)

// 'kode' => ['label' => ..., 'cost' => ...]
define('COURIERS', [
    'jne'    => ['label' => 'JNE Reguler (2-3 hari)',     'cost' => 25000],
    'jnt'    => ['label' => 'J&T Express (2-3 hari)',     'cost' => 22000],
    'sicepat'=> ['label' => 'SiCepat BEST (1-2 hari)',    'cost' => 28000],
    'pickup' => ['label' => 'Ambil di toko (gratis)',     'cost' => 0],
]);

define('PAYMENTS', [
    'bca'      => ['label' => 'Transfer Bank BCA',        'icon' => 'bi-bank'],
    'mandiri'  => ['label' => 'Transfer Bank Mandiri',    'icon' => 'bi-bank2'],
    'qris'     => ['label' => 'QRIS (semua e-wallet)',    'icon' => 'bi-qr-code'],
    'cod'      => ['label' => 'Bayar di tempat (COD)',    'icon' => 'bi-cash-coin'],
]);

// Nomor rekening / keterangan yang tampil setelah pesanan dibuat
define('PAYMENT_ACCOUNTS', [
    'bca'     => 'BCA 123 456 7890 a.n. RakitKu',
    'mandiri' => 'Mandiri 987 000 111 222 a.n. RakitKu',
    'qris'    => 'Scan QRIS yang dikirim admin lewat WhatsApp',
    'cod'     => 'Bayar tunai ke kurir saat barang tiba',
]);

// Paket rakitan siap pakai (tampil di beranda) 
// 'ids' = ID produk dari tabel products. Harga dihitung otomatis dari database.
// Tombol "Pakai paket ini" membuka builder.php dengan part terisi.
define('PRESETS', [
    'entry' => [
        'name' => 'Entry Gaming',
        'desc' => 'Main game esports dan AAA ringan di 1080p.',
        'icon' => 'bi-controller',
        'ids'  => [5, 13, 18, 23, 31, 35, 40, 44],
    ],
    'gaming' => [
        'name' => 'Gaming 1080p',
        'desc' => 'Setelan tinggi di hampir semua game 1080p.',
        'icon' => 'bi-joystick',
        'ids'  => [1, 10, 18, 24, 31, 36, 43, 44],
    ],
    'creator' => [
        'name' => 'Editing & Streaming',
        'desc' => 'Kuat untuk render video dan siaran langsung.',
        'icon' => 'bi-camera-reels',
        'ids'  => [3, 11, 21, 25, 32, 38, 41, 45],
    ],
    'highend' => [
        'name' => 'High-End 1440p',
        'desc' => 'Gaming QHD tanpa kompromi dan multitasking berat.',
        'icon' => 'bi-lightning-charge',
        'ids'  => [4, 12, 22, 26, 33, 39, 42, 47],
    ],
]);

// Zona waktu
date_default_timezone_set('Asia/Jakarta');
