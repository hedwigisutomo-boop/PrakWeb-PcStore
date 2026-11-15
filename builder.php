<?php
/* 
builder.php PC BUILDER MANUAL

Halaman ini hanya menyiapkan kerangka HTML (daftar slot + modal).
Logikanya (pilih part, cek kompatibilitas, hitung total) ada di assets/js/builder.js.

Bisa dibuka dengan part terisi:  builder.php?parts=1,10,18   (ID produk, dipisah koma)
Dipakai oleh tombol "Edit di PC Builder" di paket rakitan beranda.
*/
require_once __DIR__ . '/includes/functions.php';

// SLOT: slug kategori => [label, ikon, wajib?]
// Slug harus sama dengan kolom `slug` di tabel categories. Urutan di sini = urutan tampil.
$SLOTS = [
    'processor'   => ['Processor',     'bi-cpu',          true],
    'motherboard' => ['Motherboard',   'bi-motherboard',  true],
    'ram'         => ['RAM',           'bi-memory',       true],
    'vga'         => ['VGA / GPU',     'bi-gpu-card',     false],
    'storage'     => ['Storage',       'bi-device-ssd',   true],
    'psu'         => ['Power Supply',  'bi-plug',         true],
    'casing'      => ['Casing',        'bi-pc',           true],
    'cooler'      => ['Cooler',        'bi-fan',          false],
];

// Part awal dari URL (?parts=1,2,3) -> dikirim ke JavaScript
$preload = [];
if (!empty($_GET['parts'])) {
    $ids   = array_map('intval', explode(',', $_GET['parts']));
    $found = get_products_by_ids($ids);
    foreach ($ids as $id) {
        if (isset($found[$id]) && isset($SLOTS[$found[$id]['cat_slug']])) {
            $preload[] = product_api_row($found[$id]);
        }
    }
}

$pageTitle   = 'PC Builder';
$pageDesc    = 'Rakit PC sendiri: pilih part dan cek kompatibilitas socket, RAM, dan daya PSU secara otomatis.';
$extraScripts = ['assets/js/builder.js'];
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= url() ?>">Beranda</a></li><li class="breadcrumb-item active">PC Builder</li></ol></nav>
    <h1 class="rk-page-title mb-1"><i class="bi bi-tools me-2 text-info"></i>PC Builder</h1>
    <p class="text-body-secondary mb-4">Pilih part untuk setiap slot. Pengecekan socket, tipe RAM, dan daya PSU berjalan otomatis.</p>

    <div class="row g-4">
        <!-- ===== DAFTAR SLOT ===== -->
        <div class="col-lg-8">
            <div class="d-grid gap-3" id="slotList">
                <?php foreach ($SLOTS as $key => [$label, $icon, $required]): ?>
                    <div class="rk-card rk-slot" data-slot="<?= e($key) ?>" data-label="<?= e($label) ?>" data-icon="<?= e($icon) ?>" data-required="<?= $required ? 1 : 0 ?>">
                        <div class="rk-slot__icon"><i class="bi <?= e($icon) ?>"></i></div>
                        <div class="rk-slot__body">
                            <div class="rk-slot__label"><?= e($label) ?> <?= $required ? '<span class="text-danger">*</span>' : '<span class="fw-normal">(opsional)</span>' ?></div>
                            <div class="rk-slot__name rk-slot__empty">Belum dipilih</div>
                            <div class="small text-body-secondary rk-slot__meta"></div>
                        </div>
                        <div class="rk-slot__actions d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-primary btn-sm js-pick"><i class="bi bi-plus-lg me-1"></i>Pilih</button>
                            <button type="button" class="btn btn-outline-light btn-sm js-clear d-none" aria-label="Hapus <?= e($label) ?>"><i class="bi bi-trash"></i></button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="small text-body-secondary mt-3 mb-0"><span class="text-danger">*</span> wajib untuk PC yang bisa menyala. Pilihanmu tersimpan otomatis di browser ini.</p>
        </div>

        <!-- ===== RINGKASAN (menempel saat scroll di layar besar) ===== -->
        <div class="col-lg-4">
            <div class="rk-card p-4 rk-summary">
                <h2 class="h5 fw-bold mb-3">Ringkasan rakitan</h2>

                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-body-secondary">Kelengkapan part wajib</span><span id="bProgressText">0/6</span>
                </div>
                <div class="progress mb-3" role="progressbar" aria-label="Kelengkapan"><div class="progress-bar" id="bProgress" style="width:0%"></div></div>

                <div class="d-flex justify-content-between align-items-end mb-1">
                    <span class="text-body-secondary">Total harga</span>
                    <span class="rk-price" id="bTotal" style="font-size:1.6rem">Rp 0</span>
                </div>
                <div class="small text-body-secondary mb-3"><span id="bCount">0</span> part dipilih &middot; <span id="bWatt">estimasi daya belum tersedia</span></div>

                <div id="bIssues" class="mb-3"></div>

                <button type="button" class="btn btn-gradient w-100 mb-2" id="addAll" disabled><i class="bi bi-cart-plus me-2"></i>Tambahkan semua ke keranjang</button>
                <button type="button" class="btn btn-outline-light w-100" id="resetBuild"><i class="bi bi-arrow-counterclockwise me-1"></i>Kosongkan semua</button>
            </div>
        </div>
    </div>
</div>

<!-- ===== MODAL PILIH PART ===== -->
<div class="modal fade" id="pickerModal" tabindex="-1" aria-labelledby="pickerTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header flex-wrap gap-2">
                <h2 class="modal-title h5" id="pickerTitle">Pilih part</h2>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Tutup"></button>
                <div class="w-100 d-flex flex-wrap gap-3 align-items-center">
                    <input type="search" id="pickerSearch" class="form-control flex-grow-1" style="min-width:200px;width:auto" placeholder="Cari nama atau merek...">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="onlyCompat" checked>
                        <label class="form-check-label small" for="onlyCompat">Hanya yang cocok</label>
                    </div>
                </div>
            </div>
            <div class="modal-body p-0" id="pickerList"></div>
        </div>
    </div>
</div>

<script>window.RK_PRELOAD = <?= json_encode($preload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
