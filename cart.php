<?php
/* 
cart.php keranjang
Data keranjang disimpan di $_SESSION['cart'] (lihat fungsi cart_* di includes/functions.php).
Tombol +/-/hapus dikerjakan app.js lewat api/cart.php tanpa reload halaman.
*/
require_once __DIR__ . '/includes/functions.php';

$cart      = cart_detail();
$subtotal  = $cart['subtotal'];
$freeMin   = (int) FREE_SHIPPING_MIN;
$left      = max(0, $freeMin - $subtotal);
$shipPct   = $freeMin > 0 ? min(100, $subtotal / $freeMin * 100) : 100;

$pageTitle = 'Keranjang';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= url() ?>">Beranda</a></li><li class="breadcrumb-item active">Keranjang</li></ol></nav>

    <div class="rk-stepper mb-4">
        <div class="rk-step is-active"><span class="rk-step__dot">1</span>Keranjang</div><span class="rk-step__line"></span>
        <div class="rk-step"><span class="rk-step__dot">2</span>Checkout</div><span class="rk-step__line"></span>
        <div class="rk-step"><span class="rk-step__dot">3</span>Selesai</div>
    </div>

    <h1 class="rk-page-title mb-4">Keranjang belanja</h1>

    <?php if (!$cart['rows']): ?>
        <!-- keranjang kosong -->
        <div class="rk-card text-center p-5">
            <i class="bi bi-cart-x display-1 text-body-secondary"></i>
            <h2 class="h4 mt-3">Keranjangmu masih kosong</h2>
            <p class="text-body-secondary">Yuk cari part favoritmu atau rakit PC lewat PC Builder.</p>
            <div class="d-flex gap-2 justify-content-center flex-wrap">
                <a href="<?= url('products.php') ?>" class="btn btn-primary btn-lg"><i class="bi bi-bag me-2"></i>Mulai belanja</a>
                <a href="<?= url('builder.php') ?>" class="btn btn-outline-light btn-lg"><i class="bi bi-tools me-2"></i>Buka PC Builder</a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <!-- daftar item -->
            <div class="col-lg-8">
                <div class="d-grid gap-3" id="cartList">
                    <?php foreach ($cart['rows'] as $r): $p = $r['product']; $id = (int) $p['id']; ?>
                        <div class="rk-card rk-cart-row" data-row="<?= $id ?>">
                            <a href="<?= url('product.php?slug=' . urlencode($p['slug'])) ?>" class="rk-cart-row__img"><?= product_img($p) ?></a>
                            <div>
                                <div class="rk-product__brand"><?= e($p['brand']) ?></div>
                                <a href="<?= url('product.php?slug=' . urlencode($p['slug'])) ?>" class="fw-semibold text-reset text-decoration-none d-block mb-1"><?= e($p['name']) ?></a>
                                <div class="small text-body-secondary mb-2"><?= rupiah($r['unit']) ?> / unit &middot; stok <?= (int) $p['stock'] ?></div>
                                <div class="d-flex flex-wrap align-items-center gap-3">
                                    <div class="input-group input-group-sm rk-qty">
                                        <button class="btn btn-outline-light js-step" type="button" data-target="#qty-<?= $id ?>" data-dir="-1" aria-label="Kurangi"><i class="bi bi-dash"></i></button>
                                        <input type="number" id="qty-<?= $id ?>" class="form-control js-cart-qty" data-id="<?= $id ?>" value="<?= (int) $r['qty'] ?>" min="1" max="<?= max(1, (int) $p['stock']) ?>" aria-label="Jumlah">
                                        <button class="btn btn-outline-light js-step" type="button" data-target="#qty-<?= $id ?>" data-dir="1" aria-label="Tambah"><i class="bi bi-plus"></i></button>
                                    </div>
                                    <b class="rk-price ms-auto" data-line="<?= $id ?>"><?= rupiah($r['line']) ?></b>
                                    <button class="btn btn-sm btn-outline-danger js-remove-item" data-id="<?= $id ?>" aria-label="Hapus <?= e($p['name']) ?>"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <a href="<?= url('products.php') ?>" class="btn btn-link mt-3 px-0"><i class="bi bi-arrow-left me-1"></i>Lanjut belanja</a>
            </div>

            <!-- ringkasan -->
            <div class="col-lg-4">
                <div class="rk-card p-4 rk-summary">
                    <h2 class="h5 fw-bold mb-3">Ringkasan belanja</h2>

                    <?php if ($freeMin > 0): ?>
                        <div class="mb-3" id="shipBox" data-min="<?= $freeMin ?>">
                            <div class="small mb-2" id="shipText">
                                <?php if ($left > 0): ?>Belanja <b><?= rupiah($left) ?></b> lagi untuk <b>gratis ongkir</b>
                                <?php else: ?><i class="bi bi-check-circle-fill text-success me-1"></i>Selamat, kamu dapat <b>gratis ongkir</b>!<?php endif; ?>
                            </div>
                            <div class="progress" role="progressbar" aria-label="Progres gratis ongkir"><div class="progress-bar" id="shipBar" style="width:<?= $shipPct ?>%"></div></div>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between mb-2"><span class="text-body-secondary">Jumlah barang</span><span id="cartCountText"><?= (int) $cart['count'] ?></span></div>
                    <div class="d-flex justify-content-between mb-2"><span class="text-body-secondary">Subtotal</span><span id="cartSubtotal"><?= rupiah($subtotal) ?></span></div>
                    <div class="d-flex justify-content-between mb-3"><span class="text-body-secondary">Ongkir</span><span class="small text-body-secondary">dihitung di checkout</span></div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-end mb-4">
                        <b>Total</b><span class="rk-price" style="font-size:1.4rem" id="cartTotal"><?= rupiah($subtotal) ?></span>
                    </div>
                    <a href="<?= url('checkout.php') ?>" class="btn btn-gradient btn-lg w-100"><i class="bi bi-lock me-2"></i>Lanjut ke checkout</a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
