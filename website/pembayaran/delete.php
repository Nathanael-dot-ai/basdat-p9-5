<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pembayaran/index.php');
}
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT b.id_pembayaran, b.periode_bulan, p.nama_penghuni
     FROM pembayaran b JOIN penghuni p ON p.id_penghuni = b.id_penghuni
     WHERE b.id_pembayaran = ?"
);
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    flash('error', 'Data pembayaran tidak ditemukan.');
    redirect('pembayaran/index.php');
}

try {
    $stmt = $pdo->prepare("DELETE FROM pembayaran WHERE id_pembayaran = ?");
    $stmt->execute([$id]);
    flash('success', 'Pembayaran ' . $row['nama_penghuni'] . ' periode ' . nama_bulan($row['periode_bulan']) . ' telah dihapus.');
} catch (PDOException $e) {
    flash('error', 'Pembayaran tidak dapat dihapus karena masih direferensikan oleh data lain.');
}

redirect('pembayaran/index.php');
