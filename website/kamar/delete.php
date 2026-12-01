<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('kamar/index.php');
}
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM kamar WHERE id_kamar = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    flash('error', 'Data kamar tidak ditemukan.');
    redirect('kamar/index.php');
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM penghuni WHERE id_kamar = ?");
$stmt->execute([$id]);
if ((int) $stmt->fetchColumn() > 0) {
    flash('error', 'Kamar ' . $row['nomor_kamar'] . ' tidak dapat dihapus karena masih memiliki penghuni.');
    redirect('kamar/index.php');
}

try {
    $stmt = $pdo->prepare("DELETE FROM kamar WHERE id_kamar = ?");
    $stmt->execute([$id]);
    flash('success', 'Kamar ' . $row['nomor_kamar'] . ' berhasil dihapus.');
} catch (PDOException $e) {
    flash('error', 'Kamar tidak dapat dihapus karena masih direferensikan oleh data lain.');
}

redirect('kamar/index.php');
