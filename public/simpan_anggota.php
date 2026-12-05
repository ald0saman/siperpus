<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

require __DIR__ . '/../config/database.php';

$nama  = trim($_POST['nama'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));

if (
    $nama === '' || strlen($nama) > 100 ||
    $email === '' || strlen($email) > 150 ||
    filter_var($email, FILTER_VALIDATE_EMAIL) === false
) {
    http_response_code(422);
    exit('Input tidak valid. Periksa nama dan format email.');
}

try {
    $stmt = $pdo->prepare('INSERT INTO anggota (nama, email) VALUES (:nama, :email)');
    $stmt->execute([
        'nama'  => $nama,
        'email' => $email,
    ]);
    header('Location: anggota.php?status=sukses', true, 303);
    exit;
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Gagal menyimpan. Periksa apakah email sudah terdaftar.');
}
