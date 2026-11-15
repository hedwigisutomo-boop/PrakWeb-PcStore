<?php
/* 
includes/header.php bagian atas SEMUA halaman (head, navbar, pembuka <main>).

Cara pakai di tiap halaman:
  require_once __DIR__ . '/includes/functions.php';
  $pageTitle = 'Judul Halaman';        // opsional: judul tab browser
  $pageDesc  = 'Deskripsi singkat';    // opsional: meta description
  include __DIR__ . '/includes/header.php';
  ... isi halaman ...
  include __DIR__ . '/includes/footer.php';
*/
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? SITE_TAGLINE;
$pageDesc  = $pageDesc  ?? SITE_NAME . ' - toko part PC original: processor, motherboard, RAM, VGA, dan PC Builder otomatis cek kompatibilitas.';
$navCats   = get_categories();
$me        = current_user();
$curFile   = basename($_SERVER['SCRIPT_NAME']);

/* Beri class "active" pada menu jika halaman sekarang ada di daftar. */
function nav_active(array $files): string
{
    global $curFile;
    return in_array($curFile, $files, true) ? ' active' : '';
}

$cssVer = @filemtime(__DIR__ . '/../assets/css/style.css') ?: 1;
?>
<!doctype html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(SITE_NAME) ?></title>
    <meta name="description" content="<?= e($pageDesc) ?>">
    <meta name="theme-color" content="#0a0e1a">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="base-url" content="<?= e(BASE_URL) ?>">

    <!-- Bootstrap 5.3 + Bootstrap Icons + font (CDN; butuh internet) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- CSS kustom kita (angka ?v= membuat browser memuat ulang saat file diubah) -->
    <link href="<?= url('assets/css/style.css') ?>?v=<?= $cssVer ?>" rel="stylesheet">

    <!-- Skeleton loading: class js-loading dicopot oleh app.js saat halaman selesai dimuat.
         Baris setTimeout = pengaman, kalau ada error skeleton tetap hilang setelah 4 detik. -->
    <script>
        document.documentElement.classList.add('js-loading');
        setTimeout(function () { document.documentElement.classList.remove('js-loading'); }, 4000);
    </script>
</head>
<body>

<?php if (FREE_SHIPPING_MIN > 0): ?>
    <div class="rk-topbar"><i class="bi bi-truck me-1"></i> Gratis ongkir untuk belanja mulai <?= rupiah(FREE_SHIPPING_MIN) ?></div>
<?php endif; ?>

<nav class="navbar navbar-expand-lg sticky-top rk-nav" id="mainNavbar">
    <div class="container">
        <a class="rk-brand me-lg-4" href="<?= url() ?>"><i class="bi bi-cpu-fill me-1"></i><?= e(SITE_NAME) ?></a>

        <!-- Kanan: keranjang, akun, tombol menu (tampil juga di HP) -->
        <div class="d-flex align-items-center gap-2 order-lg-3">
            <a href="<?= url('cart.php') ?>" class="rk-icon-btn" aria-label="Keranjang">
                <i class="bi bi-cart3"></i>
                <span class="rk-cart-badge" id="cartBadge" data-count="<?= cart_count() ?>"><?= cart_count() ?></span>
            </a>
            <?php if ($me): ?>
                <div class="dropdown">
                    <button class="btn btn-outline-light d-flex align-items-center gap-2 px-3" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle"></i>
                        <span class="d-none d-md-inline"><?= e(explode(' ', $me['name'])[0]) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="<?= url('profile.php') ?>"><i class="bi bi-person me-2"></i>Profil saya</a></li>
                        <li><a class="dropdown-item" href="<?= url('profile.php?tab=orders') ?>"><i class="bi bi-receipt me-2"></i>Pesanan saya</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= url('logout.php?t=' . urlencode(csrf_token())) ?>"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
                    </ul>
                </div>
            <?php else: ?>
                <a href="<?= url('login.php') ?>" class="btn btn-primary px-3"><i class="bi bi-box-arrow-in-right me-1"></i><span class="d-none d-sm-inline">Masuk</span></a>
            <?php endif; ?>
            <button class="navbar-toggler border-0 px-2" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Buka menu">
                <i class="bi bi-list fs-2"></i>
            </button>
        </div>

        <!-- Menu & pencarian -->
        <div class="collapse navbar-collapse order-lg-2" id="mainNav">
            <ul class="navbar-nav me-lg-auto my-3 my-lg-0">
                <li class="nav-item"><a class="nav-link<?= nav_active(['index.php']) ?>" href="<?= url() ?>">Beranda</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle<?= nav_active(['products.php', 'product.php', 'compare.php']) ?>" href="#" data-bs-toggle="dropdown">Produk</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= url('products.php') ?>">Semua produk</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <?php foreach ($navCats as $c): ?>
                            <li><a class="dropdown-item" href="<?= url('products.php?category=' . urlencode($c['slug'])) ?>">
                                <i class="bi <?= category_icon($c['slug']) ?> me-2"></i><?= e($c['name']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <li class="nav-item"><a class="nav-link<?= nav_active(['builder.php']) ?>" href="<?= url('builder.php') ?>"><i class="bi bi-tools me-1"></i>PC Builder</a></li>
                <li class="nav-item"><a class="nav-link<?= nav_active(['about.php']) ?>" href="<?= url('about.php') ?>">Tentang</a></li>
                <li class="nav-item"><a class="nav-link<?= nav_active(['contact.php']) ?>" href="<?= url('contact.php') ?>">Kontak</a></li>
            </ul>
            <form class="rk-search input-group mb-3 mb-lg-0" action="<?= url('products.php') ?>" method="get" role="search">
                <input type="search" name="q" class="form-control" placeholder="Cari part, mis. RTX 4060" value="<?= e($_GET['q'] ?? '') ?>" aria-label="Cari produk">
                <button class="btn btn-primary" type="submit" aria-label="Cari"><i class="bi bi-search"></i></button>
            </form>
        </div>
    </div>
</nav>

<?php $__flash = flash_render(); if ($__flash): ?>
    <div class="container pt-3"><?= $__flash ?></div>
<?php endif; ?>

<main id="main">
