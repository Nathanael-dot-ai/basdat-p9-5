<?php
declare(strict_types=1);

/**
 * Konfigurasi koneksi database.
 * Sesuaikan DB_USER / DB_PASS bila MySQL lokal Anda memakai password.
 */
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'kost_cahaya_putra';
const DB_USER = 'root';
const DB_PASS = '';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit(
        '<div style="font-family:sans-serif;max-width:640px;margin:80px auto;padding:32px;border:1px solid #e5ded0;border-radius:16px">' .
        '<h2 style="margin-top:0">Database belum terhubung</h2>' .
        '<p>Impor <code>database/kost_cahaya_putra.sql</code> melalui phpMyAdmin, lalu periksa konfigurasi di <code>config/db.php</code>.</p>' .
        '<p style="color:#a33">' . htmlspecialchars($e->getMessage()) . '</p></div>'
    );
}
