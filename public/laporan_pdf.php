<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/../includes/laporan_helper.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$currentUser = require_login($pdo);
$params      = parse_laporan_params($_GET);

if (!$params['valid']) {
    http_response_code(422);
    exit(aman((string) $params['error']));
}

$laporan  = fetch_laporan_data($pdo, $params);
$settings = get_all_settings($pdo);

try {
    ob_start();
    require __DIR__ . '/../reports/template_laporan.php';
    $html = (string) ob_get_clean();

    $options = new Options();
    $options->set('isRemoteEnabled', false);
    $options->set('isHtml5ParserEnabled', true);
    $options->set('defaultFont', 'DejaVu Sans');

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    $safeFilename = preg_replace('/[^A-Za-z0-9_.-]/', '_', (string) $params['filename']);
    if ($safeFilename === '' || !str_ends_with($safeFilename, '.pdf')) {
        $safeFilename = 'laporan_perpustakaan.pdf';
    }

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $safeFilename . '"');
    echo $dompdf->output();
} catch (Throwable $e) {
    error_log('Gagal membuat Laporan PDF: ' . $e->getMessage());
    http_response_code(500);
    exit('Gagal membuat PDF laporan. Silakan coba lagi.');
}
