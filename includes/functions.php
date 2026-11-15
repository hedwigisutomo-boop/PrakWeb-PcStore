<?php
/* 
includes/functions.php kumpulan fungsi bantu yang dipakai di semua halaman.
Cukup `require_once 'includes/functions.php';` di baris pertama setiap halaman.
*/
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* tampilan&format */

/* Escape HTML supaya aman dari XSS. Pakai di SEMUA output dari user/database. */
function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

/* Format harga: 3500000 -> "Rp 3.500.000"  (ubah di sini jika ingin format lain) */
function rupiah($n): string
{
    return 'Rp ' . number_format((float) $n, 0, ',', '.');
}

/* URL absolut dari path relatif: url('products.php') -> /pcstore/products.php */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

/* harga, diskon, badge, gambar produk */

/* Harga jual setelah diskon. */
function final_price(array $p): int
{
    $d = (int) $p['discount_percent'];
    return (int) round($p['price'] * (100 - $d) / 100);
}

/* 
Badge di pojok gambar produk. Urutan prioritas: Diskon > Baru > Best Seller.
Ubah teks/warna di sini. Warna ada di assets/css/style.css (.rk-badge--*)
*/
function product_badges(array $p): string
{
    $out = '';
    if ((int) $p['stock'] <= 0) {
        $out .= '<span class="rk-badge rk-badge--out">Habis</span>';
    }
    if ((int) $p['discount_percent'] > 0) {
        $out .= '<span class="rk-badge rk-badge--sale">Diskon ' . (int) $p['discount_percent'] . '%</span>';
    }
    if (!empty($p['is_new'])) {
        $out .= '<span class="rk-badge rk-badge--new">Baru</span>';
    }
    if (!empty($p['is_bestseller'])) {
        $out .= '<span class="rk-badge rk-badge--best">Best Seller</span>';
    }
    return $out;
}

/* Ikon Bootstrap per kategori (untuk foto produk yang belum ada)*/
function category_icon(string $slug): string
{
    $map = [
        'processor' => 'bi-cpu', 'motherboard' => 'bi-motherboard', 'ram' => 'bi-memory',
        'vga' => 'bi-gpu-card', 'storage' => 'bi-device-ssd', 'psu' => 'bi-plug',
        'casing' => 'bi-pc', 'cooler' => 'bi-fan', 'monitor' => 'bi-display',
        'periferal' => 'bi-keyboard',
    ];
    return $map[$slug] ?? 'bi-box-seam';
}

/* Daftar nama file gambar sebuah produk (kolom image boleh banyak, pisah koma). */
function product_images(array $p): array
{
    $list = [];
    foreach (explode(',', (string) ($p['image'] ?? '')) as $f) {
        $f = trim($f);
        if ($f !== '' && is_file(__DIR__ . '/../assets/img/products/' . basename($f))) {
            $list[] = url('assets/img/products/' . rawurlencode(basename($f)));
        }
    }
    return $list;
}

/* 
Gambar produk. Jika file foto belum ada, tampil kotak dengan ikon kategori
(jadi website tetap rapi walau belum punya foto).
$cat = slug kategori (kolom `cat_slug` dari query JOIN).
*/
function product_img(array $p, string $class = ''): string
{
    $imgs = product_images($p);
    if ($imgs) {
        return '<img src="' . e($imgs[0]) . '" alt="' . e($p['name']) . '" class="' . e($class) . '" loading="lazy">';
    }
    $icon = category_icon($p['cat_slug'] ?? '');
    return '<div class="rk-img-fallback ' . e($class) . '" role="img" aria-label="' . e($p['name']) . '"><i class="bi ' . $icon . '"></i></div>';
}

/* Kartu produk (dipakai di beranda, katalog, produk terkait). */
function render_product_card(array $p): string
{
    ob_start(); ?>
    <div class="col-6 col-md-4 col-lg-3">
        <article class="card rk-card rk-product h-100">
            <button type="button" class="rk-compare-btn js-compare" data-id="<?= (int) $p['id'] ?>" title="Bandingkan produk" aria-label="Bandingkan <?= e($p['name']) ?>">
                <i class="bi bi-arrow-left-right"></i>
            </button>
            <a href="<?= url('product.php?slug=' . urlencode($p['slug'])) ?>" class="rk-product__media text-decoration-none">
                <div class="rk-badges"><?= product_badges($p) ?></div>
                <?= product_img($p, 'rk-product__img') ?>
            </a>
            <div class="card-body d-flex flex-column">
                <div class="rk-product__brand"><?= e($p['brand']) ?></div>
                <h3 class="rk-product__name h6">
                    <a href="<?= url('product.php?slug=' . urlencode($p['slug'])) ?>" class="stretched-link-off text-reset text-decoration-none"><?= e($p['name']) ?></a>
                </h3>
                <div class="mt-auto">
                    <?= price_html($p) ?>
                    <?php if ((int) $p['stock'] > 0): ?>
                        <button type="button" class="btn btn-primary btn-sm w-100 mt-2 js-add-cart" data-id="<?= (int) $p['id'] ?>">
                            <i class="bi bi-cart-plus me-1"></i>Tambah ke keranjang
                        </button>
                    <?php else: ?>
                        <button type="button" class="btn btn-outline-secondary btn-sm w-100 mt-2" disabled>Stok habis</button>
                    <?php endif; ?>
                </div>
            </div>
        </article>
    </div>
    <?php
    return ob_get_clean();
}

/* Blok harga: harga coret + harga jual. */
function price_html(array $p): string
{
    $final = final_price($p);
    $h = '<div class="rk-price">' . rupiah($final) . '</div>';
    if ((int) $p['discount_percent'] > 0) {
        $h = '<div class="rk-price-old">' . rupiah($p['price']) . '</div>' . $h;
    }
    return $h;
}

/* Skeleton kartu (kerangka abu-abu berkedip) untuk efek loading. */
function skeleton_cards(int $n = 8): string
{
    $h = '';
    for ($i = 0; $i < $n; $i++) {
        $h .= '<div class="col-6 col-md-4 col-lg-3"><div class="card rk-card h-100" aria-hidden="true">'
            . '<div class="rk-skeleton rk-skeleton--img"></div>'
            . '<div class="card-body"><div class="rk-skeleton rk-skeleton--line w-50 mb-2"></div>'
            . '<div class="rk-skeleton rk-skeleton--line mb-2"></div>'
            . '<div class="rk-skeleton rk-skeleton--line w-75 mb-3"></div>'
            . '<div class="rk-skeleton rk-skeleton--btn"></div></div></div></div>';
    }
    return $h;
}

/* Data produk */

const PRODUCT_SELECT = 'SELECT p.*, c.name AS cat_name, c.slug AS cat_slug
                        FROM products p JOIN categories c ON c.id = p.category_id';

function get_categories(): array
{
    return db()->query('SELECT * FROM categories ORDER BY sort')->fetchAll();
}

function get_product_by_id(int $id): ?array
{
    $st = db()->prepare(PRODUCT_SELECT . ' WHERE p.id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function get_product_by_slug(string $slug): ?array
{
    $st = db()->prepare(PRODUCT_SELECT . ' WHERE p.slug = ?');
    $st->execute([$slug]);
    return $st->fetch() ?: null;
}

/* Ambil banyak produk sekaligus berdasarkan array ID. Hasil: [id => produk] */
function get_products_by_ids(array $ids): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids) {
        return [];
    }
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = db()->prepare(PRODUCT_SELECT . " WHERE p.id IN ($in)");
    $st->execute($ids);
    $out = [];
    foreach ($st->fetchAll() as $row) {
        $out[(int) $row['id']] = $row;
    }
    return $out;
}

/* Keranjang (disimpan di session: [product_id => qty]) */

function cart_items(): array
{
    return $_SESSION['cart'] ?? [];
}

function cart_count(): int
{
    return array_sum(cart_items());
}

/* Detail keranjang: baris produk + subtotal + total. Item yang sudah tidak ada otomatis dibuang. */
function cart_detail(): array
{
    $items = cart_items();
    $products = get_products_by_ids(array_keys($items));
    $rows = [];
    $subtotal = 0;
    foreach ($items as $id => $qty) {
        if (!isset($products[$id])) {
            unset($_SESSION['cart'][$id]);
            continue;
        }
        $p = $products[$id];
        $qty = max(1, min((int) $qty, max(1, (int) $p['stock'])));
        $line = final_price($p) * $qty;
        $subtotal += $line;
        $rows[] = ['product' => $p, 'qty' => $qty, 'unit' => final_price($p), 'line' => $line];
    }
    return ['rows' => $rows, 'subtotal' => $subtotal, 'count' => array_sum(array_column($rows, 'qty'))];
}

function cart_add(int $id, int $qty = 1): array
{
    $p = get_product_by_id($id);
    if (!$p) {
        return ['ok' => false, 'msg' => 'Produk tidak ditemukan.'];
    }
    if ((int) $p['stock'] <= 0) {
        return ['ok' => false, 'msg' => 'Stok produk ini habis.'];
    }
    $have = $_SESSION['cart'][$id] ?? 0;
    $new  = min($have + max(1, $qty), (int) $p['stock']);
    $_SESSION['cart'][$id] = $new;
    $msg = $new === $have + $qty ? $p['name'] . ' masuk keranjang.' : 'Jumlah maksimal sesuai stok (' . $p['stock'] . ').';
    return ['ok' => true, 'msg' => $msg];
}

function cart_set(int $id, int $qty): void
{
    if ($qty <= 0) {
        unset($_SESSION['cart'][$id]);
        return;
    }
    $p = get_product_by_id($id);
    if ($p) {
        $_SESSION['cart'][$id] = min($qty, max(1, (int) $p['stock']));
    }
}

/* Ongkir: gratis jika subtotal >= FREE_SHIPPING_MIN atau ambil di toko. */
function shipping_cost(string $courier, int $subtotal): int
{
    $c = COURIERS[$courier] ?? null;
    if (!$c || $subtotal >= FREE_SHIPPING_MIN) {
        return 0;
    }
    return (int) $c['cost'];
}

/* Login/user */

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $st = db()->prepare('SELECT id, name, email, phone, address, role FROM users WHERE id = ?');
            $st->execute([$_SESSION['user_id']]);
            $user = $st->fetch() ?: null;
        }
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

/* Panggil di awal halaman yang wajib login. */
function require_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        flash('warning', 'Masuk dulu untuk melanjutkan.');
        redirect('login.php');
    }
}

/* flash message & csrf */

/* Pesan satu kali tampil (setelah redirect). Tipe: success, danger, warning, info. */
function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flash_render(): string
{
    $h = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $h .= '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show" role="alert">'
            . e($f['msg']) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>';
    }
    unset($_SESSION['flash']);
    return $h;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/* Taruh di dalam setiap <form method="post">. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(?string $token = null): bool
{
    $token = $token ?? ($_POST['csrf'] ?? '');
    return is_string($token) && $token !== '' && hash_equals($_SESSION['csrf'] ?? '', $token);
}

/* Dipakai di halaman POST: hentikan jika token salah. */
function csrf_check(): void
{
    if (!csrf_valid()) {
        http_response_code(419);
        exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

/* lain lain */

function order_status_badge(string $status): string
{
    $map = [
        'pending'   => ['warning', 'Menunggu pembayaran'],
        'paid'      => ['info',    'Dibayar'],
        'shipped'   => ['primary', 'Dikirim'],
        'completed' => ['success', 'Selesai'],
        'cancelled' => ['secondary', 'Dibatalkan'],
    ];
    [$color, $label] = $map[$status] ?? ['secondary', $status];
    return '<span class="badge text-bg-' . $color . '">' . e($label) . '</span>';
}

/* Satu produk dalam format JSON ringkas (dipakai api/products.php dan PC Builder). */
function product_api_row(array $p): array
{
    $imgs = product_images($p);
    return [
        'id'        => (int) $p['id'],
        'name'      => $p['name'],
        'brand'     => $p['brand'],
        'slug'      => $p['slug'],
        'cat'       => $p['cat_slug'],
        'price'     => final_price($p),
        'price_fmt' => rupiah(final_price($p)),
        'old_fmt'   => (int) $p['discount_percent'] > 0 ? rupiah($p['price']) : null,
        'discount'  => (int) $p['discount_percent'],
        'stock'     => (int) $p['stock'],
        'socket'    => $p['socket'],
        'ram_type'  => $p['ram_type'],
        'wattage'   => $p['wattage'] !== null ? (int) $p['wattage'] : null,
        'tdp'       => $p['tdp'] !== null ? (int) $p['tdp'] : null,
        'image'     => $imgs[0] ?? null,
        'icon'      => category_icon($p['cat_slug']),
        'url'       => url('product.php?slug=' . urlencode($p['slug'])),
    ];
}

function json_response(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
