<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/ui_components.php';

$q          = trim((string) ($_GET['q'] ?? ''));
$q          = substr($q, 0, 100);
$kategoriId = filter_var($_GET['kategori'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0, 'min_range' => 0]]);
$page       = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['default' => 1, 'min_range' => 1]]);
$perPage    = 10;

$kategoriList = $pdo->query('SELECT id, nama, kode_rak FROM kategori ORDER BY nama ASC')->fetchAll();

$where  = [];
$params = [];

if ($q !== '') {
    $like           = '%' . $q . '%';
    $where[]        = '(b.judul LIKE :q1 OR b.penulis LIKE :q2 OR b.kode LIKE :q3 OR b.isbn LIKE :q4)';
    $params['q1']   = $like;
    $params['q2']   = $like;
    $params['q3']   = $like;
    $params['q4']   = $like;
}

if ($kategoriId > 0) {
    $where[]              = 'b.kategori_id = :kategori_id';
    $params['kategori_id'] = $kategoriId;
}

$whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

$countSql  = "SELECT COUNT(*) FROM buku b $whereSql";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRows  = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$dataSql = "SELECT b.kode, b.isbn, b.judul, b.penulis, b.penerbit, b.tahun_terbit,
                   b.lokasi_rak, b.stok_tersedia, k.nama AS kategori_nama
            FROM buku b
            INNER JOIN kategori k ON k.id = b.kategori_id
            $whereSql
            ORDER BY b.judul ASC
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
$pageTitle     = 'Katalog Buku (OPAC)';
$layoutVariant = 'public';

require_once __DIR__ . '/../includes/layout_header.php';
?>

<section class="mb-4">
    <h1 class="display-title mb-1">Katalog Buku Ruang Baca</h1>
    <p class="text-body-sm mb-0">
        Cari koleksi buku berdasarkan judul, penulis, kode buku, atau ISBN untuk mengecek ketersediaan dan lokasi rak.
    </p>
</section>

<section class="content-surface content-surface--padded mb-4" aria-label="Pencarian katalog buku">
    <form method="get" action="index.php" class="row g-3 align-items-end" data-loading-submit>
        <div class="col-12 col-md-6">
            <label for="q" class="form-label">Kata Kunci Pencarian</label>
            <input
                type="search"
                id="q"
                name="q"
                class="form-control"
                value="<?= aman($q) ?>"
                placeholder="Contoh: Basis Data, PHP, BK-001, atau ISBN"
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
            <button type="submit" class="btn btn-primary flex-grow-1" data-loading-text="Mencari...">
                <i class="bi bi-search" aria-hidden="true"></i>
                <span>Cari Buku</span>
            </button>
            <?php if ($hasFilter): ?>
                <a href="index.php" class="btn btn-secondary" aria-label="Reset pencarian">
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section aria-label="Daftar koleksi buku">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="text-body-sm tabular-nums">
            Menampilkan <strong><?= count($daftarBuku) ?></strong> dari <strong><?= $totalRows ?></strong> judul buku
        </span>
        <?php if ($hasFilter): ?>
            <a href="index.php" class="text-body-sm text-decoration-none">
                <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Reset Filter
            </a>
        <?php endif; ?>
    </div>

    <div class="content-surface content-surface--flush">
        <?php if ($daftarBuku === []): ?>
            <?= render_empty_state(
                $hasFilter ? 'Buku tidak ditemukan' : 'Belum ada koleksi buku',
                $hasFilter
                    ? 'Tidak ada buku yang cocok dengan kata kunci tersebut.'
                    : 'Koleksi buku ruang baca belum tersedia saat ini.',
                'bi-search',
                $hasFilter ? 'Reset Pencarian' : null,
                $hasFilter ? 'index.php' : null
            ) ?>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Kode</th>
                            <th scope="col">Judul &amp; Penulis</th>
                            <th scope="col" class="d-none d-md-table-cell">Kategori</th>
                            <th scope="col">Lokasi Rak</th>
                            <th scope="col">Ketersediaan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftarBuku as $buku): ?>
                            <?php $tersedia = (int) $buku['stok_tersedia']; ?>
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
                                <td class="d-none d-md-table-cell"><?= aman($buku['kategori_nama']) ?></td>
                                <td class="text-mono"><?= aman($buku['lokasi_rak'] !== '' ? $buku['lokasi_rak'] : '-') ?></td>
                                <td class="tabular-nums">
                                    <?php if ($tersedia > 0): ?>
                                        <?= render_status_badge('available', 'Tersedia (' . $tersedia . ')') ?>
                                    <?php else: ?>
                                        <?= render_status_badge('lost', 'Habis') ?>
                                    <?php endif; ?>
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
    <?= render_pagination($page, $totalPages, 'index.php', $queryParams) ?>
</section>

<?php require_once __DIR__ . '/../includes/layout_footer.php'; ?>
