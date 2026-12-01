<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM fasilitas WHERE id_fasilitas = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    $pageTitle = 'Fasilitas tidak ditemukan';
    $topbarTitle = 'Fasilitas';
    $activeNav = 'fasilitas';
    require __DIR__ . '/../includes/header.php';
    ?>
    <div class="panel empty-state">
        <span class="empty-state__icon"><?= icon('circle-alert') ?></span>
        <h3>Fasilitas tidak ditemukan</h3>
        <p>Data fasilitas dengan ID tersebut tidak tersedia.</p>
        <a class="btn btn--primary btn--sm" href="<?= e(url('fasilitas/index.php')) ?>">Kembali ke daftar</a>
    </div>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM detail_fasilitas_kamar WHERE id_fasilitas = ?");
$stmt->execute([$id]);
$usageKamar = (int) $stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT COUNT(*) FROM penggunaan_fasilitas WHERE id_fasilitas = ?");
$stmt->execute([$id]);
$usagePengguna = (int) $stmt->fetchColumn();
$usage = ['kamar' => $usageKamar, 'pengguna' => $usagePengguna];

$form = [
    'nama_fasilitas'      => $row['nama_fasilitas'],
    'deskripsi_fasilitas' => $row['deskripsi_fasilitas'] ?? '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach (array_keys($form) as $key) {
        $form[$key] = post_string($key);
    }
    if (mb_strlen($form['nama_fasilitas']) < 2) {
        $errors['nama_fasilitas'] = 'Nama fasilitas minimal 2 karakter.';
    }
    if (!$errors) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM fasilitas WHERE nama_fasilitas = ? AND id_fasilitas <> ?");
        $stmt->execute([$form['nama_fasilitas'], $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors['nama_fasilitas'] = 'Nama fasilitas sudah terdaftar.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare("UPDATE fasilitas SET nama_fasilitas = ?, deskripsi_fasilitas = ? WHERE id_fasilitas = ?");
            $stmt->execute([$form['nama_fasilitas'], $form['deskripsi_fasilitas'] ?: null, $id]);
            flash('success', 'Fasilitas ' . $form['nama_fasilitas'] . ' berhasil diperbarui.');
            redirect('fasilitas/index.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors['nama_fasilitas'] = 'Nama fasilitas sudah terdaftar.';
            } else {
                throw $e;
            }
        }
    }
}

$mode        = 'edit';
$actionUrl   = url('fasilitas/edit.php?id=' . $id);
$cancelUrl   = url('fasilitas/index.php');
$submitLabel = 'Simpan perubahan';
$pageTitle   = 'Ubah Fasilitas';
$topbarTitle = 'Fasilitas';
$activeNav   = 'fasilitas';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading page-heading--compact">
    <div>
        <p class="eyebrow">Fasilitas · update</p>
        <h1>Ubah <em>fasilitas.</em></h1>
        <p class="page-sub">Perbarui nama atau deskripsi fasilitas. Relasi yang sudah ada tetap dipertahankan.</p>
    </div>
    <div class="page-heading__actions">
        <form class="js-delete-form" method="post" action="<?= e(url('fasilitas/delete.php')) ?>" data-name="Fasilitas <?= e($row['nama_fasilitas']) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $row['id_fasilitas'] ?>">
            <button class="btn btn--ghost" type="submit" style="color:var(--red);border-color:#EBC3B9"><?= icon('trash') ?> Hapus</button>
        </form>
        <a class="btn btn--ghost" href="<?= e(url('fasilitas/index.php')) ?>"><?= icon('chevron-left') ?> Kembali</a>
    </div>
</section>

<?php if ($errors): ?>
    <div class="callout callout--danger" style="margin-bottom:17px"><?= icon('circle-alert') ?><span><strong>Periksa kembali isian Anda.</strong></span></div>
<?php endif; ?>

<?php require __DIR__ . '/_form.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
