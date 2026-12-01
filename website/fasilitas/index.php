<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$q = trim((string) ($_GET['q'] ?? ''));
$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(f.nama_fasilitas LIKE ? OR f.deskripsi_fasilitas LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like);
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT f.*,
        (SELECT COUNT(*) FROM detail_fasilitas_kamar d WHERE d.id_fasilitas = f.id_fasilitas) AS jml_kamar,
        (SELECT COUNT(*) FROM penggunaan_fasilitas u WHERE u.id_fasilitas = f.id_fasilitas) AS jml_pengguna
     FROM fasilitas f
     {$whereSql}
     ORDER BY f.nama_fasilitas"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle   = 'Fasilitas';
$topbarTitle = 'Fasilitas';
$activeNav   = 'fasilitas';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Master data · inventaris</p>
        <h1>Fasilitas <em>kost.</em></h1>
        <p class="page-sub">Daftar fasilitas yang dapat dipasang pada kamar maupun digunakan bersama oleh penghuni.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn--primary" href="<?= e(url('fasilitas/create.php')) ?>"><?= icon('plus') ?> Tambah fasilitas</a>
    </div>
</section>

<section class="panel table-card">
    <div class="table-card__head">
        <div>
            <h2 style="font-size:15px;font-weight:700">Master fasilitas</h2>
            <p class="muted" style="font-size:11px;margin-top:3px"><?= count($rows) ?> jenis fasilitas terdaftar</p>
        </div>
        <form class="toolbar__right" method="get" action="<?= e(url('fasilitas/index.php')) ?>">
            <div class="mini-search">
                <?= icon('search') ?>
                <input type="search" name="q" placeholder="Cari fasilitas…" value="<?= e($q) ?>">
            </div>
            <button class="btn btn--soft btn--sm" type="submit"><?= icon('filter') ?> Cari</button>
        </form>
    </div>

    <?php if (!$rows): ?>
        <div class="empty-state">
            <span class="empty-state__icon"><?= icon('sparkles') ?></span>
            <h3>Fasilitas tidak ditemukan</h3>
            <p>Ubah kata kunci atau tambahkan fasilitas baru.</p>
            <a class="btn btn--primary btn--sm" href="<?= e(url('fasilitas/create.php')) ?>"><?= icon('plus') ?> Tambah fasilitas</a>
        </div>
    <?php else: ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Fasilitas</th>
                        <th>Deskripsi</th>
                        <th>Dipasang di</th>
                        <th>Pengguna</th>
                        <th class="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>
                            <div class="cell-main">
                                <span class="avatar avatar--sm avatar--tone-4"><?= icon('sparkles', 'icon') ?></span>
                                <span class="cell-stack">
                                    <span class="cell-title"><?= e($row['nama_fasilitas']) ?></span>
                                    <span class="cell-sub">ID #<?= (int) $row['id_fasilitas'] ?></span>
                                </span>
                            </div>
                        </td>
                        <td><span class="cell-sub" style="display:block;max-width:360px"><?= e($row['deskripsi_fasilitas'] ?: '—') ?></span></td>
                        <td><span class="tag"><?= icon('door') ?> <?= (int) $row['jml_kamar'] ?> kamar</span></td>
                        <td><span class="tag"><?= icon('users') ?> <?= (int) $row['jml_pengguna'] ?> penghuni</span></td>
                        <td class="actions">
                            <div class="row-actions">
                                <a class="icon-btn icon-btn--sm" href="<?= e(url('fasilitas/edit.php?id=' . (int) $row['id_fasilitas'])) ?>" title="Ubah" aria-label="Ubah"><?= icon('pencil') ?></a>
                                <form class="js-delete-form" method="post" action="<?= e(url('fasilitas/delete.php')) ?>" data-name="Fasilitas <?= e($row['nama_fasilitas']) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $row['id_fasilitas'] ?>">
                                    <button class="icon-btn icon-btn--sm icon-btn--danger" type="submit" title="Hapus" aria-label="Hapus"><?= icon('trash') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="table-meta">
            <span>Menampilkan <strong><?= count($rows) ?></strong> fasilitas</span>
            <span>Relasi kamar–fasilitas bersifat <strong>many-to-many</strong></span>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
