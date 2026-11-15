<?php
/* 
register.php
Password disimpan dengan password_hash() (tidak pernah disimpan polos).
*/
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect('profile.php');
}

$errors = [];
$old    = ['name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old['name']  = trim($_POST['name'] ?? '');
    $old['email'] = trim($_POST['email'] ?? '');
    $old['phone'] = trim($_POST['phone'] ?? '');
    $pass         = $_POST['password'] ?? '';
    $confirm      = $_POST['confirm'] ?? '';

    // ---- Validasi (ubah aturan di sini, mis. panjang password minimal) ----
    if (mb_strlen($old['name']) < 3)                                   { $errors['name']     = 'Nama minimal 3 huruf.'; }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL))             { $errors['email']    = 'Format email tidak valid.'; }
    if ($old['phone'] !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $old['phone'])) { $errors['phone'] = 'Nomor telepon tidak valid.'; }
    if (strlen($pass) < 6)                                             { $errors['password'] = 'Password minimal 6 karakter.'; }
    if ($pass !== $confirm)                                            { $errors['confirm']  = 'Konfirmasi password tidak sama.'; }

    if (!$errors) {
        $st = db()->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute([$old['email']]);
        if ($st->fetch()) {
            $errors['email'] = 'Email ini sudah terdaftar. Coba masuk.';
        }
    }

    if (!$errors) {
        db()->prepare('INSERT INTO users (name, email, password, phone) VALUES (?,?,?,?)')
>execute([$old['name'], $old['email'], password_hash($pass, PASSWORD_DEFAULT), $old['phone'] ?: null]);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) db()->lastInsertId();
        flash('success', 'Akun berhasil dibuat. Selamat datang, ' . $old['name'] . '!');
        redirect('index.php');
    }
}

$pageTitle = 'Daftar';
include __DIR__ . '/includes/header.php';
function rinv(array $errors, string $f): string { return isset($errors[$f]) ? ' is-invalid' : ''; }
function rerr(array $errors, string $f, string $fallback): string { return '<div class="invalid-feedback">' . e($errors[$f] ?? $fallback) . '</div>'; }
?>

<div class="container py-4">
    <div class="rk-card rk-auth">
        <div class="text-center mb-4">
            <div class="rk-auth__logo"><i class="bi bi-person-plus"></i></div>
            <h1 class="h3 fw-bold mb-1">Buat akun baru</h1>
            <p class="text-body-secondary mb-0">Gratis dan hanya butuh satu menit.</p>
        </div>

        <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="form-floating mb-3">
                <input type="text" class="form-control<?= rinv($errors, 'name') ?>" id="name" name="name" placeholder="Nama" value="<?= e($old['name']) ?>" required minlength="3" autofocus>
                <label for="name">Nama lengkap</label><?= rerr($errors, 'name', 'Isi nama (min. 3 huruf).') ?>
            </div>
            <div class="form-floating mb-3">
                <input type="email" class="form-control<?= rinv($errors, 'email') ?>" id="email" name="email" placeholder="Email" value="<?= e($old['email']) ?>" required>
                <label for="email">Email</label><?= rerr($errors, 'email', 'Isi email yang valid.') ?>
            </div>
            <div class="form-floating mb-3">
                <input type="tel" class="form-control<?= rinv($errors, 'phone') ?>" id="phone" name="phone" placeholder="Telepon" value="<?= e($old['phone']) ?>" pattern="[0-9+\-\s]{8,20}">
                <label for="phone">No. telepon (opsional)</label><?= rerr($errors, 'phone', 'Nomor telepon tidak valid.') ?>
            </div>
            <div class="rk-pass mb-3">
                <div class="form-floating">
                    <input type="password" class="form-control<?= rinv($errors, 'password') ?>" id="password" name="password" placeholder="Password" required minlength="6">
                    <label for="password">Password (min. 6 karakter)</label><?= rerr($errors, 'password', 'Password minimal 6 karakter.') ?>
                </div>
                <button type="button" class="rk-pass__toggle js-toggle-pass" data-target="#password" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
            </div>
            <div class="form-floating mb-4">
                <input type="password" class="form-control<?= rinv($errors, 'confirm') ?>" id="confirm" name="confirm" placeholder="Ulangi password" required data-match="#password">
                <label for="confirm">Ulangi password</label><?= rerr($errors, 'confirm', 'Konfirmasi password tidak sama.') ?>
            </div>
            <button type="submit" class="btn btn-gradient btn-lg w-100">Daftar</button>
        </form>

        <p class="text-center mt-4 mb-0">Sudah punya akun? <a href="<?= url('login.php') ?>" class="fw-semibold">Masuk</a></p>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
