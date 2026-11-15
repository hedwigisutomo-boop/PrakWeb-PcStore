<?php
/* 
logout.php Dipanggil dari menu akun dengan token CSRF di URL (?t=...).
Keranjang tetap disimpan; hanya status login yang dihapus.
*/
require_once __DIR__ . '/includes/functions.php';

if (csrf_valid($_GET['t'] ?? '')) {
    unset($_SESSION['user_id']);
    session_regenerate_id(true);
    flash('info', 'Kamu sudah keluar.');
}
redirect('index.php');
