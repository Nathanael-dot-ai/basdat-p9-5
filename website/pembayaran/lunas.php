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
    "SELECT b.id_pembayaran, b.status_pembayaran, b.periode_bulan, p.nama_penghuni, k.harga_bulanan
     FROM pembayaran b
     JOIN penghuni p ON p.id_penghuni = b.id_penghuni
     JOIN kamar k ON k.id_kamar = p.id_kamar
     WHERE b.id_pembayaran = ?"
);
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    flash('error', 'Data pembayaran tidak ditemukan.');
    redirect('pembayaran/index.php');
}

if ($row['status_pembayaran'] === 'Lunas' && (float) $row['harga_bulanan'] > 0) {
    flash('info', 'Pembayaran tersebut sudah berstatus lunas.');
    redirect('pembayaran/index.php');
}

$stmt = $pdo->prepare(
    "UPDATE pembayaran SET jumlah_bayar = ?, status_pembayaran = 'Lunas' WHERE id_pembayaran = ?"
);
$stmt->execute([(float) $row['harga_bulanan'], $id]);

flash('success', 'Pembayaran ' . $row['nama_penghuni'] . ' periode ' . nama_bulan($row['periode_bulan']) . ' ditandai lunas.');
redirect('pembayaran/index.php');
