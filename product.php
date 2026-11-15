<?php
/* 
product.php DETAIL PRODUK  (dibuka lewat product.php?slug=nama-produk)
*/
require_once __DIR__ . '/includes/functions.php';

$product = get_product_by_slug(trim($_GET['slug'] ?? ''));
if (!$product) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$p       = $product;
$final   = final_price($p);
$stock   = (int) $p['stock'];
$images  = product_images($p);
$specs   = json_decode((string) $p['specs'], true) ?: [];
$saving  = $p['price'] - $final;

// Produk terkait: kategori sama, selain produk ini
$st = db()->prepare(PRODUCT_SELECT . ' WHERE p.category_id = ? AND p.id <> ? ORDER BY p.is_bestseller DESC, p.id DESC LIMIT 4');
$st->execute([$p['category_id'], $p['id']]);
$related = $st->fetchAll();

// Info kompatibilitas yang tampil sebagai chip (hanya kolom yang terisi)
$compat = [];
if ($p['socket'])   { $compat[] = ['bi-cpu', 'Socket ' . $p['socket']]; }
if ($p['ram_type']) { $compat[] = ['bi-memory', 'Memori ' . $p['ram_type']]; }
if ($p['wattage'])  { $compat[] = ['bi-plug', 'Daya ' . $p['wattage'] . ' W']; }
if ($p['tdp'])      { $compat[] = ['bi-thermometer-half', 'TDP ' . $p['tdp'] . ' W']; }

$pageTitle = $p['name'];
$pageDesc  = mb_substr(strip_tags($p['description']), 0, 150);
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= url() ?>">Beranda</a></li>
            <li class="breadcrumb-item"><a href="<?= url('products.php?category=' . urlencode($p['cat_slug'])) ?>"><?= e($p['cat_name']) ?></a></li>
            <li class="breadcrumb-item active text-truncate" style="max-width:260px"><?= e($p['name']) ?></li>
        </ol>
    </nav>

    <div class="row g-4 g-lg-5">
        <!-- ===== GALERI ===== -->
        <div class="col-lg-6">
            <div class="rk-gallery__main">
                <div class="rk-badges"><?= product_badges($p) ?></div>
                <?php if ($images): ?>
                    <img id="mainImg" src="<?= e($images[0]) ?>" alt="<?= e($p['name']) ?>">
                <?php else: ?>
                    <?= product_img($p) ?>
                <?php endif; ?>
            </div>
            <?php if (count($images) > 1): ?>
                <div class="d-flex gap-2 mt-3 flex-wrap">
                    <?php foreach ($images as $i => $src): ?>
                        <button type="button" class="rk-thumb js-thumb <?= $i === 0 ? 'active' : '' ?>" data-src="<?= e($src) ?>" aria-label="Gambar <?= $i + 1 ?>"><img src="<?= e($src) ?>" alt=""></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- ===== INFO & TOMBOL BELI ===== -->
        <div class="col-lg-6">
            <div class="rk-product__brand"><?= e($p['brand']) ?></div>
            <h1 class="h2 fw-bold my-2"><?= e($p['name']) ?></h1>

            <div class="mb-3">
                <?php if ((int) $p['discount_percent'] > 0): ?>
                    <div><span class="rk-price-old fs-6"><?= rupiah($p['price']) ?></span>
                        <span class="badge text-bg-danger ms-1">Hemat <?= rupiah($saving) ?></span></div>
                <?php endif; ?>
                <div class="rk-price rk-price--lg"><?= rupiah($final) ?></div>
            </div>

            <p class="mb-3">
                <?php if ($stock <= 0): ?>
                    <span class="badge text-bg-secondary"><i class="bi bi-x-circle me-1"></i>Stok habis</span>
                <?php elseif ($stock <= 5): ?>
                    <span class="badge text-bg-warning"><i class="bi bi-exclamation-circle me-1"></i>Stok terbatas: sisa <?= $stock ?></span>
                <?php else: ?>
                    <span class="badge text-bg-success"><i class="bi bi-check-circle me-1"></i>Tersedia (<?= $stock ?> unit)</span>
                <?php endif; ?>
            </p>

            <p class="text-body-secondary"><?= e($p['description']) ?></p>

            <?php if ($compat): ?>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <?php foreach ($compat as [$icon, $text]): ?>
                        <span class="rk-chip"><i class="bi <?= $icon ?>"></i><?= e($text) ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($stock > 0): ?>
                <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                    <div class="input-group rk-qty">
                        <button class="btn btn-outline-light js-step" type="button" data-target="#qtyInput" data-dir="-1" aria-label="Kurangi"><i class="bi bi-dash"></i></button>
                        <input type="number" id="qtyInput" class="form-control" value="1" min="1" max="<?= $stock ?>" aria-label="Jumlah">
                        <button class="btn btn-outline-light js-step" type="button" data-target="#qtyInput" data-dir="1" aria-label="Tambah"><i class="bi bi-plus"></i></button>
                    </div>
                    <button class="btn btn-primary btn-lg px-4 js-add-cart" data-id="<?= (int) $p['id'] ?>" data-qty-input="#qtyInput"><i class="bi bi-cart-plus me-2"></i>Tambah ke keranjang</button>
                    <button class="btn btn-gradient btn-lg px-4 js-add-cart" data-id="<?= (int) $p['id'] ?>" data-qty-input="#qtyInput" data-then="cart">Beli sekarang</button>
                </div>
            <?php endif; ?>

            <div class="d-flex flex-wrap gap-2 mb-4">
                <button class="btn btn-outline-light btn-sm js-compare" data-id="<?= (int) $p['id'] ?>"><i class="bi bi-arrow-left-right me-1"></i>Bandingkan</button>
                <a class="btn btn-outline-light btn-sm" href="<?= url('builder.php?parts=' . (int) $p['id']) ?>"><i class="bi bi-tools me-1"></i>Rakit dengan part ini</a>
            </div>

            <ul class="list-unstyled small text-body-secondary mb-0">
                <li class="mb-1"><i class="bi bi-patch-check text-info me-2"></i>Produk 100% original, garansi resmi</li>
                <li class="mb-1"><i class="bi bi-truck text-info me-2"></i>Dikirim dari Surakarta, packing aman</li>
                <li><i class="bi bi-arrow-repeat text-info me-2"></i>Retur 7 hari jika barang cacat</li>
            </ul>
        </div>
    </div>

    <!-- ===== TAB: deskripsi / spesifikasi / kompatibilitas ===== -->
    <div class="rk-card mt-5 p-0 overflow-hidden">
        <ul class="nav nav-tabs px-3 pt-3" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-desc" type="button" role="tab">Deskripsi</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-spec" type="button" role="tab">Spesifikasi</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-info" type="button" role="tab">Kompatibilitas</button></li>
        </ul>
        <div class="tab-content p-4">
            <div class="tab-pane fade show active" id="tab-desc" role="tabpanel">
                <p class="mb-0"><?= nl2br(e($p['description'])) ?></p>
            </div>
            <div class="tab-pane fade" id="tab-spec" role="tabpanel">
                <?php if ($specs): ?>
                    <table class="table table-striped mb-0">
                        <tbody>
                        <?php foreach ($specs as $k => $v): ?>
                            <tr><th class="fw-semibold text-body-secondary" style="width:35%"><?= e($k) ?></th><td><?= e($v) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="text-body-secondary mb-0">Spesifikasi belum tersedia.</p>
                <?php endif; ?>
            </div>
            <div class="tab-pane fade" id="tab-info" role="tabpanel">
                <?php if ($compat): ?>
                    <p>Data berikut dipakai PC Builder untuk mengecek kecocokan antar part:</p>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <?php foreach ($compat as [$icon, $text]): ?><span class="rk-chip"><i class="bi <?= $icon ?>"></i><?= e($text) ?></span><?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p>Part ini tidak punya batasan socket atau tipe RAM, jadi cocok dipadukan dengan rakitan apa pun.</p>
                <?php endif; ?>
                <a href="<?= url('builder.php?parts=' . (int) $p['id']) ?>" class="btn btn-primary btn-sm"><i class="bi bi-tools me-1"></i>Mulai rakit dari part ini</a>
            </div>
        </div>
    </div>

    <!-- ===== PRODUK TERKAIT ===== -->
    <?php if ($related): ?>
        <section class="mt-5">
            <h2 class="rk-section__title mb-3">Produk terkait</h2>
            <div class="row g-3">
                <?php foreach ($related as $r) { echo render_product_card($r); } ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
