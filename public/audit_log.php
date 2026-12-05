<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/../includes/ui_components.php';

$adminUser = require_admin($pdo);

/**
 * Validasi format tanggal YYYY-MM-DD secara ketat.
 */
function is_valid_iso_date(string $value): bool
{
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
        return false;
    }

    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $dt !== false && $dt->format('Y-m-d') === $value;
}

/**
 * Petakan jenis aksi audit ke varian StatusBadge + Bootstrap Icon tanpa emoji.
 *
 * @return array{variant: string, icon: string}
 */
function audit_action_badge_meta(string $aksi): array
{
    $upper = strtoupper($aksi);

    if (
        str_contains($upper, 'DELETE') ||
        str_contains($upper, 'HAPUS') ||
        str_contains($upper, 'DEACTIVATE') ||
        str_contains($upper, 'FAILED') ||
        str_contains($upper, 'NONAKTIF')
    ) {
        return ['variant' => 'overdue', 'icon' => 'bi-shield-exclamation'];
    }

    if (
        str_contains($upper, 'UPDATE') ||
        str_contains($upper, 'UBAH') ||
        str_contains($upper, 'RESET') ||
        str_contains($upper, 'PERPANJANG')
    ) {
        return ['variant' => 'damaged', 'icon' => 'bi-pencil-square'];
    }

    if (
        str_contains($upper, 'LOGIN') ||
        str_contains($upper, 'LOGOUT')
    ) {
        return ['variant' => 'borrowed', 'icon' => 'bi-box-arrow-in-right'];
    }

    if (
        str_contains($upper, 'CREATE') ||
        str_contains($upper, 'TAMBAH') ||
        str_contains($upper, 'ACTIVATE') ||
        str_contains($upper, 'PINJAM') ||
        str_contains($upper, 'KEMBALI')
    ) {
        return ['variant' => 'available', 'icon' => 'bi-check-circle'];
    }

    return ['variant' => 'inactive', 'icon' => 'bi-journal-text'];
}

// Ambil opsi dropdown filter dari database
$usersOptions = $pdo->query('SELECT id, nama, username FROM users ORDER BY nama ASC')->fetchAll();
$aksiOptions  = $pdo->query('SELECT DISTINCT aksi FROM audit_logs ORDER BY aksi ASC')->fetchAll(PDO::FETCH_COLUMN);

// Baca parameter filter
$userIdRaw    = trim((string) ($_GET['user_id'] ?? ''));
$aksiFilter   = trim((string) ($_GET['aksi'] ?? ''));
$tanggalMulai = trim((string) ($_GET['tanggal_mulai'] ?? ''));
$tanggalAkhir = trim((string) ($_GET['tanggal_akhir'] ?? ''));
$page         = max(1, (int) ($_GET['page'] ?? 1));
$perPage      = 25;

$userIdFilter = 0;
if ($userIdRaw !== '' && ctype_digit($userIdRaw)) {
    $userIdFilter = (int) $userIdRaw;
}

if (strlen($aksiFilter) > 50) {
    $aksiFilter = '';
}

$filterError = null;
$dateFieldError = false;

if ($tanggalMulai !== '' && !is_valid_iso_date($tanggalMulai)) {
    $filterError = 'Format tanggal mulai tidak valid. Gunakan format YYYY-MM-DD.';
    $dateFieldError = true;
} elseif ($tanggalAkhir !== '' && !is_valid_iso_date($tanggalAkhir)) {
    $filterError = 'Format tanggal akhir tidak valid. Gunakan format YYYY-MM-DD.';
    $dateFieldError = true;
} elseif ($tanggalMulai !== '' && $tanggalAkhir !== '' && $tanggalMulai > $tanggalAkhir) {
    $filterError = 'Rentang tanggal tidak valid: tanggal mulai melebihi tanggal akhir.';
    $dateFieldError = true;
}

$logs       = [];
$totalRows  = 0;
$totalPages = 1;

if ($filterError !== null) {
    http_response_code(422);
} else {
    $where  = [];
    $params = [];

    if ($userIdFilter > 0) {
        $where[]           = 'a.user_id = :user_id';
        $params['user_id'] = $userIdFilter;
    }

    if ($aksiFilter !== '') {
        $where[]        = 'a.aksi = :aksi';
        $params['aksi'] = $aksiFilter;
    }

    // Gunakan rentang timestamp penuh agar indeks idx_audit_created (created_at) tetap terpakai
    if ($tanggalMulai !== '') {
        $where[]             = 'a.created_at >= :tgl_mulai';
        $params['tgl_mulai'] = $tanggalMulai . ' 00:00:00';
    }

    if ($tanggalAkhir !== '') {
        $where[]             = 'a.created_at <= :tgl_akhir';
        $params['tgl_akhir'] = $tanggalAkhir . ' 23:59:59';
    }

    $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM audit_logs a {$whereSql}");
    $countStmt->execute($params);
    $totalRows  = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($totalRows / $perPage));

    if ($page > $totalPages) {
        $page = $totalPages;
    }

    $offset = ($page - 1) * $perPage;

    $dataSql = "SELECT a.id, a.user_id, a.aksi, a.entitas, a.entitas_id, a.detail, a.ip_address, a.created_at,
                       u.nama AS user_nama, u.username AS user_username
                FROM audit_logs a
                LEFT JOIN users u ON u.id = a.user_id
                {$whereSql}
                ORDER BY a.created_at DESC, a.id DESC
                LIMIT :limit OFFSET :offset";

    $dataStmt = $pdo->prepare($dataSql);
    foreach ($params as $key => $val) {
        $dataStmt->bindValue(':' . $key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $dataStmt->execute();
    $logs = $dataStmt->fetchAll();
}

$hasFilter = ($userIdFilter > 0 || $aksiFilter !== '' || $tanggalMulai !== '' || $tanggalAkhir !== '');

$queryParams = [];
if ($userIdFilter > 0) {
    $queryParams['user_id'] = (string) $userIdFilter;
}
if ($aksiFilter !== '') {
    $queryParams['aksi'] = $aksiFilter;
}
if ($tanggalMulai !== '') {
    $queryParams['tanggal_mulai'] = $tanggalMulai;
}
if ($tanggalAkhir !== '') {
    $queryParams['tanggal_akhir'] = $tanggalAkhir;
}

$pageTitle  = 'Audit Log';
$activeMenu = 'audit_log';
require_once __DIR__ . '/../includes/layout_header.php';
?>

<?php if ($filterError !== null): ?>
    <?= render_toast_alert(['type' => 'error', 'message' => $filterError]) ?>
<?php endif; ?>

<div class="page-header">
    <div>
        <h1 class="page-title">Audit Log</h1>
        <p class="page-subtitle">Catatan kronologis seluruh aktivitas kritikal petugas dan administrator (bersifat <em>read-only</em>).</p>
    </div>
    <div>
        <span class="status-badge status-badge--borrowed">
            <i class="bi bi-lock" aria-hidden="true"></i>
            <span>Log Permanen (Read-Only)</span>
        </span>
    </div>
</div>

<section class="surface surface--padded mb-4" aria-label="Filter audit log">
    <form method="get" action="audit_log.php" id="auditFilterForm" class="row g-2 align-items-end">
        <div class="col-12 col-md-3">
            <label for="filterUser" class="form-label">Petugas / Admin</label>
            <select id="filterUser" name="user_id" class="form-select">
                <option value="">Semua Petugas</option>
                <?php foreach ($usersOptions as $u): ?>
                    <?php $uid = (int) $u['id']; ?>
                    <option value="<?= $uid ?>"<?= $userIdFilter === $uid ? ' selected' : '' ?>>
                        <?= aman((string) $u['nama']) ?> (@<?= aman((string) $u['username']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-12 col-md-3">
            <label for="filterAksi" class="form-label">Jenis Aksi</label>
            <select id="filterAksi" name="aksi" class="form-select">
                <option value="">Semua Aksi</option>
                <?php foreach ($aksiOptions as $aksiOpt): ?>
                    <?php $aksiStr = (string) $aksiOpt; ?>
                    <option value="<?= aman($aksiStr) ?>"<?= $aksiFilter === $aksiStr ? ' selected' : '' ?>>
                        <?= aman($aksiStr) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-6 col-md-2">
            <label for="filterTanggalMulai" class="form-label">Tanggal Mulai</label>
            <input
                type="date"
                id="filterTanggalMulai"
                name="tanggal_mulai"
                class="form-control text-mono<?= $dateFieldError ? ' is-invalid' : '' ?>"
                value="<?= aman($tanggalMulai) ?>"
                <?= $dateFieldError ? 'aria-invalid="true" aria-describedby="err-rentang-tanggal"' : '' ?>
            >
        </div>

        <div class="col-6 col-md-2">
            <label for="filterTanggalAkhir" class="form-label">Tanggal Akhir</label>
            <input
                type="date"
                id="filterTanggalAkhir"
                name="tanggal_akhir"
                class="form-control text-mono<?= $dateFieldError ? ' is-invalid' : '' ?>"
                value="<?= aman($tanggalAkhir) ?>"
                <?= $dateFieldError ? 'aria-invalid="true" aria-describedby="err-rentang-tanggal"' : '' ?>
            >
        </div>

        <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1" id="btnTerapkanFilter">
                <i class="bi bi-funnel" aria-hidden="true"></i>
                <span>Terapkan Filter</span>
            </button>
            <?php if ($hasFilter): ?>
                <a href="audit_log.php" class="btn btn-secondary" aria-label="Reset Filter" title="Reset Filter">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
        </div>

        <?php if ($dateFieldError && $filterError !== null): ?>
            <div class="col-12">
                <div id="err-rentang-tanggal" class="invalid-feedback d-flex align-items-center gap-1">
                    <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                    <span><?= aman($filterError) ?></span>
                </div>
            </div>
        <?php endif; ?>
    </form>
</section>

<section class="surface surface--flush" aria-label="Daftar catatan audit">
    <?php if ($filterError === null): ?>
        <div class="px-3 py-2 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 text-body-sm text-secondary">
            <span>
                Menampilkan <strong class="text-dark"><?= count($logs) ?></strong> dari <strong class="text-dark"><?= $totalRows ?></strong> catatan aktivitas
                (Halaman <?= $page ?> dari <?= $totalPages ?>).
            </span>
            <?php if ($hasFilter): ?>
                <a href="audit_log.php" class="text-decoration-none">
                    <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset Filter
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($logs === []): ?>
        <?= render_empty_state(
            'Belum ada catatan aktivitas',
            $filterError !== null
                ? 'Perbaiki rentang tanggal pada filter di atas untuk menampilkan catatan audit.'
                : 'Belum ada catatan aktivitas untuk filter yang dipilih.',
            'bi-journal-text',
            $hasFilter ? 'Reset Filter' : null,
            $hasFilter ? 'audit_log.php' : null
        ) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table data-table--compact">
                <thead>
                    <tr>
                        <th scope="col">Waktu</th>
                        <th scope="col">Petugas</th>
                        <th scope="col">Aksi</th>
                        <th scope="col">Entitas</th>
                        <th scope="col">Ringkasan Detail</th>
                        <th scope="col" class="d-none d-md-table-cell text-end">IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $row): ?>
                        <?php
                        $aksi      = (string) $row['aksi'];
                        $badgeMeta = audit_action_badge_meta($aksi);
                        $entitas   = (string) $row['entitas'];
                        $entitasId = $row['entitas_id'] !== null ? '#' . (int) $row['entitas_id'] : '';
                        $aktorNama = $row['user_nama'] !== null && (string) $row['user_nama'] !== ''
                            ? (string) $row['user_nama']
                            : 'Sistem / Anonim';
                        $aktorUser = $row['user_username'] !== null && (string) $row['user_username'] !== ''
                            ? '@' . (string) $row['user_username']
                            : '';
                        ?>
                        <tr>
                            <td class="text-mono text-body-sm text-nowrap">
                                <?= aman(date('d/m/Y H:i:s', strtotime((string) $row['created_at']))) ?>
                            </td>
                            <td>
                                <div class="fw-semibold text-body-sm"><?= aman($aktorNama) ?></div>
                                <?php if ($aktorUser !== ''): ?>
                                    <div class="text-mono text-secondary" style="font-size: 12px;"><?= aman($aktorUser) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                                <span class="status-badge status-badge--<?= aman($badgeMeta['variant']) ?>">
                                    <i class="bi <?= aman($badgeMeta['icon']) ?>" aria-hidden="true"></i>
                                    <span><?= aman($aksi) ?></span>
                                </span>
                            </td>
                            <td class="text-mono text-body-sm text-nowrap">
                                <?= aman($entitas) ?><?= $entitasId !== '' ? ' ' . aman($entitasId) : '' ?>
                            </td>
                            <td class="text-body-sm">
                                <?= aman((string) $row['detail']) ?>
                            </td>
                            <td class="d-none d-md-table-cell text-mono text-body-sm text-secondary text-end text-nowrap">
                                <?= aman((string) ($row['ip_address'] ?: '-')) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php if ($filterError === null && $totalPages > 1): ?>
    <div class="mt-3">
        <?= render_pagination($page, $totalPages, 'audit_log.php', $queryParams) ?>
    </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('auditFilterForm');
    const btn = document.getElementById('btnTerapkanFilter');
    if (form && btn) {
        form.addEventListener('submit', function () {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span><span>Memuat...</span>';
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/layout_footer.php'; ?>
