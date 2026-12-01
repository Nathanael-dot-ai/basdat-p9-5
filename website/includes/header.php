<?php
declare(strict_types=1);

$pageTitle    = $pageTitle    ?? 'Dashboard';
$topbarTitle  = $topbarTitle  ?? $pageTitle;
$activeNav    = $activeNav    ?? 'dashboard';
$bodyClass    = $bodyClass    ?? '';
$user         = current_user();
$navTunggakan = 0;
try {
    $navTunggakan = (int) $pdo->query(
        "SELECT COUNT(*) FROM v_tunggakan WHERE periode_bulan = '" . current_periode() . "'"
    )->fetchColumn();
} catch (Throwable $e) {
    $navTunggakan = 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#103B34">
    <meta name="description" content="Sistem manajemen sewa Kost Cahaya Putra Dramaga — Tugas Proyek Fase 4 Basis Data.">
    <title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('favicon.svg')) ?>">
    <link rel="preload" href="<?= e(asset('fonts/LDIoaomQNQcsA88c7O9yZ4KMCoOg4Ko20yw.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>?v=1">
</head>
<body class="<?= e($bodyClass) ?>">
<div class="app">
    <aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
        <a class="brand" href="<?= e(url('index.php')) ?>">
            <span class="brand__mark" aria-hidden="true">
                <svg viewBox="0 0 40 40" fill="none">
                    <path d="M7 33V17.5L20 7l13 10.5V33" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"/>
                    <path d="M14.5 33V23h11v10" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"/>
                    <circle cx="29.5" cy="11.5" r="3.4" fill="#E2A24A"/>
                </svg>
            </span>
            <span class="brand__text">
                <span class="brand__kicker">Kost</span>
                <span class="brand__name">Cahaya Putra</span>
                <span class="brand__sub">Manajemen Sewa</span>
            </span>
        </a>

        <nav class="nav">
            <div class="nav__group">
                <span class="nav__label">Utama</span>
                <a class="nav__link <?= $activeNav === 'dashboard' ? 'is-active' : '' ?>" href="<?= e(url('index.php')) ?>">
                    <?= icon('dashboard') ?><span>Dashboard</span>
                </a>
            </div>

            <div class="nav__group">
                <span class="nav__label">Operasional</span>
                <a class="nav__link <?= $activeNav === 'pembayaran' ? 'is-active' : '' ?>" href="<?= e(url('pembayaran/index.php')) ?>">
                    <?= icon('wallet') ?><span>Pembayaran</span>
                    <?php if ($navTunggakan > 0): ?><span class="nav__badge"><?= $navTunggakan ?></span><?php endif; ?>
                </a>
                <a class="nav__link <?= $activeNav === 'penghuni' ? 'is-active' : '' ?>" href="<?= e(url('penghuni/index.php')) ?>">
                    <?= icon('users') ?><span>Penghuni</span>
                </a>
                <a class="nav__link <?= $activeNav === 'kamar' ? 'is-active' : '' ?>" href="<?= e(url('kamar/index.php')) ?>">
                    <?= icon('bed') ?><span>Kamar</span>
                </a>
            </div>

            <div class="nav__group">
                <span class="nav__label">Master data</span>
                <a class="nav__link <?= $activeNav === 'fasilitas' ? 'is-active' : '' ?>" href="<?= e(url('fasilitas/index.php')) ?>">
                    <?= icon('sparkles') ?><span>Fasilitas</span>
                </a>
                <a class="nav__link <?= $activeNav === 'laporan' ? 'is-active' : '' ?>" href="<?= e(url('laporan/index.php')) ?>">
                    <?= icon('chart') ?><span>Laporan &amp; Tunggakan</span>
                </a>
            </div>
        </nav>

        <div class="sidebar__footer">
            <div class="sidebar-card">
                <span class="sidebar-card__label">Masuk sebagai</span>
                <div class="sidebar-user">
                    <span class="avatar avatar--amber"><?= e($user['inisial']) ?></span>
                    <span class="sidebar-user__text">
                        <strong><?= e($user['nama']) ?></strong>
                        <small><?= e($user['role']) ?></small>
                    </span>
                    <form method="post" action="<?= e(url('logout.php')) ?>">
                        <?= csrf_field() ?>
                        <button class="icon-btn icon-btn--dark" type="submit" title="Keluar" aria-label="Keluar">
                            <?= icon('logout') ?>
                        </button>
                    </form>
                </div>
            </div>
            <p class="sidebar__meta"><?= e(APP_VERSION) ?> · Kelompok V</p>
        </div>
    </aside>

    <div class="sidebar-scrim" data-sidebar-close hidden></div>

    <div class="app__main">
        <header class="topbar">
            <div class="topbar__left">
                <button class="icon-btn topbar__menu" type="button" data-sidebar-toggle aria-label="Buka menu">
                    <?= icon('menu') ?>
                </button>
                <div class="breadcrumb">
                    <span>Ruang kerja</span>
                    <?= icon('chevron-right') ?>
                    <strong><?= e($topbarTitle) ?></strong>
                </div>
            </div>

            <div class="topbar__right">
                <form class="topbar-search" method="get" action="<?= e(url('pembayaran/index.php')) ?>" role="search">
                    <?= icon('search') ?>
                    <input type="search" name="q" placeholder="Cari penghuni atau kamar…" value="<?= e($_GET['q'] ?? '') ?>" aria-label="Cari pembayaran">
                    <kbd>/</kbd>
                </form>
                <span class="topbar-date">
                    <?= icon('calendar') ?>
                    <?= e(format_tanggal(date('Y-m-d'))) ?>
                </span>
                <a class="icon-btn topbar__bell" href="<?= e(url('laporan/index.php')) ?>" title="Tagihan perlu perhatian" aria-label="Tagihan perlu perhatian">
                    <?= icon('bell') ?>
                    <?php if ($navTunggakan > 0): ?><span class="notif-dot"></span><?php endif; ?>
                </a>
                <span class="topbar-avatar avatar avatar--forest"><?= e($user['inisial']) ?></span>
            </div>
        </header>

        <main class="page">
