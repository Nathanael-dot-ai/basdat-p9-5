<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$q = trim((string) ($_GET['q'] ?? ''));
$statusFilter = in_array($_GET['status'] ?? '', ['1', '0'], true) ? $_GET['status'] : '';

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(p.nama_penghuni LIKE ? OR p.no_telp_penghuni LIKE ? OR k.nomor_kamar LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($statusFilter !== '') {
    $where[] = 'p.status_aktif = ?';
    $params[] = (int) $statusFilter;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT p.*, k.nomor_kamar, k.tipe_kamar, k.harga_bulanan, k.status_kamar,
            (SELECT COUNT(*) FROM pembayaran b WHERE b.id_penghuni = p.id_penghuni) AS jml_bayar
     FROM penghuni p JOIN kamar k ON k.id_kamar = p.id_kamar
     {$whereSql}
     ORDER BY p.status_aktif DESC, k.nomor_kamar"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$totalAktif = (int) $pdo->query("SELECT COUNT(*) FROM penghuni WHERE status_aktif = 1")->fetchColumn();
$totalSemua = (int) $pdo->query("SELECT COUNT(*) FROM penghuni")->fetchColumn();
$totalKamar = (int) $pdo->query("SELECT COUNT(*) FROM kamar")->fetchColumn();

$filterUrl = static function (array $overrides) use ($q, $statusFilter): string {
    $params = array_filter(['q' => $q, 'status' => $statusFilter], static fn ($v) => $v !== '');
    $params = array_merge($params, $overrides);
    $params = array_filter($params, static fn ($v) => $v !== '');
    return url('penghuni/index.php' . ($params ? '?' . http_build_query($params) : ''));
};

$pageTitle   = 'Penghuni';
$topbarTitle = 'Penghuni';
$activeNav   = 'penghuni';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Operasional · data penghuni</p>
        <h1>Penghuni <em>Kost.</em></h1>
        <p class="page-sub">Kelola profil penghuni dan keterkaitannya dengan kamar. Satu kamar hanya boleh diisi satu penghuni aktif pada satu waktu.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn--ghost" href="<?= e(url('kamar/index.php')) ?>"><?= icon('bed') ?> Lihat kamar</a>
        <a class="btn btn--primary" href="<?= e(url('penghuni/create.php')) ?>"><?= icon('plus') ?> Tambah penghuni</a>
    </div>
</section>

<div class="stat-strip" style="margin-bottom:17px">
    <div class="stat-strip__item">
        <span>Penghuni aktif</span>
        <strong><?= $totalAktif ?></strong>
    </div>
    <div class="stat-strip__item">
        <span>Total tercatat</span>
        <strong><?= $totalSemua ?></strong>
    </div>
    <div class="stat-strip__item">
        <span>Kapasitas kamar</span>
        <strong><?= $totalKamar ?> unit</strong>
    </div>
</div>

<section class="panel table-card">
    <div class="table-card__head">
        <div>
            <h2 style="font-size:15px;font-weight:700">Daftar penghuni</h2>
            <p class="muted" style="font-size:11px;margin-top:3px">Profil dan status hunian</p>
        </div>
        <span class="pill pill--neutral"><?= count($rows) ?> data</span>
    </div>

    <div class="toolbar">
        <div class="filter-chips">
            <a class="chip <?= $statusFilter === '' ? 'is-active' : '' ?>" href="<?= e($filterUrl(['status' => ''])) ?>">Semua <span><?= $totalSemua ?></span></a>
            <a class="chip <?= $statusFilter === '1' ? 'is-active' : '' ?>" href="<?= e($filterUrl(['status' => '1'])) ?>">Aktif</a>
            <a class="chip <?= $statusFilter === '0' ? 'is-active' : '' ?>" href="<?= e($filterUrl(['status' => '0'])) ?>">Tidak aktif</a>
        </div>
        <form class="toolbar__right" method="get" action="<?= e(url('penghuni/index.php')) ?>">
            <?php if ($statusFilter !== ''): ?><input type="hidden" name="status" value="<?= e($statusFilter) ?>"><?php endif; ?>
            <div class="mini-search">
                <?= icon('search') ?>
                <input type="search" name="q" placeholder="Cari nama, telepon, kamar…" value="<?= e($q) ?>">
            </div>
            <button class="btn btn--soft btn--sm" type="submit"><?= icon('filter') ?> Cari</button>
        </form>
    </div>

    <?php if (!$rows): ?>
        <div class="empty-state">
            <span class="empty-state__icon"><?= icon('users') ?></span>
            <h3>Penghuni tidak ditemukan</h3>
            <p>Ubah kata kunci atau tambahkan penghuni baru ke kamar yang tersedia.</p>
            <a class="btn btn--primary btn--sm" href="<?= e(url('penghuni/create.php')) ?>"><?= icon('plus') ?> Tambah penghuni</a>
        </div>
    <?php else: ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Penghuni</th>
                        <th>Kamar</th>
                        <th>Tanggal masuk</th>
                        <th>Riwayat</th>
                        <th>Status</th>
                        <th class="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>
                            <div class="cell-main">
                                <span class="avatar avatar--sm avatar--tone-<?= avatar_tone((int) $row['id_penghuni']) ?>"><?= e(initials($row['nama_penghuni'])) ?></span>
                                <span class="cell-stack">
                                    <span class="cell-title"><?= e($row['nama_penghuni']) ?></span>
                                    <span class="cell-sub"><?= e($row['no_telp_penghuni'] ?: 'Nomor belum diisi') ?></span>
                                </span>
                            </div>
                        </td>
                        <td>
                            <span class="cell-stack">
                                <span class="cell-title"><?= e($row['nomor_kamar']) ?> · <?= e($row['tipe_kamar']) ?></span>
                                <span class="cell-sub"><?= e(rupiah($row['harga_bulanan'])) ?> / bulan</span>
                            </span>
                        </td>
                        <td><?= e(format_tanggal($row['tanggal_masuk'])) ?></td>
                        <td><span class="tag"><?= icon('receipt') ?> <?= (int) $row['jml_bayar'] ?> pembayaran</span></td>
                        <td><?= $row['status_aktif'] ? '<span class="pill pill--success"><span class="pill__dot"></span>Aktif</span>' : '<span class="pill pill--neutral"><span class="pill__dot"></span>Tidak aktif</span>' ?></td>
                        <td class="actions">
                            <div class="row-actions">
                                <a class="icon-btn icon-btn--sm" href="<?= e(url('pembayaran/index.php?q=' . urlencode($row['nama_penghuni']))) ?>" title="Riwayat pembayaran" aria-label="Riwayat pembayaran"><?= icon('wallet') ?></a>
                                <a class="icon-btn icon-btn--sm" href="<?= e(url('penghuni/edit.php?id=' . (int) $row['id_penghuni'])) ?>" title="Ubah" aria-label="Ubah"><?= icon('pencil') ?></a>
                                <form class="js-delete-form" method="post" action="<?= e(url('penghuni/delete.php')) ?>" data-name="Penghuni <?= e($row['nama_penghuni']) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $row['id_penghuni'] ?>">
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
            <span>Menampilkan <strong><?= count($rows) ?></strong> penghuni<?= $q ? ' untuk “' . e($q) . '”' : '' ?></span>
            <span>Kapasitas terpakai: <strong><?= $totalAktif ?>/<?= $totalKamar ?></strong></span>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
