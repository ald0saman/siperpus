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
    exit('Data transaksi peminjaman tidak ditemukan.');
}

$stmt = $pdo->prepare(
    'SELECT p.id, p.kode_transaksi, p.tanggal_pinjam, p.status, p.catatan,
            a.nomor_anggota, a.nama AS anggota_nama, a.prodi,
            u.nama AS petugas_nama
     FROM peminjaman p
     INNER JOIN anggota a ON a.id = p.anggota_id
     INNER JOIN users u ON u.id = p.petugas_id
     WHERE p.id = :id
     LIMIT 1'
);
$stmt->execute(['id' => $id]);
$transaksi = $stmt->fetch();

if (!$transaksi) {
    http_response_code(404);
    exit('Data transaksi peminjaman tidak ditemukan.');
}

$itemStmt = $pdo->prepare(
    'SELECT dp.tanggal_jatuh_tempo, dp.status,
            b.kode AS buku_kode, b.judul AS buku_judul, b.penulis
     FROM detail_peminjaman dp
     INNER JOIN buku b ON b.id = dp.buku_id
     WHERE dp.peminjaman_id = :id
     ORDER BY dp.id ASC'
);
$itemStmt->execute(['id' => $id]);
$items = $itemStmt->fetchAll();

$settings = get_all_settings($pdo);

try {
    ob_start();
    require __DIR__ . '/../reports/template_struk.php';
    $html = (string) ob_get_clean();

    $options = new Options();
    $options->set('isRemoteEnabled', false);
    $options->set('isHtml5ParserEnabled', true);
    $options->set('defaultFont', 'DejaVu Sans');

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A5', 'portrait');
    $dompdf->render();

    $safeKode = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $transaksi['kode_transaksi']);
    $filename = 'struk_' . ($safeKode !== '' ? $safeKode : (string) $id) . '.pdf';

    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . $filename . '"');
    echo $dompdf->output();
} catch (Throwable $e) {
    error_log('Gagal membuat Struk Peminjaman PDF: ' . $e->getMessage());
    http_response_code(500);
    exit('Gagal membuat PDF Struk Peminjaman. Silakan coba lagi.');
}
