<?php
/* 
includes/footer.php bagian bawah SEMUA halaman (footer, toast, script).
Script tambahan per halaman: isi $extraScripts = ['assets/js/builder.js']; sebelum include footer.
*/
$extraScripts = $extraScripts ?? [];
?>
</main>

<footer class="rk-footer">
    <div class="container">
        <div class="row g-4 pb-4">
            <div class="col-12 col-md-6 col-lg-4">
                <a class="rk-brand" href="<?= url() ?>"><i class="bi bi-cpu-fill me-1"></i><?= e(SITE_NAME) ?></a>
                <p class="mt-3 pe-lg-5"><?= e(SITE_TAGLINE) ?>. Semua part original dan bergaransi, plus PC Builder yang mengecek kompatibilitas untukmu.</p>
                <div class="rk-social">
                    <a href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="#" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
                    <a href="#" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                    <a href="#" aria-label="TikTok"><i class="bi bi-tiktok"></i></a>
                </div>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <h6>Belanja</h6>
                <ul class="list-unstyled">
                    <li><a href="<?= url('products.php') ?>">Semua produk</a></li>
                    <li><a href="<?= url('products.php?category=processor') ?>">Processor</a></li>
                    <li><a href="<?= url('products.php?category=vga') ?>">VGA / GPU</a></li>
                    <li><a href="<?= url('builder.php') ?>">PC Builder</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <h6>Akun</h6>
                <ul class="list-unstyled">
                    <li><a href="<?= url('login.php') ?>">Masuk</a></li>
                    <li><a href="<?= url('register.php') ?>">Daftar</a></li>
                    <li><a href="<?= url('profile.php?tab=orders') ?>">Pesanan saya</a></li>
                    <li><a href="<?= url('cart.php') ?>">Keranjang</a></li>
                </ul>
            </div>
            <div class="col-12 col-md-6 col-lg-4">
                <h6>Hubungi kami</h6>
                <ul class="list-unstyled">
                    <li><i class="bi bi-geo-alt me-2"></i><?= e(SITE_ADDRESS) ?></li>
                    <li><i class="bi bi-telephone me-2"></i><?= e(SITE_PHONE) ?></li>
                    <li><i class="bi bi-envelope me-2"></i><?= e(SITE_EMAIL) ?></li>
                </ul>
            </div>
        </div>
        <div class="border-top py-3 d-flex flex-column flex-md-row justify-content-between small">
            <span>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. Dibuat untuk tugas web e-commerce.</span>
            <span><a href="<?= url('about.php') ?>">Tentang</a> &middot; <a href="<?= url('contact.php') ?>">Kontak</a></span>
        </div>
    </div>
</footer>

<!-- Bar "Bandingkan produk" (muncul otomatis saat ada produk yang dipilih; diatur app.js) -->
<div class="rk-compare-bar" id="compareBar" role="status">
    <i class="bi bi-arrow-left-right text-info"></i>
    <span><b id="compareCount">0</b> produk dipilih</span>
    <a href="<?= url('compare.php') ?>" class="btn btn-primary btn-sm" id="compareGo">Bandingkan</a>
    <button type="button" class="btn btn-sm btn-outline-light" id="compareClear" aria-label="Kosongkan"><i class="bi bi-x-lg"></i></button>
</div>

<!-- Wadah toast notifikasi (dipakai app.js: showToast('pesan', 'success')) -->
<div class="toast-container position-fixed top-0 end-0 p-3" id="toastWrap" style="margin-top: 70px"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= url('assets/js/app.js') ?>?v=<?= @filemtime(__DIR__ . '/../assets/js/app.js') ?: 1 ?>"></script>
<?php foreach ($extraScripts as $s): ?>
    <script src="<?= url($s) ?>?v=<?= @filemtime(__DIR__ . '/../' . $s) ?: 1 ?>"></script>
<?php endforeach; ?>
</body>
</html>
