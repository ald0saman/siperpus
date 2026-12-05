<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/ui_components.php';

$currentUser    = require_login($pdo);
$settings       = get_all_settings($pdo);
$lamaPinjamHari = max(1, (int) ($settings['lama_pinjam_hari'] ?? 7));
$maxPinjamBuku  = max(1, (int) ($settings['max_pinjam_buku'] ?? 3));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'pinjam') {
        $anggotaId  = filter_var($_POST['anggota_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0, 'min_range' => 1]]);
        $bukuIdsRaw = $_POST['buku_ids'] ?? [];
        $catatan    = substr(trim((string) ($_POST['catatan'] ?? '')), 0, 500);

        if ($anggotaId <= 0) {
            set_flash('error', 'Peminjaman ditolak: pilih anggota yang valid.');
            redirect_to('sirkulasi.php');
        }

        if (!is_array($bukuIdsRaw)) {
            set_flash('error', 'Peminjaman ditolak: daftar buku tidak valid.');
            redirect_to('sirkulasi.php');
        }

        $bukuIds = [];
        foreach ($bukuIdsRaw as $rawId) {
            $parsed = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['default' => 0, 'min_range' => 0]]);
            if ($parsed > 0) {
                $bukuIds[] = $parsed;
            }
        }

        if ($bukuIds === []) {
            set_flash('error', 'Peminjaman ditolak: pilih minimal 1 buku.');
            redirect_to('sirkulasi.php');
        }

        if (count($bukuIds) > $maxPinjamBuku) {
            set_flash('error', 'Peminjaman ditolak: maksimal ' . $maxPinjamBuku . ' buku dalam satu transaksi.');
            redirect_to('sirkulasi.php');
        }

        if (count(array_unique($bukuIds)) !== count($bukuIds)) {
            set_flash('error', 'Peminjaman ditolak: buku yang sama tidak boleh dipilih ganda dalam satu transaksi.');
            redirect_to('sirkulasi.php');
        }

        // Urutkan ID buku sebelum FOR UPDATE untuk mencegah deadlock antar transaksi konkuren
        sort($bukuIds, SORT_NUMERIC);

        $pdo->beginTransaction();
        try {
            $angStmt = $pdo->prepare('SELECT id, nomor_anggota, nama, status FROM anggota WHERE id = :id FOR UPDATE');
            $angStmt->execute(['id' => $anggotaId]);
            $anggota = $angStmt->fetch();

            if (!$anggota || $anggota['status'] !== 'aktif') {
                $pdo->rollBack();
                set_flash('error', 'Peminjaman ditolak: anggota tidak ditemukan atau berstatus nonaktif.');
                redirect_to('sirkulasi.php');
            }

            $aktifStmt = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM detail_peminjaman dp
                 INNER JOIN peminjaman p ON p.id = dp.peminjaman_id
                 WHERE p.anggota_id = :anggota_id AND dp.status = 'dipinjam'"
            );
            $aktifStmt->execute(['anggota_id' => $anggotaId]);
            $sedangDipinjam = (int) $aktifStmt->fetchColumn();

            if ($sedangDipinjam + count($bukuIds) > $maxPinjamBuku) {
                $pdo->rollBack();
                set_flash(
                    'error',
                    'Peminjaman ditolak: anggota sedang meminjam ' . $sedangDipinjam
                    . ' buku (batas maksimal ' . $maxPinjamBuku . ' buku).'
                );
                redirect_to('sirkulasi.php');
            }

            // Kunci semua baris buku yang dipilih dan validasi stok tersedia >= 1
            $lockedBooks = [];
            $lockBookStmt = $pdo->prepare('SELECT id, kode, judul, stok_tersedia FROM buku WHERE id = :id FOR UPDATE');
            foreach ($bukuIds as $bid) {
                $lockBookStmt->execute(['id' => $bid]);
                $bRow = $lockBookStmt->fetch();
                if (!$bRow) {
                    $pdo->rollBack();
                    set_flash('error', 'Peminjaman ditolak: salah satu buku tidak ditemukan.');
                    redirect_to('sirkulasi.php');
                }
                if ((int) $bRow['stok_tersedia'] < 1) {
                    $pdo->rollBack();
                    set_flash('error', 'Peminjaman ditolak: stok buku "' . $bRow['judul'] . '" habis.');
                    redirect_to('sirkulasi.php');
                }
                $lockedBooks[] = $bRow;
            }

            // Generate kode transaksi unik TRX-YYYYMMDD-XXXX secara aman di dalam transaksi
            $todayPrefix = 'TRX-' . date('Ymd') . '-';
            $lastStmt    = $pdo->prepare(
                'SELECT kode_transaksi
                 FROM peminjaman
                 WHERE kode_transaksi LIKE :prefix
                 ORDER BY kode_transaksi DESC
                 LIMIT 1
                 FOR UPDATE'
            );
            $lastStmt->execute(['prefix' => $todayPrefix . '%']);
            $lastKode = (string) ($lastStmt->fetchColumn() ?: '');
            $nextSeq  = 1;
            if ($lastKode !== '' && preg_match('/(\d{4})$/', $lastKode, $m) === 1) {
                $nextSeq = ((int) $m[1]) + 1;
            }
            $kodeTransaksi     = $todayPrefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $tanggalPinjam     = date('Y-m-d');
            $tanggalJatuhTempo = date('Y-m-d', strtotime('+' . $lamaPinjamHari . ' days'));

            $insHeader = $pdo->prepare(
                "INSERT INTO peminjaman (kode_transaksi, anggota_id, petugas_id, tanggal_pinjam, status, catatan)
                 VALUES (:kode, :anggota_id, :petugas_id, :tanggal_pinjam, 'berjalan', :catatan)"
            );
            $insHeader->execute([
                'kode'           => $kodeTransaksi,
                'anggota_id'     => $anggotaId,
                'petugas_id'     => $currentUser['id'],
                'tanggal_pinjam' => $tanggalPinjam,
                'catatan'        => $catatan !== '' ? $catatan : null,
            ]);
            $peminjamanId = (int) $pdo->lastInsertId();

            $insDetail = $pdo->prepare(
                "INSERT INTO detail_peminjaman (peminjaman_id, buku_id, tanggal_jatuh_tempo, status)
                 VALUES (:peminjaman_id, :buku_id, :jatuh_tempo, 'dipinjam')"
            );
            $decStok = $pdo->prepare(
                'UPDATE buku SET stok_tersedia = stok_tersedia - 1 WHERE id = :id AND stok_tersedia > 0'
            );

            foreach ($lockedBooks as $bRow) {
                $insDetail->execute([
                    'peminjaman_id' => $peminjamanId,
                    'buku_id'       => (int) $bRow['id'],
                    'jatuh_tempo'   => $tanggalJatuhTempo,
                ]);
                $decStok->execute(['id' => (int) $bRow['id']]);
                if ($decStok->rowCount() !== 1) {
                    throw new RuntimeException('Gagal mengurangi stok buku ID ' . $bRow['id']);
                }
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Gagal mencatat peminjaman: ' . $e->getMessage());
            set_flash('error', 'Gagal mencatat transaksi peminjaman. Silakan coba lagi.');
            redirect_to('sirkulasi.php');
        }

        $jumlahBuku = count($lockedBooks);
        log_audit(
            $pdo,
            'CREATE',
            'peminjaman',
            $peminjamanId,
            'Mencatat transaksi ' . $kodeTransaksi . ' (' . $jumlahBuku . ' buku) untuk anggota ' . $anggota['nomor_anggota'],
            $currentUser['id']
        );
        $_SESSION['_last_trx_id']   = $peminjamanId;
        $_SESSION['_last_trx_kode'] = $kodeTransaksi;
        set_flash('success', 'Transaksi ' . $kodeTransaksi . ' berhasil dicatat (' . $jumlahBuku . ' buku).');
        redirect_to('sirkulasi.php');
    }

    set_flash('error', 'Aksi sirkulasi tidak dikenali.');
    redirect_to('sirkulasi.php');
}

// Banner cetak struk cepat setelah transaksi baru berhasil
$lastTrxId   = isset($_SESSION['_last_trx_id']) ? (int) $_SESSION['_last_trx_id'] : 0;
$lastTrxKode = isset($_SESSION['_last_trx_kode']) ? (string) $_SESSION['_last_trx_kode'] : '';
unset($_SESSION['_last_trx_id'], $_SESSION['_last_trx_kode']);

// Filter, pencarian, dan pagination daftar transaksi
$filter = (string) ($_GET['filter'] ?? 'semua');
if (!in_array($filter, ['semua', 'dipinjam', 'terlambat', 'kembali'], true)) {
    $filter = 'semua';
}
$q       = substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$page    = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['default' => 1, 'min_range' => 1]]);
$perPage = 10;

$where  = [];
$params = [];

if ($filter === 'dipinjam') {
    $where[] = "EXISTS (SELECT 1 FROM detail_peminjaman d WHERE d.peminjaman_id = p.id AND d.status = 'dipinjam')";
} elseif ($filter === 'terlambat') {
    $where[] = "EXISTS (SELECT 1 FROM detail_peminjaman d WHERE d.peminjaman_id = p.id AND d.status = 'dipinjam' AND d.tanggal_jatuh_tempo < CURDATE())";
} elseif ($filter === 'kembali') {
    $where[] = "p.status = 'selesai'";
}

if ($q !== '') {
    $like         = '%' . $q . '%';
    $where[]      = '(p.kode_transaksi LIKE :q1 OR a.nomor_anggota LIKE :q2 OR a.nama LIKE :q3)';
    $params['q1'] = $like;
    $params['q2'] = $like;
    $params['q3'] = $like;
}

$whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM peminjaman p
     INNER JOIN anggota a ON a.id = p.anggota_id
     $whereSql"
);
$countStmt->execute($params);
$totalRows  = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$trxSql = "SELECT p.id, p.kode_transaksi, p.tanggal_pinjam, p.status, p.catatan,
                  a.nomor_anggota, a.nama AS anggota_nama,
                  u.nama AS petugas_nama
           FROM peminjaman p
           INNER JOIN anggota a ON a.id = p.anggota_id
           INNER JOIN users u ON u.id = p.petugas_id
           $whereSql
           ORDER BY p.id DESC
           LIMIT :limit OFFSET :offset";

$trxStmt = $pdo->prepare($trxSql);
foreach ($params as $key => $val) {
    $trxStmt->bindValue(':' . $key, $val, PDO::PARAM_STR);
}
$trxStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$trxStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$trxStmt->execute();
$transaksiList = $trxStmt->fetchAll();

// Ambil detail item buku untuk transaksi pada halaman aktif dalam 1 query
$detailMap = [];
if ($transaksiList !== []) {
    $trxIds       = array_map(static fn (array $t): int => (int) $t['id'], $transaksiList);
    $placeholders = implode(',', array_fill(0, count($trxIds), '?'));
    $detStmt      = $pdo->prepare(
        "SELECT dp.id, dp.peminjaman_id, dp.tanggal_jatuh_tempo, dp.tanggal_kembali,
                dp.jumlah_perpanjangan, dp.kondisi_kembali, dp.total_denda, dp.status,
                DATEDIFF(CURDATE(), dp.tanggal_jatuh_tempo) AS hari_terlambat,
                b.kode AS buku_kode, b.judul AS buku_judul
         FROM detail_peminjaman dp
         INNER JOIN buku b ON b.id = dp.buku_id
         WHERE dp.peminjaman_id IN ($placeholders)
         ORDER BY dp.id ASC"
    );
    $detStmt->execute($trxIds);
    foreach ($detStmt->fetchAll() as $d) {
        $detailMap[(int) $d['peminjaman_id']][] = $d;
    }
}

// Data dropdown modal Pinjam Multi-Buku (anggota aktif + buku tersedia)
$anggotaAktifList = $pdo->query(
    "SELECT a.id, a.nomor_anggota, a.nama,
            (SELECT COUNT(*)
             FROM detail_peminjaman dp
             INNER JOIN peminjaman p ON p.id = dp.peminjaman_id
             WHERE p.anggota_id = a.id AND dp.status = 'dipinjam') AS sedang_dipinjam
     FROM anggota a
     WHERE a.status = 'aktif'
     ORDER BY a.nama ASC"
)->fetchAll();

$bukuTersediaList = $pdo->query(
    'SELECT id, kode, judul, stok_tersedia
     FROM buku
     WHERE stok_tersedia > 0
     ORDER BY judul ASC'
)->fetchAll();

$openPinjamModal = (($_GET['action'] ?? '') === 'baru');
$hasFilter       = $filter !== 'semua' || $q !== '';
$pageTitle       = 'Sirkulasi Multi-Buku';
$layoutVariant   = 'admin';
$activeMenu      = 'sirkulasi';

require_once __DIR__ . '/../includes/layout_header.php';
?>

<section class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <h1 class="h1-page mb-1">Sirkulasi Multi-Buku</h1>
        <p class="text-body-sm mb-0">
            Catat peminjaman 1–<?= $maxPinjamBuku ?> buku dalam satu kode transaksi (lama pinjam <?= $lamaPinjamHari ?> hari) dan cetak Struk PDF.
        </p>
    </div>
    <button
        type="button"
        class="btn btn-primary btn-sm"
        data-bs-toggle="modal"
        data-bs-target="#pinjamModal"
    >
        <i class="bi bi-plus-lg" aria-hidden="true"></i>
        <span>Pinjam Multi-Buku</span>
    </button>
</section>

<?php if ($lastTrxId > 0 && $lastTrxKode !== ''): ?>
    <div class="content-surface content-surface--padded mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <i class="bi bi-check-circle-fill text-success me-1" aria-hidden="true"></i>
            Transaksi <strong class="text-mono"><?= aman($lastTrxKode) ?></strong> siap dicetak sebagai bukti peminjaman.
        </div>
        <a href="cetak_struk.php?id=<?= $lastTrxId ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">
            <i class="bi bi-filetype-pdf" aria-hidden="true"></i>
            <span>Cetak Struk PDF</span>
        </a>
    </div>
<?php endif; ?>

<!-- Filter Tab & Pencarian -->
<section class="content-surface content-surface--padded mb-4" aria-label="Filter transaksi sirkulasi">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="btn-group btn-group-sm" role="group" aria-label="Filter status transaksi">
            <?php
            $tabs = [
                'semua'     => 'Semua',
                'dipinjam'  => 'Dipinjam',
                'terlambat' => 'Terlambat',
                'kembali'   => 'Kembali',
            ];
            foreach ($tabs as $tKey => $tLabel):
                $tabUrl = 'sirkulasi.php?' . http_build_query(array_filter(['filter' => $tKey, 'q' => $q]));
                $btnCls = $filter === $tKey ? 'btn-primary' : 'btn-secondary';
            ?>
                <a href="<?= aman($tabUrl) ?>" class="btn <?= $btnCls ?> btn-sm" <?= $filter === $tKey ? 'aria-current="page"' : '' ?>>
                    <?= aman($tLabel) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="get" action="sirkulasi.php" class="d-flex gap-2 flex-grow-1 flex-md-grow-0" style="min-width: 260px;">
            <input type="hidden" name="filter" value="<?= aman($filter) ?>">
            <label for="q" class="visually-hidden">Cari kode transaksi atau anggota</label>
            <input
                type="search"
                id="q"
                name="q"
                class="form-control"
                value="<?= aman($q) ?>"
                placeholder="Cari kode TRX, NIM, atau nama"
                maxlength="100"
            >
            <button type="submit" class="btn btn-secondary btn-sm">
                <i class="bi bi-search" aria-hidden="true"></i>
                <span>Cari</span>
            </button>
            <?php if ($hasFilter): ?>
                <a href="sirkulasi.php" class="btn btn-ghost btn-sm" aria-label="Reset filter">
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
        </form>
    </div>
</section>

<section aria-label="Daftar transaksi sirkulasi">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="text-body-sm tabular-nums">
            Menampilkan <strong><?= count($transaksiList) ?></strong> dari <strong><?= $totalRows ?></strong> transaksi
        </span>
    </div>

    <div class="content-surface content-surface--flush">
        <?php if ($transaksiList === []): ?>
            <?= render_empty_state(
                'Belum ada transaksi',
                'Belum ada transaksi peminjaman pada filter ini.',
                'bi-arrow-left-right',
                $hasFilter ? 'Reset Filter' : null,
                $hasFilter ? 'sirkulasi.php' : null
            ) ?>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Kode &amp; Tanggal</th>
                            <th scope="col">Anggota</th>
                            <th scope="col">Daftar Buku &amp; Status Item</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transaksiList as $trx): ?>
                            <?php
                            $tid   = (int) $trx['id'];
                            $items = $detailMap[$tid] ?? [];
                            ?>
                            <tr>
                                <td class="align-top">
                                    <div class="text-mono tabular-nums fw-semibold"><?= aman($trx['kode_transaksi']) ?></div>
                                    <div class="text-caption tabular-nums"><?= aman(format_tanggal_id((string) $trx['tanggal_pinjam'])) ?></div>
                                    <div class="mt-1">
                                        <?= render_status_badge(
                                            $trx['status'] === 'selesai' ? 'returned' : 'borrowed',
                                            $trx['status'] === 'selesai' ? 'Selesai' : 'Berjalan'
                                        ) ?>
                                    </div>
                                </td>
                                <td class="align-top">
                                    <div class="fw-medium"><?= aman($trx['anggota_nama']) ?></div>
                                    <div class="text-caption text-mono"><?= aman($trx['nomor_anggota']) ?></div>
                                    <div class="text-caption">Petugas: <?= aman($trx['petugas_nama']) ?></div>
                                </td>
                                <td class="align-top">
                                    <ul class="list-unstyled mb-0 d-flex flex-column gap-2">
                                        <?php foreach ($items as $it): ?>
                                            <?php
                                            $isKembali = $it['status'] === 'kembali';
                                            $hariTelat = (int) $it['hari_terlambat'];
                                            $dendaItem = (int) $it['total_denda'];
                                            ?>
                                            <li class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-1 border-bottom">
                                                <div>
                                                    <span class="text-mono text-caption"><?= aman($it['buku_kode']) ?></span>
                                                    <span class="fw-medium"><?= aman($it['buku_judul']) ?></span>
                                                    <div class="text-caption tabular-nums">
                                                        Jatuh tempo: <?= aman(format_tanggal_id((string) $it['tanggal_jatuh_tempo'])) ?>
                                                        <?php if ($dendaItem > 0): ?>
                                                            &middot; Denda: <strong class="text-mono"><?= aman(format_rupiah($dendaItem)) ?></strong>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div>
                                                    <?php if ($isKembali): ?>
                                                        <?php
                                                        $kondisi = (string) ($it['kondisi_kembali'] ?? 'baik');
                                                        $vBadge  = $kondisi === 'hilang' ? 'lost' : ($kondisi === 'rusak' ? 'damaged' : 'returned');
                                                        $lBadge  = $kondisi === 'hilang' ? 'Hilang' : ($kondisi === 'rusak' ? 'Rusak' : 'Kembali');
                                                        ?>
                                                        <?= render_status_badge($vBadge, $lBadge) ?>
                                                    <?php elseif ($hariTelat > 0): ?>
                                                        <?= render_status_badge('overdue', 'Terlambat (' . $hariTelat . ' hr)') ?>
                                                    <?php else: ?>
                                                        <?= render_status_badge('borrowed', 'Dipinjam') ?>
                                                    <?php endif; ?>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </td>
                                <td class="text-end align-top">
                                    <a
                                        href="cetak_struk.php?id=<?= $tid ?>"
                                        target="_blank"
                                        rel="noopener"
                                        class="btn btn-secondary btn-sm"
                                        aria-label="Cetak Struk PDF <?= aman($trx['kode_transaksi']) ?>"
                                    >
                                        <i class="bi bi-filetype-pdf" aria-hidden="true"></i>
                                        <span class="d-none d-lg-inline">Struk PDF</span>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <?php
    $queryParams = [];
    if ($filter !== 'semua') {
        $queryParams['filter'] = $filter;
    }
    if ($q !== '') {
        $queryParams['q'] = $q;
    }
    ?>
    <?= render_pagination($page, $totalPages, 'sirkulasi.php', $queryParams) ?>
</section>

<!-- Modal Pinjam Multi-Buku (1-3 Buku Dinamis) -->
<div class="modal fade" id="pinjamModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="pinjamModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form method="post" action="sirkulasi.php" data-loading-submit>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="pinjam">

                <div class="modal-header">
                    <h2 class="h2-section modal-title" id="pinjamModalLabel">Transaksi Pinjam Multi-Buku</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="pinjamAnggota" class="form-label">Pilih Anggota Aktif</label>
                        <select id="pinjamAnggota" name="anggota_id" class="form-select" required>
                            <option value="">-- Pilih Anggota --</option>
                            <?php foreach ($anggotaAktifList as $ang): ?>
                                <?php $sedang = (int) $ang['sedang_dipinjam']; ?>
                                <option value="<?= (int) $ang['id'] ?>">
                                    <?= aman($ang['nomor_anggota']) ?> — <?= aman($ang['nama']) ?> (Aktif dipinjam: <?= $sedang ?>/<?= $maxPinjamBuku ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label mb-0">Daftar Buku (1–<?= $maxPinjamBuku ?> buku)</label>
                            <button type="button" id="btnAddBookRow" class="btn btn-secondary btn-sm">
                                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                                <span>Tambah Baris Buku</span>
                            </button>
                        </div>
                        <div id="bookRowsContainer" class="d-flex flex-column gap-2" data-max-rows="<?= $maxPinjamBuku ?>">
                            <div class="d-flex gap-2 book-row">
                                <select name="buku_ids[]" class="form-select" required aria-label="Pilih buku">
                                    <option value="">-- Pilih Buku Tersedia --</option>
                                    <?php foreach ($bukuTersediaList as $bk): ?>
                                        <option value="<?= (int) $bk['id'] ?>">
                                            <?= aman($bk['kode']) ?> — <?= aman($bk['judul']) ?> (Stok: <?= (int) $bk['stok_tersedia'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="text-caption mt-1">
                            Jatuh tempo otomatis <?= $lamaPinjamHari ?> hari sejak tanggal pinjam (<?= aman(format_tanggal_id(date('Y-m-d', strtotime('+' . $lamaPinjamHari . ' days')))) ?>).
                        </div>
                    </div>

                    <div class="mb-0">
                        <label for="pinjamCatatan" class="form-label">Catatan (Opsional)</label>
                        <input type="text" id="pinjamCatatan" name="catatan" class="form-control" maxlength="500" placeholder="Contoh: Referensi praktikum semester ini">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm" data-loading-text="Memproses...">
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        <span>Simpan Transaksi</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    var container = document.getElementById('bookRowsContainer');
    var addBtn = document.getElementById('btnAddBookRow');
    if (container && addBtn) {
        var maxRows = parseInt(container.getAttribute('data-max-rows') || '3', 10);
        var templateSelect = container.querySelector('select');

        var syncAddState = function () {
            addBtn.disabled = container.querySelectorAll('.book-row').length >= maxRows;
        };

        addBtn.addEventListener('click', function () {
            if (!templateSelect || container.querySelectorAll('.book-row').length >= maxRows) {
                return;
            }
            var row = document.createElement('div');
            row.className = 'd-flex gap-2 book-row';

            var clonedSelect = templateSelect.cloneNode(true);
            clonedSelect.value = '';
            row.appendChild(clonedSelect);

            var rmBtn = document.createElement('button');
            rmBtn.type = 'button';
            rmBtn.className = 'btn btn-ghost btn-sm text-danger';
            rmBtn.setAttribute('aria-label', 'Hapus baris buku');
            var icon = document.createElement('i');
            icon.className = 'bi bi-x-lg';
            icon.setAttribute('aria-hidden', 'true');
            rmBtn.appendChild(icon);
            rmBtn.addEventListener('click', function () {
                row.remove();
                syncAddState();
            });

            row.appendChild(rmBtn);
            container.appendChild(row);
            syncAddState();
        });

        syncAddState();
    }

    <?php if ($openPinjamModal): ?>
    window.addEventListener('DOMContentLoaded', function () {
        var modalEl = document.getElementById('pinjamModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            new bootstrap.Modal(modalEl).show();
        }
    });
    <?php endif; ?>
})();
</script>

<?php require_once __DIR__ . '/../includes/layout_footer.php'; ?>
