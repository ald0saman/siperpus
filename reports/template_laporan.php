<?php

declare(strict_types=1);

/**
 * Template HTML/CSS Laporan Periodik (Harian, Bulanan, Tahunan) untuk Dompdf.
 * Layout berbasis <table> klasik, warna token UNG Maroon (#7B112C), nol emoji.
 * Variabel yang diharapkan: $params, $laporan, $settings, $currentUser.
 */
$jenis       = (string) $params['jenis'];
$judulMap    = [
    'harian'  => 'LAPORAN SIRKULASI HARIAN',
    'bulanan' => 'LAPORAN SIRKULASI BULANAN',
    'tahunan' => 'LAPORAN SIRKULASI TAHUNAN',
];
$judulDok    = $judulMap[$jenis] ?? 'LAPORAN SIRKULASI PERPUSTAKAAN';
$kpi         = $laporan['kpi'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= aman($judulDok . ' — ' . (string) $params['label_periode']) ?></title>
    <style>
        @page {
            margin: 22px 26px 28px 26px;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8.5pt;
            color: #181A1F;
            margin: 0;
            padding: 0;
        }
        .kop {
            border-bottom: 3px solid #7B112C;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .kop-accent {
            height: 2px;
            background-color: #B45309;
            margin-top: 6px;
        }
        .kop-title {
            font-size: 13pt;
            font-weight: bold;
            color: #7B112C;
            margin: 0 0 2px 0;
        }
        .kop-sub {
            font-size: 8pt;
            color: #52514B;
            margin: 0;
        }
        .doc-banner {
            background-color: #F7F5F0;
            border: 1px solid #DFDDD5;
            padding: 8px 12px;
            margin-bottom: 12px;
        }
        .doc-title {
            font-size: 10.5pt;
            font-weight: bold;
            color: #7B112C;
            margin: 0 0 3px 0;
        }
        .doc-meta {
            font-size: 8pt;
            color: #52514B;
            margin: 0;
        }
        .kpi-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .kpi-table td {
            width: 25%;
            border: 1px solid #DFDDD5;
            background-color: #FFFFFF;
            padding: 7px 9px;
            vertical-align: top;
        }
        .kpi-label {
            font-size: 7pt;
            text-transform: uppercase;
            color: #52514B;
            margin-bottom: 3px;
        }
        .kpi-val {
            font-size: 11.5pt;
            font-weight: bold;
            color: #181A1F;
        }
        .denda-bar {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            background-color: #F7F5F0;
            border: 1px solid #DFDDD5;
        }
        .denda-bar td {
            padding: 5px 9px;
            font-size: 8pt;
            color: #52514B;
        }
        .section-title {
            font-size: 9.5pt;
            font-weight: bold;
            color: #7B112C;
            margin: 12px 0 6px 0;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .data-table thead {
            display: table-header-group;
        }
        .data-table tr {
            page-break-inside: avoid;
        }
        .data-table th {
            background-color: #EFECE4;
            color: #52514B;
            font-size: 7.5pt;
            text-transform: uppercase;
            text-align: left;
            padding: 6px 7px;
            border: 1px solid #DFDDD5;
        }
        .data-table td {
            padding: 5px 7px;
            border: 1px solid #DFDDD5;
            vertical-align: top;
            font-size: 8pt;
        }
        .text-right {
            text-align: right;
        }
        .mono {
            font-family: DejaVu Sans Mono, monospace;
        }
        .nihil-box {
            border: 1px dashed #8C8A82;
            background-color: #F7F5F0;
            padding: 14px;
            text-align: center;
            color: #52514B;
            margin: 10px 0 14px 0;
        }
        .top-section {
            page-break-inside: avoid;
        }
        .sign-block {
            page-break-inside: avoid;
            margin-top: 18px;
        }
        .sign-table {
            width: 100%;
            border-collapse: collapse;
        }
        .sign-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 8.5pt;
        }
        .sign-space {
            height: 48px;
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
    <div class="kop-accent"></div>
</div>

<div class="doc-banner">
    <div class="doc-title"><?= aman($judulDok) ?></div>
    <div class="doc-meta">
        Periode: <strong><?= aman((string) $params['label_periode']) ?></strong>
        &nbsp;|&nbsp; Dicetak: <?= aman(format_tanggal_id(date('Y-m-d H:i:s'), true)) ?>
        &nbsp;|&nbsp; Petugas: <?= aman((string) ($currentUser['nama'] ?? '-')) ?>
    </div>
</div>

<table class="kpi-table">
    <tr>
        <td>
            <div class="kpi-label">Total Transaksi</div>
            <div class="kpi-val mono"><?= (int) $kpi['total_transaksi'] ?></div>
        </td>
        <td>
            <div class="kpi-label">Eksemplar Dipinjam</div>
            <div class="kpi-val mono"><?= (int) $kpi['total_eksemplar_pinjam'] ?></div>
        </td>
        <td>
            <div class="kpi-label">Eksemplar Kembali</div>
            <div class="kpi-val mono"><?= (int) $kpi['total_kembali'] ?></div>
        </td>
        <td>
            <div class="kpi-label">Total Denda</div>
            <div class="kpi-val mono"><?= aman(format_rupiah((int) $kpi['total_denda'])) ?></div>
        </td>
    </tr>
</table>

<table class="denda-bar">
    <tr>
        <td>Denda Keterlambatan: <strong class="mono"><?= aman(format_rupiah((int) $kpi['denda_terlambat'])) ?></strong></td>
        <td>Denda Rusak: <strong class="mono"><?= aman(format_rupiah((int) $kpi['denda_rusak'])) ?></strong></td>
        <td>Denda Hilang: <strong class="mono"><?= aman(format_rupiah((int) $kpi['denda_hilang'])) ?></strong></td>
        <td class="text-right">Total: <strong class="mono"><?= aman(format_rupiah((int) $kpi['total_denda'])) ?></strong></td>
    </tr>
</table>

<?php if (!$laporan['has_data']): ?>
    <div class="nihil-box">
        <strong>LAPORAN NIHIL</strong><br>
        Tidak ada transaksi peminjaman maupun pengembalian yang tercatat pada periode <?= aman((string) $params['label_periode']) ?>.
    </div>
<?php elseif ($jenis === 'tahunan'): ?>
    <div class="section-title">Rekapitulasi Bulanan (<?= (int) $params['tahun'] ?>)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 18%;">Bulan</th>
                <th class="text-right" style="width: 11%;">Transaksi</th>
                <th class="text-right" style="width: 12%;">Pinjam</th>
                <th class="text-right" style="width: 12%;">Kembali</th>
                <th class="text-right" style="width: 15%;">Denda Telat</th>
                <th class="text-right" style="width: 16%;">Denda Kondisi</th>
                <th class="text-right" style="width: 16%;">Total Denda</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($laporan['rekap_bulanan'] as $r): ?>
                <tr>
                    <td><strong><?= aman((string) $r['nama_bulan']) ?></strong></td>
                    <td class="text-right mono"><?= (int) $r['total_transaksi'] ?></td>
                    <td class="text-right mono"><?= (int) $r['eksemplar_pinjam'] ?></td>
                    <td class="text-right mono"><?= (int) $r['eksemplar_kembali'] ?></td>
                    <td class="text-right mono"><?= aman(format_rupiah((int) $r['denda_terlambat'])) ?></td>
                    <td class="text-right mono"><?= aman(format_rupiah((int) $r['denda_kondisi'])) ?></td>
                    <td class="text-right mono"><strong><?= aman(format_rupiah((int) $r['total_denda'])) ?></strong></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <div class="section-title">Rincian Transaksi Sirkulasi</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 16%;">Kode TRX</th>
                <th style="width: 21%;">Anggota</th>
                <th style="width: 27%;">Buku</th>
                <th style="width: 14%;">Pinjam / Kembali</th>
                <th style="width: 10%;">Status</th>
                <th class="text-right" style="width: 12%;">Denda</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($laporan['items'] as $it): ?>
                <?php
                $isKembali  = $it['status'] === 'kembali';
                $statusTeks = $isKembali
                    ? ('Kembali (' . (string) ($it['kondisi_kembali'] ?? 'baik') . ')')
                    : 'Dipinjam';
                ?>
                <tr>
                    <td class="mono"><?= aman((string) $it['kode_transaksi']) ?></td>
                    <td>
                        <strong><?= aman((string) $it['anggota_nama']) ?></strong><br>
                        <span class="mono" style="font-size: 7.5pt; color: #52514B;"><?= aman((string) $it['nomor_anggota']) ?></span>
                    </td>
                    <td>
                        <?= aman((string) $it['buku_judul']) ?><br>
                        <span class="mono" style="font-size: 7.5pt; color: #52514B;"><?= aman((string) $it['buku_kode']) ?></span>
                    </td>
                    <td style="font-size: 7.5pt;">
                        P: <?= aman(format_tanggal_id((string) $it['tanggal_pinjam'])) ?><br>
                        K: <?= aman(format_tanggal_id($it['tanggal_kembali'] !== null ? (string) $it['tanggal_kembali'] : null)) ?>
                    </td>
                    <td><?= aman($statusTeks) ?></td>
                    <td class="text-right mono"><?= aman(format_rupiah((int) $it['total_denda'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php if (($jenis === 'bulanan' || $jenis === 'tahunan') && $laporan['top_buku'] !== []): ?>
    <div class="top-section">
        <div class="section-title">5 Buku Terpopuler</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 8%;">No</th>
                    <th style="width: 16%;">Kode</th>
                    <th style="width: 60%;">Judul &amp; Penulis</th>
                    <th class="text-right" style="width: 16%;">Dipinjam</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($laporan['top_buku'] as $idx => $tb): ?>
                    <tr>
                        <td class="mono">#<?= $idx + 1 ?></td>
                        <td class="mono"><?= aman((string) $tb['kode']) ?></td>
                        <td>
                            <strong><?= aman((string) $tb['judul']) ?></strong> —
                            <span style="color: #52514B;"><?= aman((string) $tb['penulis']) ?></span>
                        </td>
                        <td class="text-right mono"><strong><?= (int) $tb['jumlah_pinjam'] ?>x</strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<div class="sign-block">
    <table class="sign-table">
        <tr>
            <td>
                Mengetahui,<br>
                Kepala Ruang Baca
                <div class="sign-space"></div>
                <div class="sign-name"><?= aman((string) ($settings['kepala_perpustakaan'] ?? '')) ?></div>
            </td>
            <td>
                Gorontalo, <?= aman(format_tanggal_id(date('Y-m-d'))) ?><br>
                Petugas Ruang Baca
                <div class="sign-space"></div>
                <div class="sign-name"><?= aman((string) ($currentUser['nama'] ?? '')) ?></div>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
