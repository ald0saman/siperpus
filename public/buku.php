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
        $id          = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0, 'min_range' => 0]]);
        $kode        = strtoupper(trim((string) ($_POST['kode'] ?? '')));
        $isbn        = trim((string) ($_POST['isbn'] ?? ''));
        $judul       = trim((string) ($_POST['judul'] ?? ''));
        $penulis     = trim((string) ($_POST['penulis'] ?? ''));
        $penerbit    = trim((string) ($_POST['penerbit'] ?? ''));
        $tahunRaw    = trim((string) ($_POST['tahun_terbit'] ?? ''));
        $kategoriId  = filter_var($_POST['kategori_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0, 'min_range' => 0]]);
        $lokasiRak   = trim((string) ($_POST['lokasi_rak'] ?? ''));
        $hargaRaw    = $_POST['harga'] ?? null;
        $harga       = filter_var($hargaRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000000]]);
        $stokRaw     = $_POST['stok_total'] ?? null;
        $stokTotal   = filter_var($stokRaw, FILTER_VALIDATE_INT);

        $maxTahun = (int) date('Y') + 1;
        $tahunTerbit = null;
        if ($tahunRaw !== '') {
            $parsedTahun = filter_var($tahunRaw, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1900, 'max_range' => $maxTahun],
            ]);
            if ($parsedTahun === false) {
                set_flash('error', 'Tahun terbit harus berupa angka antara 1900 hingga ' . $maxTahun . '.');
                redirect_to('buku.php');
            }
            $tahunTerbit = $parsedTahun;
        }

        if (
            $kode === '' || strlen($kode) > 20 ||
            $judul === '' || strlen($judul) > 200 ||
            $penulis === '' || strlen($penulis) > 120 ||
            strlen($isbn) > 30 || strlen($penerbit) > 120 || strlen($lokasiRak) > 50 ||
            $kategoriId <= 0
        ) {
            set_flash('error', 'Pastikan kode, judul, penulis, dan kategori terisi dengan benar.');
            redirect_to('buku.php');
        }

        if ($harga === false) {
            set_flash('error', 'Harga buku wajib diisi dan harus berupa bilangan bulat antara 1 sampai 100.000.000.');
            redirect_to('buku.php');
        }

        if ($stokTotal === false || $stokTotal < 0) {
            set_flash('error', 'Stok total tidak boleh bernilai negatif.');
            redirect_to('buku.php');
        }

        $katCheck = $pdo->prepare('SELECT id FROM kategori WHERE id = :id LIMIT 1');
        $katCheck->execute(['id' => $kategoriId]);
        if (!$katCheck->fetch()) {
            set_flash('error', 'Kategori yang dipilih tidak valid.');
            redirect_to('buku.php');
        }

        if ($action === 'create') {
            $dup = $pdo->prepare('SELECT id FROM buku WHERE kode = :kode LIMIT 1');
            $dup->execute(['kode' => $kode]);
            if ($dup->fetch()) {
                set_flash('error', 'Kode buku "' . $kode . '" sudah terdaftar.');
                redirect_to('buku.php');
            }

            $pdo->beginTransaction();
            try {
                $ins = $pdo->prepare(
                    'INSERT INTO buku (kode, isbn, judul, penulis, penerbit, tahun_terbit, kategori_id, lokasi_rak, harga, stok_total, stok_tersedia)
                     VALUES (:kode, :isbn, :judul, :penulis, :penerbit, :tahun_terbit, :kategori_id, :lokasi_rak, :harga, :stok_total, :stok_tersedia)'
                );
                $ins->execute([
                    'kode'          => $kode,
                    'isbn'          => $isbn,
                    'judul'         => $judul,
                    'penulis'       => $penulis,
                    'penerbit'      => $penerbit,
                    'tahun_terbit'  => $tahunTerbit,
                    'kategori_id'   => $kategoriId,
                    'lokasi_rak'    => $lokasiRak,
                    'harga'         => $harga,
                    'stok_total'    => $stokTotal,
                    'stok_tersedia' => $stokTotal,
                ]);
                $newId = (int) $pdo->lastInsertId();
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Gagal tambah buku: ' . $e->getMessage());
                set_flash('error', 'Gagal menyimpan data buku. Silakan coba lagi.');
                redirect_to('buku.php');
            }

            log_audit($pdo, 'CREATE', 'buku', $newId, 'Menambahkan buku ' . $kode . ' - ' . $judul . ' (harga: ' . $harga . ', stok: ' . $stokTotal . ')', $currentUser['id']);
            set_flash('success', 'Data buku berhasil disimpan.');
            redirect_to('buku.php');
        }

        // Update buku secara atomik agar stok_tersedia tetap 100% sinkron dengan item dipinjam
        if ($id <= 0) {
            set_flash('error', 'Data buku tidak valid.');
            redirect_to('buku.php');
        }

        $pdo->beginTransaction();
        try {
            $lockStmt = $pdo->prepare('SELECT id, kode FROM buku WHERE id = :id FOR UPDATE');
            $lockStmt->execute(['id' => $id]);
            if (!$lockStmt->fetch()) {
                $pdo->rollBack();
                set_flash('error', 'Buku tidak ditemukan.');
                redirect_to('buku.php');
            }

            $dupStmt = $pdo->prepare('SELECT id FROM buku WHERE kode = :kode AND id <> :id LIMIT 1');
            $dupStmt->execute(['kode' => $kode, 'id' => $id]);
            if ($dupStmt->fetch()) {
                $pdo->rollBack();
                set_flash('error', 'Kode buku "' . $kode . '" sudah digunakan buku lain.');
                redirect_to('buku.php');
            }

            $dipinjamStmt = $pdo->prepare("SELECT COUNT(*) FROM detail_peminjaman WHERE buku_id = :id AND status = 'dipinjam'");
            $dipinjamStmt->execute(['id' => $id]);
            $sedangDipinjam = (int) $dipinjamStmt->fetchColumn();

            if ($stokTotal < $sedangDipinjam) {
                $pdo->rollBack();
                set_flash('error', 'Stok total tidak boleh kurang dari jumlah eksemplar yang sedang dipinjam (' . $sedangDipinjam . ').');
                redirect_to('buku.php');
            }

            $stokTersediaBaru = $stokTotal - $sedangDipinjam;

            $upd = $pdo->prepare(
                'UPDATE buku
                 SET kode = :kode,
                     isbn = :isbn,
                     judul = :judul,
                     penulis = :penulis,
                     penerbit = :penerbit,
                     tahun_terbit = :tahun_terbit,
                     kategori_id = :kategori_id,
                     lokasi_rak = :lokasi_rak,
                     harga = :harga,
                     stok_total = :stok_total,
                     stok_tersedia = :stok_tersedia
                 WHERE id = :id'
            );
            $upd->execute([
                'kode'          => $kode,
                'isbn'          => $isbn,
                'judul'         => $judul,
                'penulis'       => $penulis,
                'penerbit'      => $penerbit,
                'tahun_terbit'  => $tahunTerbit,
                'kategori_id'   => $kategoriId,
                'lokasi_rak'    => $lokasiRak,
                'harga'         => $harga,
                'stok_total'    => $stokTotal,
                'stok_tersedia' => $stokTersediaBaru,
                'id'            => $id,
            ]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Gagal ubah buku: ' . $e->getMessage());
            set_flash('error', 'Gagal memperbarui data buku. Silakan coba lagi.');
            redirect_to('buku.php');
        }

        log_audit($pdo, 'UPDATE', 'buku', $id, 'Memperbarui buku ' . $kode . ' - ' . $judul . ' (harga: ' . $harga . ', stok total: ' . $stokTotal . ')', $currentUser['id']);
        set_flash('success', 'Data buku berhasil diperbarui.');
        redirect_to('buku.php');
    }

    if ($action === 'delete') {
        $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0, 'min_range' => 1]]);
        if ($id <= 0) {
            set_flash('error', 'Buku tidak valid.');
            redirect_to('buku.php');
        }

        $pdo->beginTransaction();
        try {
            $lockStmt = $pdo->prepare('SELECT id, kode, judul FROM buku WHERE id = :id FOR UPDATE');
            $lockStmt->execute(['id' => $id]);
            $bukuRow = $lockStmt->fetch();
            if (!$bukuRow) {
                $pdo->rollBack();
                set_flash('error', 'Buku tidak ditemukan.');
                redirect_to('buku.php');
            }

            $dipinjamStmt = $pdo->prepare("SELECT COUNT(*) FROM detail_peminjaman WHERE buku_id = :id AND status = 'dipinjam'");
            $dipinjamStmt->execute(['id' => $id]);
            $sedangDipinjam = (int) $dipinjamStmt->fetchColumn();

            if ($sedangDipinjam > 0) {
                $pdo->rollBack();
                set_flash('error', 'Buku tidak dapat dihapus karena ' . $sedangDipinjam . ' eksemplar masih berstatus dipinjam.');
                redirect_to('buku.php');
            }

            $riwayatStmt = $pdo->prepare('SELECT COUNT(*) FROM detail_peminjaman WHERE buku_id = :id');
            $riwayatStmt->execute(['id' => $id]);
            $jumlahRiwayat = (int) $riwayatStmt->fetchColumn();

            if ($jumlahRiwayat > 0) {
                $pdo->rollBack();
                set_flash('error', 'Buku tidak dapat dihapus karena masih memiliki ' . $jumlahRiwayat . ' catatan riwayat sirkulasi.');
                redirect_to('buku.php');
            }

            $delStmt = $pdo->prepare('DELETE FROM buku WHERE id = :id');
            $delStmt->execute(['id' => $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Gagal hapus buku: ' . $e->getMessage());
            set_flash('error', 'Gagal menghapus buku. Silakan coba lagi.');
            redirect_to('buku.php');
        }

        log_audit($pdo, 'DELETE', 'buku', $id, 'Menghapus buku ' . $bukuRow['kode'] . ' - ' . $bukuRow['judul'], $currentUser['id']);
        set_flash('success', 'Data buku berhasil dihapus.');
        redirect_to('buku.php');
    }

    set_flash('error', 'Aksi tidak dikenali.');
    redirect_to('buku.php');
}

// Query filter & pagination daftar buku
$q          = substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$kategoriId = filter_var($_GET['kategori'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0, 'min_range' => 0]]);
$page       = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['default' => 1, 'min_range' => 1]]);
$perPage    = 10;

$kategoriList = $pdo->query('SELECT id, nama, kode_rak FROM kategori ORDER BY nama ASC')->fetchAll();

$where  = [];
$params = [];

if ($q !== '') {
    $like         = '%' . $q . '%';
    $where[]      = '(b.judul LIKE :q1 OR b.penulis LIKE :q2 OR b.kode LIKE :q3 OR b.isbn LIKE :q4)';
    $params['q1'] = $like;
    $params['q2'] = $like;
    $params['q3'] = $like;
    $params['q4'] = $like;
}

if ($kategoriId > 0) {
    $where[]               = 'b.kategori_id = :kategori_id';
    $params['kategori_id'] = $kategoriId;
}

$whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM buku b $whereSql");
$countStmt->execute($params);
$totalRows  = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$dataSql = "SELECT b.id, b.kode, b.isbn, b.judul, b.penulis, b.penerbit, b.tahun_terbit,
                   b.kategori_id, b.lokasi_rak, b.harga, b.stok_total, b.stok_tersedia,
                   k.nama AS kategori_nama
            FROM buku b
            INNER JOIN kategori k ON k.id = b.kategori_id
            $whereSql
            ORDER BY b.id DESC
            LIMIT :limit OFFSET :offset";

$dataStmt = $pdo->prepare($dataSql);
foreach ($params as $key => $val) {
    $dataStmt->bindValue(':' . $key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$dataStmt->execute();
$daftarBuku = $dataStmt->fetchAll();

$hasFilter     = $q !== '' || $kategoriId > 0;
$pageTitle     = 'Koleksi Buku';
$layoutVariant = 'admin';
$activeMenu    = 'buku';

require_once __DIR__ . '/../includes/layout_header.php';
?>

<section class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <h1 class="h1-page mb-1">Manajemen Koleksi Buku</h1>
        <p class="text-body-sm mb-0">Kelola katalog buku, lokasi rak, dan ketersediaan stok ruang baca.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="kategori.php" class="btn btn-secondary btn-sm">
            <i class="bi bi-tags" aria-hidden="true"></i>
            <span>Kelola Kategori</span>
        </a>
        <button
            type="button"
            class="btn btn-primary btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#bukuFormModal"
            data-mode="create"
        >
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Tambah Buku</span>
        </button>
    </div>
</section>

<section class="content-surface content-surface--padded mb-4" aria-label="Filter koleksi buku">
    <form method="get" action="buku.php" class="row g-3 align-items-end">
        <div class="col-12 col-md-6">
            <label for="q" class="form-label">Cari Buku</label>
            <input
                type="search"
                id="q"
                name="q"
                class="form-control"
                value="<?= aman($q) ?>"
                placeholder="Cari kode, judul, penulis, atau ISBN"
                maxlength="100"
            >
        </div>
        <div class="col-12 col-md-4">
            <label for="kategori" class="form-label">Kategori</label>
            <select id="kategori" name="kategori" class="form-select">
                <option value="0">Semua Kategori</option>
                <?php foreach ($kategoriList as $kat): ?>
                    <option value="<?= (int) $kat['id'] ?>" <?= $kategoriId === (int) $kat['id'] ? 'selected' : '' ?>>
                        <?= aman($kat['nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-secondary flex-grow-1">
                <i class="bi bi-funnel" aria-hidden="true"></i>
                <span>Filter</span>
            </button>
            <?php if ($hasFilter): ?>
                <a href="buku.php" class="btn btn-ghost" aria-label="Reset filter">
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section aria-label="Tabel koleksi buku">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="text-body-sm tabular-nums">
            Menampilkan <strong><?= count($daftarBuku) ?></strong> dari <strong><?= $totalRows ?></strong> judul buku
        </span>
    </div>

    <div class="content-surface content-surface--flush">
        <?php if ($daftarBuku === []): ?>
            <?= render_empty_state(
                $hasFilter ? 'Buku tidak ditemukan' : 'Belum ada koleksi buku',
                $hasFilter
                    ? 'Tidak ada buku yang cocok dengan filter yang dipilih.'
                    : 'Tambahkan koleksi buku pertama untuk mulai mencatat sirkulasi.',
                'bi-book',
                $hasFilter ? 'Reset Filter' : null,
                $hasFilter ? 'buku.php' : null
            ) ?>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Kode</th>
                            <th scope="col">Judul &amp; Penulis</th>
                            <th scope="col" class="d-none d-md-table-cell">Kategori &amp; Rak</th>
                            <th scope="col" class="d-none d-lg-table-cell">Harga</th>
                            <th scope="col">Stok</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftarBuku as $buku): ?>
                            <?php
                            $tersedia = (int) $buku['stok_tersedia'];
                            $total    = (int) $buku['stok_total'];
                            ?>
                            <tr>
                                <td class="text-mono tabular-nums"><?= aman($buku['kode']) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= aman($buku['judul']) ?></div>
                                    <div class="text-body-sm">
                                        <?= aman($buku['penulis']) ?>
                                        <?php if ($buku['penerbit'] !== '' || $buku['tahun_terbit'] !== null): ?>
                                            <span class="d-none d-md-inline">
                                                &middot; <?= aman($buku['penerbit']) ?>
                                                <?= $buku['tahun_terbit'] !== null ? '(' . (int) $buku['tahun_terbit'] . ')' : '' ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($buku['isbn'] !== ''): ?>
                                        <div class="text-caption text-mono d-none d-md-block">ISBN: <?= aman($buku['isbn']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="d-none d-md-table-cell">
                                    <div><?= aman($buku['kategori_nama']) ?></div>
                                    <div class="text-caption text-mono"><?= aman($buku['lokasi_rak'] !== '' ? $buku['lokasi_rak'] : '-') ?></div>
                                </td>
                                <td class="d-none d-lg-table-cell text-mono tabular-nums">
                                    <?= aman(format_rupiah((int) $buku['harga'])) ?>
                                </td>
                                <td class="tabular-nums">
                                    <div class="mb-1">
                                        <?php if ($tersedia > 0): ?>
                                            <?= render_status_badge('available', 'Tersedia (' . $tersedia . ')') ?>
                                        <?php else: ?>
                                            <?= render_status_badge('lost', 'Habis') ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-caption">Total: <?= $total ?> eks</div>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <button
                                            type="button"
                                            class="btn btn-secondary btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#bukuFormModal"
                                            data-mode="update"
                                            data-id="<?= (int) $buku['id'] ?>"
                                            data-kode="<?= aman($buku['kode']) ?>"
                                            data-isbn="<?= aman($buku['isbn']) ?>"
                                            data-judul="<?= aman($buku['judul']) ?>"
                                            data-penulis="<?= aman($buku['penulis']) ?>"
                                            data-penerbit="<?= aman($buku['penerbit']) ?>"
                                            data-tahun="<?= $buku['tahun_terbit'] !== null ? (int) $buku['tahun_terbit'] : '' ?>"
                                            data-kategori-id="<?= (int) $buku['kategori_id'] ?>"
                                            data-lokasi-rak="<?= aman($buku['lokasi_rak']) ?>"
                                            data-harga="<?= (int) $buku['harga'] ?>"
                                            data-stok-total="<?= $total ?>"
                                            aria-label="Ubah buku <?= aman($buku['judul']) ?>"
                                        >
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                            <span class="d-none d-md-inline">Edit</span>
                                        </button>
                                        <button
                                            type="button"
                                            class="btn btn-ghost btn-sm text-danger"
                                            data-bs-toggle="modal"
                                            data-bs-target="#bukuDeleteModal"
                                            data-id="<?= (int) $buku['id'] ?>"
                                            data-kode="<?= aman($buku['kode']) ?>"
                                            data-judul="<?= aman($buku['judul']) ?>"
                                            aria-label="Hapus buku <?= aman($buku['judul']) ?>"
                                        >
                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                            <span class="d-none d-md-inline">Hapus</span>
                                        </button>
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
    if ($kategoriId > 0) {
        $queryParams['kategori'] = $kategoriId;
    }
    ?>
    <?= render_pagination($page, $totalPages, 'buku.php', $queryParams) ?>
</section>

<!-- Modal Tambah / Edit Buku -->
<div class="modal fade" id="bukuFormModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="bukuFormModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form method="post" action="buku.php" data-loading-submit>
                <?= csrf_field() ?>
                <input type="hidden" name="action" id="bukuAction" value="create">
                <input type="hidden" name="id" id="bukuId" value="">

                <div class="modal-header">
                    <h2 class="h2-section modal-title" id="bukuFormModalLabel">Tambah Buku</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="bukuKode" class="form-label">Kode Buku</label>
                            <input type="text" id="bukuKode" name="kode" class="form-control text-mono" required maxlength="20" placeholder="BK-013">
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="bukuIsbn" class="form-label">ISBN</label>
                            <input type="text" id="bukuIsbn" name="isbn" class="form-control text-mono" maxlength="30" placeholder="978-602-...">
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="bukuTahun" class="form-label">Tahun Terbit</label>
                            <input type="number" id="bukuTahun" name="tahun_terbit" class="form-control tabular-nums" min="1900" max="<?= (int) date('Y') + 1 ?>" placeholder="2024">
                        </div>
                        <div class="col-12">
                            <label for="bukuJudul" class="form-label">Judul Buku</label>
                            <input type="text" id="bukuJudul" name="judul" class="form-control" required maxlength="200">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="bukuPenulis" class="form-label">Penulis</label>
                            <input type="text" id="bukuPenulis" name="penulis" class="form-control" required maxlength="120">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="bukuPenerbit" class="form-label">Penerbit</label>
                            <input type="text" id="bukuPenerbit" name="penerbit" class="form-control" maxlength="120">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="bukuKategori" class="form-label">Kategori</label>
                            <select id="bukuKategori" name="kategori_id" class="form-select" required>
                                <option value="">Pilih Kategori</option>
                                <?php foreach ($kategoriList as $kat): ?>
                                    <option value="<?= (int) $kat['id'] ?>"><?= aman($kat['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="bukuRak" class="form-label">Lokasi Rak</label>
                            <input type="text" id="bukuRak" name="lokasi_rak" class="form-control text-mono" maxlength="50" placeholder="RAK-A1-04">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="bukuHarga" class="form-label">Harga Buku (Rp)</label>
                            <input type="number" id="bukuHarga" name="harga" class="form-control text-mono tabular-nums" required min="1" max="100000000" step="1" placeholder="75000">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="bukuStok" class="form-label">Stok Total</label>
                            <input type="number" id="bukuStok" name="stok_total" class="form-control tabular-nums" required min="0" value="1">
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

<!-- Modal Konfirmasi Hapus Buku -->
<div class="modal fade" id="bukuDeleteModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="bukuDeleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <form method="post" action="buku.php" data-loading-submit>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="delBukuId" value="">

                <div class="modal-header">
                    <h2 class="h2-section modal-title" id="bukuDeleteModalLabel">Hapus Buku</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0">
                        Yakin ingin menghapus buku <strong id="delBukuJudul"></strong> (<span class="text-mono" id="delBukuKode"></span>)?
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-sm" data-loading-text="Menghapus...">
                        <i class="bi bi-trash" aria-hidden="true"></i>
                        <span>Hapus</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    var formModal = document.getElementById('bukuFormModal');
    if (formModal) {
        formModal.addEventListener('show.bs.modal', function (event) {
            var btn = event.relatedTarget;
            if (!btn) { return; }
            var mode = btn.getAttribute('data-mode') || 'create';
            document.getElementById('bukuAction').value = mode;
            document.getElementById('bukuFormModalLabel').textContent = mode === 'update' ? 'Ubah Data Buku' : 'Tambah Buku';
            document.getElementById('bukuId').value = mode === 'update' ? (btn.getAttribute('data-id') || '') : '';
            document.getElementById('bukuKode').value = mode === 'update' ? (btn.getAttribute('data-kode') || '') : '';
            document.getElementById('bukuIsbn').value = mode === 'update' ? (btn.getAttribute('data-isbn') || '') : '';
            document.getElementById('bukuJudul').value = mode === 'update' ? (btn.getAttribute('data-judul') || '') : '';
            document.getElementById('bukuPenulis').value = mode === 'update' ? (btn.getAttribute('data-penulis') || '') : '';
            document.getElementById('bukuPenerbit').value = mode === 'update' ? (btn.getAttribute('data-penerbit') || '') : '';
            document.getElementById('bukuTahun').value = mode === 'update' ? (btn.getAttribute('data-tahun') || '') : '';
            document.getElementById('bukuKategori').value = mode === 'update' ? (btn.getAttribute('data-kategori-id') || '') : '';
            document.getElementById('bukuRak').value = mode === 'update' ? (btn.getAttribute('data-lokasi-rak') || '') : '';
            document.getElementById('bukuHarga').value = mode === 'update' ? (btn.getAttribute('data-harga') || '') : '';
            document.getElementById('bukuStok').value = mode === 'update' ? (btn.getAttribute('data-stok-total') || '0') : '1';
        });
    }

    var delModal = document.getElementById('bukuDeleteModal');
    if (delModal) {
        delModal.addEventListener('show.bs.modal', function (event) {
            var btn = event.relatedTarget;
            if (!btn) { return; }
            document.getElementById('delBukuId').value = btn.getAttribute('data-id') || '';
            document.getElementById('delBukuKode').textContent = btn.getAttribute('data-kode') || '';
            document.getElementById('delBukuJudul').textContent = btn.getAttribute('data-judul') || '';
        });
    }
})();
</script>

<?php require_once __DIR__ . '/../includes/layout_footer.php'; ?>
