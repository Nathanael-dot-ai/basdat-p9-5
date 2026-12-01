<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

define('APP_NAME', 'Kost Cahaya Putra');
define('APP_TAGLINE', 'Sistem Manajemen Sewa');
define('APP_VERSION', 'Fase 4 · 2026');

/* Base URL otomatis: aman dijalankan dari root maupun subfolder. */
$scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$segments   = array_values(array_filter(explode('/', trim($scriptPath, '/')), static fn ($s) => $s !== ''));
array_pop($segments);
$modules = ['pembayaran', 'penghuni', 'kamar', 'fasilitas', 'laporan'];
if ($segments !== [] && in_array(end($segments), $modules, true)) {
    array_pop($segments);
}
define('BASE_URL', $segments === [] ? '' : '/' . implode('/', $segments));

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/auth.php';
