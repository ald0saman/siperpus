<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/settings.php';

use Dompdf\Dompdf;
use Dompdf\Options;

require_login($pdo);

$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0, 'min_range' => 1]]);
if ($id <= 0) {
    http_response_code(404);
    exit('Data anggota tidak ditemukan.');
}

$stmt = $pdo->prepare(
    'SELECT id, nomor_anggota, nama, email, telepon, prodi, status, created_at
     FROM anggota
     WHERE id = :id
     LIMIT 1'
);
$stmt->execute(['id' => $id]);
$anggota = $stmt->fetch();

if (!$anggota) {
    http_response_code(404);
    exit('Data anggota tidak ditemukan.');
}

$settings = get_all_settings($pdo);

try {
    ob_start();
    require __DIR__ . '/../reports/template_kartu.php';
    $html = (string) ob_get_clean();

    $options = new Options();
    $options->set('isRemoteEnabled', false);
    $options->set('isHtml5ParserEnabled', true);
    $options->set('defaultFont', 'DejaVu Sans');

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A6', 'landscape');
    $dompdf->render();

    $safeNim  = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $anggota['nomor_anggota']);
    $filename = 'kartu_anggota_' . ($safeNim !== '' ? $safeNim : (string) $id) . '.pdf';

    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . $filename . '"');
    echo $dompdf->output();
} catch (Throwable $e) {
    error_log('Gagal membuat Kartu Anggota PDF: ' . $e->getMessage());
    http_response_code(500);
    exit('Gagal membuat PDF Kartu Anggota. Silakan coba lagi.');
}
