<?php
/* 
compare.php BANDINGKAN PRODUK  (compare.php?ids=1,2,3  maksimal 4 produk)
Pilihan produk disimpan di localStorage oleh app.js; halaman ini membaca ID dari URL.
*/
require_once __DIR__ . '/includes/functions.php';

$ids   = array_slice(array_values(array_unique(array_filter(array_map('intval', explode(',', $_GET['ids'] ?? ''))))), 0, 4);
$found = get_products_by_ids($ids);
$cols  = [];
foreach ($ids as $id) {
    if (isset($found[$id])) {
        $cols[] = $found[$id];
    }
}

// Gabungkan semua nama spesifikasi dari produk yang dibandingkan
$specKeys = [];
foreach ($cols as $i => $p) {
    $cols[$i]['_specs'] = json_decode((string) $p['specs'], true) ?: [];
    foreach (array_keys($cols[$i]['_specs']) as $k) {
        $specKeys[$k] = true;
    }
}
$specKeys  = array_keys($specKeys);
$lowest    = $cols ? min(array_map('final_price', $cols)) : 0;

/* URL compare tanpa satu produk. */
function compare_without(array $ids, int $remove): string
{
    return url('compare.php?ids=' . implode(',', array_diff($ids, [$remove])));
}

$pageTitle = 'Bandingkan Produk';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= url() ?>">Beranda</a></li><li class="breadcrumb-item active">Bandingkan</li></ol></nav>
    <h1 class="rk-page-title mb-4">Bandingkan produk</h1>

    <!-- app.js membaca elemen ini untuk menyamakan localStorage dengan isi URL -->
    <div id="compareData" data-ids="<?= e(implode(',', array_column($cols, 'id'))) ?>"></div>

    <?php if (count($cols) < 1): ?>
        <div class="rk-card text-center p-5">
            <i class="bi bi-arrow-left-right display-3 text-body-secondary"></i>
            <h2 class="h5 mt-3">Belum ada produk untuk dibandingkan</h2>
            <p class="text-body-secondary">Klik ikon <i class="bi bi-arrow-left-right"></i> di kartu produk untuk memilih (maksimal 4).</p>
            <a href="<?= url('products.php') ?>" class="btn btn-primary">Pilih produk</a>
        </div>
    <?php else: ?>
        <div class="rk-card p-0 overflow-hidden">
            <div class="table-responsive">
                <table class="table rk-compare-table align-middle mb-0">
                    <tbody>
                        <tr>
                            <th scope="row">Produk</th>
                            <?php foreach ($cols as $p): ?>
                                <td>
                                    <div class="rk-cart-row__img mb-2" style="width:96px;height:96px"><?= product_img($p) ?></div>
                                    <a class="fw-semibold text-reset text-decoration-none" href="<?= url('product.php?slug=' . urlencode($p['slug'])) ?>"><?= e($p['name']) ?></a>
                                    <div><a class="small text-danger text-decoration-none" href="<?= e(compare_without(array_column($cols, 'id'), (int) $p['id'])) ?>"><i class="bi bi-x-circle me-1"></i>Hapus</a></div>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <tr><th scope="row">Harga</th>
                            <?php foreach ($cols as $p): ?>
                                <td><span class="rk-price"><?= rupiah(final_price($p)) ?></span>
                                    <?php if ((int) $p['discount_percent'] > 0): ?><div class="rk-price-old"><?= rupiah($p['price']) ?></div><?php endif; ?>
                                    <?php if (count($cols) > 1 && final_price($p) === $lowest): ?><span class="badge text-bg-success mt-1">Termurah</span><?php endif; ?></td>
                            <?php endforeach; ?></tr>
                        <tr><th scope="row">Merek</th><?php foreach ($cols as $p): ?><td><?= e($p['brand']) ?></td><?php endforeach; ?></tr>
                        <tr><th scope="row">Kategori</th><?php foreach ($cols as $p): ?><td><?= e($p['cat_name']) ?></td><?php endforeach; ?></tr>
                        <tr><th scope="row">Stok</th><?php foreach ($cols as $p): ?><td><?= (int) $p['stock'] > 0 ? (int) $p['stock'] . ' unit' : '<span class="text-danger">Habis</span>' ?></td><?php endforeach; ?></tr>
                        <?php foreach ($specKeys as $k): ?>
                            <tr><th scope="row"><?= e($k) ?></th>
                                <?php foreach ($cols as $p): ?><td><?= isset($p['_specs'][$k]) ? e($p['_specs'][$k]) : '<span class="text-body-secondary">-</span>' ?></td><?php endforeach; ?></tr>
                        <?php endforeach; ?>
                        <tr><th scope="row"></th>
                            <?php foreach ($cols as $p): ?>
                                <td><?php if ((int) $p['stock'] > 0): ?><button class="btn btn-primary btn-sm js-add-cart" data-id="<?= (int) $p['id'] ?>"><i class="bi bi-cart-plus me-1"></i>Keranjang</button><?php endif; ?></td>
                            <?php endforeach; ?></tr>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
