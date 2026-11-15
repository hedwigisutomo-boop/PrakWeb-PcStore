<?php
/* 
api/products.php data produk untuk PC Builder (modal "Pilih part").
GET: category=<slug>  [q=kata]
Balasan JSON: daftar produk satu kategori, termurah dulu.
Format tiap produk ada di fungsi product_api_row() (includes/functions.php).
*/
require_once __DIR__ . '/../includes/functions.php';

$slug = $_GET['category'] ?? '';
$sql  = PRODUCT_SELECT . ' WHERE c.slug = ?';
$args = [$slug];

if (!empty($_GET['q'])) {
    $sql   .= ' AND (p.name LIKE ? OR p.brand LIKE ?)';
    $like   = '%' . $_GET['q'] . '%';
    array_push($args, $like, $like);
}
$sql .= ' ORDER BY (p.price * (100 - p.discount_percent) / 100) ASC';

$st = db()->prepare($sql);
$st->execute($args);

json_response(['ok' => true, 'products' => array_map('product_api_row', $st->fetchAll())]);
