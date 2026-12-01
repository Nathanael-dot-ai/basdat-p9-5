<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$allowedStatus = ['Lunas', 'Belum Lunas', 'Menunggak'];
$q        = trim((string) ($_GET['q'] ?? ''));
$status   = in_array($_GET['status'] ?? '', $allowedStatus, true) ? $_GET['status'] : '';
$periode  = valid_periode((string) ($_GET['periode'] ?? '')) ? $_GET['periode'] : '';

$where  = [];
$params = [];
if ($q !== '') {
    $where[] = '(p.nama_penghuni LIKE ? OR k.nomor_kamar LIKE ? OR b.periode_bulan LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($status !== '') {
    $where[] = 'b.status_pembayaran = ?';
    $params[] = $status;
}
if ($periode !== '') {
    $where[] = 'b.periode_bulan = ?';
    $params[] = $periode;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT b.*, p.nama_penghuni, k.nomor_kamar, k.tipe_kamar, k.harga_bulanan, g.nama_pengurus
        FROM pembayaran b
        JOIN penghuni p ON p.id_penghuni = b.id_penghuni
        JOIN kamar k ON k.id_kamar = p.id_kamar
        JOIN pengurus g ON g.id_pengurus = b.id_pengurus
        {$whereSql}
        ORDER BY b.periode_bulan DESC, b.tanggal_bayar DESC, b.id_pembayaran DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$totalNominal = array_sum(array_map(static fn ($r) => (float) $r['jumlah_bayar'], $rows));
$totalLunas   = count(array_filter($rows, static fn ($r) => $r['status_pembayaran'] === 'Lunas'));
$totalBelum   = count($rows) - $totalLunas;

$periodeOptions = $pdo->query("SELECT DISTINCT periode_bulan FROM pembayaran ORDER BY periode_bulan DESC")->fetchAll(PDO::FETCH_COLUMN);
$periodeOptions = periode_options($periodeOptions);

$filterUrl = static function (array $overrides) use ($q, $status, $periode): string {
    $params = array_filter([
        'q'       => $q,
        'status'  => $status,
        'periode' => $periode,
    ], static fn ($v) => $v !== '');
    $params = array_merge($params, $overrides);
    $params = array_filter($params, static fn ($v) => $v !== '');
    return url('pembayaran/index.php' . ($params ? '?' . http_build_query($params) : ''));
};

$pageTitle   = 'Pembayaran';
$topbarTitle = 'Pembayaran';
$activeNav   = 'pembayaran';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Operasional · pencatatan sewa</p>
        <h1>Pembayaran <em>sewa.</em></h1>
        <p class="page-sub">Catat, verifikasi, dan telusuri pembayaran bulanan penghuni. Setiap baris terhubung langsung ke penghuni, kamar, dan pengurus pemverifikasi.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn--ghost" href="<?= e(url('laporan/index.php#tunggakan')) ?>"><?= icon('circle-alert') ?> Tunggakan</a>
        <a class="btn btn--primary" href="<?= e(url('pembayaran/create.php')) ?>"><?= icon('plus') ?> Catat pembayaran</a>
    </div>
</section>

<div class="stat-strip" style="margin-bottom:17px">
    <div class="stat-strip__item">
        <span>Transaksi ditampilkan</span>
        <strong><?= count($rows) ?></strong>
    </div>
    <div class="stat-strip__item">
        <span>Total nominal</span>
        <strong><?= e(rupiah($totalNominal)) ?></strong>
    </div>
    <div class="stat-strip__item">
        <span>Status</span>
        <strong><?= $totalLunas ?> lunas · <?= $totalBelum ?> belum</strong>
    </div>
</div>

<section class="panel table-card">
    <div class="table-card__head">
        <div>
            <h2 style="font-size:15px;font-weight:700">Daftar pembayaran</h2>
            <p class="muted" style="font-size:11px;margin-top:3px">Riwayat transaksi seluruh penghuni</p>
        </div>
        <span class="pill pill--neutral"><?= count($rows) ?> data</span>
    </div>

    <div class="toolbar">
        <div class="filter-chips">
            <a class="chip <?= $status === '' ? 'is-active' : '' ?>" href="<?= e($filterUrl(['status' => ''])) ?>">Semua <span><?= count($rows) ?></span></a>
            <?php foreach ($allowedStatus as $s): ?>
                <a class="chip <?= $status === $s ? 'is-active' : '' ?>" href="<?= e($filterUrl(['status' => $s])) ?>"><?= e($s) ?></a>
            <?php endforeach; ?>
        </div>
        <form class="toolbar__right" method="get" action="<?= e(url('pembayaran/index.php')) ?>">
            <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
            <div class="mini-search">
                <?= icon('search') ?>
                <input type="search" name="q" placeholder="Cari nama atau kamar…" value="<?= e($q) ?>">
            </div>
            <select class="select select--mini" name="periode" data-auto-submit aria-label="Filter periode">
                <option value="">Semua periode</option>
                <?php foreach ($periodeOptions as $key => $label): ?>
                    <option value="<?= e($key) ?>"<?= selected($periode, $key) ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn--soft btn--sm" type="submit"><?= icon('filter') ?> Filter</button>
        </form>
    </div>

    <?php if (!$rows): ?>
        <div class="empty-state">
            <span class="empty-state__icon"><?= icon('wallet') ?></span>
            <h3>Belum ada pembayaran</h3>
            <p>Tidak ada transaksi yang cocok dengan filter. Coba ubah kata kunci atau catat pembayaran baru.</p>
            <a class="btn btn--primary btn--sm" href="<?= e(url('pembayaran/create.php')) ?>"><?= icon('plus') ?> Catat pembayaran</a>
        </div>
    <?php else: ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Penghuni</th>
                        <th>Kamar</th>
                        <th>Periode</th>
                        <th>Metode</th>
                        <th class="num">Nominal</th>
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
                                    <span class="cell-sub">Diverifikasi <?= e($row['nama_pengurus']) ?></span>
                                </span>
                            </div>
                        </td>
                        <td>
                            <span class="cell-stack">
                                <span class="cell-title"><?= e($row['nomor_kamar']) ?></span>
                                <span class="cell-sub"><?= e($row['tipe_kamar']) ?></span>
                            </span>
                        </td>
                        <td>
                            <span class="cell-stack">
                                <span class="cell-title"><?= e(format_periode_pendek($row['periode_bulan'])) ?></span>
                                <span class="cell-sub"><?= e(format_tanggal($row['tanggal_bayar'])) ?></span>
                            </span>
                        </td>
                        <td><span class="tag"><?= icon(metode_icon($row['metode_pembayaran'])) ?> <?= e($row['metode_pembayaran']) ?></span></td>
                        <td class="num">
                            <span class="amount <?= $row['status_pembayaran'] !== 'Lunas' ? 'amount--danger' : '' ?>"><?= e(rupiah($row['jumlah_bayar'])) ?></span>
                        </td>
                        <td><?= status_pill($row['status_pembayaran']) ?></td>
                        <td class="actions">
                            <div class="row-actions">
                                <?php if ($row['status_pembayaran'] !== 'Lunas'): ?>
                                    <form method="post" action="<?= e(url('pembayaran/lunas.php')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $row['id_pembayaran'] ?>">
                                        <button class="icon-btn icon-btn--sm" type="submit" title="Tandai lunas" aria-label="Tandai lunas"><?= icon('circle-check') ?></button>
                                    </form>
                                <?php endif; ?>
                                <a class="icon-btn icon-btn--sm" href="<?= e(url('pembayaran/edit.php?id=' . (int) $row['id_pembayaran'])) ?>" title="Ubah" aria-label="Ubah"><?= icon('pencil') ?></a>
                                <form class="js-delete-form" method="post" action="<?= e(url('pembayaran/delete.php')) ?>" data-name="Pembayaran <?= e($row['nama_penghuni']) ?> periode <?= e(format_periode_pendek($row['periode_bulan'])) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $row['id_pembayaran'] ?>">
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
            <span>Menampilkan <strong><?= count($rows) ?></strong> transaksi<?= $q ? ' untuk “' . e($q) . '”' : '' ?></span>
            <span>Total: <strong><?= e(rupiah($totalNominal)) ?></strong></span>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
