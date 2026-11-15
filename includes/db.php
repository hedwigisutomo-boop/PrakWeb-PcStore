<?php
/* 
includes/db.php koneksi database (PDO).
Pakai: $rows = db()->query('SELECT ...')->fetchAll();
       $st = db()->prepare('SELECT * FROM products WHERE id = ?'); $st->execute([$id]);
*/
require_once __DIR__ . '/../config/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $ex) {
            http_response_code(500);
            echo '<!doctype html><meta charset="utf-8"><title>Database belum siap</title>'
               . '<body style="font-family:system-ui;max-width:560px;margin:15vh auto;padding:0 1rem">'
               . '<h1>Database belum siap</h1>'
               . '<p>Pastikan <b>MySQL</b> di XAMPP sudah Start, lalu import <code>database.sql</code> lewat phpMyAdmin '
               . 'dan cek pengaturan di <code>config/config.php</code>.</p>'
               . '<p style="color:#888">Detail: ' . htmlspecialchars($ex->getMessage()) . '</p></body>';
            exit;
        }
    }
    return $pdo;
}
