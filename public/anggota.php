<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/ui_components.php';

$currentUser = require_login($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create' || $action === 'update') {
        $id           = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0, 'min_range' => 0]]);
        $nomorAnggota = trim((string) ($_POST['nomor_anggota'] ?? ''));
        $nama         = trim((string) ($_POST['nama'] ?? ''));
        $email        = strtolower(trim((string) ($_POST['email'] ?? '')));
        $telepon      = trim((string) ($_POST['telepon'] ?? ''));
        $prodi        = trim((string) ($_POST['prodi'] ?? ''));
        $status       = (string) ($_POST['status'] ?? 'aktif');

        if (!in_array($status, ['aktif', 'nonaktif'], true)) {
            $status = 'aktif';
        }

        if (
            $nomorAnggota === '' || strlen($nomorAnggota) > 30 ||
            $nama === '' || strlen($nama) > 120 ||
            $prodi === '' || strlen($prodi) > 100 ||
            strlen($telepon) > 30
        ) {
            set_flash('error', 'NIM, nama lengkap, dan program studi wajib diisi dengan panjang yang valid.');
            redirect_to('anggota.php');
        }

        if ($email === '' || strlen($email) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            set_flash('error', 'Format alamat email tidak valid.');
            redirect_to('anggota.php');
        }

        if ($action === 'create') {
            $dupNim = $pdo->prepare('SELECT id FROM anggota WHERE nomor_anggota = :nim LIMIT 1');
            $dupNim->execute(['nim' => $nomorAnggota]);
            if ($dupNim->fetch()) {
                set_flash('error', 'Nomor anggota (NIM) "' . $nomorAnggota . '" sudah terdaftar.');
                redirect_to('anggota.php');
            }

            $dupEmail = $pdo->prepare('SELECT id FROM anggota WHERE email = :email LIMIT 1');
            $dupEmail->execute(['email' => $email]);
            if ($dupEmail->fetch()) {
                set_flash('error', 'Alamat email "' . $email . '" sudah terdaftar.');
                redirect_to('anggota.php');
            }

            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO anggota (nomor_anggota, nama, email, telepon, prodi, status)
                     VALUES (:nomor_anggota, :nama, :email, :telepon, :prodi, :status)'
                );
                $stmt->execute([
                    'nomor_anggota' => $nomorAnggota,
                    'nama'          => $nama,
                    'email'         => $email,
                    'telepon'       => $telepon,
                    'prodi'         => $prodi,
                    'status'        => $status,
                ]);
                $newId = (int) $pdo->lastInsertId();
            } catch (PDOException $e) {
                error_log('Gagal tambah anggota: ' . $e->getMessage());
                set_flash('error', 'Gagal menyimpan data anggota. Pastikan NIM dan email belum terdaftar.');
                redirect_to('anggota.php');
            }

            log_audit($pdo, 'CREATE', 'anggota', $newId, 'Menambahkan anggota ' . $nomorAnggota . ' - ' . $nama, $currentUser['id']);
            set_flash('success', 'Data anggota berhasil ditambahkan.');
            redirect_to('anggota.php');
        }

        if ($id <= 0) {
            set_flash('error', 'Data anggota tidak valid.');
            redirect_to('anggota.php');
        }

        $exists = $pdo->prepare('SELECT id FROM anggota WHERE id = :id LIMIT 1');
        $exists->execute(['id' => $id]);
        if (!$exists->fetch()) {
            set_flash('error', 'Anggota tidak ditemukan.');
            redirect_to('anggota.php');
        }

        $dupNim = $pdo->prepare('SELECT id FROM anggota WHERE nomor_anggota = :nim AND id <> :id LIMIT 1');
        $dupNim->execute(['nim' => $nomorAnggota, 'id' => $id]);
        if ($dupNim->fetch()) {
            set_flash('error', 'Nomor anggota (NIM) "' . $nomorAnggota . '" sudah digunakan anggota lain.');
            redirect_to('anggota.php');
        }

        $dupEmail = $pdo->prepare('SELECT id FROM anggota WHERE email = :email AND id <> :id LIMIT 1');
        $dupEmail->execute(['email' => $email, 'id' => $id]);
        if ($dupEmail->fetch()) {
            set_flash('error', 'Alamat email "' . $email . '" sudah digunakan anggota lain.');
            redirect_to('anggota.php');
        }

        try {
            $stmt = $pdo->prepare(
                'UPDATE anggota
                 SET nomor_anggota = :nomor_anggota,
                     nama = :nama,
                     email = :email,
                     telepon = :telepon,
                     prodi = :prodi,
                     status = :status
                 WHERE id = :id'
            );
            $stmt->execute([
                'nomor_anggota' => $nomorAnggota,
                'nama'          => $nama,
                'email'         => $email,
                'telepon'       => $telepon,
                'prodi'         => $prodi,
                'status'        => $status,
                'id'            => $id,
            ]);
        } catch (PDOException $e) {
            error_log('Gagal ubah anggota: ' . $e->getMessage());
            set_flash('error', 'Gagal memperbarui data anggota.');
            redirect_to('anggota.php');
        }

        log_audit($pdo, 'UPDATE', 'anggota', $id, 'Memperbarui anggota ' . $nomorAnggota . ' - ' . $nama . ' (status: ' . $status . ')', $currentUser['id']);
        set_flash('success', 'Data anggota berhasil diperbarui.');
        redirect_to('anggota.php');
    }

    if ($action === 'toggle_status') {
        $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0, 'min_range' => 1]]);
        if ($id <= 0) {
            set_flash('error', 'Anggota tidak valid.');
            redirect_to('anggota.php');
        }

        $stmt = $pdo->prepare('SELECT id, nomor_anggota, nama, status FROM anggota WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            set_flash('error', 'Anggota tidak ditemukan.');
            redirect_to('anggota.php');
        }

        $newStatus = $row['status'] === 'aktif' ? 'nonaktif' : 'aktif';
        try {
            $upd = $pdo->prepare('UPDATE anggota SET status = :status WHERE id = :id');
            $upd->execute(['status' => $newStatus, 'id' => $id]);
        } catch (PDOException $e) {
            error_log('Gagal ubah status anggota: ' . $e->getMessage());
            set_flash('error', 'Gagal mengubah status anggota.');
            redirect_to('anggota.php');
        }

        log_audit($pdo, 'UPDATE', 'anggota', $id, 'Mengubah status anggota ' . $row['nomor_anggota'] . ' menjadi ' . $newStatus, $currentUser['id']);
        set_flash('success', 'Status anggota ' . $row['nama'] . ' berhasil diubah menjadi ' . $newStatus . '.');
        redirect_to('anggota.php');
    }

    set_flash('error', 'Aksi tidak dikenali.');
    redirect_to('anggota.php');
}

// Query filter & pagination
$q            = substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$statusFilter = (string) ($_GET['status'] ?? '');
if (!in_array($statusFilter, ['', 'aktif', 'nonaktif'], true)) {
    $statusFilter = '';
}
$page    = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['default' => 1, 'min_range' => 1]]);
$perPage = 10;

$where  = [];
$params = [];

if ($q !== '') {
    $like         = '%' . $q . '%';
    $where[]      = '(nomor_anggota LIKE :q1 OR nama LIKE :q2 OR email LIKE :q3)';
    $params['q1'] = $like;
    $params['q2'] = $like;
    $params['q3'] = $like;
}

if ($statusFilter !== '') {
    $where[]          = 'status = :status';
    $params['status'] = $statusFilter;
}

$whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM anggota $whereSql");
$countStmt->execute($params);
$totalRows  = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$dataSql = "SELECT id, nomor_anggota, nama, email, telepon, prodi, status, created_at
            FROM anggota
            $whereSql
            ORDER BY id DESC
            LIMIT :limit OFFSET :offset";

$dataStmt = $pdo->prepare($dataSql);
foreach ($params as $key => $val) {
    $dataStmt->bindValue(':' . $key, $val, PDO::PARAM_STR);
}
$dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$dataStmt->execute();
$daftarAnggota = $dataStmt->fetchAll();

// Ambil riwayat peminjaman untuk anggota pada halaman aktif dalam 1 query (tanpa N+1)
$riwayatMap = [];
if ($daftarAnggota !== []) {
    $ids          = array_map(static fn (array $a): int => (int) $a['id'], $daftarAnggota);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $histStmt     = $pdo->prepare(
        "SELECT p.anggota_id, p.kode_transaksi, p.tanggal_pinjam,
                b.kode AS buku_kode, b.judul AS buku_judul,
                dp.tanggal_jatuh_tempo, dp.tanggal_kembali,
                dp.kondisi_kembali, dp.total_denda, dp.status
         FROM peminjaman p
         INNER JOIN detail_peminjaman dp ON dp.peminjaman_id = p.id
         INNER JOIN buku b ON b.id = dp.buku_id
         WHERE p.anggota_id IN ($placeholders)
         ORDER BY p.tanggal_pinjam DESC, dp.id DESC"
    );
    $histStmt->execute($ids);
    foreach ($histStmt->fetchAll() as $h) {
        $aid = (int) $h['anggota_id'];
        $riwayatMap[$aid][] = [
            'kode'        => (string) $h['kode_transaksi'],
            'pinjam'      => format_tanggal_id((string) $h['tanggal_pinjam']),
            'jatuh_tempo' => format_tanggal_id((string) $h['tanggal_jatuh_tempo']),
            'kembali'     => format_tanggal_id($h['tanggal_kembali'] !== null ? (string) $h['tanggal_kembali'] : null),
            'buku'        => $h['buku_kode'] . ' — ' . $h['buku_judul'],
            'status'      => (string) $h['status'],
            'kondisi'     => (string) ($h['kondisi_kembali'] ?? '-'),
            'denda'       => format_rupiah((int) $h['total_denda']),
        ];
    }
}

$hasFilter     = $q !== '' || $statusFilter !== '';
$pageTitle     = 'Manajemen Anggota';
$layoutVariant = 'admin';
$activeMenu    = 'anggota';

require_once __DIR__ . '/../includes/layout_header.php';
?>

<section class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <h1 class="h1-page mb-1">Manajemen Anggota</h1>
        <p class="text-body-sm mb-0">Kelola data mahasiswa terdaftar, lihat riwayat pinjam, dan cetak Kartu Anggota PDF.</p>
    </div>
    <button
        type="button"
        class="btn btn-primary btn-sm"
        data-bs-toggle="modal"
        data-bs-target="#anggotaFormModal"
        data-mode="create"
    >
        <i class="bi bi-person-plus" aria-hidden="true"></i>
        <span>Tambah Anggota</span>
    </button>
</section>

<section class="content-surface content-surface--padded mb-4" aria-label="Filter anggota">
    <form method="get" action="anggota.php" class="row g-3 align-items-end">
        <div class="col-12 col-md-6">
            <label for="q" class="form-label">Cari Anggota</label>
            <input
                type="search"
                id="q"
                name="q"
                class="form-control"
                value="<?= aman($q) ?>"
                placeholder="Cari NIM, nama mahasiswa, atau email"
                maxlength="100"
            >
        </div>
        <div class="col-12 col-md-4">
            <label for="status" class="form-label">Status</label>
            <select id="status" name="status" class="form-select">
                <option value="">Semua Status</option>
                <option value="aktif" <?= $statusFilter === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= $statusFilter === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-secondary flex-grow-1">
                <i class="bi bi-funnel" aria-hidden="true"></i>
                <span>Filter</span>
            </button>
            <?php if ($hasFilter): ?>
                <a href="anggota.php" class="btn btn-ghost" aria-label="Reset filter">
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section aria-label="Daftar anggota perpustakaan">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="text-body-sm tabular-nums">
            Menampilkan <strong><?= count($daftarAnggota) ?></strong> dari <strong><?= $totalRows ?></strong> anggota
        </span>
    </div>

    <div class="content-surface content-surface--flush">
        <?php if ($daftarAnggota === []): ?>
            <?= render_empty_state(
                $hasFilter ? 'Anggota tidak ditemukan' : 'Belum ada anggota terdaftar',
                $hasFilter
                    ? 'Tidak ada anggota yang cocok dengan pencarian atau status tersebut.'
                    : 'Tambahkan data anggota mahasiswa untuk mulai mencatat peminjaman.',
                'bi-people',
                $hasFilter ? 'Reset Filter' : null,
                $hasFilter ? 'anggota.php' : null
            ) ?>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">NIM</th>
                            <th scope="col">Nama &amp; Email</th>
                            <th scope="col" class="d-none d-md-table-cell">Prodi &amp; Telepon</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftarAnggota as $a): ?>
                            <?php
                            $aid       = (int) $a['id'];
                            $isAktif   = $a['status'] === 'aktif';
                            $riwayat   = $riwayatMap[$aid] ?? [];
                            $riwayatJs = (string) json_encode($riwayat, JSON_UNESCAPED_UNICODE);
                            ?>
                            <tr>
                                <td class="text-mono tabular-nums"><?= aman($a['nomor_anggota']) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= aman($a['nama']) ?></div>
                                    <div class="text-body-sm"><?= aman($a['email']) ?></div>
                                </td>
                                <td class="d-none d-md-table-cell">
                                    <div><?= aman($a['prodi']) ?></div>
                                    <div class="text-caption text-mono"><?= aman($a['telepon'] !== '' ? $a['telepon'] : '-') ?></div>
                                </td>
                                <td>
                                    <?= render_status_badge($isAktif ? 'active' : 'inactive', $isAktif ? 'Aktif' : 'Nonaktif') ?>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                        <button
                                            type="button"
                                            class="btn btn-secondary btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#riwayatModal"
                                            data-nama="<?= aman($a['nama']) ?>"
                                            data-nim="<?= aman($a['nomor_anggota']) ?>"
                                            data-riwayat="<?= aman($riwayatJs) ?>"
                                            aria-label="Riwayat pinjam <?= aman($a['nama']) ?>"
                                        >
                                            <i class="bi bi-clock-history" aria-hidden="true"></i>
                                            <span class="d-none d-lg-inline">Riwayat</span>
                                        </button>
                                        <a
                                            href="cetak_kartu.php?id=<?= $aid ?>"
                                            target="_blank"
                                            rel="noopener"
                                            class="btn btn-secondary btn-sm"
                                            aria-label="Cetak Kartu PDF <?= aman($a['nama']) ?>"
                                        >
                                            <i class="bi bi-filetype-pdf" aria-hidden="true"></i>
                                            <span class="d-none d-lg-inline">Kartu PDF</span>
                                        </a>
                                        <button
                                            type="button"
                                            class="btn btn-secondary btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#anggotaFormModal"
                                            data-mode="update"
                                            data-id="<?= $aid ?>"
                                            data-nim="<?= aman($a['nomor_anggota']) ?>"
                                            data-nama="<?= aman($a['nama']) ?>"
                                            data-email="<?= aman($a['email']) ?>"
                                            data-telepon="<?= aman($a['telepon']) ?>"
                                            data-prodi="<?= aman($a['prodi']) ?>"
                                            data-status="<?= aman($a['status']) ?>"
                                            aria-label="Ubah anggota <?= aman($a['nama']) ?>"
                                        >
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                            <span class="d-none d-xl-inline">Edit</span>
                                        </button>
                                        <form method="post" action="anggota.php" class="d-inline m-0">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="id" value="<?= $aid ?>">
                                            <button
                                                type="submit"
                                                class="btn btn-ghost btn-sm"
                                                aria-label="<?= $isAktif ? 'Nonaktifkan' : 'Aktifkan' ?> <?= aman($a['nama']) ?>"
                                                title="<?= $isAktif ? 'Nonaktifkan' : 'Aktifkan' ?>"
                                            >
                                                <i class="bi <?= $isAktif ? 'bi-person-slash' : 'bi-person-check' ?>" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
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
    if ($q !== '') {
        $queryParams['q'] = $q;
    }
    if ($statusFilter !== '') {
        $queryParams['status'] = $statusFilter;
    }
    ?>
    <?= render_pagination($page, $totalPages, 'anggota.php', $queryParams) ?>
</section>

<!-- Modal Tambah / Edit Anggota -->
<div class="modal fade" id="anggotaFormModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="anggotaFormModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="anggota.php" data-loading-submit>
                <?= csrf_field() ?>
                <input type="hidden" name="action" id="angAction" value="create">
                <input type="hidden" name="id" id="angId" value="">

                <div class="modal-header">
                    <h2 class="h2-section modal-title" id="anggotaFormModalLabel">Tambah Anggota</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-5">
                            <label for="angNim" class="form-label">Nomor Anggota (NIM)</label>
                            <input type="text" id="angNim" name="nomor_anggota" class="form-control text-mono" required maxlength="30" placeholder="531422010">
                        </div>
                        <div class="col-12 col-md-7">
                            <label for="angNama" class="form-label">Nama Lengkap</label>
                            <input type="text" id="angNama" name="nama" class="form-control" required maxlength="120">
                        </div>
                        <div class="col-12">
                            <label for="angEmail" class="form-label">Email</label>
                            <input type="email" id="angEmail" name="email" class="form-control" required maxlength="150" placeholder="nama@mahasiswa.ung.ac.id">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="angProdi" class="form-label">Program Studi</label>
                            <input type="text" id="angProdi" name="prodi" class="form-control" required maxlength="100" placeholder="Teknologi Rekayasa Perangkat Lunak">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="angTelepon" class="form-label">Telepon</label>
                            <input type="text" id="angTelepon" name="telepon" class="form-control text-mono" maxlength="30" placeholder="0852...">
                        </div>
                        <div class="col-12">
                            <label for="angStatus" class="form-label">Status Keanggotaan</label>
                            <select id="angStatus" name="status" class="form-select">
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm" data-loading-text="Menyimpan...">
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        <span>Simpan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detail Riwayat Peminjaman -->
<div class="modal fade" id="riwayatModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="riwayatModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="h2-section modal-title mb-0" id="riwayatModalLabel">Riwayat Peminjaman</h2>
                    <div class="text-body-sm" id="riwayatSubhead"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
            </div>
            <div class="modal-body p-0">
                <div id="riwayatContainer"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    var formModal = document.getElementById('anggotaFormModal');
    if (formModal) {
        formModal.addEventListener('show.bs.modal', function (event) {
            var btn = event.relatedTarget;
            if (!btn) { return; }
            var mode = btn.getAttribute('data-mode') || 'create';
            document.getElementById('angAction').value = mode;
            document.getElementById('anggotaFormModalLabel').textContent = mode === 'update' ? 'Ubah Data Anggota' : 'Tambah Anggota';
            document.getElementById('angId').value = mode === 'update' ? (btn.getAttribute('data-id') || '') : '';
            document.getElementById('angNim').value = mode === 'update' ? (btn.getAttribute('data-nim') || '') : '';
            document.getElementById('angNama').value = mode === 'update' ? (btn.getAttribute('data-nama') || '') : '';
            document.getElementById('angEmail').value = mode === 'update' ? (btn.getAttribute('data-email') || '') : '';
            document.getElementById('angProdi').value = mode === 'update' ? (btn.getAttribute('data-prodi') || '') : '';
            document.getElementById('angTelepon').value = mode === 'update' ? (btn.getAttribute('data-telepon') || '') : '';
            document.getElementById('angStatus').value = mode === 'update' ? (btn.getAttribute('data-status') || 'aktif') : 'aktif';
        });
    }

    var riwayatModal = document.getElementById('riwayatModal');
    if (riwayatModal) {
        riwayatModal.addEventListener('show.bs.modal', function (event) {
            var btn = event.relatedTarget;
            if (!btn) { return; }
            var nama = btn.getAttribute('data-nama') || '';
            var nim = btn.getAttribute('data-nim') || '';
            var rows = JSON.parse(btn.getAttribute('data-riwayat') || '[]');
            document.getElementById('riwayatSubhead').textContent = nama + ' (' + nim + ')';

            var container = document.getElementById('riwayatContainer');
            container.textContent = '';

            if (!rows.length) {
                var emptyDiv = document.createElement('div');
                emptyDiv.className = 'empty-state';
                var p = document.createElement('p');
                p.className = 'empty-state-desc mb-0';
                p.textContent = 'Anggota ini belum memiliki riwayat peminjaman.';
                emptyDiv.appendChild(p);
                container.appendChild(emptyDiv);
                return;
            }

            var wrap = document.createElement('div');
            wrap.className = 'table-responsive';
            var table = document.createElement('table');
            table.className = 'data-table data-table--compact';

            var thead = document.createElement('thead');
            var htr = document.createElement('tr');
            ['Transaksi', 'Buku', 'Pinjam / Jatuh Tempo', 'Status', 'Denda'].forEach(function (col) {
                var th = document.createElement('th');
                th.textContent = col;
                htr.appendChild(th);
            });
            thead.appendChild(htr);
            table.appendChild(thead);

            var tbody = document.createElement('tbody');
            rows.forEach(function (r) {
                var tr = document.createElement('tr');

                var tdKode = document.createElement('td');
                tdKode.className = 'text-mono tabular-nums';
                tdKode.textContent = r.kode;

                var tdBuku = document.createElement('td');
                tdBuku.textContent = r.buku;

                var tdTgl = document.createElement('td');
                tdTgl.className = 'tabular-nums text-body-sm';
                tdTgl.textContent = r.pinjam + ' / ' + r.jatuh_tempo;

                var tdStatus = document.createElement('td');
                tdStatus.textContent = r.status === 'kembali' ? ('Kembali (' + r.kondisi + ')') : 'Dipinjam';

                var tdDenda = document.createElement('td');
                tdDenda.className = 'text-mono tabular-nums';
                tdDenda.textContent = r.denda;

                tr.appendChild(tdKode);
                tr.appendChild(tdBuku);
                tr.appendChild(tdTgl);
                tr.appendChild(tdStatus);
                tr.appendChild(tdDenda);
                tbody.appendChild(tr);
            });

            table.appendChild(tbody);
            wrap.appendChild(table);
            container.appendChild(wrap);
        });
    }
})();
</script>

<?php require_once __DIR__ . '/../includes/layout_footer.php'; ?>
