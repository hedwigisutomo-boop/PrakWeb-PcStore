<?php
// api/cart.php - dipanggil oleh assets/js/app.js lewat fetch().
// POST: action = add | set | remove, id, qty, csrf
// Balasan JSON: {ok, msg, count, subtotal, ...}
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'msg' => 'Metode tidak diizinkan.'], 405);
}
if (!csrf_valid()) {
    json_response(['ok' => false, 'msg' => 'Sesi kedaluwarsa, muat ulang halaman.'], 419);
}

$action = $_POST['action'] ?? '';
$id     = (int) ($_POST['id'] ?? 0);
$qty    = (int) ($_POST['qty'] ?? 1);
$result = ['ok' => true, 'msg' => ''];

switch ($action) {
    case 'add':
        $result = cart_add($id, $qty);
        break;
    case 'add_many':   // dipakai PC Builder: id[]=1&id[]=2
        $added = 0;
        foreach ((array) ($_POST['ids'] ?? []) as $pid) {
            if (cart_add((int) $pid, 1)['ok']) {
                $added++;
            }
        }
        $result = ['ok' => $added > 0, 'msg' => $added . ' part masuk keranjang.'];
        break;
    case 'set':
        cart_set($id, $qty);
        break;
    case 'remove':
        cart_set($id, 0);
        break;
    default:
        json_response(['ok' => false, 'msg' => 'Aksi tidak dikenal.'], 400);
}

$detail = cart_detail();
$result['count']        = $detail['count'];
$result['subtotal']     = $detail['subtotal'];
$result['subtotal_fmt'] = rupiah($detail['subtotal']);
foreach ($detail['rows'] as $r) {
    if ((int) $r['product']['id'] === $id) {
        $result['qty']      = $r['qty'];
        $result['line_fmt'] = rupiah($r['line']);
    }
}
json_response($result);
