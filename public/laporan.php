<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/laporan_helper.php';
require_once __DIR__ . '/../includes/ui_components.php';

require_login($pdo);

$params   = parse_laporan_params($_GET);
$bulanMap = nama_bulan_id();
$jenis    = (string) $params['jenis'];
$laporan  = null;

if (!$params['valid']) {
    http_response_code(422);
} else {
    $laporan = fetch_laporan_data($pdo, $params);
}

// Bangun query string untuk tombol Download PDF (siap terhubung ke Issue #11)
$pdfQuery = ['jenis' => $jenis];
if ($jenis === 'harian') {
    $pdfQuery['tanggal'] = (string) $params['tanggal'];
} elseif ($jenis === 'bulanan') {
    $pdfQuery['bulan'] = (int) $params['bulan'];
    $pdfQuery['tahun'] = (int) $params['tahun'];
} else {
    $pdfQuery['tahun'] = (int) $params['tahun'];
}
$pdfUrl = 'laporan_pdf.php?' . http_build_query($pdfQuery);

$pageTitle     = 'Laporan Periodik';
$layoutVariant = 'admin';
$activeMenu    = 'laporan';

require_once __DIR__ . '/../includes/layout_header.php';
?>

<section class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <h1 class="h1-page mb-1">Laporan Periodik &amp; PDF</h1>
        <p class="text-body-sm mb-0">
            Pratinjau rekap sirkulasi dan denda Harian, Bulanan, serta Tahunan siap cetak ke PDF.
        </p>
    </div>
    <?php if ($params['valid']): ?>
        <a href="<?= aman($pdfUrl) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm">
            <i class="bi bi-filetype-pdf" aria-hidden="true"></i>
            <span>Download PDF</span>
        </a>
    <?php else: ?>
        <button type="button" class="btn btn-primary btn-sm" disabled>
            <i class="bi bi-filetype-pdf" aria-hidden="true"></i>
            <span>Download PDF</span>
        </button>
    <?php endif; ?>
</section>

<!-- Tab Periode & Filter -->
<section class="content-surface content-surface--padded mb-4" aria-label="Filter periode laporan">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 pb-3 border-bottom">
        <div class="btn-group btn-group-sm" role="group" aria-label="Pilih jenis laporan">
            <?php
            $tabList = [
                'harian'  => 'Harian',
                'bulanan' => 'Bulanan',
                'tahunan' => 'Tahunan',
            ];
            foreach ($tabList as $tKey => $tLabel):
                $btnCls = $jenis === $tKey ? 'btn-primary' : 'btn-secondary';
            ?>
                <a
                    href="laporan.php?jenis=<?= aman($tKey) ?>"
                    class="btn <?= $btnCls ?> btn-sm"
                    <?= $jenis === $tKey ? 'aria-current="page"' : '' ?>
                >
                    <?= aman($tLabel) ?>
                </a>
            <?php endforeach; ?>
        </div>
        <?php if ($params['valid']): ?>
            <span class="text-body-sm">
                Periode: <strong><?= aman((string) $params['label_periode']) ?></strong>
            </span>
        <?php endif; ?>
    </div>

    <form method="get" action="laporan.php" class="row g-3 align-items-end">
        <input type="hidden" name="jenis" value="<?= aman($jenis) ?>">

        <?php if ($jenis === 'harian'): ?>
            <div class="col-12 col-md-4">
                <label for="tanggal" class="form-label">Tanggal Laporan</label>
                <input
                    type="date"
                    id="tanggal"
                    name="tanggal"
                    class="form-control tabular-nums<?= !$params['valid'] ? ' is-invalid' : '' ?>"
                    value="<?= aman((string) $params['tanggal']) ?>"
                    required
                >
            </div>
        <?php elseif ($jenis === 'bulanan'): ?>
            <div class="col-12 col-md-4">
                <label for="bulan" class="form-label">Bulan</label>
                <select id="bulan" name="bulan" class="form-select">
                    <?php foreach ($bulanMap as $bNum => $bNama): ?>
                        <option value="<?= $bNum ?>" <?= (int) $params['bulan'] === $bNum ? 'selected' : '' ?>>
                            <?= aman($bNama) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label for="tahun" class="form-label">Tahun</label>
                <input
                    type="number"
                    id="tahun"
                    name="tahun"
                    class="form-control tabular-nums"
                    min="2000"
                    max="2100"
                    value="<?= (int) $params['tahun'] ?>"
                    required
                >
            </div>
        <?php else: ?>
            <div class="col-12 col-md-3">
                <label for="tahun" class="form-label">Tahun</label>
                <input
                    type="number"
                    id="tahun"
                    name="tahun"
                    class="form-control tabular-nums"
                    min="2000"
                    max="2100"
                    value="<?= (int) $params['tahun'] ?>"
                    required
                >
            </div>
        <?php endif; ?>

        <div class="col-12 col-md-auto">
            <button type="submit" class="btn btn-secondary btn-sm">
                <i class="bi bi-funnel" aria-hidden="true"></i>
                <span>Tampilkan</span>
            </button>
        </div>
    </form>
</section>

<?php if (!$params['valid']): ?>
    <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
        <i class="bi bi-exclamation-circle-fill mt-1" aria-hidden="true"></i>
        <span><?= aman((string) $params['error']) ?></span>
    </div>
<?php elseif ($laporan !== null): ?>
    <?php $kpi = $laporan['kpi']; ?>
    <!-- Baris 4 KPI Periode -->
    <section aria-label="Ringkasan KPI periode" class="row row-cols-2 row-cols-lg-4 g-3 mb-4">
        <div class="col">
            <?= render_kpi_card('Total Transaksi', $kpi['total_transaksi'], 'bi-receipt', 'Kode transaksi tercatat') ?>
        </div>
        <div class="col">
            <?= render_kpi_card('Eksemplar Dipinjam', $kpi['total_eksemplar_pinjam'], 'bi-book', 'Buku keluar pada periode') ?>
        </div>
        <div class="col">
            <?= render_kpi_card('Eksemplar Kembali', $kpi['total_kembali'], 'bi-check2-all', 'Buku dikembalikan') ?>
        </div>
        <div class="col">
            <?= render_kpi_card(
                'Total Denda',
                format_rupiah($kpi['total_denda']),
                'bi-cash-stack',
                'Telat ' . format_rupiah($kpi['denda_terlambat'])
                    . ' · Rusak ' . format_rupiah($kpi['denda_rusak'])
                    . ' · Hilang ' . format_rupiah($kpi['denda_hilang'])
            ) ?>
        </div>
    </section>

    <?php if (!$laporan['has_data']): ?>
        <div class="content-surface content-surface--flush mb-4">
            <?= render_empty_state(
                'Tidak ada transaksi pada periode ini',
                'Tidak ada transaksi tercatat pada periode ini. Anda tetap dapat mengunduh PDF laporan nihil.',
                'bi-file-earmark-text',
                'Download PDF Nihil',
                $pdfUrl
            ) ?>
        </div>
    <?php elseif ($jenis === 'tahunan'): ?>
        <!-- Rekap 12 Bulan (Tahunan) -->
        <section class="mb-4" aria-labelledby="rekap-tahunan-heading">
            <h2 id="rekap-tahunan-heading" class="h2-section mb-2">Rekapitulasi Bulanan (<?= (int) $params['tahun'] ?>)</h2>
            <div class="content-surface content-surface--flush">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Bulan</th>
                                <th scope="col" class="text-end">Transaksi</th>
                                <th scope="col" class="text-end">Pinjam (Eks)</th>
                                <th scope="col" class="text-end">Kembali (Eks)</th>
                                <th scope="col" class="text-end">Denda Telat</th>
                                <th scope="col" class="text-end">Denda Kondisi</th>
                                <th scope="col" class="text-end">Total Denda</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($laporan['rekap_bulanan'] as $r): ?>
                                <tr>
                                    <td class="fw-medium"><?= aman((string) $r['nama_bulan']) ?></td>
                                    <td class="text-end tabular-nums"><?= (int) $r['total_transaksi'] ?></td>
                                    <td class="text-end tabular-nums"><?= (int) $r['eksemplar_pinjam'] ?></td>
                                    <td class="text-end tabular-nums"><?= (int) $r['eksemplar_kembali'] ?></td>
                                    <td class="text-end text-mono tabular-nums"><?= aman(format_rupiah((int) $r['denda_terlambat'])) ?></td>
                                    <td class="text-end text-mono tabular-nums"><?= aman(format_rupiah((int) $r['denda_kondisi'])) ?></td>
                                    <td class="text-end text-mono tabular-nums fw-semibold"><?= aman(format_rupiah((int) $r['total_denda'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    <?php else: ?>
        <!-- Rincian Transaksi (Harian / Bulanan) -->
        <section class="mb-4" aria-labelledby="rincian-heading">
            <h2 id="rincian-heading" class="h2-section mb-2">Rincian Sirkulasi</h2>
            <div class="content-surface content-surface--flush">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Kode Transaksi</th>
                                <th scope="col">Anggota</th>
                                <th scope="col">Buku</th>
                                <th scope="col">Pinjam / Kembali</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end">Denda</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($laporan['items'] as $it): ?>
                                <?php
                                $isKembali = $it['status'] === 'kembali';
                                $kondisi   = (string) ($it['kondisi_kembali'] ?? 'baik');
                                ?>
                                <tr>
                                    <td class="text-mono tabular-nums"><?= aman((string) $it['kode_transaksi']) ?></td>
                                    <td>
                                        <div class="fw-medium"><?= aman((string) $it['anggota_nama']) ?></div>
                                        <div class="text-caption text-mono"><?= aman((string) $it['nomor_anggota']) ?></div>
                                    </td>
                                    <td>
                                        <div><?= aman((string) $it['buku_judul']) ?></div>
                                        <div class="text-caption text-mono"><?= aman((string) $it['buku_kode']) ?></div>
                                    </td>
                                    <td class="text-body-sm tabular-nums">
                                        <div>Pinjam: <?= aman(format_tanggal_id((string) $it['tanggal_pinjam'])) ?></div>
                                        <div>Kembali: <?= aman(format_tanggal_id($it['tanggal_kembali'] !== null ? (string) $it['tanggal_kembali'] : null)) ?></div>
                                    </td>
                                    <td>
                                        <?php if ($isKembali): ?>
                                            <?php
                                            $vBadge = $kondisi === 'hilang' ? 'lost' : ($kondisi === 'rusak' ? 'damaged' : 'returned');
                                            $lBadge = $kondisi === 'hilang' ? 'Hilang' : ($kondisi === 'rusak' ? 'Rusak' : 'Kembali');
                                            ?>
                                            <?= render_status_badge($vBadge, $lBadge) ?>
                                        <?php else: ?>
                                            <?= render_status_badge('borrowed', 'Dipinjam') ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-mono tabular-nums"><?= aman(format_rupiah((int) $it['total_denda'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- 5 Buku Terpopuler (Bulanan & Tahunan) -->
    <?php if (($jenis === 'bulanan' || $jenis === 'tahunan') && $laporan['top_buku'] !== []): ?>
        <section aria-labelledby="top-buku-heading">
            <h2 id="top-buku-heading" class="h2-section mb-2">5 Buku Terpopuler</h2>
            <div class="content-surface content-surface--flush">
                <div class="table-responsive">
                    <table class="data-table data-table--compact">
                        <thead>
                            <tr>
                                <th scope="col" style="width: 60px;">Peringkat</th>
                                <th scope="col">Kode</th>
                                <th scope="col">Judul &amp; Penulis</th>
                                <th scope="col" class="text-end">Jumlah Dipinjam</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($laporan['top_buku'] as $idx => $tb): ?>
                                <tr>
                                    <td class="text-mono tabular-nums">#<?= $idx + 1 ?></td>
                                    <td class="text-mono tabular-nums"><?= aman((string) $tb['kode']) ?></td>
                                    <td>
                                        <div class="fw-medium"><?= aman((string) $tb['judul']) ?></div>
                                        <div class="text-caption"><?= aman((string) $tb['penulis']) ?></div>
                                    </td>
                                    <td class="text-end text-mono tabular-nums fw-semibold"><?= (int) $tb['jumlah_pinjam'] ?>x</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/layout_footer.php'; ?>
