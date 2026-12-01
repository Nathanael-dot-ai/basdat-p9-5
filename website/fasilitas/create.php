<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$form = ['nama_fasilitas' => '', 'deskripsi_fasilitas' => ''];
$errors = [];
$usage = ['kamar' => 0, 'pengguna' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach (array_keys($form) as $key) {
        $form[$key] = post_string($key);
    }
    if (mb_strlen($form['nama_fasilitas']) < 2) {
        $errors['nama_fasilitas'] = 'Nama fasilitas minimal 2 karakter.';
    }
    if (!$errors) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM fasilitas WHERE nama_fasilitas = ?");
        $stmt->execute([$form['nama_fasilitas']]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors['nama_fasilitas'] = 'Nama fasilitas sudah terdaftar.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare("INSERT INTO fasilitas (nama_fasilitas, deskripsi_fasilitas) VALUES (?, ?)");
            $stmt->execute([$form['nama_fasilitas'], $form['deskripsi_fasilitas'] ?: null]);
            flash('success', 'Fasilitas ' . $form['nama_fasilitas'] . ' berhasil ditambahkan.');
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

$mode        = 'create';
$actionUrl   = url('fasilitas/create.php');
$cancelUrl   = url('fasilitas/index.php');
$submitLabel = 'Simpan fasilitas';
$pageTitle   = 'Tambah Fasilitas';
$topbarTitle = 'Fasilitas';
$activeNav   = 'fasilitas';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading page-heading--compact">
    <div>
        <p class="eyebrow">Fasilitas · create</p>
        <h1>Tambah <em>fasilitas.</em></h1>
        <p class="page-sub">Daftarkan fasilitas baru agar dapat dipasang pada kamar dan dicatat penggunaannya.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn--ghost" href="<?= e(url('fasilitas/index.php')) ?>"><?= icon('chevron-left') ?> Kembali</a>
    </div>
</section>

<?php if ($errors): ?>
    <div class="callout callout--danger" style="margin-bottom:17px"><?= icon('circle-alert') ?><span><strong>Periksa kembali isian Anda.</strong></span></div>
<?php endif; ?>

<?php require __DIR__ . '/_form.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
