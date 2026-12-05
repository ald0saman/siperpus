<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

require __DIR__ . '/../config/database.php';

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if ($id === false || $id <= 0) {
    http_response_code(422);
    exit('ID buku tidak valid.');
}

try {
    $stmt = $pdo->prepare('DELETE FROM buku WHERE id = :id');
    $stmt->execute(['id' => $id]);
    header('Location: index.php?status=deleted', true, 303);
    exit;
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Gagal menghapus data buku.');
}
