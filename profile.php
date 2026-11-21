<?php
/* 
profile.php AKUN PENGGUNA (wajib login)
Tab (lewat ?tab=): profile | orders | password
*/
require_once __DIR__ . '/includes/functions.php';
require_login();

$me  = current_user();
$tab = $_GET['tab'] ?? 'profile';
if (!in_array($tab, ['profile', 'orders', 'password'], true)) {
    $tab = 'profile';
}
$errors = [];
$pf     = $me;   // nilai yang tampil di form profil (header.php menimpa $me, jadi pakai variabel terpisah)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $name    = trim($_POST['name'] ?? '');
        $phone   = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        if (mb_strlen($name) < 3) { $errors['name'] = 'Nama minimal 3 huruf.'; }
        if ($phone !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $phone)) { $errors['phone'] = 'Nomor telepon tidak valid.'; }
        if (!$errors) {
            db()->prepare('UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?')
            ->execute([$name, $phone ?: null, $address ?: null, $me['id']]);
            flash('success', 'Profil berhasil diperbarui.');
            redirect('profile.php?tab=profile');
        }
        $pf = array_merge($me, ['name' => $name, 'phone' => $phone, 'address' => $address]);
        $tab = 'profile';
    }

    if ($action === 'password') {
        $tab = 'password';
        $cur = $_POST['current'] ?? '';
        $new = $_POST['new'] ?? '';
        $cnf = $_POST['confirm'] ?? '';
        $st = db()->prepare('SELECT password FROM users WHERE id = ?');
        $st->execute([$me['id']]);
        if (!password_verify($cur, (string) $st->fetchColumn())) { $errors['current'] = 'Password saat ini salah.'; }
        if (strlen($new) < 6)  { $errors['new'] = 'Password baru minimal 6 karakter.'; }
        if ($new !== $cnf)     { $errors['confirm'] = 'Konfirmasi tidak sama.'; }
        if (!$errors) {
            db()->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            flash('success', 'Password berhasil diganti.');
            redirect('profile.php?tab=password');
        }
    }
}

// Riwayat pesanan + isinya (2 query saja, bukan satu per pesanan)
$orders = [];
$items  = [];
if ($tab === 'orders') {
    $st = db()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
    $st->execute([$me['id']]);
    $orders = $st->fetchAll();
    if ($orders) {
        $ids = array_column($orders, 'id');
        $in  = implode(',', array_fill(0, count($ids), '?'));
        $st  = db()->prepare("SELECT * FROM order_items WHERE order_id IN ($in)");
        $st->execute($ids);
        foreach ($st->fetchAll() as $it) {
            $items[$it['order_id']][] = $it;
        }
    }
}
$successCode = $_GET['success'] ?? '';

$pageTitle = 'Akun saya';
include __DIR__ . '/includes/header.php';
function pinv(array $errors, string $f): string { return isset($errors[$f]) ? ' is-invalid' : ''; }
function perr(array $errors, string $f): string { return isset($errors[$f]) ? '<div class="invalid-feedback">' . e($errors[$f]) . '</div>' : ''; }
?>

<div class="container py-4">
    <h1 class="rk-page-title mb-4">Akun saya</h1>

    <div class="row g-4">
        <!-- ===== SIDEBAR ===== -->
        <div class="col-lg-3">
            <div class="rk-card p-3">
                <div class="d-flex align-items-center gap-3 p-2 mb-2">
                    <div class="rk-avatar"><?= e(mb_strtoupper(mb_substr($me['name'], 0, 1))) ?></div>
                    <div class="overflow-hidden"><div class="fw-bold text-truncate"><?= e($me['name']) ?></div><div class="small text-body-secondary text-truncate"><?= e($me['email']) ?></div></div>
                </div>
                <nav class="nav nav-pills flex-column rk-side gap-1">
                    <a class="nav-link <?= $tab === 'profile' ? 'active' : '' ?>" href="<?= url('profile.php?tab=profile') ?>"><i class="bi bi-person"></i>Profil</a>
                    <a class="nav-link <?= $tab === 'orders' ? 'active' : '' ?>" href="<?= url('profile.php?tab=orders') ?>"><i class="bi bi-receipt"></i>Riwayat pesanan</a>
                    <a class="nav-link <?= $tab === 'password' ? 'active' : '' ?>" href="<?= url('profile.php?tab=password') ?>"><i class="bi bi-key"></i>Ganti password</a>
                    <a class="nav-link" href="<?= url('logout.php?t=' . urlencode(csrf_token())) ?>"><i class="bi bi-box-arrow-right"></i>Keluar</a>
                </nav>
            </div>
        </div>

        <!-- ===== ISI TAB ===== -->
        <div class="col-lg-9">

            <?php if ($tab === 'profile'): ?>
                <div class="rk-card p-4">
                    <h2 class="h5 fw-bold mb-3">Data profil</h2>
                    <form method="post" class="needs-validation" novalidate>
                        <?= csrf_field() ?><input type="hidden" name="action" value="profile">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="name">Nama lengkap</label>
                                <input class="form-control<?= pinv($errors, 'name') ?>" id="name" name="name" value="<?= e($pf['name']) ?>" required minlength="3"><?= perr($errors, 'name') ?></div>
                            <div class="col-md-6"><label class="form-label" for="email">Email</label>
                                <input class="form-control" id="email" value="<?= e($me['email']) ?>" disabled></div>
                            <div class="col-md-6"><label class="form-label" for="phone">No. telepon</label>
                                <input class="form-control<?= pinv($errors, 'phone') ?>" id="phone" name="phone" value="<?= e($pf['phone'] ?? '') ?>" pattern="[0-9+\-\s]{8,20}"><?= perr($errors, 'phone') ?></div>
                            <div class="col-12"><label class="form-label" for="address">Alamat utama</label>
                                <textarea class="form-control" id="address" name="address" rows="3"><?= e($pf['address'] ?? '') ?></textarea>
                                <div class="form-text">Alamat ini otomatis terisi saat checkout.</div></div>
                        </div>
                        <button class="btn btn-primary mt-4" type="submit"><i class="bi bi-check2 me-1"></i>Simpan perubahan</button>
                    </form>
                </div>

            <?php elseif ($tab === 'password'): ?>
                <div class="rk-card p-4" style="max-width:520px">
                    <h2 class="h5 fw-bold mb-3">Ganti password</h2>
                    <form method="post" class="needs-validation" novalidate>
                        <?= csrf_field() ?><input type="hidden" name="action" value="password">
                        <div class="mb-3"><label class="form-label" for="current">Password saat ini</label>
                            <input type="password" class="form-control<?= pinv($errors, 'current') ?>" id="current" name="current" required><?= perr($errors, 'current') ?></div>
                        <div class="mb-3"><label class="form-label" for="new">Password baru</label>
                            <input type="password" class="form-control<?= pinv($errors, 'new') ?>" id="new" name="new" required minlength="6"><?= perr($errors, 'new') ?></div>
                        <div class="mb-3"><label class="form-label" for="confirm">Ulangi password baru</label>
                            <input type="password" class="form-control<?= pinv($errors, 'confirm') ?>" id="confirm" name="confirm" required data-match="#new"><?= perr($errors, 'confirm') ?>
                            <div class="invalid-feedback">Konfirmasi tidak sama.</div></div>
                        <button class="btn btn-primary" type="submit"><i class="bi bi-key me-1"></i>Ganti password</button>
                    </form>
                </div>

            <?php else: /* ===== TAB PESANAN ===== */ ?>

                <?php foreach ($orders as $o): if ($o['order_code'] !== $successCode) { continue; } ?>
                    <div class="alert alert-success d-flex gap-3">
                        <i class="bi bi-check-circle-fill fs-3"></i>
                        <div>
                            <h2 class="h6 fw-bold mb-1">Pesanan <?= e($o['order_code']) ?> berhasil dibuat!</h2>
                            <div class="small">Total <b><?= rupiah($o['total']) ?></b>. <?= e(PAYMENT_ACCOUNTS[$o['payment_method']] ?? '') ?>.</div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if (!$orders): ?>
                    <div class="rk-card text-center p-5">
                        <i class="bi bi-receipt display-3 text-body-secondary"></i>
                        <h2 class="h5 mt-3">Belum ada pesanan</h2>
                        <a href="<?= url('products.php') ?>" class="btn btn-primary mt-2">Mulai belanja</a>
                    </div>
                <?php else: ?>
                    <div class="rk-card p-0 overflow-hidden">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead><tr><th class="ps-4">Kode</th><th>Tanggal</th><th>Total</th><th>Status</th><th class="pe-4 text-end">Detail</th></tr></thead>
                                <tbody>
                                <?php foreach ($orders as $o): ?>
                                    <tr>
                                        <td class="ps-4 fw-semibold"><?= e($o['order_code']) ?></td>
                                        <td class="text-nowrap"><?= e(date('d M Y, H:i', strtotime($o['created_at']))) ?></td>
                                        <td class="text-nowrap"><?= rupiah($o['total']) ?></td>
                                        <td><?= order_status_badge($o['status']) ?></td>
                                        <td class="pe-4 text-end"><button class="btn btn-sm btn-outline-light" data-bs-toggle="modal" data-bs-target="#order-<?= (int) $o['id'] ?>">Lihat</button></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Modal detail tiap pesanan -->
                    <?php foreach ($orders as $o): ?>
                        <div class="modal fade" id="order-<?= (int) $o['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <div><h2 class="modal-title h5 mb-1"><?= e($o['order_code']) ?></h2><?= order_status_badge($o['status']) ?></div>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                    </div>
                                    <div class="modal-body">
                                        <?php foreach ($items[$o['id']] ?? [] as $it): ?>
                                            <div class="d-flex justify-content-between small mb-2">
                                                <span><?= (int) $it['qty'] ?> x <?= e($it['product_name']) ?></span><b class="text-nowrap ms-3"><?= rupiah($it['price'] * $it['qty']) ?></b>
                                            </div>
                                        <?php endforeach; ?>
                                        <hr>
                                        <div class="d-flex justify-content-between small mb-1"><span class="text-body-secondary">Subtotal</span><span><?= rupiah($o['subtotal']) ?></span></div>
                                        <div class="d-flex justify-content-between small mb-1"><span class="text-body-secondary">Ongkir</span><span><?= $o['shipping_cost'] > 0 ? rupiah($o['shipping_cost']) : 'Gratis' ?></span></div>
                                        <div class="d-flex justify-content-between mb-3"><b>Total</b><b><?= rupiah($o['total']) ?></b></div>
                                        <div class="small text-body-secondary">
                                            <div><i class="bi bi-person me-2"></i><?= e($o['recipient_name']) ?> &middot; <?= e($o['phone']) ?></div>
                                            <div><i class="bi bi-geo-alt me-2"></i><?= e($o['address']) ?>, <?= e($o['city']) ?> <?= e($o['postal_code']) ?></div>
                                            <div><i class="bi bi-truck me-2"></i><?= e(COURIERS[$o['courier']]['label'] ?? $o['courier']) ?></div>
                                            <div><i class="bi bi-credit-card me-2"></i><?= e(PAYMENTS[$o['payment_method']]['label'] ?? $o['payment_method']) ?></div>
                                            <?php if ($o['status'] === 'pending'): ?><div class="mt-2 text-warning"><i class="bi bi-info-circle me-2"></i><?= e(PAYMENT_ACCOUNTS[$o['payment_method']] ?? '') ?></div><?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
