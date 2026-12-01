<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$q = trim((string) ($_GET['q'] ?? ''));
$statusFilter = in_array($_GET['status'] ?? '', ['Tersedia', 'Terisi', 'Perbaikan'], true) ? $_GET['status'] : '';

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(k.nomor_kamar LIKE ? OR k.tipe_kamar LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like);
}
if ($statusFilter !== '') {
    $where[] = 'k.status_kamar = ?';
    $params[] = $statusFilter;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT k.*, p.nama_penghuni,
        (SELECT COUNT(*) FROM detail_fasilitas_kamar d WHERE d.id_kamar = k.id_kamar) AS jml_fasilitas,
        (SELECT GROUP_CONCAT(f.nama_fasilitas ORDER BY f.nama_fasilitas SEPARATOR '||')
         FROM detail_fasilitas_kamar d JOIN fasilitas f ON f.id_fasilitas = d.id_fasilitas
         WHERE d.id_kamar = k.id_kamar) AS fasilitas
     FROM kamar k
     LEFT JOIN penghuni p ON p.id_kamar = k.id_kamar
     {$whereSql}
     ORDER BY k.nomor_kamar"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$counts = $pdo->query("SELECT status_kamar, COUNT(*) AS n FROM kamar GROUP BY status_kamar")->fetchAll(PDO::FETCH_KEY_PAIR);
$totalKamar = array_sum($counts);

$pageTitle   = 'Kamar';
$topbarTitle = 'Kamar';
$activeNav   = 'kamar';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Operasional · inventaris kamar</p>
        <h1>Kamar &amp; <em>fasilitas.</em></h1>
        <p class="page-sub">Kelola unit kamar, harga sewa, status hunian, dan fasilitas yang melekat pada setiap kamar.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn--ghost" href="<?= e(url('fasilitas/index.php')) ?>"><?= icon('sparkles') ?> Master fasilitas</a>
        <a class="btn btn--primary" href="<?= e(url('kamar/create.php')) ?>"><?= icon('plus') ?> Tambah kamar</a>
    </div>
</section>

<div class="stat-strip" style="margin-bottom:17px">
    <div class="stat-strip__item">
        <span>Total kamar</span>
        <strong><?= $totalKamar ?> unit</strong>
    </div>
    <div class="stat-strip__item">
        <span>Terisi</span>
        <strong><?= (int) ($counts['Terisi'] ?? 0) ?> unit</strong>
    </div>
    <div class="stat-strip__item">
        <span>Tersedia / perbaikan</span>
        <strong><?= (int) ($counts['Tersedia'] ?? 0) ?> / <?= (int) ($counts['Perbaikan'] ?? 0) ?></strong>
    </div>
</div>

<section class="panel table-card">
    <div class="table-card__head">
        <div>
            <h2 style="font-size:15px;font-weight:700">Daftar kamar</h2>
            <p class="muted" style="font-size:11px;margin-top:3px">Unit Mawar dan Bougenville</p>
        </div>
        <span class="pill pill--neutral"><?= count($rows) ?> data</span>
    </div>

    <div class="toolbar">
        <div class="filter-chips">
            <a class="chip <?= $statusFilter === '' ? 'is-active' : '' ?>" href="<?= e(url('kamar/index.php' . ($q ? '?q=' . urlencode($q) : ''))) ?>">Semua <span><?= $totalKamar ?></span></a>
            <?php foreach (['Tersedia', 'Terisi', 'Perbaikan'] as $s): ?>
                <a class="chip <?= $statusFilter === $s ? 'is-active' : '' ?>" href="<?= e(url('kamar/index.php?status=' . urlencode($s) . ($q ? '&q=' . urlencode($q) : ''))) ?>"><?= e($s) ?> <span><?= (int) ($counts[$s] ?? 0) ?></span></a>
            <?php endforeach; ?>
        </div>
        <form class="toolbar__right" method="get" action="<?= e(url('kamar/index.php')) ?>">
            <?php if ($statusFilter !== ''): ?><input type="hidden" name="status" value="<?= e($statusFilter) ?>"><?php endif; ?>
            <div class="mini-search">
                <?= icon('search') ?>
                <input type="search" name="q" placeholder="Cari nomor atau tipe…" value="<?= e($q) ?>">
            </div>
            <button class="btn btn--soft btn--sm" type="submit"><?= icon('filter') ?> Cari</button>
        </form>
    </div>

    <?php if (!$rows): ?>
        <div class="empty-state">
            <span class="empty-state__icon"><?= icon('bed') ?></span>
            <h3>Kamar tidak ditemukan</h3>
            <p>Tidak ada unit yang cocok dengan filter tersebut.</p>
            <a class="btn btn--primary btn--sm" href="<?= e(url('kamar/create.php')) ?>"><?= icon('plus') ?> Tambah kamar</a>
        </div>
    <?php else: ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kamar</th>
                        <th>Tipe</th>
                        <th class="num">Harga / bulan</th>
                        <th>Fasilitas</th>
                        <th>Penghuni</th>
                        <th>Status</th>
                        <th class="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row):
                    $fasilitas = $row['fasilitas'] ? explode('||', $row['fasilitas']) : [];
                    ?>
                    <tr>
                        <td>
                            <div class="cell-main">
                                <span class="avatar avatar--sm <?= $row['status_kamar'] === 'Terisi' ? 'avatar--forest' : 'avatar--tone-3' ?>"><?= e($row['nomor_kamar']) ?></span>
                                <span class="cell-stack">
                                    <span class="cell-title">Kamar <?= e($row['nomor_kamar']) ?></span>
                                    <span class="cell-sub"><?= e($row['tipe_kamar']) ?></span>
                                </span>
                            </div>
                        </td>
                        <td><?= e($row['tipe_kamar']) ?></td>
                        <td class="num"><span class="amount"><?= e(rupiah($row['harga_bulanan'])) ?></span></td>
                        <td>
                            <?php if ($fasilitas): ?>
                                <div class="facility-chips">
                                    <?php foreach (array_slice($fasilitas, 0, 2) as $f): ?>
                                        <span class="facility-chip"><?= e($f) ?></span>
                                    <?php endforeach; ?>
                                    <?php if (count($fasilitas) > 2): ?>
                                        <span class="facility-chip facility-chip--more">+<?= count($fasilitas) - 2 ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <span class="cell-sub">Belum ada</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($row['nama_penghuni']): ?>
                                <span class="cell-stack">
                                    <span class="cell-title"><?= e($row['nama_penghuni']) ?></span>
                                    <span class="cell-sub">Penghuni aktif</span>
                                </span>
                            <?php else: ?>
                                <span class="cell-sub">—</span>
                            <?php endif; ?>
                        </td>
                        <td><?= status_pill($row['status_kamar']) ?></td>
                        <td class="actions">
                            <div class="row-actions">
                                <a class="icon-btn icon-btn--sm" href="<?= e(url('kamar/edit.php?id=' . (int) $row['id_kamar'])) ?>" title="Ubah" aria-label="Ubah"><?= icon('pencil') ?></a>
                                <form class="js-delete-form" method="post" action="<?= e(url('kamar/delete.php')) ?>" data-name="Kamar <?= e($row['nomor_kamar']) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $row['id_kamar'] ?>">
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
            <span>Menampilkan <strong><?= count($rows) ?></strong> kamar<?= $q ? ' untuk “' . e($q) . '”' : '' ?></span>
            <span>Total unit: <strong><?= $totalKamar ?></strong></span>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
