<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$kamarList = $pdo->query(
    "SELECT k.* FROM kamar k
     LEFT JOIN penghuni p ON p.id_kamar = k.id_kamar
     WHERE p.id_penghuni IS NULL AND k.status_kamar <> 'Perbaikan'
     ORDER BY k.nomor_kamar"
)->fetchAll();

$form = [
    'nama_penghuni'   => '',
    'no_telp_penghuni' => '',
    'id_kamar'        => '',
    'tanggal_masuk'   => date('Y-m-d'),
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
        $errors['id_kamar'] = 'Pilih kamar yang masih tersedia.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                "INSERT INTO penghuni (id_kamar, nama_penghuni, no_telp_penghuni, tanggal_masuk, status_aktif)
                 VALUES (?, ?, ?, ?, 1)"
            );
            $stmt->execute([
                (int) $form['id_kamar'],
                $form['nama_penghuni'],
                $form['no_telp_penghuni'] ?: null,
                $form['tanggal_masuk'],
            ]);
            $stmt = $pdo->prepare("UPDATE kamar SET status_kamar = 'Terisi' WHERE id_kamar = ?");
            $stmt->execute([(int) $form['id_kamar']]);
            $pdo->commit();
            flash('success', 'Penghuni ' . $form['nama_penghuni'] . ' berhasil ditempatkan.');
            redirect('penghuni/index.php');
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() === '23000') {
                $errors['id_kamar'] = 'Kamar tersebut baru saja diisi penghuni lain. Pilih kamar lain.';
            } else {
                throw $e;
            }
        }
    }
}

$mode        = 'create';
$actionUrl   = url('penghuni/create.php');
$cancelUrl   = url('penghuni/index.php');
$submitLabel = 'Simpan penghuni';
$pageTitle   = 'Tambah Penghuni';
$topbarTitle = 'Penghuni';
$activeNav   = 'penghuni';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading page-heading--compact">
    <div>
        <p class="eyebrow">Penghuni · create</p>
        <h1>Tempatkan penghuni <em>baru.</em></h1>
        <p class="page-sub">Data penghuni dan status kamar disimpan dalam satu transaksi agar tidak ada kamar yang tercatat ganda.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn--ghost" href="<?= e(url('penghuni/index.php')) ?>"><?= icon('chevron-left') ?> Kembali</a>
    </div>
</section>

<?php if (!$kamarList): ?>
    <div class="callout callout--warning" style="margin-bottom:17px">
        <?= icon('circle-alert') ?>
        <span><strong>Tidak ada kamar tersedia.</strong> Semua kamar sudah terisi atau sedang diperbaiki. Tambahkan kapasitas kamar terlebih dahulu.</span>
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
