<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';
require_guest();

$error = null;
$flashes = take_flashes();
if (!empty($flashes)) {
    $error = $flashes[0]['message'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = post_string('username');
    $password = post_string('password');
    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } elseif (attempt_login($username, $password)) {
        flash('success', 'Selamat datang kembali, ' . APP_NAMA . '.');
        redirect('index.php');
    } else {
        $error = 'Username atau password belum tepat. Coba kembali.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#103B34">
    <title>Masuk · <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>?v=1">
</head>
<body class="auth-body">
<div class="auth">
    <section class="auth-visual">
        <div class="auth-brand">
            <span class="auth-brand__mark">
                <svg viewBox="0 0 40 40" fill="none">
                    <path d="M7 33V17.5L20 7l13 10.5V33" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"/>
                    <path d="M14.5 33V23h11v10" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"/>
                    <circle cx="29.5" cy="11.5" r="3.4" fill="#E2A24A"/>
                </svg>
            </span>
            <div>
                <span class="auth-brand__kicker">Kost</span>
                <div class="auth-brand__name">Cahaya Putra</div>
            </div>
        </div>

        <div class="auth-quote">
            <p class="eyebrow">Sistem Manajemen Sewa</p>
            <h1>Satu tempat untuk <em>setiap</em> catatan penghuni.</h1>
            <p>Kelola kamar, penghuni, fasilitas, dan pembayaran sewa dalam satu basis data yang rapi — dibangun dari ERD, dinormalisasi hingga 3NF, dan diimplementasikan sebagai aplikasi web.</p>
        </div>

        <div class="auth-art" aria-hidden="true">
            <svg viewBox="0 0 560 255" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="438" cy="52" r="24" fill="#E2A24A" fill-opacity=".92"/>
                <circle cx="438" cy="52" r="38" stroke="#E2A24A" stroke-opacity=".28"/>
                <circle cx="438" cy="52" r="52" stroke="#E2A24A" stroke-opacity=".14"/>
                <path d="M399 52h-12M489 52h12M438 1v12M438 91v12M414 28l-8-8M462 76l8 8M462 28l8-8M414 76l-8 8" stroke="#F0C47F" stroke-opacity=".55" stroke-linecap="round"/>

                <path d="M74 228h434" stroke="#DCE8E1" stroke-opacity=".35" stroke-linecap="round"/>
                <path d="M111 228V101l137-65 137 65v127" stroke="#F5EFE3" stroke-opacity=".72" stroke-width="2"/>
                <path d="M111 101h274" stroke="#F5EFE3" stroke-opacity=".42" stroke-width="2"/>
                <path d="M248 36v65" stroke="#F5EFE3" stroke-opacity=".22" stroke-width="2"/>
                <path d="M124 228V112h248v116" stroke="#F5EFE3" stroke-opacity=".22"/>

                <rect x="151" y="137" width="43" height="34" rx="3" fill="#E2A24A" fill-opacity=".20" stroke="#F0C47F" stroke-opacity=".8"/>
                <path d="M172.5 137v34M151 154h43" stroke="#F0C47F" stroke-opacity=".55"/>
                <rect x="226" y="137" width="43" height="34" rx="3" fill="#E2A24A" fill-opacity=".20" stroke="#F0C47F" stroke-opacity=".8"/>
                <path d="M247.5 137v34M226 154h43" stroke="#F0C47F" stroke-opacity=".55"/>
                <rect x="302" y="137" width="43" height="34" rx="3" fill="#E2A24A" fill-opacity=".20" stroke="#F0C47F" stroke-opacity=".8"/>
                <path d="M323.5 137v34M302 154h43" stroke="#F0C47F" stroke-opacity=".55"/>

                <rect x="223" y="191" width="50" height="37" rx="3" stroke="#F5EFE3" stroke-opacity=".75"/>
                <path d="M248 191v37" stroke="#F5EFE3" stroke-opacity=".4"/>
                <circle cx="264" cy="211" r="2" fill="#E2A24A"/>

                <path d="M120 228c0-9 8-16 18-16s18 7 18 16" stroke="#9EC1AE" stroke-opacity=".7" stroke-width="2"/>
                <path d="M138 211v-20M138 199c-9 0-15-6-15-13 8 0 15 5 15 13ZM138 194c8 0 14-5 14-12-8 0-14 5-14 12Z" stroke="#9EC1AE" stroke-opacity=".8"/>
                <path d="M366 228c0-8 7-14 16-14s16 6 16 14" stroke="#9EC1AE" stroke-opacity=".65" stroke-width="2"/>
                <path d="M382 213v-17M382 202c-7 0-12-5-12-11 7 0 12 4 12 11ZM382 198c6 0 11-4 11-10-6 0-11 4-11 10Z" stroke="#9EC1AE" stroke-opacity=".7"/>

                <path d="M88 228h30M354 228h10M428 228h54" stroke="#F5EFE3" stroke-opacity=".28" stroke-linecap="round"/>
                <path d="M72 74c22-18 45-18 67 0" stroke="#F5EFE3" stroke-opacity=".16" stroke-linecap="round"/>
                <circle cx="95" cy="86" r="2.4" fill="#E2A24A" fill-opacity=".7"/>
                <circle cx="112" cy="78" r="1.6" fill="#F5EFE3" fill-opacity=".5"/>
            </svg>
        </div>

        <div class="auth-stats">
            <div><strong>9</strong><span>Tabel ternormalisasi</span></div>
            <div><strong>8</strong><span>Mission objective</span></div>
            <div><strong>100%</strong><span>CRUD siap pakai</span></div>
        </div>
    </section>

    <section class="auth-panel">
        <div class="auth-card">
            <p class="auth-card__eyebrow">Ruang kerja pengurus</p>
            <h2>Masuk ke <em style="font-style:italic;color:var(--amber-deep)">kost</em> Anda.</h2>
            <p>Gunakan akun pengurus untuk mengelola data operasional dan memverifikasi pembayaran.</p>

            <?php if ($error): ?>
                <div class="auth-error" style="margin-top:22px">
                    <?= icon('circle-alert') ?>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <form class="auth-form" method="post" action="<?= e(url('login.php')) ?>">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="username">Username</label>
                    <div class="input-wrap">
                        <?= icon('users') ?>
                        <input class="input" id="username" name="username" type="text" autocomplete="username" placeholder="Masukkan username" value="<?= e($_POST['username'] ?? 'admin') ?>" required autofocus>
                    </div>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <?= icon('key') ?>
                        <input class="input" id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan password" required>
                    </div>
                </div>
                <button class="btn btn--primary btn--block" type="submit" style="margin-top:4px;height:48px">
                    Masuk ke dashboard <?= icon('arrow-right') ?>
                </button>
            </form>

            <div class="auth-demo">
                <strong>Akun demo:</strong> username <code>admin</code> · password <code>admin123</code><br>
                Aplikasi internal — semua operasi tercatat pada basis data MySQL.
            </div>

            <p class="auth-footer">
                Tugas Proyek Fase 4 · Basis Data<br>
                Kelompok V / Paralel IV · IPB University
            </p>
        </div>
    </section>
</div>
</body>
</html>
