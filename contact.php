<?php
/* 
contact.php kontak. Pesan dari form disimpan ke tabel contact_messages
(bisa dilihat di phpMyAdmin).
*/
require_once __DIR__ . '/includes/functions.php';

$errors = [];
$me     = current_user();
$old    = ['name' => $me['name'] ?? '', 'email' => $me['email'] ?? '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($old as $k => $_) {
        $old[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    if (mb_strlen($old['name']) < 3)                         { $errors['name']    = 'Nama minimal 3 huruf.'; }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL))   { $errors['email']   = 'Email tidak valid.'; }
    if (mb_strlen($old['subject']) < 3)                      { $errors['subject'] = 'Isi subjek pesan.'; }
    if (mb_strlen($old['message']) < 10)                     { $errors['message'] = 'Pesan minimal 10 karakter.'; }

    if (!$errors) {
        db()->prepare('INSERT INTO contact_messages (name, email, subject, message) VALUES (?,?,?,?)')
>execute([$old['name'], $old['email'], mb_substr($old['subject'], 0, 150), $old['message']]);
        flash('success', 'Pesanmu sudah terkirim. Kami akan membalas lewat email secepatnya.');
        redirect('contact.php');
    }
}

$pageTitle = 'Kontak';
include __DIR__ . '/includes/header.php';
function cinv(array $errors, string $f): string { return isset($errors[$f]) ? ' is-invalid' : ''; }
function cerr(array $errors, string $f, string $fb): string { return '<div class="invalid-feedback">' . e($errors[$f] ?? $fb) . '</div>'; }
?>

<div class="container py-4">
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= url() ?>">Beranda</a></li><li class="breadcrumb-item active">Kontak</li></ol></nav>
    <h1 class="rk-page-title mb-1">Hubungi kami</h1>
    <p class="text-body-secondary mb-4">Ada pertanyaan soal part atau pesananmu? Kirim pesan dan kami balas secepatnya.</p>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="rk-card p-4">
                <form method="post" class="needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label" for="name">Nama</label>
                            <input class="form-control<?= cinv($errors, 'name') ?>" id="name" name="name" value="<?= e($old['name']) ?>" required minlength="3"><?= cerr($errors, 'name', 'Isi nama.') ?></div>
                        <div class="col-md-6"><label class="form-label" for="email">Email</label>
                            <input type="email" class="form-control<?= cinv($errors, 'email') ?>" id="email" name="email" value="<?= e($old['email']) ?>" required><?= cerr($errors, 'email', 'Isi email yang valid.') ?></div>
                        <div class="col-12"><label class="form-label" for="subject">Subjek</label>
                            <input class="form-control<?= cinv($errors, 'subject') ?>" id="subject" name="subject" value="<?= e($old['subject']) ?>" required maxlength="150"><?= cerr($errors, 'subject', 'Isi subjek.') ?></div>
                        <div class="col-12"><label class="form-label" for="message">Pesan</label>
                            <textarea class="form-control<?= cinv($errors, 'message') ?>" id="message" name="message" rows="5" required minlength="10"><?= e($old['message']) ?></textarea><?= cerr($errors, 'message', 'Pesan minimal 10 karakter.') ?></div>
                    </div>
                    <button class="btn btn-gradient btn-lg mt-4" type="submit"><i class="bi bi-send me-2"></i>Kirim pesan</button>
                </form>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="rk-card p-4 mb-3">
                <ul class="list-unstyled mb-0">
                    <li class="d-flex gap-3 mb-3"><i class="bi bi-geo-alt fs-4 text-info"></i><div><b>Alamat</b><div class="text-body-secondary small"><?= e(SITE_ADDRESS) ?></div></div></li>
                    <li class="d-flex gap-3 mb-3"><i class="bi bi-telephone fs-4 text-info"></i><div><b>Telepon / WhatsApp</b><div class="text-body-secondary small"><?= e(SITE_PHONE) ?></div></div></li>
                    <li class="d-flex gap-3 mb-3"><i class="bi bi-envelope fs-4 text-info"></i><div><b>Email</b><div class="text-body-secondary small"><?= e(SITE_EMAIL) ?></div></div></li>
                    <li class="d-flex gap-3"><i class="bi bi-clock fs-4 text-info"></i><div><b>Jam buka</b><div class="text-body-secondary small">Senin - Sabtu, 09.00 - 20.00 WIB</div></div></li>
                </ul>
            </div>
            <!-- Peta OpenStreetMap -->
            <div class="rk-card overflow-hidden">
                <iframe title="Peta lokasi toko" width="100%" height="260" style="border:0;display:block;filter:invert(.9) hue-rotate(180deg)" loading="lazy"
                        src="https://www.openstreetmap.org/export/embed.html?bbox=110.80%2C-7.585%2C110.84%2C-7.55&amp;layer=mapnik&amp;marker=-7.5666%2C110.8167"></iframe>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
