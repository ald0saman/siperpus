<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

require __DIR__ . '/../config/database.php';

$kode     = strtoupper(trim($_POST['kode'] ?? ''));
$judul    = trim($_POST['judul'] ?? '');
$penulis  = trim($_POST['penulis'] ?? '');
$penerbit = trim($_POST['penerbit'] ?? '');
$stok     = filter_var($_POST['stok'] ?? null, FILTER_VALIDATE_INT);

if (
    $kode === '' || strlen($kode) > 20 ||
    $judul === '' || strlen($judul) > 150 ||
    $penulis === '' || strlen($penulis) > 100 ||
    $penerbit === '' || strlen($penerbit) > 100 ||
    $stok === false || $stok < 0
) {
    http_response_code(422);
    exit('Input tidak valid. Periksa data buku.');
}

try {
    $stmt = $pdo->prepare('INSERT INTO buku (kode, judul, penulis, penerbit, stok) VALUES (:kode, :judul, :penulis, :penerbit, :stok)');
    $stmt->execute([
        'kode'     => $kode,
        'judul'    => $judul,
        'penulis'  => $penulis,
        'penerbit' => $penerbit,
        'stok'     => $stok,
    ]);
    header('Location: index.php?status=sukses', true, 303);
    exit;
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Gagal menyimpan. Periksa apakah kode sudah digunakan.');
}
