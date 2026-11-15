<?php
/* 
products.php KATALOG PRODUK
Filter (GET): category, q, brand[], min, max, stock, sort, page
Semua query memakai prepared statement (aman dari SQL injection).
*/
require_once __DIR__ . '/includes/functions.php';

/* Baca filter dari URL */
$catSlug   = trim($_GET['category'] ?? '');
$q         = trim($_GET['q'] ?? '');
$brands    = array_values(array_filter(array_map('strval', (array) ($_GET['brand'] ?? []))));
$minPrice  = max(0, (int) ($_GET['min'] ?? 0));
$maxPrice  = max(0, (int) ($_GET['max'] ?? 0));
$stockOnly = isset($_GET['stock']);
$sort      = $_GET['sort'] ?? 'new';
$page      = max(1, (int) ($_GET['page'] ?? 1));

// Pilihan urutan: kunci => [label, SQL ORDER BY]. Tambah opsi baru di sini.
$FINAL = '(p.price * (100 - p.discount_percent) / 100)';
$sorts = [
    'new'      => ['Terbaru',          'p.id DESC'],
    'best'     => ['Terlaris',         'p.is_bestseller DESC, p.id DESC'],
    'cheap'    => ['Harga termurah',   "$FINAL ASC"],
    'pricey'   => ['Harga termahal',   "$FINAL DESC"],
    'discount' => ['Diskon terbesar',  'p.discount_percent DESC, p.id DESC'],
    'name'     => ['Nama A-Z',         'p.name ASC'],
];
if (!isset($sorts[$sort])) {
    $sort = 'new';
}

/* Susun WHERE */
$where = [];
$args  = [];
$category = null;
if ($catSlug !== '') {
    foreach (get_categories() as $c) {
        if ($c['slug'] === $catSlug) {
            $category = $c;
        }
    }
    if ($category) {
        $where[] = 'c.slug = ?';
        $args[]  = $catSlug;
    }
}
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.brand LIKE ?)';
    $args[]  = "%$q%";
    $args[]  = "%$q%";
}
if ($brands) {
    $where[] = 'p.brand IN (' . implode(',', array_fill(0, count($brands), '?')) . ')';
    array_push($args, ...$brands);
}
if ($minPrice > 0) {
    $where[] = "$FINAL >= ?";
    $args[]  = $minPrice;
}
if ($maxPrice > 0) {
    $where[] = "$FINAL <= ?";
    $args[]  = $maxPrice;
}
if ($stockOnly) {
    $where[] = 'p.stock > 0';
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

/* Hitung total & ambil produk halaman ini */
$st = db()->prepare('SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id' . $whereSql);
$st->execute($args);
$total   = (int) $st->fetchColumn();
$pages   = max(1, (int) ceil($total / PER_PAGE));
$page    = min($page, $pages);
$offset  = ($page - 1) * PER_PAGE;

$st = db()->prepare(PRODUCT_SELECT . $whereSql . ' ORDER BY ' . $sorts[$sort][1] . ' LIMIT ' . (int) PER_PAGE . ' OFFSET ' . (int) $offset);
$st->execute($args);
$products = $st->fetchAll();

/* Data pendukung sidebar */
$brandSql  = 'SELECT DISTINCT p.brand FROM products p JOIN categories c ON c.id = p.category_id' . ($category ? ' WHERE c.slug = ?' : '') . ' ORDER BY p.brand';
$st = db()->prepare($brandSql);
$st->execute($category ? [$catSlug] : []);
$allBrands = $st->fetchAll(PDO::FETCH_COLUMN);

$priceCeil = (int) ceil(((int) db()->query('SELECT MAX(price) FROM products')->fetchColumn()) / 500000) * 500000;
$maxShown  = $maxPrice > 0 ? $maxPrice : $priceCeil;

/* Bangun URL halaman ini dengan sebagian parameter diganti (dipakai pagination & chip filter). */
function page_url(array $override = []): string
{
    $params = array_merge($_GET, $override);
    foreach ($params as $k => $v) {
        if ($v === null || $v === '' || $v === []) {
            unset($params[$k]);
        }
    }
    return url('products.php') . ($params ? '?' . http_build_query($params) : '');
}

$pageTitle = $category ? $category['name'] : ($q !== '' ? 'Cari: ' . $q : 'Semua Produk');
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= url() ?>">Beranda</a></li>
            <li class="breadcrumb-item<?= $category ? '' : ' active' ?>"><?= $category ? '<a href="' . url('products.php') . '">Produk</a>' : 'Produk' ?></li>
            <?php if ($category): ?><li class="breadcrumb-item active"><?= e($category['name']) ?></li><?php endif; ?>
        </ol>
    </nav>

    <h1 class="rk-page-title mb-1"><?= $category ? e($category['name']) : ($q !== '' ? 'Hasil pencarian "' . e($q) . '"' : 'Semua produk') ?></h1>
    <p class="text-body-secondary mb-4">Menampilkan <b class="text-white"><?= $total ?></b> produk</p>

    <div class="row g-4">
        <!-- ===== SIDEBAR FILTER (jadi offcanvas di HP) ===== -->
        <div class="col-lg-3">
            <aside class="offcanvas-lg offcanvas-start" tabindex="-1" id="filterPanel" aria-labelledby="filterTitle">
                <div class="offcanvas-header">
                    <h5 class="offcanvas-title" id="filterTitle">Filter produk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#filterPanel" aria-label="Tutup"></button>
                </div>
                <div class="offcanvas-body d-block p-3 p-lg-0">
                    <form id="filterForm" method="get" action="<?= url('products.php') ?>" class="rk-card p-3">
                        <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>

                        <h6 class="fw-bold mb-2">Kategori</h6>
                        <div class="mb-3">
                            <div class="form-check"><input class="form-check-input" type="radio" name="category" id="cat-all" value="" <?= $category ? '' : 'checked' ?> data-autosubmit>
                                <label class="form-check-label" for="cat-all">Semua kategori</label></div>
                            <?php foreach (get_categories() as $c): ?>
                                <div class="form-check"><input class="form-check-input" type="radio" name="category" id="cat-<?= e($c['slug']) ?>" value="<?= e($c['slug']) ?>" <?= $catSlug === $c['slug'] ? 'checked' : '' ?> data-autosubmit>
                                    <label class="form-check-label" for="cat-<?= e($c['slug']) ?>"><?= e($c['name']) ?></label></div>
                            <?php endforeach; ?>
                        </div>

                        <h6 class="fw-bold mb-2">Merek</h6>
                        <div class="mb-3" style="max-height:190px;overflow:auto">
                            <?php foreach ($allBrands as $i => $b): ?>
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="brand[]" id="brand-<?= $i ?>" value="<?= e($b) ?>" <?= in_array($b, $brands, true) ? 'checked' : '' ?> data-autosubmit>
                                    <label class="form-check-label" for="brand-<?= $i ?>"><?= e($b) ?></label></div>
                            <?php endforeach; ?>
                        </div>

                        <h6 class="fw-bold mb-2">Rentang harga</h6>
                        <div class="input-group input-group-sm mb-2">
                            <span class="input-group-text">Rp</span>
                            <input type="number" class="form-control" name="min" min="0" step="50000" placeholder="Min" value="<?= $minPrice ?: '' ?>">
                        </div>
                        <div class="input-group input-group-sm mb-2">
                            <span class="input-group-text">Rp</span>
                            <input type="number" class="form-control" name="max" id="priceMax" min="0" step="50000" placeholder="Maks" value="<?= $maxPrice ?: '' ?>">
                        </div>
                        <input type="range" class="form-range" id="priceRange" min="0" max="<?= $priceCeil ?>" step="50000" value="<?= $maxShown ?>" aria-label="Harga maksimal">

                        <div class="form-check form-switch my-3">
                            <input class="form-check-input" type="checkbox" role="switch" name="stock" id="stockOnly" value="1" <?= $stockOnly ? 'checked' : '' ?> data-autosubmit>
                            <label class="form-check-label" for="stockOnly">Hanya yang tersedia</label>
                        </div>

                        <!-- Urutan (select "Urutkan" di atas hasil) ikut terkirim lewat atribut form="filterForm" -->
                        <button class="btn btn-primary w-100 mb-2" type="submit"><i class="bi bi-funnel me-1"></i>Terapkan filter</button>
                        <a class="btn btn-outline-light w-100" href="<?= url('products.php') ?>">Reset</a>
                    </form>
                </div>
            </aside>
        </div>

        <!-- ===== HASIL ===== -->
        <div class="col-lg-9">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <button class="btn btn-outline-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#filterPanel" aria-controls="filterPanel">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <label for="sortSelect" class="text-body-secondary small text-nowrap">Urutkan</label>
                    <select id="sortSelect" name="sort" form="filterForm" class="form-select form-select-sm" data-autosubmit>
                        <?php foreach ($sorts as $key => $s): ?>
                            <option value="<?= $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($s[0]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <?php if ($products): ?>
                <div class="row g-3 rk-skel-wrap"><?= skeleton_cards(6) ?></div>
                <div class="row g-3 rk-grid-real">
                    <?php foreach ($products as $p) { echo render_product_card($p); } ?>
                </div>

                <?php if ($pages > 1): ?>
                    <nav class="mt-4" aria-label="Halaman produk">
                        <ul class="pagination justify-content-center flex-wrap">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(page_url(['page' => $page - 1])) ?>"><i class="bi bi-chevron-left"></i></a></li>
                            <?php for ($i = 1; $i <= $pages; $i++): ?>
                                <?php if ($i === 1 || $i === $pages || abs($i - $page) <= 1): ?>
                                    <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="<?= e(page_url(['page' => $i])) ?>"><?= $i ?></a></li>
                                <?php elseif (abs($i - $page) === 2): ?>
                                    <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(page_url(['page' => $page + 1])) ?>"><i class="bi bi-chevron-right"></i></a></li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="rk-card text-center p-5">
                    <i class="bi bi-search display-3 text-body-secondary"></i>
                    <h2 class="h5 mt-3">Produk tidak ditemukan</h2>
                    <p class="text-body-secondary">Coba ubah kata kunci atau longgarkan filter.</p>
                    <a href="<?= url('products.php') ?>" class="btn btn-primary">Reset filter</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
