# RakitKu - (Gak tau nama webnya apa bisa di ganti nanti)

## Cara menjalankan (XAMPP)
1. Salin folder `pcstore` ke `C:\xampp\htdocs\`
2. Buka XAMPP Control Panel, Start **Apache** dan **MySQL**
3. Buka `http://localhost/phpmyadmin` -> tab **Import** -> pilih `database.sql` -> Go
4. Buka `http://localhost/pcstore/`
5. Buka folder di VS Code (File > Open Folder). Ekstensi yang disarankan: PHP Intelephense.

Butuh internet (Bootstrap, ikon, dan font dimuat dari CDN).

Akun demo: `user@rakitku.test` / `user123`  |  admin: `admin@rakitku.test` / `admin123`
(Panel admin belum dibuat; kolom `role` sudah siap.)

Jika folder tidak bernama `pcstore`, ubah `BASE_URL` di `config/config.php` dan path 404 di `.htaccess`.

## Peta file: mau mengubah apa -> buka file managit init -b main

| Ingin mengubah | File |
|---|---|
| Nama toko, alamat, telepon, email | `config/config.php` |
| Password/nama database | `config/config.php` (DB_*) |
| Ongkir, kurir, metode bayar, rekening | `config/config.php` (COURIERS, PAYMENTS, PAYMENT_ACCOUNTS) |
| Batas gratis ongkir, produk per halaman | `config/config.php` (FREE_SHIPPING_MIN, PER_PAGE) |
| Isi paket rakitan di beranda | `config/config.php` (PRESETS, isi dengan ID produk) |
| **Warna tema** | `assets/css/style.css` bagian 1 (`--rk-brand`, `--rk-brand-2`, `--rk-bg`) |
| Efek hover kartu produk | `style.css` bagian 5 (`.rk-product:hover`) |
| Warna/teks badge Diskon/Baru/Best Seller | `style.css` (`.rk-badge--*`) dan `product_badges()` di `includes/functions.php` |
| Bentuk kartu produk | `render_product_card()` di `includes/functions.php` (satu tempat, dipakai semua halaman) |
| Format harga "Rp 3.500.000" | `rupiah()` di `includes/functions.php` (dan `rupiah()` di `assets/js/app.js`) |
| Navbar / footer | `includes/header.php` / `includes/footer.php` |
| Slide hero, kategori, bagian beranda | `index.php` (tiap bagian diberi komentar "BAGIAN n") |
| Filter & urutan katalog | `products.php` (array `$sorts`, bagian WHERE) |
| Aturan kompatibilitas PC Builder | `assets/js/builder.js` fungsi `findIssues()` |
| Slot PC Builder (tambah/kurangi) | `builder.php` array `$SLOTS` |
| Validasi form | bagian "Validasi" di `checkout.php`, `register.php`, dll. |
| Produk, harga, stok, diskon | tabel `products` di phpMyAdmin (atau `database.sql`) |

## Menambah produk
Di phpMyAdmin tabel `products` -> Insert. Kolom penting:
- `discount_percent` 0-90 -> badge "Diskon X%" otomatis
- `is_new` / `is_bestseller` = 1 -> badge "Baru" / "Best Seller"
- `specs` berisi JSON, contoh `{"Core":"6","TDP":"65 W"}`
- `socket` / `ram_type` / `wattage` / `tdp` dipakai cek kompatibilitas builder
  (Processor: socket+tdp, Motherboard: socket+ram_type, RAM: ram_type, VGA: tdp, PSU: wattage)
- `image`: nama file di `assets/img/products/` (boleh beberapa, pisah koma). Jika belum ada foto, tampil ikon kategori.

## Menambah halaman baru
Salin pola ini:
```php
<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Judul Halaman';
include __DIR__ . '/includes/header.php';
?>
<div class="container py-4"> ...isi... </div>
<?php include __DIR__ . '/includes/footer.php'; ?>
```

## Struktur
```
index.php products.php product.php builder.php cart.php checkout.php
login.php register.php logout.php profile.php about.php contact.php compare.php 404.php
api/        cart.php (tambah/ubah/hapus keranjang), products.php (data untuk builder)
config/     config.php (semua pengaturan)
includes/   db.php, functions.php, header.php, footer.php
assets/     css/style.css, js/app.js (semua halaman), js/builder.js, img/products/
database.sql
```

## Konsep keamanan yang dipakai (bagus untuk laporan)
Prepared statement PDO (anti SQL injection), `e()` / htmlspecialchars (anti XSS), token CSRF di semua form,
`password_hash` / `password_verify`, `session_regenerate_id` saat login, transaksi database + cek stok saat checkout.
