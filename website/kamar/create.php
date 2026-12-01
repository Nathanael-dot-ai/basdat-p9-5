<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$facilities = $pdo->query("SELECT * FROM fasilitas ORDER BY nama_fasilitas")->fetchAll();
$form = [
    'nomor_kamar'  => '',
    'tipe_kamar'   => 'Mawar',
    'harga_bulanan' => '',
    'status_kamar' => 'Tersedia',
];
$errors = [];
$selectedFacilities = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach (array_keys($form) as $key) {
        $form[$key] = post_string($key);
    }
    $selectedFacilities = [];
    foreach ((array) ($_POST['fasilitas'] ?? []) as $fid) {
        $fid = (int) $fid;
        $qty = max(1, min(99, (int) ($_POST['jumlah'][$fid] ?? 1)));
        if ($fid > 0) {
            $selectedFacilities[$fid] = $qty;
        }
    }

    if ($form['nomor_kamar'] === '' || mb_strlen($form['nomor_kamar']) > 5) {
        $errors['nomor_kamar'] = 'Nomor kamar wajib diisi, maksimal 5 karakter.';
    }
    if (!in_array($form['tipe_kamar'], ['Mawar', 'Bougenville'], true)) {
        $errors['tipe_kamar'] = 'Tipe kamar tidak dikenal.';
    }
    if (!is_numeric($form['harga_bulanan']) || (float) $form['harga_bulanan'] <= 0) {
        $errors['harga_bulanan'] = 'Harga sewa harus lebih dari 0.';
    }
    if (!in_array($form['status_kamar'], ['Tersedia', 'Terisi', 'Perbaikan'], true)) {
        $errors['status_kamar'] = 'Status kamar tidak dikenal.';
    } elseif ($form['status_kamar'] === 'Terisi') {
        $errors['status_kamar'] = 'Kamar baru belum memiliki penghuni, jadi belum bisa berstatus Terisi.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM kamar WHERE nomor_kamar = ?");
        $stmt->execute([$form['nomor_kamar']]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors['nomor_kamar'] = 'Nomor kamar sudah digunakan.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                "INSERT INTO kamar (nomor_kamar, tipe_kamar, harga_bulanan, status_kamar) VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([$form['nomor_kamar'], $form['tipe_kamar'], (float) $form['harga_bulanan'], $form['status_kamar']]);
            $newId = (int) $pdo->lastInsertId();

            if ($selectedFacilities) {
                $stmt = $pdo->prepare("INSERT INTO detail_fasilitas_kamar (id_kamar, id_fasilitas, jumlah_unit) VALUES (?, ?, ?)");
                foreach ($selectedFacilities as $fid => $qty) {
                    $stmt->execute([$newId, $fid, $qty]);
                }
            }
            $pdo->commit();
            flash('success', 'Kamar ' . $form['nomor_kamar'] . ' berhasil ditambahkan.');
            redirect('kamar/index.php');
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() === '23000') {
                $errors['nomor_kamar'] = 'Nomor kamar sudah digunakan.';
            } else {
                throw $e;
            }
        }
    }
}

$mode        = 'create';
$actionUrl   = url('kamar/create.php');
$cancelUrl   = url('kamar/index.php');
$submitLabel = 'Simpan kamar';
$hasOccupant = null;
$pageTitle   = 'Tambah Kamar';
$topbarTitle = 'Kamar';
$activeNav   = 'kamar';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading page-heading--compact">
    <div>
        <p class="eyebrow">Kamar · create</p>
        <h1>Tambah kamar <em>baru.</em></h1>
        <p class="page-sub">Lengkapi identitas unit dan fasilitasnya. Nomor kamar wajib unik di seluruh kost.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn--ghost" href="<?= e(url('kamar/index.php')) ?>"><?= icon('chevron-left') ?> Kembali</a>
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
