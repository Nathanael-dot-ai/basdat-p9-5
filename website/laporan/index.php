<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$periode = valid_periode((string) ($_GET['periode'] ?? '')) ? $_GET['periode'] : current_periode();

/* Ringkasan periode terpilih */
$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS transaksi,
            COALESCE(SUM(jumlah_bayar), 0) AS total,
            COALESCE(SUM(CASE WHEN status_pembayaran = 'Lunas' THEN 1 ELSE 0 END), 0) AS lunas
     FROM pembayaran WHERE periode_bulan = ?"
);
$stmt->execute([$periode]);
$ringkasan = $stmt->fetch();

$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS jumlah, COALESCE(SUM(sisa_tagihan), 0) AS total
     FROM v_tunggakan WHERE periode_bulan = ?"
);
$stmt->execute([$periode]);
$tunggakan = $stmt->fetch();

$totalKamar  = (int) $pdo->query("SELECT COUNT(*) FROM kamar")->fetchColumn();
$kamarTerisi = (int) $pdo->query("SELECT COUNT(*) FROM kamar WHERE status_kamar = 'Terisi'")->fetchColumn();
$okupansi    = $totalKamar > 0 ? (int) round($kamarTerisi / $totalKamar * 100) : 0;

/* Tren enam periode terakhir */
$tren = $pdo->query(
    "SELECT periode_bulan, SUM(jumlah_bayar) AS total, COUNT(*) AS transaksi
     FROM pembayaran GROUP BY periode_bulan ORDER BY periode_bulan DESC LIMIT 6"
)->fetchAll();
$tren = array_reverse($tren);
$trenMax = 1.0;
foreach ($tren as $t) {
    $trenMax = max($trenMax, (float) $t['total']);
}

/* Komposisi metode pembayaran periode terpilih */
$stmt = $pdo->prepare(
    "SELECT metode_pembayaran, COUNT(*) AS jumlah, COALESCE(SUM(jumlah_bayar), 0) AS total
     FROM pembayaran WHERE periode_bulan = ? GROUP BY metode_pembayaran ORDER BY total DESC"
);
$stmt->execute([$periode]);
$metodeRows = $stmt->fetchAll();
$metodeTotal = array_sum(array_map(static fn ($r) => (float) $r['total'], $metodeRows)) ?: 1;

/* Rincian pembayaran periode terpilih */
$stmt = $pdo->prepare(
    "SELECT * FROM v_pembayaran_detail WHERE periode_bulan = ? ORDER BY tanggal_bayar, id_pembayaran"
);
$stmt->execute([$periode]);
$detail = $stmt->fetchAll();

/* Seluruh tunggakan periode terpilih */
$stmt = $pdo->prepare(
    "SELECT * FROM v_tunggakan WHERE periode_bulan = ? ORDER BY sisa_tagihan DESC"
);
$stmt->execute([$periode]);
$tunggakanRows = $stmt->fetchAll();

/* Daftar periode tersedia */
$periodeOptions = $pdo->query("SELECT DISTINCT periode_bulan FROM pembayaran ORDER BY periode_bulan DESC")->fetchAll(PDO::FETCH_COLUMN);
$periodeOptions = periode_options($periodeOptions);

$pageTitle   = 'Laporan & Tunggakan';
$topbarTitle = 'Laporan';
$activeNav   = 'laporan';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Analitik · rekap keuangan</p>
        <h1>Laporan &amp; <em>tunggakan.</em></h1>
        <p class="page-sub">Rekap pendapatan sewa, komposisi metode bayar, dan daftar tagihan yang belum diselesaikan pada setiap periode.</p>
    </div>
    <div class="page-heading__actions no-print">
        <form method="get" action="<?= e(url('laporan/index.php')) ?>" style="display:flex;gap:8px;align-items:center">
            <select class="select select--mini" name="periode" data-auto-submit aria-label="Pilih periode laporan">
                <?php foreach ($periodeOptions as $key => $label): ?>
                    <option value="<?= e($key) ?>"<?= selected($periode, $key) ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn--soft btn--sm" type="submit"><?= icon('filter') ?> Terapkan</button>
        </form>
        <button class="btn btn--primary" type="button" data-print><?= icon('printer') ?> Cetak laporan</button>
    </div>
</section>

<div class="print-only" style="display:none;margin-bottom:18px">
    <h2 style="font-family:Lora,serif;font-size:20px;margin:0">Kost Cahaya Putra Dramaga</h2>
    <p style="margin:4px 0 0;font-size:11px;color:#555">Laporan pembayaran sewa periode <?= e(nama_bulan($periode)) ?> · dicetak <?= e(format_tanggal(date('Y-m-d'))) ?></p>
</div>

<section class="report-summary">
    <article class="report-kpi">
        <span>Total pendapatan</span>
        <strong><?= e(rupiah($ringkasan['total'])) ?></strong>
    </article>
    <article class="report-kpi">
        <span>Transaksi lunas</span>
        <strong><?= (int) $ringkasan['lunas'] ?> / <?= (int) $ringkasan['transaksi'] ?></strong>
    </article>
    <article class="report-kpi">
        <span>Sisa tunggakan</span>
        <strong class="is-danger"><?= e(rupiah($tunggakan['total'])) ?></strong>
    </article>
</section>

<div class="report-grid">
    <div>
        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2>Tren pendapatan</h2>
                    <p>Enam periode pembayaran terakhir</p>
                </div>
                <span class="pill pill--forest"><?= count($tren) ?> periode</span>
            </div>

            <div class="chart" role="img" aria-label="Grafik tren pendapatan enam periode">
                <div class="chart__grid"><span></span><span></span><span></span><span></span><span></span></div>
                <div class="chart__bars">
                    <?php foreach ($tren as $row):
                        $isCurrent = $row['periode_bulan'] === $periode;
                        $height = max(8, ((float) $row['total'] / $trenMax) * 100);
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
                <span>Rata-rata per periode: <strong style="color:var(--ink)"><?= e(rupiah($tren ? array_sum(array_map(static fn ($r) => (float) $r['total'], $tren)) / count($tren) : 0)) ?></strong></span>
                <span class="chart__legend"><i></i> Periode lain <i class="is-current" style="margin-left:8px"></i> Dipilih</span>
            </div>
        </section>

        <section class="panel" style="margin-top:17px">
            <div class="panel__head">
                <div>
                    <h2>Rincian pembayaran <?= e(nama_bulan($periode)) ?></h2>
                    <p><?= count($detail) ?> transaksi tercatat pada periode ini</p>
                </div>
                <span class="pill pill--neutral"><?= e(rupiah($ringkasan['total'])) ?></span>
            </div>

            <?php if (!$detail): ?>
                <div class="empty-state" style="padding:34px 0">
                    <span class="empty-state__icon"><?= icon('receipt') ?></span>
                    <h3>Belum ada transaksi</h3>
                    <p>Tidak ada pembayaran tercatat pada periode <?= e(nama_bulan($periode)) ?>.</p>
                </div>
            <?php else: ?>
                <div class="table-scroll" style="margin-top:16px">
                    <table class="data-table" style="min-width:640px">
                        <thead>
                            <tr>
                                <th>Penghuni</th>
                                <th>Kamar</th>
                                <th>Tanggal</th>
                                <th>Metode</th>
                                <th class="num">Dibayar</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($detail as $row): ?>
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
                                <td><?= e($row['nomor_kamar']) ?> · <span class="muted"><?= e($row['tipe_kamar']) ?></span></td>
                                <td><?= e(format_tanggal($row['tanggal_bayar'])) ?></td>
                                <td><span class="tag"><?= icon(metode_icon($row['metode_pembayaran'])) ?> <?= e($row['metode_pembayaran']) ?></span></td>
                                <td class="num"><span class="amount"><?= e(rupiah($row['jumlah_bayar'])) ?></span></td>
                                <td><?= status_pill($row['status_pembayaran']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div>
        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2>Komposisi metode</h2>
                    <p><?= e(nama_bulan($periode)) ?></p>
                </div>
                <?= icon('credit-card', 'icon text-amber') ?>
            </div>

            <div class="period-list">
                <?php if (!$metodeRows): ?>
                    <p class="muted" style="font-size:11px;padding:14px 0">Belum ada data metode pembayaran.</p>
                <?php endif; ?>
                <?php foreach ($metodeRows as $row):
                    $pct = (float) $row['total'] / $metodeTotal * 100;
                    ?>
                    <div class="period-row" style="display:block;padding:11px 0">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:6px">
                            <span style="display:inline-flex;align-items:center;gap:6px;font-size:11px;font-weight:600">
                                <?= icon(metode_icon($row['metode_pembayaran'])) ?> <?= e($row['metode_pembayaran']) ?>
                                <span class="muted" style="font-weight:500">· <?= (int) $row['jumlah'] ?> transaksi</span>
                            </span>
                            <strong style="font-size:11px"><?= e(rupiah_short($row['total'])) ?></strong>
                        </div>
                        <div class="progress"><span style="width:<?= number_format($pct, 1, '.', '') ?>%"></span></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="panel" style="margin-top:17px">
            <div class="panel__head">
                <div>
                    <h2>Okupansi kamar</h2>
                    <p>Kapasitas terpakai saat ini</p>
                </div>
                <span class="pill pill--forest"><?= $okupansi ?>%</span>
            </div>
            <div class="occupancy" style="margin-top:18px">
                <div class="donut" style="width:112px;height:112px;background: conic-gradient(var(--forest-700) 0 <?= $okupansi ?>%, var(--cream-200) <?= $okupansi ?>% 100%)">
                    <div class="donut__center">
                        <strong style="font-size:24px"><?= $kamarTerisi ?></strong>
                        <span>dari <?= $totalKamar ?></span>
                    </div>
                </div>
                <div class="legend">
                    <div class="legend__row"><i class="is-forest"></i> Terisi <strong><?= $kamarTerisi ?></strong></div>
                    <div class="legend__row"><i class="is-sage"></i> Kosong <strong><?= max(0, $totalKamar - $kamarTerisi) ?></strong></div>
                </div>
            </div>
        </section>

        <section class="panel" id="tunggakan" style="margin-top:17px">
            <div class="panel__head">
                <div>
                    <h2>Daftar tunggakan</h2>
                    <p>Tagihan belum lunas <?= e(nama_bulan($periode)) ?></p>
                </div>
                <span class="pill pill--danger"><?= count($tunggakanRows) ?> tagihan</span>
            </div>

            <?php if (!$tunggakanRows): ?>
                <div class="empty-state" style="padding:28px 0">
                    <span class="empty-state__icon"><?= icon('circle-check') ?></span>
                    <h3 style="font-size:18px">Tidak ada tunggakan</h3>
                    <p>Seluruh tagihan periode ini sudah diselesaikan.</p>
                </div>
            <?php else: ?>
                <div class="attention-list">
                    <?php foreach ($tunggakanRows as $row): ?>
                        <a class="attention" href="<?= e(url('pembayaran/edit.php?id=' . (int) $row['id_pembayaran'])) ?>">
                            <span class="avatar avatar--sm avatar--tone-<?= avatar_tone((int) $row['id_penghuni']) ?>"><?= e(initials($row['nama_penghuni'])) ?></span>
                            <span class="attention__body">
                                <strong><?= e($row['nama_penghuni']) ?></strong>
                                <span><?= e($row['nomor_kamar']) ?> · <?= e($row['status_pembayaran']) ?></span>
                            </span>
                            <span class="attention__amount">
                                <strong><?= e(rupiah($row['sisa_tagihan'])) ?></strong>
                                <span>sisa</span>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <div class="callout callout--warning" style="margin-top:14px">
                    <?= icon('info') ?>
                    <span>Total sisa tagihan periode ini <strong><?= e(rupiah($tunggakan['total'])) ?></strong>. Klik salah satu baris untuk memperbarui status pembayaran.</span>
                </div>
            <?php endif; ?>
        </section>

        <section class="panel" style="margin-top:17px">
            <div class="panel__head">
                <div>
                    <h2>Catatan laporan</h2>
                    <p>Dasar perhitungan</p>
                </div>
                <?= icon('database', 'icon text-green') ?>
            </div>
            <div class="callout" style="margin-top:15px">
                <?= icon('shield') ?>
                <span>Pendapatan dihitung dari <span class="mono">SUM(jumlah_bayar)</span> pada tabel <span class="mono">pembayaran</span>. Sisa tagihan diambil dari view <span class="mono">v_tunggakan</span> yang membandingkan harga kamar dengan nominal yang sudah dibayar.</span>
            </div>
        </section>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
