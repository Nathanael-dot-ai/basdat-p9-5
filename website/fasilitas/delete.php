<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('fasilitas/index.php');
}
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM fasilitas WHERE id_fasilitas = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    flash('error', 'Data fasilitas tidak ditemukan.');
    redirect('fasilitas/index.php');
}

$stmt = $pdo->prepare(
    "SELECT (SELECT COUNT(*) FROM detail_fasilitas_kamar WHERE id_fasilitas = ?) +
            (SELECT COUNT(*) FROM penggunaan_fasilitas WHERE id_fasilitas = ?)"
);
$stmt->execute([$id, $id]);
if ((int) $stmt->fetchColumn() > 0) {
    flash('error', 'Fasilitas ' . $row['nama_fasilitas'] . ' masih digunakan pada kamar atau penghuni. Lepaskan relasinya terlebih dahulu.');
    redirect('fasilitas/index.php');
}

try {
    $stmt = $pdo->prepare("DELETE FROM fasilitas WHERE id_fasilitas = ?");
    $stmt->execute([$id]);
    flash('success', 'Fasilitas ' . $row['nama_fasilitas'] . ' berhasil dihapus.');
} catch (PDOException $e) {
    flash('error', 'Fasilitas tidak dapat dihapus karena masih direferensikan oleh data lain.');
}

redirect('fasilitas/index.php');
