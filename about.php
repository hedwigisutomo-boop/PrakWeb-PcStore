<?php
/* 
about.php tentang kami (cerita toko, angka, cara kerja, FAQ)
Semua teks di sini statis: tinggal ubah langsung di HTML.
*/
require_once __DIR__ . '/includes/functions.php';

$stats = [
    'products' => (int) db()->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'brands'   => (int) db()->query('SELECT COUNT(DISTINCT brand) FROM products')->fetchColumn(),
    'orders'   => (int) db()->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
];

$pageTitle = 'Tentang Kami';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= url() ?>">Beranda</a></li><li class="breadcrumb-item active">Tentang</li></ol></nav>

    <section class="rk-cta text-center mb-5">
        <span class="rk-eyebrow">Tentang <?= e(SITE_NAME) ?></span>
        <h1 class="fw-bold mt-3 mb-3">Merakit PC seharusnya <span class="rk-text-gradient">menyenangkan.</span></h1>
        <p class="text-body-secondary mx-auto mb-0" style="max-width:640px">
            <?= e(SITE_NAME) ?> lahir dari satu masalah sederhana: banyak orang ingin merakit PC sendiri tapi takut salah beli part.
            Kami menjual part original dan membuat PC Builder yang mengecek kecocokan untukmu.
        </p>
    </section>

    <section class="row g-3 text-center mb-5">
        <div class="col-4"><div class="rk-card p-3 p-md-4"><div class="rk-price rk-text-gradient" style="font-size:2rem"><?= $stats['products'] ?>+</div><div class="text-body-secondary small">Produk tersedia</div></div></div>
        <div class="col-4"><div class="rk-card p-3 p-md-4"><div class="rk-price rk-text-gradient" style="font-size:2rem"><?= $stats['brands'] ?>+</div><div class="text-body-secondary small">Merek resmi</div></div></div>
        <div class="col-4"><div class="rk-card p-3 p-md-4"><div class="rk-price rk-text-gradient" style="font-size:2rem"><?= $stats['orders'] ?></div><div class="text-body-secondary small">Pesanan diproses</div></div></div>
    </section>

    <section class="mb-5">
        <h2 class="rk-section__title mb-3">Kenapa belanja di sini?</h2>
        <div class="row g-3">
            <?php
            // Tambah/ubah kartu keunggulan cukup dengan mengedit array ini: [ikon, judul, penjelasan]
            $values = [
                ['bi-patch-check', 'Original & bergaransi', 'Semua produk dari distributor resmi dengan garansi.'],
                ['bi-shield-check', 'Anti salah beli', 'PC Builder mengecek socket, tipe RAM, dan daya PSU otomatis.'],
                ['bi-truck', 'Dikirim aman', 'Packing berlapis supaya part sensitif sampai dengan selamat.'],
                ['bi-headset', 'Konsultasi gratis', 'Tim kami siap membantu menyusun rakitan sesuai budget.'],
            ];
            foreach ($values as [$icon, $title, $text]): ?>
                <div class="col-12 col-md-6 col-lg-3">
                    <div class="rk-card p-4 h-100"><span class="rk-cat__icon mb-3"><i class="bi <?= $icon ?>"></i></span><h3 class="h6 fw-bold"><?= e($title) ?></h3><p class="text-body-secondary small mb-0"><?= e($text) ?></p></div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="mb-5">
        <h2 class="rk-section__title mb-3">Cara merakit di <?= e(SITE_NAME) ?></h2>
        <div class="row g-3">
            <div class="col-md-4"><div class="rk-card p-4 h-100"><span class="rk-eyebrow mb-2">Langkah 1</span><h3 class="h6 fw-bold">Pilih part</h3><p class="text-body-secondary small mb-0">Buka PC Builder dan pilih part untuk tiap slot, atau mulai dari paket siap pakai.</p></div></div>
            <div class="col-md-4"><div class="rk-card p-4 h-100"><span class="rk-eyebrow mb-2">Langkah 2</span><h3 class="h6 fw-bold">Cek kompatibilitas</h3><p class="text-body-secondary small mb-0">Peringatan muncul otomatis jika ada part yang tidak cocok satu sama lain.</p></div></div>
            <div class="col-md-4"><div class="rk-card p-4 h-100"><span class="rk-eyebrow mb-2">Langkah 3</span><h3 class="h6 fw-bold">Checkout</h3><p class="text-body-secondary small mb-0">Masukkan semua ke keranjang, isi alamat, pilih kurir dan pembayaran.</p></div></div>
        </div>
    </section>

    <section class="mb-4" style="max-width:820px">
        <h2 class="rk-section__title mb-3">Pertanyaan umum</h2>
        <div class="accordion" id="faq">
            <?php
            $faq = [
                ['Apakah semua produk original?', 'Ya. Semua produk berasal dari distributor resmi dan dilengkapi garansi sesuai ketentuan merek.'],
                ['Berapa lama pengiriman?', 'Umumnya 1-3 hari kerja tergantung kurir dan kota tujuan. Pesanan sebelum pukul 15.00 diproses di hari yang sama.'],
                ['Apakah bisa retur?', 'Bisa dalam 7 hari jika barang cacat atau tidak sesuai pesanan, dengan syarat kemasan dan kelengkapan utuh.'],
                ['Bagaimana jika part pilihanku tidak cocok?', 'Gunakan PC Builder. Jika masih ragu, hubungi kami lewat halaman Kontak dan kami bantu cek.'],
            ];
            foreach ($faq as $i => [$q, $a]): ?>
                <div class="accordion-item">
                    <h3 class="accordion-header"><button class="accordion-button <?= $i ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#faq<?= $i ?>"><?= e($q) ?></button></h3>
                    <div id="faq<?= $i ?>" class="accordion-collapse collapse <?= $i ? '' : 'show' ?>" data-bs-parent="#faq"><div class="accordion-body text-body-secondary"><?= e($a) ?></div></div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
