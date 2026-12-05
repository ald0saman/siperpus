<?php

declare(strict_types=1);

require_once __DIR__ . '/init.php';

/**
 * Validasi nama kelas Bootstrap Icons agar aman disisipkan ke atribut class.
 */
function safe_bi_icon(string $icon, string $fallback = 'bi-circle'): string
{
    $clean = trim($icon);
    if (preg_match('/^bi-[a-z0-9-]+$/', $clean) === 1) {
        return $clean;
    }

    return $fallback;
}

/**
 * Validasi URL tautan relatif/aman untuk tombol CTA komponen UI.
 */
function safe_ui_href(?string $href): string
{
    if ($href === null) {
        return '';
    }

    $clean = trim($href);
    if (
        $clean === '' ||
        str_contains($clean, '\\') ||
        preg_match('/[\r\n]/', $clean) === 1 ||
        preg_match('#^(?:javascript|data|vbscript):#i', $clean) === 1
    ) {
        return '#';
    }

    return $clean;
}

/**
 * Render StatusBadge (kombinasi warna + Bootstrap Icon + teks eksplisit, tanpa emoji).
 */
function render_status_badge(string $variant, ?string $label = null): string
{
    $map = [
        'available' => ['icon' => 'bi-check-circle',         'label' => 'Tersedia'],
        'borrowed'  => ['icon' => 'bi-book',                 'label' => 'Dipinjam'],
        'overdue'   => ['icon' => 'bi-exclamation-triangle', 'label' => 'Terlambat'],
        'returned'  => ['icon' => 'bi-check2-all',           'label' => 'Kembali'],
        'damaged'   => ['icon' => 'bi-tools',                'label' => 'Rusak'],
        'lost'      => ['icon' => 'bi-x-octagon',            'label' => 'Hilang'],
        'active'    => ['icon' => 'bi-person-check',         'label' => 'Aktif'],
        'inactive'  => ['icon' => 'bi-dash-circle',          'label' => 'Nonaktif'],
    ];

    $safeVariant = array_key_exists($variant, $map) ? $variant : 'inactive';
    $icon        = $map[$safeVariant]['icon'];
    $text        = ($label !== null && trim($label) !== '') ? $label : $map[$safeVariant]['label'];

    return '<span class="status-badge status-badge--' . aman($safeVariant) . '">'
        . '<i class="bi ' . aman($icon) . '" aria-hidden="true"></i>'
        . '<span>' . aman($text) . '</span>'
        . '</span>';
}

/**
 * Render ToastAlert pasca-PRG dengan peran ARIA sesuai tingkat urgensi.
 *
 * @param array{type: string, message: string}|null $flash
 */
function render_toast_alert(?array $flash = null): string
{
    $data = $flash ?? get_flash();
    if ($data === null || trim($data['message'] ?? '') === '') {
        return '';
    }

    $typeMap = [
        'success' => ['icon' => 'bi-check-circle-fill',        'role' => 'status', 'live' => 'polite',    'auto' => '5000'],
        'info'    => ['icon' => 'bi-info-circle-fill',         'role' => 'status', 'live' => 'polite',    'auto' => '5000'],
        'warning' => ['icon' => 'bi-exclamation-triangle-fill', 'role' => 'alert',  'live' => 'assertive', 'auto' => ''],
        'error'   => ['icon' => 'bi-x-circle-fill',            'role' => 'alert',  'live' => 'assertive', 'auto' => ''],
    ];

    $rawType  = (string) ($data['type'] ?? 'info');
    $safeType = array_key_exists($rawType, $typeMap) ? $rawType : 'info';
    $cfg      = $typeMap[$safeType];
    $autoAttr = $cfg['auto'] !== '' ? ' data-auto-dismiss="' . aman($cfg['auto']) . '"' : '';

    return '<div class="toast-alert-container">'
        . '<div class="toast-alert toast-alert--' . aman($safeType) . '" role="' . aman($cfg['role']) . '" aria-live="' . aman($cfg['live']) . '"' . $autoAttr . '>'
        . '<i class="bi ' . aman($cfg['icon']) . ' mt-1" aria-hidden="true"></i>'
        . '<div class="flex-grow-1">' . aman((string) $data['message']) . '</div>'
        . '<button type="button" class="toast-alert-close" aria-label="Tutup notifikasi">'
        . '<i class="bi bi-x-lg" aria-hidden="true"></i>'
        . '</button>'
        . '</div>'
        . '</div>';
}

/**
 * Render EmptyState untuk data kosong atau pencarian nihil beserta CTA opsional.
 */
function render_empty_state(
    string $title,
    string $description,
    string $icon = 'bi-inbox',
    ?string $ctaLabel = null,
    ?string $ctaHref = null
): string {
    $safeIcon = safe_bi_icon($icon, 'bi-inbox');
    $ctaHtml  = '';

    if ($ctaLabel !== null && trim($ctaLabel) !== '' && $ctaHref !== null && trim($ctaHref) !== '') {
        $ctaHtml = '<a href="' . aman(safe_ui_href($ctaHref)) . '" class="btn btn-secondary btn-sm">'
            . aman($ctaLabel)
            . '</a>';
    }

    return '<div class="empty-state">'
        . '<i class="bi ' . aman($safeIcon) . ' empty-state-icon" aria-hidden="true"></i>'
        . '<h3 class="empty-state-title">' . aman($title) . '</h3>'
        . '<p class="empty-state-desc">' . aman($description) . '</p>'
        . $ctaHtml
        . '</div>';
}

/**
 * Render KpiCard ringkasan metrik operasional dengan angka tabular.
 */
function render_kpi_card(
    string $label,
    string|int $value,
    string $icon = 'bi-bar-chart',
    string $subtext = '',
    bool $isAlert = false
): string {
    $safeIcon   = safe_bi_icon($icon, 'bi-bar-chart');
    $alertClass = $isAlert ? ' kpi-card--alert' : '';
    $subHtml    = trim($subtext) !== '' ? '<div class="kpi-card-subtext">' . aman($subtext) . '</div>' : '';

    return '<div class="kpi-card' . $alertClass . '">'
        . '<div class="kpi-card-header">'
        . '<span class="kpi-card-label">' . aman($label) . '</span>'
        . '<i class="bi ' . aman($safeIcon) . ' kpi-card-icon" aria-hidden="true"></i>'
        . '</div>'
        . '<div class="kpi-card-value tabular-nums">' . aman((string) $value) . '</div>'
        . $subHtml
        . '</div>';
}

/**
 * Render kontrol pagination yang aksesibel dengan mempertahankan parameter query filter.
 *
 * @param array<string, scalar> $queryParams
 */
function render_pagination(
    int $currentPage,
    int $totalPages,
    string $baseUrl,
    array $queryParams = []
): string {
    if ($totalPages <= 1) {
        return '';
    }

    $currentPage = max(1, min($currentPage, $totalPages));
    $safeBase    = safe_ui_href($baseUrl);

    $buildUrl = static function (int $page) use ($safeBase, $queryParams): string {
        $params         = $queryParams;
        $params['page'] = $page;
        return $safeBase . '?' . http_build_query($params);
    };

    $items = [];

    // Tombol Sebelumnya
    if ($currentPage > 1) {
        $items[] = '<li class="page-item">'
            . '<a class="page-link" href="' . aman($buildUrl($currentPage - 1)) . '" aria-label="Halaman sebelumnya">'
            . '<i class="bi bi-chevron-left" aria-hidden="true"></i>'
            . '</a></li>';
    } else {
        $items[] = '<li class="page-item disabled">'
            . '<span class="page-link" aria-disabled="true" aria-label="Halaman sebelumnya">'
            . '<i class="bi bi-chevron-left" aria-hidden="true"></i>'
            . '</span></li>';
    }

    $start = max(1, $currentPage - 2);
    $end   = min($totalPages, $currentPage + 2);

    for ($p = $start; $p <= $end; $p++) {
        if ($p === $currentPage) {
            $items[] = '<li class="page-item active" aria-current="page">'
                . '<span class="page-link tabular-nums">' . $p . '</span></li>';
        } else {
            $items[] = '<li class="page-item">'
                . '<a class="page-link tabular-nums" href="' . aman($buildUrl($p)) . '">' . $p . '</a></li>';
        }
    }

    // Tombol Berikutnya
    if ($currentPage < $totalPages) {
        $items[] = '<li class="page-item">'
            . '<a class="page-link" href="' . aman($buildUrl($currentPage + 1)) . '" aria-label="Halaman berikutnya">'
            . '<i class="bi bi-chevron-right" aria-hidden="true"></i>'
            . '</a></li>';
    } else {
        $items[] = '<li class="page-item disabled">'
            . '<span class="page-link" aria-disabled="true" aria-label="Halaman berikutnya">'
            . '<i class="bi bi-chevron-right" aria-hidden="true"></i>'
            . '</span></li>';
    }

    return '<nav aria-label="Navigasi halaman" class="mt-4">'
        . '<ul class="pagination pagination-sm justify-content-end mb-0">'
        . implode('', $items)
        . '</ul>'
        . '</nav>';
}
