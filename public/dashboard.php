<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/ui_components.php';

$currentUser = require_login($pdo);

// 1. Agregasi 5 KPI Operasional
$bukuStats = $pdo->query(
    'SELECT COUNT(*) AS total_judul,
            COALESCE(SUM(stok_total), 0) AS total_eksemplar,
            SUM(CASE WHEN stok_tersedia = 0 THEN 1 ELSE 0 END) AS stok_habis
     FROM buku'
)->fetch();

$totalJudul      = (int) ($bukuStats['total_judul'] ?? 0);
$totalEksemplar  = (int) ($bukuStats['total_eksemplar'] ?? 0);
$bukuStokHabis   = (int) ($bukuStats['stok_habis'] ?? 0);

$anggotaAktif = (int) $pdo->query("SELECT COUNT(*) FROM anggota WHERE status = 'aktif'")->fetchColumn();

$sirkulasiStats = $pdo->query(
    "SELECT
        SUM(CASE WHEN status = 'dipinjam' THEN 1 ELSE 0 END) AS sedang_dipinjam,
        SUM(CASE WHEN status = 'dipinjam' AND tanggal_jatuh_tempo < CURDATE() THEN 1 ELSE 0 END) AS terlambat,
        SUM(CASE WHEN status = 'dipinjam' AND tanggal_jatuh_tempo BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY) THEN 1 ELSE 0 END) AS jatuh_tempo_dekat
     FROM detail_peminjaman"
)->fetch();

$eksemplarDipinjam = (int) ($sirkulasiStats['sedang_dipinjam'] ?? 0);
$jumlahTerlambat   = (int) ($sirkulasiStats['terlambat'] ?? 0);
$jatuhTempoDekat   = (int) ($sirkulasiStats['jatuh_tempo_dekat'] ?? 0);

$dendaBulanIni = (int) $pdo->query(
    "SELECT COALESCE(SUM(total_denda), 0)
     FROM detail_peminjaman
     WHERE status = 'kembali'
       AND tanggal_kembali >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
       AND tanggal_kembali < DATE_ADD(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 1 MONTH)"
)->fetchColumn();

// 2. Agregasi Tren Peminjaman 12 Bulan Terakhir
$namaBulanSingkat = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
    7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
];

$bulanSlots = [];
$startMonth = new DateTimeImmutable('first day of -11 months');
for ($i = 0; $i < 12; $i++) {
    $dt                  = $startMonth->modify('+' . $i . ' months');
    $ym                  = $dt->format('Y-m');
    $label               = $namaBulanSingkat[(int) $dt->format('n')] . ' ' . $dt->format('y');
    $bulanSlots[$ym]     = ['label' => $label, 'total' => 0];
}

$trenStmt = $pdo->prepare(
    "SELECT DATE_FORMAT(tanggal_pinjam, '%Y-%m') AS ym, COUNT(*) AS total
     FROM peminjaman
     WHERE tanggal_pinjam >= :start_date
     GROUP BY ym
     ORDER BY ym ASC"
);
$trenStmt->execute(['start_date' => $startMonth->format('Y-m-01')]);
foreach ($trenStmt->fetchAll() as $row) {
    $ym = (string) $row['ym'];
    if (isset($bulanSlots[$ym])) {
        $bulanSlots[$ym]['total'] = (int) $row['total'];
    }
}

$chartLabels = array_column($bulanSlots, 'label');
$chartValues = array_column($bulanSlots, 'total');

// 3. Daftar Peminjaman Jatuh Tempo / Terlambat (lewat atau <= 7 hari ke depan)
$jatuhTempoList = $pdo->query(
    "SELECT p.kode_transaksi,
            a.nomor_anggota,
            a.nama AS anggota_nama,
            b.kode AS buku_kode,
            b.judul AS buku_judul,
            dp.tanggal_jatuh_tempo,
            DATEDIFF(CURDATE(), dp.tanggal_jatuh_tempo) AS hari_terlambat
     FROM detail_peminjaman dp
     INNER JOIN peminjaman p ON p.id = dp.peminjaman_id
     INNER JOIN anggota a ON a.id = p.anggota_id
     INNER JOIN buku b ON b.id = dp.buku_id
     WHERE dp.status = 'dipinjam'
       AND dp.tanggal_jatuh_tempo <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
     ORDER BY dp.tanggal_jatuh_tempo ASC, p.id ASC
     LIMIT 15"
)->fetchAll();

$pageTitle     = 'Dashboard Operasional';
$layoutVariant = 'admin';
$activeMenu    = 'dashboard';
$topbarAction  = [
    'label'   => 'Transaksi Pinjam Baru',
    'href'    => 'sirkulasi.php?action=baru',
    'icon'    => 'bi-plus-lg',
    'variant' => 'primary',
];

require_once __DIR__ . '/../includes/layout_header.php';
?>

<section class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <h1 class="h1-page mb-1">Dashboard Operasional</h1>
        <p class="text-body-sm mb-0">
            Ringkasan koleksi, sirkulasi aktif, dan keterlambatan per <?= aman(format_tanggal_id(date('Y-m-d'))) ?>.
        </p>
    </div>
    <a href="laporan.php" class="btn btn-secondary btn-sm">
        <i class="bi bi-file-earmark-bar-graph" aria-hidden="true"></i>
        <span>Lihat Semua Laporan</span>
    </a>
</section>

<!-- Baris 5 KPI -->
<section aria-label="Ringkasan metrik utama" class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-4">
    <div class="col">
        <?= render_kpi_card(
            'Total Buku',
            $totalJudul,
            'bi-book',
            $totalEksemplar . ' total eksemplar'
        ) ?>
    </div>
    <div class="col">
        <?= render_kpi_card(
            'Anggota Aktif',
            $anggotaAktif,
            'bi-people',
            'Mahasiswa terdaftar aktif'
        ) ?>
    </div>
    <div class="col">
        <?= render_kpi_card(
            'Eksemplar Dipinjam',
            $eksemplarDipinjam,
            'bi-arrow-left-right',
            'Sedang beredar'
        ) ?>
    </div>
    <div class="col">
        <?= render_kpi_card(
            'Terlambat',
            $jumlahTerlambat,
            'bi-exclamation-triangle',
            $jumlahTerlambat > 0 ? 'Perlu tindak lanjut segera' : 'Tidak ada keterlambatan',
            $jumlahTerlambat > 0
        ) ?>
    </div>
    <div class="col-12 col-md">
        <?= render_kpi_card(
            'Denda Bulan Ini',
            format_rupiah($dendaBulanIni),
            'bi-cash-stack',
            'Akumulasi bulan berjalan'
        ) ?>
    </div>
</section>

<!-- Grafik Tren 12 Bulan & Ringkasan Cepat -->
<section class="row g-4 mb-4">
    <div class="col-12 col-lg-8">
        <div class="content-surface content-surface--padded h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h2-section mb-0">Tren Peminjaman 12 Bulan Terakhir</h2>
                    <p class="text-body-sm mb-0">Jumlah transaksi peminjaman tercatat per bulan.</p>
                </div>
                <span class="text-caption tabular-nums">Total: <?= array_sum($chartValues) ?> transaksi</span>
            </div>
            <div style="position: relative; height: 260px;">
                <canvas
                    id="trenPeminjamanChart"
                    role="img"
                    aria-label="Grafik tren peminjaman 12 bulan terakhir"
                    data-labels="<?= aman((string) json_encode($chartLabels, JSON_UNESCAPED_UNICODE)) ?>"
                    data-values="<?= aman((string) json_encode($chartValues)) ?>"
                ></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="content-surface content-surface--padded h-100 d-flex flex-column justify-content-between">
            <div>
                <h2 class="h2-section mb-3">Ringkasan Cepat</h2>
                <ul class="list-unstyled mb-0 d-flex flex-column gap-3">
                    <li class="d-flex justify-content-between align-items-center pb-2 border-bottom">
                        <span class="text-body-sm">
                            <i class="bi bi-clock-history me-1" aria-hidden="true"></i>Jatuh tempo 3 hari ke depan
                        </span>
                        <span class="text-mono tabular-nums fw-semibold"><?= $jatuhTempoDekat ?></span>
                    </li>
                    <li class="d-flex justify-content-between align-items-center pb-2 border-bottom">
                        <span class="text-body-sm">
                            <i class="bi bi-x-octagon me-1" aria-hidden="true"></i>Judul buku stok habis
                        </span>
                        <span class="text-mono tabular-nums fw-semibold"><?= $bukuStokHabis ?></span>
                    </li>
                    <li class="d-flex justify-content-between align-items-center">
                        <span class="text-body-sm">
                            <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>Eksemplar melewati jatuh tempo
                        </span>
                        <span class="text-mono tabular-nums fw-semibold"><?= $jumlahTerlambat ?></span>
                    </li>
                </ul>
            </div>
            <div class="pt-3 mt-3 border-top d-grid gap-2">
                <a href="sirkulasi.php" class="btn btn-secondary btn-sm">
                    <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                    <span>Kelola Sirkulasi Aktif</span>
                </a>
                <a href="laporan.php" class="btn btn-ghost btn-sm">
                    <i class="bi bi-filetype-pdf" aria-hidden="true"></i>
                    <span>Unduh Laporan PDF</span>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Daftar Peminjaman Jatuh Tempo / Terlambat -->
<section aria-labelledby="jatuh-tempo-heading">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 id="jatuh-tempo-heading" class="h2-section mb-0">Peminjaman Jatuh Tempo &amp; Terlambat</h2>
        <a href="sirkulasi.php?filter=terlambat" class="text-body-sm text-decoration-none">
            Lihat di Sirkulasi <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
        </a>
    </div>

    <div class="content-surface content-surface--flush">
        <?php if ($jatuhTempoList === []): ?>
            <?= render_empty_state(
                'Semua peminjaman aman',
                'Tidak ada peminjaman yang terlambat atau jatuh tempo dalam 7 hari ke depan.',
                'bi-check-circle',
                'Buka Sirkulasi',
                'sirkulasi.php'
            ) ?>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Kode Transaksi</th>
                            <th scope="col">Anggota</th>
                            <th scope="col">Buku</th>
                            <th scope="col">Jatuh Tempo</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($jatuhTempoList as $item): ?>
                            <?php $hariTelat = (int) $item['hari_terlambat']; ?>
                            <tr>
                                <td class="text-mono tabular-nums"><?= aman($item['kode_transaksi']) ?></td>
                                <td>
                                    <div class="fw-medium"><?= aman($item['anggota_nama']) ?></div>
                                    <div class="text-caption text-mono"><?= aman($item['nomor_anggota']) ?></div>
                                </td>
                                <td>
                                    <div><?= aman($item['buku_judul']) ?></div>
                                    <div class="text-caption text-mono"><?= aman($item['buku_kode']) ?></div>
                                </td>
                                <td class="tabular-nums"><?= aman(format_tanggal_id($item['tanggal_jatuh_tempo'])) ?></td>
                                <td>
                                    <?php if ($hariTelat > 0): ?>
                                        <?= render_status_badge('overdue', 'Terlambat (' . $hariTelat . ' hr)') ?>
                                    <?php else: ?>
                                        <?= render_status_badge('borrowed', 'Jatuh Tempo Dekat') ?>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a
                                        href="sirkulasi.php?q=<?= aman(rawurlencode($item['kode_transaksi'])) ?>"
                                        class="btn btn-secondary btn-sm"
                                    >
                                        <i class="bi bi-arrow-return-left" aria-hidden="true"></i>
                                        <span>Kembalikan</span>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" crossorigin="anonymous"></script>
<script>
(function () {
    'use strict';

    var canvas = document.getElementById('trenPeminjamanChart');
    if (!canvas || typeof Chart === 'undefined') {
        return;
    }

    var styles = window.getComputedStyle(document.documentElement);
    var colorPrimary = styles.getPropertyValue('--color-primary').trim() || '#7B112C';
    var colorPrimarySubtle = styles.getPropertyValue('--color-primary-subtle').trim() || '#F8EAEE';
    var colorGrid = styles.getPropertyValue('--color-neutral-200').trim() || '#DFDDD5';
    var colorText = styles.getPropertyValue('--color-neutral-600').trim() || '#52514B';

    var labels = JSON.parse(canvas.getAttribute('data-labels') || '[]');
    var values = JSON.parse(canvas.getAttribute('data-values') || '[]');
    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Transaksi Peminjaman',
                data: values,
                backgroundColor: colorPrimary,
                hoverBackgroundColor: colorPrimary,
                borderRadius: 4,
                maxBarThickness: 28
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: reducedMotion ? false : { duration: 180 },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: colorPrimary,
                    titleColor: colorPrimarySubtle,
                    displayColors: false
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: colorText }
                },
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0, color: colorText },
                    grid: { color: colorGrid }
                }
            }
        }
    });
})();
</script>

<?php require_once __DIR__ . '/../includes/layout_footer.php'; ?>
