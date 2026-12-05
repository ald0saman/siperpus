<?php

declare(strict_types=1);

require_once __DIR__ . '/init.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/ui_components.php';

$pageTitle     = isset($pageTitle) && is_string($pageTitle) ? $pageTitle : 'SIPERPUS';
$layoutVariant = isset($layoutVariant) && $layoutVariant === 'public' ? 'public' : 'admin';
$activeMenu    = isset($activeMenu) && is_string($activeMenu) ? $activeMenu : '';
$topbarAction  = isset($topbarAction) && is_array($topbarAction) ? $topbarAction : null;
$currentUser      = current_user();
$isAdmin          = $currentUser !== null && $currentUser['role'] === 'admin';
$namaPerpus       = isset($pdo) && $pdo instanceof PDO
    ? get_setting($pdo, 'nama_perpustakaan', 'SIPERPUS Ruang Baca Prodi')
    : 'SIPERPUS Ruang Baca Prodi';

$operationalMenus = [
    ['key' => 'dashboard', 'label' => 'Dashboard',    'href' => 'dashboard.php', 'icon' => 'bi-speedometer2'],
    ['key' => 'sirkulasi', 'label' => 'Sirkulasi',    'href' => 'sirkulasi.php', 'icon' => 'bi-arrow-left-right'],
    ['key' => 'buku',      'label' => 'Koleksi Buku', 'href' => 'buku.php',      'icon' => 'bi-book'],
    ['key' => 'kategori',  'label' => 'Kategori',     'href' => 'kategori.php',  'icon' => 'bi-tags'],
    ['key' => 'anggota',   'label' => 'Anggota',      'href' => 'anggota.php',   'icon' => 'bi-people'],
    ['key' => 'laporan',   'label' => 'Laporan',      'href' => 'laporan.php',   'icon' => 'bi-file-earmark-bar-graph'],
];

$adminMenus = [
    ['key' => 'pengaturan', 'label' => 'Pengaturan',      'href' => 'pengaturan.php', 'icon' => 'bi-sliders'],
    ['key' => 'petugas',    'label' => 'Kelola Petugas',  'href' => 'petugas.php',    'icon' => 'bi-person-badge'],
    ['key' => 'audit_log',  'label' => 'Audit Log',       'href' => 'audit_log.php',  'icon' => 'bi-journal-text'],
];

$renderNavLinks = static function (array $menus, string $activeKey): string {
    $html = '';
    foreach ($menus as $item) {
        $isActive = $item['key'] === $activeKey;
        $cls      = 'app-nav-link' . ($isActive ? ' is-active' : '');
        $current  = $isActive ? ' aria-current="page"' : '';
        $html    .= '<a href="' . aman($item['href']) . '" class="' . $cls . '"' . $current . '>'
            . '<i class="bi ' . aman($item['icon']) . '" aria-hidden="true"></i>'
            . '<span>' . aman($item['label']) . '</span>'
            . '</a>';
    }
    return $html;
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= aman($pageTitle) ?> — SIPERPUS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500&family=IBM+Plex+Sans:wght@400;500;600&family=Source+Serif+4:wght@600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" crossorigin="anonymous">
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
<a class="skip-link" href="#main-content">Langsung ke konten utama</a>

<?php if ($layoutVariant === 'public'): ?>
<div class="app-shell app-shell--public">
    <header class="app-public-nav">
        <div class="app-public-nav-inner">
            <a href="index.php" class="d-flex align-items-center gap-2 text-decoration-none">
                <i class="bi bi-journal-bookmark-fill fs-4 text-primary" aria-hidden="true"></i>
                <div>
                    <span class="app-brand-title d-block">SIPERPUS</span>
                    <span class="app-brand-subtitle"><?= aman($namaPerpus) ?></span>
                </div>
            </a>
            <nav aria-label="Navigasi publik" class="d-flex align-items-center gap-2">
                <?php if ($currentUser !== null): ?>
                    <a href="dashboard.php" class="btn btn-primary btn-sm">
                        <i class="bi bi-speedometer2" aria-hidden="true"></i>
                        <span>Dashboard</span>
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-secondary btn-sm">
                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                        <span>Login Petugas</span>
                    </a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <?= render_toast_alert() ?>
    <main id="main-content" class="app-content" tabindex="-1">
<?php else: ?>
<div class="app-shell app-shell--admin">
    <aside class="app-sidebar app-sidebar-desktop" aria-label="Sidebar navigasi">
        <a href="dashboard.php" class="app-brand">
            <i class="bi bi-journal-bookmark-fill fs-4" aria-hidden="true"></i>
            <div>
                <span class="app-brand-title d-block">SIPERPUS</span>
                <span class="app-brand-subtitle">Ruang Baca Prodi</span>
            </div>
        </a>
        <nav class="app-nav" aria-label="Navigasi utama">
            <div class="app-nav-section">Operasional</div>
            <?= $renderNavLinks($operationalMenus, $activeMenu) ?>
            <?php if ($isAdmin): ?>
                <div class="app-nav-section">Administrasi</div>
                <?= $renderNavLinks($adminMenus, $activeMenu) ?>
            <?php endif; ?>
        </nav>
        <div class="p-3 border-top">
            <a href="index.php" class="app-nav-link">
                <i class="bi bi-search" aria-hidden="true"></i>
                <span>Lihat OPAC Publik</span>
            </a>
        </div>
    </aside>

    <div class="offcanvas offcanvas-start app-sidebar" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
        <div class="offcanvas-header border-bottom">
            <span class="app-brand-title" id="mobileSidebarLabel">SIPERPUS</span>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup menu navigasi"></button>
        </div>
        <div class="offcanvas-body p-0 d-flex flex-column">
            <nav class="app-nav" aria-label="Navigasi mobile">
                <div class="app-nav-section">Operasional</div>
                <?= $renderNavLinks($operationalMenus, $activeMenu) ?>
                <?php if ($isAdmin): ?>
                    <div class="app-nav-section">Administrasi</div>
                    <?= $renderNavLinks($adminMenus, $activeMenu) ?>
                <?php endif; ?>
            </nav>
            <div class="p-3 border-top">
                <a href="index.php" class="app-nav-link">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <span>Lihat OPAC Publik</span>
                </a>
            </div>
        </div>
    </div>

    <div class="app-main-wrapper">
        <header class="app-topbar">
            <div class="d-flex align-items-center gap-2">
                <button
                    type="button"
                    class="btn btn-ghost btn-sm d-lg-none"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#mobileSidebar"
                    aria-controls="mobileSidebar"
                    aria-label="Buka menu navigasi"
                >
                    <i class="bi bi-list fs-5" aria-hidden="true"></i>
                </button>
                <span class="text-body-sm d-none d-md-inline"><?= aman($namaPerpus) ?></span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?php if ($topbarAction !== null && !empty($topbarAction['label']) && !empty($topbarAction['href'])): ?>
                    <?php
                    $actionVariant = ($topbarAction['variant'] ?? 'primary') === 'secondary' ? 'btn-secondary' : 'btn-primary';
                    $actionIcon    = !empty($topbarAction['icon']) ? safe_bi_icon((string) $topbarAction['icon'], '') : '';
                    ?>
                    <a href="<?= aman(safe_ui_href((string) $topbarAction['href'])) ?>" class="btn <?= $actionVariant ?> btn-sm">
                        <?php if ($actionIcon !== ''): ?>
                            <i class="bi <?= aman($actionIcon) ?>" aria-hidden="true"></i>
                        <?php endif; ?>
                        <span><?= aman((string) $topbarAction['label']) ?></span>
                    </a>
                <?php endif; ?>
                <?php if ($currentUser !== null): ?>
                    <span class="text-body-sm d-none d-sm-inline">
                        <i class="bi bi-person-circle me-1" aria-hidden="true"></i>
                        <?= aman($currentUser['nama']) ?>
                        <span class="text-caption">(<?= aman(ucfirst($currentUser['role'])) ?>)</span>
                    </span>
                    <form method="post" action="logout.php" class="d-inline m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-ghost btn-sm" aria-label="Keluar dari sistem">
                            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                            <span class="d-none d-md-inline">Keluar</span>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </header>
        <?= render_toast_alert() ?>
        <main id="main-content" class="app-content" tabindex="-1">
<?php endif; ?>
