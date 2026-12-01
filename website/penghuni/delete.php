<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('penghuni/index.php');
}
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$stmt = $pdo->prepare("SELECT p.*, k.nomor_kamar FROM penghuni p JOIN kamar k ON k.id_kamar = p.id_kamar WHERE p.id_penghuni = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    flash('error', 'Data penghuni tidak ditemukan.');
    redirect('penghuni/index.php');
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM pembayaran WHERE id_penghuni = ?");
$stmt->execute([$id]);
$jmlPembayaran = (int) $stmt->fetchColumn();

if ($jmlPembayaran > 0) {
    flash('error', 'Penghuni ' . $row['nama_penghuni'] . ' tidak dapat dihapus: ' . $jmlPembayaran . ' riwayat pembayaran masih terhubung (ON DELETE RESTRICT).');
    redirect('penghuni/index.php');
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("DELETE FROM penghuni WHERE id_penghuni = ?");
    $stmt->execute([$id]);
    $stmt = $pdo->prepare("UPDATE kamar SET status_kamar = 'Tersedia' WHERE id_kamar = ? AND status_kamar = 'Terisi'");
    $stmt->execute([(int) $row['id_kamar']]);
    $pdo->commit();
    flash('success', 'Penghuni ' . $row['nama_penghuni'] . ' dihapus dan kamar ' . $row['nomor_kamar'] . ' kembali tersedia.');
} catch (PDOException $e) {
    $pdo->rollBack();
    flash('error', 'Penghuni tidak dapat dihapus karena masih memiliki relasi data lain.');
}

redirect('penghuni/index.php');
