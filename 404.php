<?php
/* 
php halaman tidak ditemukan
Dipakai otomatis oleh Apache (lihat .htaccess) dan oleh product.php saat produk tidak ada.
*/
require_once __DIR__ . '/includes/functions.php';
http_response_code(404);

$pageTitle = 'Halaman tidak ditemukan';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5 text-center">
    <div class="rk-error-code rk-text-gradient">404</div>
    <h1 class="h3 fw-bold mt-2">Part yang kamu cari tidak ketemu</h1>
    <p class="text-body-secondary mx-auto" style="max-width:480px">
        Sepertinya halaman ini belum terpasang di motherboard. Mungkin alamatnya salah ketik, atau produknya sudah tidak dijual.
    </p>
    <form class="d-flex gap-2 mx-auto my-4" style="max-width:420px" action="<?= url('products.php') ?>" method="get" role="search">
        <input type="search" name="q" class="form-control" placeholder="Cari produk lain..." aria-label="Cari produk">
        <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i></button>
    </form>
    <a href="<?= url() ?>" class="btn btn-gradient px-4 me-2"><i class="bi bi-house me-1"></i>Ke beranda</a>
    <a href="<?= url('products.php') ?>" class="btn btn-outline-light px-4">Lihat semua produk</a>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
