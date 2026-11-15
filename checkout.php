<?php
/* 
checkout.php checkout (wajib login)
Alur: validasi form -> cek stok terakhir -> simpan orders + order_items -> kurangi stok -> kosongkan keranjang
> arahkan ke profile.php?tab=orders&success=KODE
*/
require_once __DIR__ . '/includes/functions.php';
require_login();

$cart = cart_detail();
if (!$cart['rows']) {
    flash('info', 'Keranjangmu kosong. Tambahkan produk dulu.');
    redirect('cart.php');
}
$me       = current_user();
$subtotal = $cart['subtotal'];

// Nilai awal form (diisi dari profil user; kalau ada error, nilai yang diketik dipertahankan)
$old = [
    'name'    => $me['name'],
    'phone'   => $me['phone'] ?? '',
    'address' => $me['address'] ?? '',
    'city'    => '',
    'postal'  => '',
    'courier' => array_key_first(COURIERS),
    'payment' => array_key_first(PAYMENTS),
    'note'    => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($old as $k => $_) {
        $old[$k] = trim((string) ($_POST[$k] ?? ''));
    }

    // ---- Validasi (ubah aturan di sini) ----
    if (mb_strlen($old['name']) < 3)                        { $errors['name']    = 'Nama penerima minimal 3 huruf.'; }
    if (!preg_match('/^[0-9+\-\s]{8,20}$/', $old['phone'])) { $errors['phone']   = 'Nomor telepon tidak valid.'; }
    if (mb_strlen($old['address']) < 10)                    { $errors['address'] = 'Alamat terlalu pendek (min. 10 karakter).'; }
    if ($old['city'] === '')                                { $errors['city']    = 'Kota wajib diisi.'; }
    if (!preg_match('/^[0-9]{5}$/', $old['postal']))        { $errors['postal']  = 'Kode pos harus 5 angka.'; }
    if (!isset(COURIERS[$old['courier']]))                  { $errors['courier'] = 'Pilih kurir.'; }
    if (!isset(PAYMENTS[$old['payment']]))                  { $errors['payment'] = 'Pilih metode pembayaran.'; }

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            // Kunci baris produk & cek stok terakhir (mencegah stok minus kalau dua orang beli bersamaan)
            $lock = $pdo->prepare('SELECT stock FROM products WHERE id = ? FOR UPDATE');
            foreach ($cart['rows'] as $r) {
                $lock->execute([$r['product']['id']]);
                $stock = (int) $lock->fetchColumn();
                if ($stock < $r['qty']) {
                    throw new RuntimeException('Stok "' . $r['product']['name'] . '" tinggal ' . $stock . '. Ubah jumlahnya di keranjang.');
                }
            }

            $ship  = shipping_cost($old['courier'], $subtotal);
            $total = $subtotal + $ship;
            $code  = 'RK' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));

            $pdo->prepare(
                'INSERT INTO orders (user_id, order_code, recipient_name, phone, address, city, postal_code, courier, shipping_cost, payment_method, subtotal, total, note)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([$me['id'], $code, $old['name'], $old['phone'], $old['address'], $old['city'], $old['postal'],
                        $old['courier'], $ship, $old['payment'], $subtotal, $total, $old['note'] ?: null]);
            $orderId = (int) $pdo->lastInsertId();

            $insItem = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, price, qty) VALUES (?,?,?,?,?)');
            $dec     = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
            foreach ($cart['rows'] as $r) {
                $insItem->execute([$orderId, $r['product']['id'], $r['product']['name'], $r['unit'], $r['qty']]);
                $dec->execute([$r['qty'], $r['product']['id']]);
            }
            $pdo->commit();

            unset($_SESSION['cart']);
            flash('success', 'Pesanan berhasil dibuat. Terima kasih sudah belanja!');
            redirect('profile.php?tab=orders&success=' . $code);
        } catch (RuntimeException $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $errors['general'] = $ex->getMessage();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $errors['general'] = 'Terjadi kesalahan saat menyimpan pesanan. Coba lagi.';
        }
    }
}

$pageTitle = 'Checkout';
include __DIR__ . '/includes/header.php';

/* Class is-invalid + pesan error untuk sebuah field. */
function inv(array $errors, string $f): string { return isset($errors[$f]) ? ' is-invalid' : ''; }
function err(array $errors, string $f): string { return isset($errors[$f]) ? '<div class="invalid-feedback">' . e($errors[$f]) . '</div>' : ''; }
?>

<div class="container py-4">
    <div class="rk-stepper mb-4">
        <div class="rk-step is-done"><span class="rk-step__dot"><i class="bi bi-check-lg"></i></span>Keranjang</div><span class="rk-step__line"></span>
        <div class="rk-step is-active"><span class="rk-step__dot">2</span>Checkout</div><span class="rk-step__line"></span>
        <div class="rk-step"><span class="rk-step__dot">3</span>Selesai</div>
    </div>
    <h1 class="rk-page-title mb-4">Checkout</h1>

    <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-danger"><?= e($errors['general']) ?> <a href="<?= url('cart.php') ?>" class="alert-link">Ke keranjang</a></div>
    <?php endif; ?>

    <form method="post" id="checkoutForm" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <div class="row g-4">
            <div class="col-lg-7">
                <!-- alamat pengiriman -->
                <div class="rk-card p-4 mb-4">
                    <h2 class="h5 fw-bold mb-3"><span class="badge text-bg-primary me-2">1</span>Alamat pengiriman</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="name">Nama penerima</label>
                            <input class="form-control<?= inv($errors, 'name') ?>" id="name" name="name" value="<?= e($old['name']) ?>" required minlength="3"><?= err($errors, 'name') ?>
                            <div class="invalid-feedback">Isi nama penerima.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="phone">No. telepon / WhatsApp</label>
                            <input class="form-control<?= inv($errors, 'phone') ?>" id="phone" name="phone" type="tel" value="<?= e($old['phone']) ?>" required pattern="[0-9+\-\s]{8,20}" placeholder="0812xxxxxxx"><?= err($errors, 'phone') ?>
                            <div class="invalid-feedback">Isi nomor telepon yang valid.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="address">Alamat lengkap</label>
                            <textarea class="form-control<?= inv($errors, 'address') ?>" id="address" name="address" rows="3" required minlength="10" placeholder="Jalan, nomor rumah, RT/RW, kecamatan"><?= e($old['address']) ?></textarea><?= err($errors, 'address') ?>
                            <div class="invalid-feedback">Isi alamat lengkap (min. 10 karakter).</div>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label" for="city">Kota / kabupaten</label>
                            <input class="form-control<?= inv($errors, 'city') ?>" id="city" name="city" value="<?= e($old['city']) ?>" required><?= err($errors, 'city') ?>
                            <div class="invalid-feedback">Isi kota.</div>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="postal">Kode pos</label>
                            <input class="form-control<?= inv($errors, 'postal') ?>" id="postal" name="postal" inputmode="numeric" value="<?= e($old['postal']) ?>" required pattern="[0-9]{5}" maxlength="5"><?= err($errors, 'postal') ?>
                            <div class="invalid-feedback">Kode pos 5 angka.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="note">Catatan untuk penjual <span class="text-body-secondary">(opsional)</span></label>
                            <input class="form-control" id="note" name="note" maxlength="255" value="<?= e($old['note']) ?>">
                        </div>
                    </div>
                </div>

                <!-- kurir pengiriman -->
                <div class="rk-card p-4 mb-4">
                    <h2 class="h5 fw-bold mb-3"><span class="badge text-bg-primary me-2">2</span>Kurir pengiriman</h2>
                    <div class="d-grid gap-2">
                        <?php foreach (COURIERS as $key => $c): ?>
                            <label class="rk-option">
                                <input class="form-check-input mt-0" type="radio" name="courier" value="<?= e($key) ?>" data-cost="<?= (int) $c['cost'] ?>" <?= $old['courier'] === $key ? 'checked' : '' ?> required>
                                <span class="flex-grow-1"><?= e($c['label']) ?></span>
                                <b><?= $c['cost'] > 0 ? rupiah($c['cost']) : 'Gratis' ?></b>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?php if (FREE_SHIPPING_MIN > 0): ?><div class="form-text mt-2">Belanja minimal <?= rupiah(FREE_SHIPPING_MIN) ?> otomatis gratis ongkir.</div><?php endif; ?>
                </div>

                <!-- pembayaran -->
                <div class="rk-card p-4">
                    <h2 class="h5 fw-bold mb-3"><span class="badge text-bg-primary me-2">3</span>Metode pembayaran</h2>
                    <div class="d-grid gap-2">
                        <?php foreach (PAYMENTS as $key => $pm): ?>
                            <label class="rk-option">
                                <input class="form-check-input mt-0" type="radio" name="payment" value="<?= e($key) ?>" <?= $old['payment'] === $key ? 'checked' : '' ?> required>
                                <i class="bi <?= e($pm['icon']) ?> fs-5 text-info"></i>
                                <span class="flex-grow-1"><?= e($pm['label']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- ringkasan pesanan -->
            <div class="col-lg-5">
                <div class="rk-card p-4 rk-summary">
                    <h2 class="h5 fw-bold mb-3">Ringkasan pesanan</h2>
                    <div class="d-grid gap-3 mb-3" style="max-height:320px;overflow:auto">
                        <?php foreach ($cart['rows'] as $r): ?>
                            <div class="d-flex gap-3 align-items-center">
                                <div class="rk-cart-row__img flex-shrink-0" style="width:56px;height:56px"><?= product_img($r['product']) ?></div>
                                <div class="flex-grow-1 small">
                                    <div class="fw-semibold"><?= e($r['product']['name']) ?></div>
                                    <div class="text-body-secondary"><?= (int) $r['qty'] ?> x <?= rupiah($r['unit']) ?></div>
                                </div>
                                <b class="small text-nowrap"><?= rupiah($r['line']) ?></b>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-2"><span class="text-body-secondary">Subtotal</span><span><?= rupiah($subtotal) ?></span></div>
                    <div class="d-flex justify-content-between mb-2"><span class="text-body-secondary">Ongkir</span><span id="sumShipping">-</span></div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-end mb-4">
                        <b>Total bayar</b>
                        <span class="rk-price" style="font-size:1.5rem" id="sumTotal" data-subtotal="<?= $subtotal ?>" data-free="<?= (int) FREE_SHIPPING_MIN ?>"><?= rupiah($subtotal) ?></span>
                    </div>
                    <button type="submit" class="btn btn-gradient btn-lg w-100" id="placeOrderBtn"><i class="bi bi-bag-check me-2"></i>Buat pesanan</button>
                    <p class="small text-body-secondary text-center mt-3 mb-0"><i class="bi bi-shield-lock me-1"></i>Dengan memesan, kamu setuju dengan syarat &amp; ketentuan toko.</p>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
