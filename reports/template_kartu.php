<?php

declare(strict_types=1);

/**
 * Template HTML/CSS Kartu Anggota Perpustakaan (Dompdf-friendly, tabel klasik, nol emoji).
 * Variabel yang diharapkan: $anggota (array), $settings (array).
 */
$isAktif = ($anggota['status'] ?? 'nonaktif') === 'aktif';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Anggota — <?= aman((string) $anggota['nomor_anggota']) ?></title>
    <style>
        @page {
            margin: 12px;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9pt;
            color: #181A1F;
            margin: 0;
            padding: 0;
        }
        .card {
            border: 1.5px solid #7B112C;
            background-color: #FFFFFF;
            width: 100%;
            border-collapse: collapse;
        }
        .card-header {
            background-color: #7B112C;
            color: #FFFFFF;
            padding: 10px 14px;
            border-bottom: 3px solid #B45309;
        }
        .instansi {
            font-size: 10pt;
            font-weight: bold;
            margin: 0 0 2px 0;
        }
        .alamat {
            font-size: 7.5pt;
            color: #F8EAEE;
            margin: 0;
        }
        .doc-title {
            background-color: #F7F5F0;
            border-bottom: 1px solid #DFDDD5;
            padding: 5px 14px;
            font-size: 8.5pt;
            font-weight: bold;
            letter-spacing: 0.06em;
            color: #7B112C;
        }
        .card-body {
            padding: 10px 14px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table td {
            padding: 3.5px 2px;
            vertical-align: top;
        }
        .label-col {
            width: 30%;
            color: #52514B;
            font-size: 8.5pt;
        }
        .sep-col {
            width: 4%;
            color: #52514B;
        }
        .val-col {
            width: 66%;
            font-weight: bold;
            color: #181A1F;
        }
        .mono {
            font-family: DejaVu Sans Mono, monospace;
        }
        .badge-aktif {
            display: inline-block;
            padding: 2px 7px;
            background-color: #DCFCE7;
            color: #166534;
            font-size: 8pt;
            font-weight: bold;
            border-radius: 3px;
        }
        .badge-nonaktif {
            display: inline-block;
            padding: 2px 7px;
            background-color: #EFECE4;
            color: #52514B;
            font-size: 8pt;
            font-weight: bold;
            border-radius: 3px;
        }
        .card-footer {
            border-top: 1px solid #DFDDD5;
            background-color: #F7F5F0;
            padding: 8px 14px;
            font-size: 7.5pt;
            color: #52514B;
        }
        .footer-table {
            width: 100%;
            border-collapse: collapse;
        }
        .sign-box {
            text-align: right;
            color: #181A1F;
        }
        .sign-name {
            font-weight: bold;
            margin-top: 16px;
        }
    </style>
</head>
<body>
<table class="card">
    <tr>
        <td class="card-header">
            <div class="instansi"><?= aman((string) ($settings['nama_perpustakaan'] ?? 'SIPERPUS Ruang Baca Prodi')) ?></div>
            <div class="alamat"><?= aman((string) ($settings['alamat_perpustakaan'] ?? '')) ?></div>
        </td>
    </tr>
    <tr>
        <td class="doc-title">KARTU ANGGOTA PERPUSTAKAAN</td>
    </tr>
    <tr>
        <td class="card-body">
            <table class="info-table">
                <tr>
                    <td class="label-col">Nomor Anggota (NIM)</td>
                    <td class="sep-col">:</td>
                    <td class="val-col mono"><?= aman((string) $anggota['nomor_anggota']) ?></td>
                </tr>
                <tr>
                    <td class="label-col">Nama Lengkap</td>
                    <td class="sep-col">:</td>
                    <td class="val-col"><?= aman((string) $anggota['nama']) ?></td>
                </tr>
                <tr>
                    <td class="label-col">Program Studi</td>
                    <td class="sep-col">:</td>
                    <td class="val-col"><?= aman((string) $anggota['prodi']) ?></td>
                </tr>
                <tr>
                    <td class="label-col">Email</td>
                    <td class="sep-col">:</td>
                    <td class="val-col"><?= aman((string) $anggota['email']) ?></td>
                </tr>
                <tr>
                    <td class="label-col">Terdaftar Sejak</td>
                    <td class="sep-col">:</td>
                    <td class="val-col"><?= aman(format_tanggal_id((string) $anggota['created_at'])) ?></td>
                </tr>
                <tr>
                    <td class="label-col">Status</td>
                    <td class="sep-col">:</td>
                    <td class="val-col">
                        <span class="<?= $isAktif ? 'badge-aktif' : 'badge-nonaktif' ?>">
                            <?= $isAktif ? 'AKTIF' : 'NONAKTIF' ?>
                        </span>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
    <tr>
        <td class="card-footer">
            <table class="footer-table">
                <tr>
                    <td style="width: 58%; vertical-align: top;">
                        Kartu ini wajib dibawa saat peminjaman di ruang baca.<br>
                        Batas pinjam: maks. <?= aman((string) ($settings['max_pinjam_buku'] ?? '3')) ?> buku selama <?= aman((string) ($settings['lama_pinjam_hari'] ?? '7')) ?> hari.<br>
                        Dicetak: <?= aman(format_tanggal_id(date('Y-m-d'))) ?>
                    </td>
                    <td class="sign-box" style="width: 42%; vertical-align: top;">
                        Kepala Ruang Baca,
                        <div class="sign-name"><?= aman((string) ($settings['kepala_perpustakaan'] ?? '')) ?></div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
