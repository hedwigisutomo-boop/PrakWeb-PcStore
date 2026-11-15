<?php
/* 
index.php beranda
Urutan bagian: hero -> keunggulan -> kategori -> terlaris -> paket rakitan -> terbaru -> ajakan PC Builder.
Tiap bagian dipisah komentar "BAGIAN n" supaya mudah dicari / dihapus / dipindah urutannya.
*/
require_once __DIR__ . '/includes/functions.php';

$pageTitle = SITE_TAGLINE;

// Data dari database
$categories = db()->query(
    'SELECT c.*, COUNT(p.id) AS total FROM categories c LEFT JOIN products p ON p.category_id = c.id GROUP BY c.id ORDER BY c.sort'
)->fetchAll();
$bestSellers = db()->query(PRODUCT_SELECT . ' WHERE p.is_bestseller = 1 ORDER BY p.id DESC LIMIT 8')->fetchAll();
$newest      = db()->query(PRODUCT_SELECT . ' WHERE p.is_new = 1 ORDER BY p.id DESC LIMIT 4')->fetchAll();
$maxDiscount = (int) db()->query('SELECT MAX(discount_percent) FROM products')->fetchColumn();

include __DIR__ . '/includes/header.php';
?>

<!-- Hero (carousel Bootstrap). Salin satu .carousel-item untuk menambah slide -->
<section class="container pt-4 rk-hero">
    <div id="heroCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="6000">
        <div class="carousel-indicators">
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
        </div>
        <div class="carousel-inner">
            <div class="carousel-item active">
                <div class="rk-slide rk-slide--1">
                    <i class="bi bi-cpu rk-slide__icon"></i>
                    <div class="position-relative">
                        <span class="rk-eyebrow mb-3">PC Builder</span>
                        <h1 class="mt-3 mb-3">Rakit PC impianmu,<br><span class="rk-text-gradient">tanpa takut salah part.</span></h1>
                        <p class="mb-4">Pilih part satu per satu dan biarkan sistem mengecek socket, tipe RAM, dan kebutuhan daya PSU secara otomatis.</p>
                        <a href="<?= url('builder.php') ?>" class="btn btn-gradient btn-lg px-4 me-2 mb-2"><i class="bi bi-tools me-2"></i>Mulai merakit</a>
                        <a href="<?= url('products.php') ?>" class="btn btn-outline-light btn-lg px-4 mb-2">Lihat produk</a>
                    </div>
                </div>
            </div>
            <div class="carousel-item">
                <div class="rk-slide rk-slide--2">
                    <i class="bi bi-gpu-card rk-slide__icon"></i>
                    <div class="position-relative">
                        <span class="rk-eyebrow mb-3">Promo</span>
                        <h1 class="mt-3 mb-3">Diskon hingga <span class="rk-text-gradient"><?= $maxDiscount ?>%</span><br>untuk part pilihan.</h1>
                        <p class="mb-4">Dapatkan harga terbaik untuk processor, VGA, RAM, dan SSD. Stok terbatas, selagi masih ada.</p>
                        <a href="<?= url('products.php?sort=discount') ?>" class="btn btn-gradient btn-lg px-4"><i class="bi bi-percent me-2"></i>Lihat promo</a>
                    </div>
                </div>
            </div>
            <div class="carousel-item">
                <div class="rk-slide rk-slide--3">
                    <i class="bi bi-pc-display rk-slide__icon"></i>
                    <div class="position-relative">
                        <span class="rk-eyebrow mb-3">Paket rakitan</span>
                        <h1 class="mt-3 mb-3">Bingung memilih?<br><span class="rk-text-gradient">Pakai paket siap rakit.</span></h1>
                        <p class="mb-4">Kombinasi part yang sudah dicek kompatibel, dari entry gaming sampai high-end 1440p.</p>
                        <a href="#paket" class="btn btn-gradient btn-lg px-4"><i class="bi bi-box-seam me-2"></i>Lihat paket</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- keunggulan toko -->
<section class="container mt-4">
    <div class="rk-trust">
        <div class="row g-0 row-cols-2 row-cols-lg-4">
            <div class="col"><div class="rk-trust__item"><i class="bi bi-patch-check"></i><div><b>100% Original</b><small>Garansi resmi distributor</small></div></div></div>
            <div class="col"><div class="rk-trust__item"><i class="bi bi-truck"></i><div><b>Pengiriman aman</b><small>Packing bubble + kayu</small></div></div></div>
            <div class="col"><div class="rk-trust__item"><i class="bi bi-shield-check"></i><div><b>Cek kompatibilitas</b><small>Otomatis di PC Builder</small></div></div></div>
            <div class="col"><div class="rk-trust__item"><i class="bi bi-headset"></i><div><b>Konsultasi gratis</b><small>Bantu pilih part</small></div></div></div>
        </div>
    </div>
</section>

<!-- kategori -->
<section class="container rk-section">
    <div class="rk-section__head">
        <div><h2 class="rk-section__title">Belanja per kategori</h2><p class="rk-section__sub">Semua yang kamu butuhkan untuk merakit PC.</p></div>
    </div>
    <div class="row g-3 row-cols-2 row-cols-sm-3 row-cols-lg-5">
        <?php foreach ($categories as $c): ?>
            <div class="col">
                <a href="<?= url('products.php?category=' . urlencode($c['slug'])) ?>" class="rk-card rk-cat">
                    <span class="rk-cat__icon"><i class="bi <?= category_icon($c['slug']) ?>"></i></span>
                    <b><?= e($c['name']) ?></b>
                    <small><?= (int) $c['total'] ?> produk</small>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- produk terlaris -->
<section class="container rk-section">
    <div class="rk-section__head">
        <div><h2 class="rk-section__title"><i class="bi bi-fire text-warning me-2"></i>Produk terlaris</h2><p class="rk-section__sub">Paling sering dibeli pelanggan kami.</p></div>
        <a href="<?= url('products.php?sort=best') ?>" class="btn btn-outline-light btn-sm">Lihat semua <i class="bi bi-arrow-right ms-1"></i></a>
    </div>
    <div class="row g-3 rk-skel-wrap"><?= skeleton_cards(4) ?></div>
    <div class="row g-3 rk-grid-real">
        <?php foreach ($bestSellers as $p) { echo render_product_card($p); } ?>
    </div>
</section>

<!-- paket rakitan (isi paket diatur di config/config.php -> PRESETS) -->
<section class="container rk-section" id="paket">
    <div class="rk-section__head">
        <div><h2 class="rk-section__title"><i class="bi bi-box-seam text-info me-2"></i>Paket rakitan siap pakai</h2><p class="rk-section__sub">Kombinasi part yang sudah dicek kompatibel. Bisa langsung dibeli atau diubah di PC Builder.</p></div>
    </div>
    <div class="row g-3">
        <?php foreach (PRESETS as $preset):
            $parts = get_products_by_ids($preset['ids']);
            $total = 0;
            $names = [];
            foreach ($preset['ids'] as $id) {
                if (isset($parts[$id])) {
                    $total += final_price($parts[$id]);
                    $names[] = $parts[$id];
                }
            }
            $idList = implode(',', $preset['ids']);
        ?>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="rk-card rk-bundle">
                    <div class="d-flex align-items-center gap-3">
                        <span class="rk-bundle__icon"><i class="bi <?= e($preset['icon']) ?>"></i></span>
                        <div><h3 class="h6 mb-0 fw-bold"><?= e($preset['name']) ?></h3><small class="text-body-secondary"><?= e($preset['desc']) ?></small></div>
                    </div>
                    <ul>
                        <?php foreach ($names as $part): ?>
                            <li><i class="bi <?= category_icon($part['cat_slug']) ?>"></i><span class="text-truncate"><?= e($part['name']) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="mt-auto">
                        <small class="text-body-secondary">Total paket</small>
                        <div class="rk-price mb-3" style="font-size:1.35rem"><?= rupiah($total) ?></div>
                        <button type="button" class="btn btn-primary w-100 mb-2 js-add-bundle" data-ids="<?= e($idList) ?>"><i class="bi bi-cart-plus me-1"></i>Tambah paket ke keranjang</button>
                        <a href="<?= url('builder.php?parts=' . $idList) ?>" class="btn btn-outline-light w-100"><i class="bi bi-sliders me-1"></i>Edit di PC Builder</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- produk baru -->
<?php if ($newest): ?>
<section class="container rk-section">
    <div class="rk-section__head">
        <div><h2 class="rk-section__title"><i class="bi bi-stars text-success me-2"></i>Baru datang</h2><p class="rk-section__sub">Stok terbaru di toko kami.</p></div>
        <a href="<?= url('products.php?sort=new') ?>" class="btn btn-outline-light btn-sm">Lihat semua <i class="bi bi-arrow-right ms-1"></i></a>
    </div>
    <div class="row g-3 rk-skel-wrap"><?= skeleton_cards(4) ?></div>
    <div class="row g-3 rk-grid-real">
        <?php foreach ($newest as $p) { echo render_product_card($p); } ?>
    </div>
</section>
<?php endif; ?>

<!-- ajakan PC builder -->
<section class="container rk-section">
    <div class="rk-cta text-center">
        <h2 class="fw-bold mb-2">Siap merakit PC sendiri?</h2>
        <p class="text-body-secondary mb-4 mx-auto" style="max-width:560px">Pilih part, lihat total harga, dan pastikan semuanya cocok sebelum checkout.</p>
        <a href="<?= url('builder.php') ?>" class="btn btn-gradient btn-lg px-5"><i class="bi bi-tools me-2"></i>Buka PC Builder</a>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
