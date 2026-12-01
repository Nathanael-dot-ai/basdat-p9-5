<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT k.*, p.nama_penghuni
     FROM kamar k LEFT JOIN penghuni p ON p.id_kamar = k.id_kamar
     WHERE k.id_kamar = ?"
);
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    $pageTitle = 'Kamar tidak ditemukan';
    $topbarTitle = 'Kamar';
    $activeNav = 'kamar';
    require __DIR__ . '/../includes/header.php';
    ?>
    <div class="panel empty-state">
        <span class="empty-state__icon"><?= icon('circle-alert') ?></span>
        <h3>Kamar tidak ditemukan</h3>
        <p>Unit kamar dengan ID tersebut tidak tersedia.</p>
        <a class="btn btn--primary btn--sm" href="<?= e(url('kamar/index.php')) ?>">Kembali ke daftar</a>
    </div>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$facilities = $pdo->query("SELECT * FROM fasilitas ORDER BY nama_fasilitas")->fetchAll();
$stmt = $pdo->prepare("SELECT id_fasilitas, jumlah_unit FROM detail_fasilitas_kamar WHERE id_kamar = ?");
$stmt->execute([$id]);
$selectedFacilities = [];
foreach ($stmt->fetchAll() as $d) {
    $selectedFacilities[(int) $d['id_fasilitas']] = (int) $d['jumlah_unit'];
}

$form = [
    'nomor_kamar'   => $row['nomor_kamar'],
    'tipe_kamar'    => $row['tipe_kamar'],
    'harga_bulanan' => (string) (float) $row['harga_bulanan'],
    'status_kamar'  => $row['status_kamar'],
];
$errors = [];
$hasOccupant = $row['nama_penghuni'] ?: null;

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
    } elseif ($hasOccupant && $form['status_kamar'] !== 'Terisi') {
        $errors['status_kamar'] = 'Kamar masih dihuni ' . $hasOccupant . '; status harus Terisi.';
    } elseif (!$hasOccupant && $form['status_kamar'] === 'Terisi') {
        $errors['status_kamar'] = 'Kamar belum memiliki penghuni; status tidak boleh Terisi.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM kamar WHERE nomor_kamar = ? AND id_kamar <> ?");
        $stmt->execute([$form['nomor_kamar'], $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors['nomor_kamar'] = 'Nomor kamar sudah digunakan.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                "UPDATE kamar SET nomor_kamar = ?, tipe_kamar = ?, harga_bulanan = ?, status_kamar = ? WHERE id_kamar = ?"
            );
            $stmt->execute([$form['nomor_kamar'], $form['tipe_kamar'], (float) $form['harga_bulanan'], $form['status_kamar'], $id]);

            $stmt = $pdo->prepare("DELETE FROM detail_fasilitas_kamar WHERE id_kamar = ?");
            $stmt->execute([$id]);
            if ($selectedFacilities) {
                $stmt = $pdo->prepare("INSERT INTO detail_fasilitas_kamar (id_kamar, id_fasilitas, jumlah_unit) VALUES (?, ?, ?)");
                foreach ($selectedFacilities as $fid => $qty) {
                    $stmt->execute([$id, $fid, $qty]);
                }
            }
            $pdo->commit();
            flash('success', 'Kamar ' . $form['nomor_kamar'] . ' berhasil diperbarui.');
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

$mode        = 'edit';
$actionUrl   = url('kamar/edit.php?id=' . $id);
$cancelUrl   = url('kamar/index.php');
$submitLabel = 'Simpan perubahan';
$pageTitle   = 'Ubah Kamar';
$topbarTitle = 'Kamar';
$activeNav   = 'kamar';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading page-heading--compact">
    <div>
        <p class="eyebrow">Kamar · update</p>
        <h1>Ubah kamar <em><?= e($row['nomor_kamar']) ?>.</em></h1>
        <p class="page-sub">Perbarui harga, status, atau fasilitas. Perubahan status harus konsisten dengan keberadaan penghuni.</p>
    </div>
    <div class="page-heading__actions">
        <form class="js-delete-form" method="post" action="<?= e(url('kamar/delete.php')) ?>" data-name="Kamar <?= e($row['nomor_kamar']) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $row['id_kamar'] ?>">
            <button class="btn btn--ghost" type="submit" style="color:var(--red);border-color:#EBC3B9"><?= icon('trash') ?> Hapus</button>
        </form>
        <a class="btn btn--ghost" href="<?= e(url('kamar/index.php')) ?>"><?= icon('chevron-left') ?> Kembali</a>
    </div>
</section>

<?php if ($hasOccupant): ?>
    <div class="callout" style="margin-bottom:17px">
        <?= icon('users') ?>
        <span><strong>Kamar sedang dihuni <?= e($hasOccupant) ?>.</strong> Status kamar dikunci ke <span class="mono">Terisi</span> oleh aturan aplikasi.</span>
    </div>
<?php endif; ?>

<?php if ($errors): ?>
    <div class="callout callout--danger" style="margin-bottom:17px">
        <?= icon('circle-alert') ?>
        <span><strong>Periksa kembali isian Anda.</strong> Ada <?= count($errors) ?> bagian yang belum sesuai aturan basis data.</span>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/_form.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
