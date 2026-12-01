<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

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
    'id_penghuni'       => '',
    'periode_bulan'     => current_periode(),
    'tanggal_bayar'     => date('Y-m-d'),
    'jumlah_bayar'      => '',
    'metode_pembayaran' => 'Transfer',
    'status_pembayaran' => 'Belum Lunas',
    'id_pengurus'       => (string) ($pengurusList[0]['id_pengurus'] ?? '1'),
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

    if (!$errors && $penghuni) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM pembayaran WHERE id_penghuni = ? AND periode_bulan = ?");
        $stmt->execute([(int) $form['id_penghuni'], $form['periode_bulan']]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors['periode_bulan'] = 'Penghuni ini sudah memiliki pembayaran pada periode tersebut.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO pembayaran (id_penghuni, id_pengurus, tanggal_bayar, jumlah_bayar, periode_bulan, metode_pembayaran, status_pembayaran)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                (int) $form['id_penghuni'],
                (int) $form['id_pengurus'],
                $form['tanggal_bayar'],
                (float) $form['jumlah_bayar'],
                $form['periode_bulan'],
                $form['metode_pembayaran'],
                $form['status_pembayaran'],
            ]);
            flash('success', 'Pembayaran ' . $penghuni['nama_penghuni'] . ' periode ' . nama_bulan($form['periode_bulan']) . ' berhasil dicatat.');
            redirect('pembayaran/index.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors['periode_bulan'] = 'Data bertentangan dengan aturan unik pembayaran. Periksa kembali periode.';
            } else {
                throw $e;
            }
        }
    }
}

$periodeOptions = periode_options();
$mode        = 'create';
$actionUrl   = url('pembayaran/create.php');
$cancelUrl   = url('pembayaran/index.php');
$submitLabel = 'Simpan pembayaran';
$pageTitle   = 'Catat Pembayaran';
$topbarTitle = 'Pembayaran';
$activeNav   = 'pembayaran';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading page-heading--compact">
    <div>
        <p class="eyebrow">Pembayaran · create</p>
        <h1>Catat pembayaran <em>baru.</em></h1>
        <p class="page-sub">Satu transaksi untuk satu penghuni dan satu periode. Data akan langsung tersimpan ke tabel <span class="mono">pembayaran</span>.</p>
    </div>
    <div class="page-heading__actions">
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
