<?php
declare(strict_types=1);

/**
 * Autentikasi demo untuk aplikasi internal pengurus.
 * Pada pengembangan lanjutan, pindahkan kredensial ke tabel pengguna
 * dan gunakan password_hash()/password_verify() dari database.
 */
const APP_USERNAME      = 'admin';
const APP_PASSWORD_HASH = '$2y$10$cqMv84QwUXOB55NBFbEnzeJByltYuXoXsCcXX7k/eYCPP53VMtbnG'; // admin123
const APP_NAMA          = 'Slamet Riyadi';
const APP_ROLE      = 'Pengurus Kost';
const APP_INISIAL   = 'SR';

function attempt_login(string $username, string $password): bool
{
    if (hash_equals(APP_USERNAME, strtolower(trim($username))) && password_verify($password, APP_PASSWORD_HASH)) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'username' => APP_USERNAME,
            'nama'     => APP_NAMA,
            'role'     => APP_ROLE,
            'inisial'  => APP_INISIAL,
        ];
        return true;
    }
    return false;
}

function current_user(): array
{
    return $_SESSION['user'] ?? [
        'username' => '',
        'nama'     => 'Tamu',
        'role'     => '',
        'inisial'  => '?',
    ];
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash('error', 'Silakan masuk terlebih dahulu untuk membuka halaman tersebut.');
        redirect('login.php');
    }
}

function require_guest(): void
{
    if (is_logged_in()) {
        redirect('index.php');
    }
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
