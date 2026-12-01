<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM penghuni WHERE id_penghuni = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    $pageTitle = 'Penghuni tidak ditemukan';
    $topbarTitle = 'Penghuni';
    $activeNav = 'penghuni';
    require __DIR__ . '/../includes/header.php';
    ?>
    <div class="panel empty-state">
        <span class="empty-state__icon"><?= icon('circle-alert') ?></span>
        <h3>Penghuni tidak ditemukan</h3>
        <p>Data penghuni dengan ID tersebut tidak ada atau sudah dihapus.</p>
        <a class="btn btn--primary btn--sm" href="<?= e(url('penghuni/index.php')) ?>">Kembali ke daftar</a>
    </div>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$stmt = $pdo->prepare(
    "SELECT k.* FROM kamar k
     LEFT JOIN penghuni p ON p.id_kamar = k.id_kamar
     WHERE (p.id_penghuni IS NULL OR k.id_kamar = ?) AND k.status_kamar <> 'Perbaikan'
     ORDER BY k.nomor_kamar"
);
$stmt->execute([(int) $row['id_kamar']]);
$kamarList = $stmt->fetchAll();

$form = [
    'nama_penghuni'    => $row['nama_penghuni'],
    'no_telp_penghuni' => $row['no_telp_penghuni'] ?? '',
    'id_kamar'         => (string) $row['id_kamar'],
    'tanggal_masuk'    => $row['tanggal_masuk'],
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach (array_keys($form) as $key) {
        $form[$key] = post_string($key);
    }

    if (mb_strlen($form['nama_penghuni']) < 3) {
        $errors['nama_penghuni'] = 'Nama lengkap minimal 3 karakter.';
    }
    if ($form['no_telp_penghuni'] !== '' && !preg_match('/^[0-9]{9,15}$/', $form['no_telp_penghuni'])) {
        $errors['no_telp_penghuni'] = 'Nomor telepon harus 9–15 digit angka.';
    }
    if (!valid_date($form['tanggal_masuk'])) {
        $errors['tanggal_masuk'] = 'Tanggal masuk tidak valid.';
    } elseif ($form['tanggal_masuk'] > date('Y-m-d')) {
        $errors['tanggal_masuk'] = 'Tanggal masuk tidak boleh melewati hari ini.';
    }

    $kamarValid = array_filter($kamarList, static fn ($k) => (string) $k['id_kamar'] === $form['id_kamar']);
    if (!$kamarValid) {
        $errors['id_kamar'] = 'Pilih kamar yang tersedia.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $newRoom = (int) $form['id_kamar'];
            $oldRoom = (int) $row['id_kamar'];

            $stmt = $pdo->prepare(
                "UPDATE penghuni SET id_kamar = ?, nama_penghuni = ?, no_telp_penghuni = ?, tanggal_masuk = ? WHERE id_penghuni = ?"
            );
            $stmt->execute([
                $newRoom,
                $form['nama_penghuni'],
                $form['no_telp_penghuni'] ?: null,
                $form['tanggal_masuk'],
                $id,
            ]);

            if ($newRoom !== $oldRoom) {
                $stmt = $pdo->prepare("UPDATE kamar SET status_kamar = 'Tersedia' WHERE id_kamar = ?");
                $stmt->execute([$oldRoom]);
            }
            if ((int) $row['status_aktif'] === 1) {
                $stmt = $pdo->prepare("UPDATE kamar SET status_kamar = 'Terisi' WHERE id_kamar = ?");
                $stmt->execute([$newRoom]);
            }

            $pdo->commit();
            flash('success', 'Data penghuni ' . $form['nama_penghuni'] . ' berhasil diperbarui.');
            redirect('penghuni/index.php');
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() === '23000') {
                $errors['id_kamar'] = 'Kamar tujuan sudah ditempati penghuni lain.';
            } else {
                throw $e;
            }
        }
    }
}

$mode        = 'edit';
$actionUrl   = url('penghuni/edit.php?id=' . $id);
$cancelUrl   = url('penghuni/index.php');
$submitLabel = 'Simpan perubahan';
$pageTitle   = 'Ubah Penghuni';
$topbarTitle = 'Penghuni';
$activeNav   = 'penghuni';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading page-heading--compact">
    <div>
        <p class="eyebrow">Penghuni · update</p>
        <h1>Ubah data <em>penghuni.</em></h1>
        <p class="page-sub">Perbarui profil atau pindahkan penghuni ke kamar lain. Perubahan kamar ikut memperbarui status kedua kamar.</p>
    </div>
    <div class="page-heading__actions">
        <form class="js-delete-form" method="post" action="<?= e(url('penghuni/delete.php')) ?>" data-name="Penghuni <?= e($row['nama_penghuni']) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $row['id_penghuni'] ?>">
            <button class="btn btn--ghost" type="submit" style="color:var(--red);border-color:#EBC3B9"><?= icon('trash') ?> Hapus</button>
        </form>
        <a class="btn btn--ghost" href="<?= e(url('penghuni/index.php')) ?>"><?= icon('chevron-left') ?> Kembali</a>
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
