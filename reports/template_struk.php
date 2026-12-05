<?php

declare(strict_types=1);

/**
 * Template HTML/CSS Struk Peminjaman Multi-Buku (Dompdf-friendly, tabel klasik, nol emoji).
 * Variabel yang diharapkan: $transaksi (array), $items (array), $settings (array).
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk Peminjaman — <?= aman((string) $transaksi['kode_transaksi']) ?></title>
    <style>
        @page {
            margin: 18px 22px;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9pt;
            color: #181A1F;
            margin: 0;
            padding: 0;
        }
        .kop {
            border-bottom: 2.5px solid #7B112C;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .kop-title {
            font-size: 11.5pt;
            font-weight: bold;
            color: #7B112C;
            margin: 0 0 2px 0;
        }
        .kop-sub {
            font-size: 8pt;
            color: #52514B;
            margin: 0;
        }
        .doc-heading {
            background-color: #F7F5F0;
            border: 1px solid #DFDDD5;
            padding: 6px 10px;
            margin-bottom: 12px;
            font-weight: bold;
            color: #7B112C;
            font-size: 9.5pt;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .meta-table td {
            padding: 3px 4px;
            vertical-align: top;
        }
        .meta-label {
            width: 24%;
            color: #52514B;
        }
        .meta-sep {
            width: 3%;
            color: #52514B;
        }
        .meta-val {
            width: 73%;
            font-weight: bold;
        }
        .mono {
            font-family: DejaVu Sans Mono, monospace;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .items-table th {
            background-color: #EFECE4;
            color: #52514B;
            font-size: 8pt;
            text-transform: uppercase;
            text-align: left;
            padding: 6px 8px;
            border: 1px solid #DFDDD5;
        }
        .items-table td {
            padding: 6px 8px;
            border: 1px solid #DFDDD5;
            vertical-align: top;
        }
        .note-box {
            background-color: #F7F5F0;
            border-left: 3px solid #B45309;
            padding: 7px 10px;
            font-size: 8pt;
            color: #52514B;
            margin-bottom: 16px;
        }
        .sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .sign-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 8.5pt;
        }
        .sign-space {
            height: 42px;
        }
        .sign-name {
            font-weight: bold;
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="kop">
    <div class="kop-title"><?= aman((string) ($settings['nama_perpustakaan'] ?? 'SIPERPUS Ruang Baca Prodi')) ?></div>
    <div class="kop-sub"><?= aman((string) ($settings['alamat_perpustakaan'] ?? '')) ?></div>
</div>

<div class="doc-heading">BUKTI TRANSAKSI PEMINJAMAN BUKU</div>

<table class="meta-table">
    <tr>
        <td class="meta-label">Kode Transaksi</td>
        <td class="meta-sep">:</td>
        <td class="meta-val mono"><?= aman((string) $transaksi['kode_transaksi']) ?></td>
    </tr>
    <tr>
        <td class="meta-label">Tanggal Pinjam</td>
        <td class="meta-sep">:</td>
        <td class="meta-val"><?= aman(format_tanggal_id((string) $transaksi['tanggal_pinjam'])) ?></td>
    </tr>
    <tr>
        <td class="meta-label">Peminjam</td>
        <td class="meta-sep">:</td>
        <td class="meta-val"><?= aman((string) $transaksi['anggota_nama']) ?> (<span class="mono"><?= aman((string) $transaksi['nomor_anggota']) ?></span>)</td>
    </tr>
    <tr>
        <td class="meta-label">Program Studi</td>
        <td class="meta-sep">:</td>
        <td class="meta-val"><?= aman((string) $transaksi['prodi']) ?></td>
    </tr>
    <tr>
        <td class="meta-label">Petugas Layanan</td>
        <td class="meta-sep">:</td>
        <td class="meta-val"><?= aman((string) $transaksi['petugas_nama']) ?></td>
    </tr>
    <?php if (!empty($transaksi['catatan'])): ?>
        <tr>
            <td class="meta-label">Catatan</td>
            <td class="meta-sep">:</td>
            <td class="meta-val"><?= aman((string) $transaksi['catatan']) ?></td>
        </tr>
    <?php endif; ?>
</table>

<table class="items-table">
    <thead>
        <tr>
            <th style="width: 7%;">No</th>
            <th style="width: 18%;">Kode Buku</th>
            <th style="width: 47%;">Judul Buku</th>
            <th style="width: 28%;">Jatuh Tempo</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($items as $idx => $it): ?>
            <tr>
                <td class="mono"><?= $idx + 1 ?></td>
                <td class="mono"><?= aman((string) $it['buku_kode']) ?></td>
                <td>
                    <strong><?= aman((string) $it['buku_judul']) ?></strong><br>
                    <span style="color: #52514B; font-size: 8pt;"><?= aman((string) $it['penulis']) ?></span>
                </td>
                <td><?= aman(format_tanggal_id((string) $it['tanggal_jatuh_tempo'])) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<div class="note-box">
    Harap mengembalikan buku tepat waktu. Keterlambatan dikenakan denda
    <strong><?= aman(format_rupiah((int) ($settings['denda_per_hari'] ?? 1000))) ?>/hari</strong> per eksemplar.
    Buku rusak/hilang dikenakan denda sesuai ketentuan ruang baca.
    Dicetak pada <?= aman(format_tanggal_id(date('Y-m-d H:i:s'), true)) ?>.
</div>

<table class="sign-table">
    <tr>
        <td>
            Peminjam,
            <div class="sign-space"></div>
            <div class="sign-name"><?= aman((string) $transaksi['anggota_nama']) ?></div>
            <div class="mono" style="font-size: 8pt; color: #52514B;"><?= aman((string) $transaksi['nomor_anggota']) ?></div>
        </td>
        <td>
            Petugas Ruang Baca,
            <div class="sign-space"></div>
            <div class="sign-name"><?= aman((string) $transaksi['petugas_nama']) ?></div>
        </td>
    </tr>
</table>
</body>
</html>
