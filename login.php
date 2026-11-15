<?php
/* 
login.php
Setelah berhasil, user diarahkan kembali ke halaman yang tadi dibuka ($_SESSION['after_login']).
*/
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect('profile.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $st = db()->prepare('SELECT id, password FROM users WHERE email = ?');
    $st->execute([$email]);
    $u = $st->fetch();

    if ($u && password_verify($password, $u['password'])) {
        session_regenerate_id(true);               // cegah session fixation
        $_SESSION['user_id'] = (int) $u['id'];

        // Kembali ke halaman sebelumnya jika aman (harus di dalam situs ini)
        $to = $_SESSION['after_login'] ?? '';
        unset($_SESSION['after_login']);
        if (!is_string($to) || !str_starts_with($to, BASE_URL . '/') || str_starts_with($to, BASE_URL . '//')) {
            $to = url();
        }
        header('Location: ' . $to);
        exit;
    }
    $error = 'Email atau password salah.';
}

$pageTitle = 'Masuk';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="rk-card rk-auth">
        <div class="text-center mb-4">
            <div class="rk-auth__logo"><i class="bi bi-person-lock"></i></div>
            <h1 class="h3 fw-bold mb-1">Selamat datang kembali</h1>
            <p class="text-body-secondary mb-0">Masuk untuk melanjutkan belanja.</p>
        </div>

        <?php if ($error): ?><div class="alert alert-danger py-2"><i class="bi bi-exclamation-circle me-1"></i><?= e($error) ?></div><?php endif; ?>

        <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="form-floating mb-3">
                <input type="email" class="form-control" id="email" name="email" placeholder="Email" value="<?= e($email) ?>" required autofocus>
                <label for="email">Email</label>
                <div class="invalid-feedback">Masukkan email yang valid.</div>
            </div>
            <div class="rk-pass mb-3">
                <div class="form-floating">
                    <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                    <label for="password">Password</label>
                    <div class="invalid-feedback">Password wajib diisi.</div>
                </div>
                <button type="button" class="rk-pass__toggle js-toggle-pass" data-target="#password" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
            </div>
            <button type="submit" class="btn btn-gradient btn-lg w-100">Masuk</button>
        </form>

        <p class="text-center mt-4 mb-2">Belum punya akun? <a href="<?= url('register.php') ?>" class="fw-semibold">Daftar sekarang</a></p>
        <div class="small text-body-secondary text-center border-top pt-3 mt-3">
            Akun demo: <code>user@rakitku.test</code> / <code>user123</code>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
