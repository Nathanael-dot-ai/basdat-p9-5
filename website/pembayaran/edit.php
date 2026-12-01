<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT b.*, p.nama_penghuni, k.nomor_kamar, k.tipe_kamar, k.harga_bulanan
     FROM pembayaran b
     JOIN penghuni p ON p.id_penghuni = b.id_penghuni
     JOIN kamar k ON k.id_kamar = p.id_kamar
     WHERE b.id_pembayaran = ?"
);
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    $pageTitle = 'Pembayaran tidak ditemukan';
    $topbarTitle = 'Pembayaran';
    $activeNav = 'pembayaran';
    require __DIR__ . '/../includes/header.php';
    ?>
    <div class="panel empty-state">
        <span class="empty-state__icon"><?= icon('circle-alert') ?></span>
        <h3>Transaksi tidak ditemukan</h3>
        <p>Data pembayaran dengan ID tersebut tidak ada atau sudah dihapus.</p>
        <a class="btn btn--primary btn--sm" href="<?= e(url('pembayaran/index.php')) ?>">Kembali ke daftar</a>
    </div>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$penghuniList = $pdo->query(
    "SELECT p.*, k.nomor_kamar, k.tipe_kamar, k.harga_bulanan, k.status_kamar
     FROM penghuni p JOIN kamar k ON k.id_kamar = p.id_kamar
     ORDER BY k.nomor_kamar"
)->fetchAll();

$pengurusList = $pdo->query(
    "SELECT g.*, o.nama_pemilik
     FROM pengurus g JOIN pemilik o ON o.id_pemilik = g.id_pemilik
     ORDER BY g.nama_pengurus"
)->fetchAll();

$form = [
    'id_penghuni'       => (string) $row['id_penghuni'],
    'periode_bulan'     => $row['periode_bulan'],
    'tanggal_bayar'     => $row['tanggal_bayar'],
    'jumlah_bayar'      => (string) (float) $row['jumlah_bayar'],
    'metode_pembayaran' => $row['metode_pembayaran'],
    'status_pembayaran' => $row['status_pembayaran'],
    'id_pengurus'       => (string) $row['id_pengurus'],
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach (array_keys($form) as $key) {
        $form[$key] = post_string($key);
    }

    $penghuniValid = array_filter($penghuniList, static fn ($p) => (string) $p['id_penghuni'] === $form['id_penghuni']);
    $penghuni      = $penghuniValid ? reset($penghuniValid) : null;
    $pengurusValid = array_filter($pengurusList, static fn ($g) => (string) $g['id_pengurus'] === $form['id_pengurus']);

    if (!$penghuni) {
        $errors['id_penghuni'] = 'Pilih penghuni yang terdaftar.';
    }
    if (!valid_periode($form['periode_bulan'])) {
        $errors['periode_bulan'] = 'Periode harus berformat YYYY-MM.';
    }
    if (!valid_date($form['tanggal_bayar'])) {
        $errors['tanggal_bayar'] = 'Tanggal pembayaran tidak valid.';
    } elseif ($form['tanggal_bayar'] > date('Y-m-d')) {
        $errors['tanggal_bayar'] = 'Tanggal pembayaran tidak boleh melewati hari ini.';
    }
    if (!is_numeric($form['jumlah_bayar']) || (float) $form['jumlah_bayar'] <= 0) {
        $errors['jumlah_bayar'] = 'Jumlah bayar harus lebih dari 0.';
    }
    if (!in_array($form['metode_pembayaran'], ['Tunai', 'Transfer', 'QRIS'], true)) {
        $errors['metode_pembayaran'] = 'Metode pembayaran tidak dikenal.';
    }
    if (!in_array($form['status_pembayaran'], ['Lunas', 'Belum Lunas', 'Menunggak'], true)) {
        $errors['status_pembayaran'] = 'Status pembayaran tidak dikenal.';
    }
    if (!$pengurusValid) {
        $errors['id_pengurus'] = 'Pilih pengurus pemverifikasi.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM pembayaran
             WHERE id_penghuni = ? AND periode_bulan = ? AND id_pembayaran <> ?"
        );
        $stmt->execute([(int) $form['id_penghuni'], $form['periode_bulan'], $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors['periode_bulan'] = 'Penghuni ini sudah memiliki pembayaran pada periode tersebut.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                "UPDATE pembayaran
                 SET id_penghuni = ?, id_pengurus = ?, tanggal_bayar = ?, jumlah_bayar = ?, periode_bulan = ?, metode_pembayaran = ?, status_pembayaran = ?
                 WHERE id_pembayaran = ?"
            );
            $stmt->execute([
                (int) $form['id_penghuni'],
                (int) $form['id_pengurus'],
                $form['tanggal_bayar'],
                (float) $form['jumlah_bayar'],
                $form['periode_bulan'],
                $form['metode_pembayaran'],
                $form['status_pembayaran'],
                $id,
            ]);
            flash('success', 'Pembayaran berhasil diperbarui.');
            redirect('pembayaran/index.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors['periode_bulan'] = 'Perubahan bertentangan dengan aturan unik pembayaran.';
            } else {
                throw $e;
            }
        }
    }
}

$periodeOptions = periode_options([$row['periode_bulan'], $form['periode_bulan']]);
$mode        = 'edit';
$actionUrl   = url('pembayaran/edit.php?id=' . $id);
$cancelUrl   = url('pembayaran/index.php');
$submitLabel = 'Simpan perubahan';
$pageTitle   = 'Ubah Pembayaran';
$topbarTitle = 'Pembayaran';
$activeNav   = 'pembayaran';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading page-heading--compact">
    <div>
        <p class="eyebrow">Pembayaran · update</p>
        <h1>Ubah <em>pembayaran.</em></h1>
        <p class="page-sub">Perbarui nominal, metode, status, atau periode transaksi <?= e($row['nama_penghuni']) ?> — <?= e($row['nomor_kamar']) ?>.</p>
    </div>
    <div class="page-heading__actions">
        <form class="js-delete-form" method="post" action="<?= e(url('pembayaran/delete.php')) ?>" data-name="Pembayaran <?= e($row['nama_penghuni']) ?> periode <?= e(format_periode_pendek($row['periode_bulan'])) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $row['id_pembayaran'] ?>">
            <button class="btn btn--ghost" type="submit" style="color:var(--red);border-color:#EBC3B9"><?= icon('trash') ?> Hapus</button>
        </form>
        <a class="btn btn--ghost" href="<?= e(url('pembayaran/index.php')) ?>"><?= icon('chevron-left') ?> Kembali</a>
    </div>
</section>

<?php if ($errors): ?>
    <div class="callout callout--danger" style="margin-bottom:17px">
        <?= icon('circle-alert') ?>
        <span><strong>Periksa kembali isian Anda.</strong> Ada <?= count($errors) ?> bagian yang belum sesuai aturan basis data.</span>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/_form.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
