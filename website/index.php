<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';
require_login();

$periode = current_periode();

$totalPenghuni = (int) $pdo->query("SELECT COUNT(*) FROM penghuni WHERE status_aktif = 1")->fetchColumn();
$totalKamar    = (int) $pdo->query("SELECT COUNT(*) FROM kamar")->fetchColumn();
$kamarTerisi   = (int) $pdo->query("SELECT COUNT(*) FROM kamar WHERE status_kamar = 'Terisi'")->fetchColumn();
$kamarTersedia = (int) $pdo->query("SELECT COUNT(*) FROM kamar WHERE status_kamar = 'Tersedia'")->fetchColumn();
$kamarPerbaikan = (int) $pdo->query("SELECT COUNT(*) FROM kamar WHERE status_kamar = 'Perbaikan'")->fetchColumn();
$occupancy     = $totalKamar > 0 ? (int) round($kamarTerisi / $totalKamar * 100) : 0;

$stmt = $pdo->prepare("SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran WHERE periode_bulan = ?");
$stmt->execute([$periode]);
$pendapatan = (float) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM pembayaran WHERE periode_bulan = ? AND status_pembayaran = 'Lunas'");
$stmt->execute([$periode]);
$jumlahLunas = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS jumlah,
            COALESCE(SUM(GREATEST(k.harga_bulanan - COALESCE(b.jumlah_bayar, 0), 0)), 0) AS total
     FROM penghuni p
     JOIN kamar k ON k.id_kamar = p.id_kamar
     LEFT JOIN pembayaran b ON b.id_penghuni = p.id_penghuni AND b.periode_bulan = ?
     WHERE p.status_aktif = 1 AND COALESCE(b.jumlah_bayar, 0) < k.harga_bulanan"
);
$stmt->execute([$periode]);
$tunggakan = $stmt->fetch();

$chartRows = $pdo->query(
    "SELECT periode_bulan, SUM(jumlah_bayar) AS total
     FROM pembayaran GROUP BY periode_bulan ORDER BY periode_bulan DESC LIMIT 6"
)->fetchAll();
$chartRows = array_reverse($chartRows);
$chartMax  = max(1, ...array_map(static fn ($r) => (float) $r['total'], $chartRows ?: [['total' => 1]]));
$chartPrev = count($chartRows) >= 2 ? (float) $chartRows[count($chartRows) - 2]['total'] : 0;
$growth    = $chartPrev > 0 ? (($pendapatan - $chartPrev) / $chartPrev) * 100 : 0;

$recent = $pdo->query(
    "SELECT b.id_pembayaran, b.periode_bulan, b.jumlah_bayar, b.status_pembayaran, b.metode_pembayaran,
            p.nama_penghuni, p.id_penghuni, k.nomor_kamar, k.tipe_kamar
     FROM pembayaran b
     JOIN penghuni p ON p.id_penghuni = b.id_penghuni
     JOIN kamar k ON k.id_kamar = p.id_kamar
     ORDER BY b.tanggal_bayar DESC, b.id_pembayaran DESC LIMIT 6"
)->fetchAll();

$stmt = $pdo->prepare(
    "SELECT * FROM v_tunggakan WHERE periode_bulan = ? ORDER BY sisa_tagihan DESC LIMIT 4"
);
$stmt->execute([$periode]);
$perhatian = $stmt->fetchAll();

$kamar = $pdo->query(
    "SELECT k.*, p.nama_penghuni
     FROM kamar k LEFT JOIN penghuni p ON p.id_kamar = k.id_kamar
     ORDER BY k.nomor_kamar"
)->fetchAll();

$pageTitle   = 'Dashboard';
$topbarTitle = 'Dashboard';
$activeNav   = 'dashboard';
$currentUser = current_user();
$firstName   = explode(' ', trim($currentUser['nama']))[0] ?: 'Pengurus';
require __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Ringkasan operasional · <?= e(nama_bulan($periode)) ?></p>
        <h1>Selamat datang kembali, <em>Slamet.</em></h1>
        <p class="page-sub">Semua yang perlu Anda tahu tentang okupansi, pembayaran, dan kamar Kost Cahaya Putra dalam satu tampilan.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn--ghost" href="<?= e(url('laporan/index.php')) ?>">
            <?= icon('chart') ?> Lihat laporan
        </a>
        <a class="btn btn--primary" href="<?= e(url('pembayaran/create.php')) ?>">
            <?= icon('plus') ?> Catat pembayaran
        </a>
    </div>
</section>

<section class="kpi-grid" aria-label="Indikator utama">
    <article class="kpi">
        <div class="kpi__top">
            <span class="kpi__label">Penghuni aktif</span>
            <span class="kpi__icon"><?= icon('users') ?></span>
        </div>
        <div class="kpi__value"><?= $totalPenghuni ?></div>
        <div class="kpi__foot">
            <?= icon('bed') ?> <?= $kamarTerisi ?> dari <?= $totalKamar ?> kamar terisi
        </div>
    </article>

    <article class="kpi">
        <div class="kpi__top">
            <span class="kpi__label">Pendapatan <?= e(nama_bulan($periode)) ?></span>
            <span class="kpi__icon kpi__icon--amber"><?= icon('wallet') ?></span>
        </div>
        <div class="kpi__value kpi__value--money"><?= e(rupiah($pendapatan)) ?></div>
        <div class="kpi__foot">
            <span class="kpi__trend"><?= icon('trend-up') ?> <?= $growth >= 0 ? '+' : '' ?><?= number_format($growth, 1, ',', '.') ?>%</span>
            dari periode sebelumnya
        </div>
    </article>

    <article class="kpi">
        <div class="kpi__top">
            <span class="kpi__label">Tunggakan berjalan</span>
            <span class="kpi__icon kpi__icon--red"><?= icon('circle-alert') ?></span>
        </div>
        <div class="kpi__value kpi__value--money text-red"><?= e(rupiah((float) $tunggakan['total'])) ?></div>
        <div class="kpi__foot">
            <?= (int) $tunggakan['jumlah'] ?> tagihan perlu ditindaklanjuti
            <a href="<?= e(url('laporan/index.php#tunggakan')) ?>" style="margin-left:auto;font-weight:700;color:var(--red)">Lihat</a>
        </div>
    </article>

    <article class="kpi">
        <div class="kpi__top">
            <span class="kpi__label">Kamar siap huni</span>
            <span class="kpi__icon kpi__icon--blue"><?= icon('door') ?></span>
        </div>
        <div class="kpi__value"><?= $kamarTersedia ?></div>
        <div class="kpi__foot">
            <?= icon('refresh') ?> <?= $kamarPerbaikan ?> kamar dalam perbaikan
        </div>
    </article>
</section>

<div class="dash-grid">
    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Arus pendapatan</h2>
                <p>Total pembayaran yang tercatat per periode</p>
            </div>
            <a class="btn btn--soft btn--sm" href="<?= e(url('laporan/index.php')) ?>">
                Detail <?= icon('arrow-up-right') ?>
            </a>
        </div>

        <div class="chart" role="img" aria-label="Grafik pendapatan beberapa periode terakhir">
            <div class="chart__grid"><span></span><span></span><span></span><span></span><span></span></div>
            <div class="chart__bars">
                <?php foreach ($chartRows as $row):
                    $isCurrent = $row['periode_bulan'] === $periode;
                    $height = max(8, ((float) $row['total'] / $chartMax) * 100);
                    ?>
                    <div class="bar-col <?= $isCurrent ? 'bar-col--current' : '' ?>">
                        <span class="bar-col__value"><?= e(rupiah_short((float) $row['total'])) ?></span>
                        <div class="bar-col__bar" style="height:<?= number_format($height, 1, '.', '') ?>%"></div>
                        <span class="bar-col__label"><?= e(format_periode_pendek($row['periode_bulan'])) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="chart__foot">
            <span>Total <?= count($chartRows) ?> periode: <strong style="color:var(--ink)"><?= e(rupiah(array_sum(array_map(static fn ($r) => (float) $r['total'], $chartRows)))) ?></strong></span>
            <span class="chart__legend"><i></i> Periode lalu <i class="is-current" style="margin-left:8px"></i> Berjalan</span>
        </div>
    </section>

    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Tingkat hunian</h2>
                <p>Status seluruh unit kamar</p>
            </div>
            <span class="pill pill--forest"><?= $kamarTerisi ?>/<?= $totalKamar ?> terisi</span>
        </div>

        <div class="occupancy">
            <div class="donut" style="background: conic-gradient(var(--forest-700) 0 <?= $occupancy ?>%, var(--cream-200) <?= $occupancy ?>% 100%)">
                <div class="donut__center">
                    <strong><?= $occupancy ?>%</strong>
                    <span>Okupansi</span>
                </div>
            </div>
            <div class="legend">
                <div class="legend__row"><i class="is-forest"></i> Terisi <strong><?= $kamarTerisi ?></strong></div>
                <div class="legend__row"><i class="is-sage"></i> Tersedia <strong><?= $kamarTersedia ?></strong></div>
                <div class="legend__row"><i class="is-amber"></i> Perbaikan <strong><?= $kamarPerbaikan ?></strong></div>
            </div>
        </div>

        <div class="occupancy-note">
            <?= icon('info') ?>
            <span>Satu kamar hanya dapat dihuni satu penghuni. Status kamar berubah otomatis saat penghuni dicatat atau dihapus.</span>
        </div>
    </section>
</div>

<div class="dash-grid dash-grid--wide">
    <section class="panel table-card" style="padding:0">
        <div class="table-card__head">
            <div>
                <h2 style="font-size:14.5px;font-weight:700">Pembayaran terbaru</h2>
                <p class="muted" style="font-size:11px;margin-top:3px">Aktivitas verifikasi terakhir</p>
            </div>
            <a class="btn btn--soft btn--sm" href="<?= e(url('pembayaran/index.php')) ?>">Semua pembayaran <?= icon('arrow-right') ?></a>
        </div>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Penghuni</th>
                        <th>Kamar</th>
                        <th>Periode</th>
                        <th class="num">Nominal</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($recent as $row): ?>
                    <tr>
                        <td>
                            <div class="cell-main">
                                <span class="avatar avatar--sm avatar--tone-<?= avatar_tone((int) $row['id_penghuni']) ?>"><?= e(initials($row['nama_penghuni'])) ?></span>
                                <span class="cell-stack">
                                    <span class="cell-title"><?= e($row['nama_penghuni']) ?></span>
                                    <span class="cell-sub"><?= e($row['metode_pembayaran']) ?></span>
                                </span>
                            </div>
                        </td>
                        <td><span class="tag"><?= icon('door') ?> <?= e($row['nomor_kamar']) ?></span></td>
                        <td><?= e(format_periode_pendek($row['periode_bulan'])) ?></td>
                        <td class="num"><span class="amount"><?= e(rupiah($row['jumlah_bayar'])) ?></span></td>
                        <td><?= status_pill($row['status_pembayaran']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Perlu perhatian</h2>
                <p>Tagihan belum lunas bulan ini</p>
            </div>
            <?= icon('bell', 'icon text-amber') ?>
        </div>

        <div class="attention-list">
            <?php if (!$perhatian): ?>
                <div class="empty-state" style="padding:28px 0">
                    <span class="empty-state__icon"><?= icon('circle-check') ?></span>
                    <h3 style="font-size:17px">Semua beres</h3>
                    <p>Tidak ada tunggakan pada periode ini.</p>
                </div>
            <?php endif; ?>
            <?php foreach ($perhatian as $row): ?>
                <a class="attention" href="<?= e(url('pembayaran/edit.php?id=' . (int) $row['id_pembayaran'])) ?>">
                    <span class="avatar avatar--sm avatar--tone-<?= avatar_tone((int) $row['id_penghuni']) ?>"><?= e(initials($row['nama_penghuni'])) ?></span>
                    <span class="attention__body">
                        <strong><?= e($row['nama_penghuni']) ?></strong>
                        <span><?= e($row['nomor_kamar']) ?> · <?= e(format_periode_pendek($row['periode_bulan'])) ?></span>
                    </span>
                    <span class="attention__amount">
                        <strong><?= e(rupiah($row['sisa_tagihan'])) ?></strong>
                        <span>sisa tagihan</span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>

        <a class="btn btn--ghost btn--sm btn--block" style="margin-top:16px" href="<?= e(url('laporan/index.php#tunggakan')) ?>">
            Buka laporan tunggakan <?= icon('arrow-right') ?>
        </a>
    </section>
</div>

<section class="panel" style="margin-top:17px">
    <div class="panel__head">
        <div>
            <h2>Peta okupansi kamar</h2>
            <p>Denah ringkas unit Mawar dan Bougenville</p>
        </div>
        <a class="btn btn--soft btn--sm" href="<?= e(url('kamar/index.php')) ?>">Kelola kamar <?= icon('arrow-right') ?></a>
    </div>

    <div class="room-map">
        <?php foreach ($kamar as $k):
            $statusClass = match ($k['status_kamar']) {
                'Terisi' => 'terisi',
                'Perbaikan' => 'perbaikan',
                default => 'tersedia',
            };
            ?>
            <a class="room-tile room-tile--<?= $statusClass ?>" href="<?= e(url('kamar/edit.php?id=' . (int) $k['id_kamar'])) ?>" title="<?= e($k['nomor_kamar'] . ' · ' . $k['tipe_kamar'] . ($k['nama_penghuni'] ? ' · ' . $k['nama_penghuni'] : '')) ?>">
                <strong><?= e($k['nomor_kamar']) ?></strong>
                <span><?= e($k['nama_penghuni'] ? mb_substr($k['nama_penghuni'], 0, 14) : $k['status_kamar']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="room-legend">
        <span><i style="background:var(--forest-900)"></i> Terisi</span>
        <span><i style="background:#F2F7F2;border:1px dashed #CFE0D5"></i> Tersedia</span>
        <span><i style="background:var(--amber-soft);border:1px solid #EAD09B"></i> Perbaikan</span>
        <span style="margin-left:auto">Klik kamar untuk membuka detail</span>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
