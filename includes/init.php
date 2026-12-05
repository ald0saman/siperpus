<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/**
 * Deteksi apakah request saat ini menggunakan HTTPS.
 */
function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }

    if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
        return true;
    }

    if (
        isset($_SERVER['HTTP_X_FORWARDED_PROTO']) &&
        strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https'
    ) {
        return true;
    }

    return false;
}

/**
 * Inisialisasi session aman (HttpOnly, SameSite=Lax, strict mode, HTTPS-aware Secure).
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (PHP_SAPI === 'cli') {
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

start_secure_session();

/**
 * Sanitasi output HTML untuk mencegah XSS.
 */
function aman(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Ambil atau buat token CSRF unik per sesi.
 */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

/**
 * Hasilkan elemen input hidden untuk proteksi CSRF pada form POST.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf_token" value="' . aman(csrf_token()) . '">';
}

/**
 * Verifikasi token CSRF dengan perbandingan timing-safe.
 */
function verify_csrf(?string $token = null): bool
{
    $sessionToken = $_SESSION['_csrf_token'] ?? '';
    $submitted    = $token ?? (isset($_POST['_csrf_token']) && is_string($_POST['_csrf_token']) ? $_POST['_csrf_token'] : '');

    if (!is_string($sessionToken) || $sessionToken === '' || $submitted === '') {
        return false;
    }

    return hash_equals($sessionToken, $submitted);
}

/**
 * Hentikan eksekusi dengan HTTP 403 bila token CSRF tidak valid.
 */
function require_valid_csrf(): void
{
    if (!verify_csrf()) {
        http_response_code(403);
        exit('Permintaan tidak valid atau sesi telah kedaluwarsa. Muat ulang halaman dan coba lagi.');
    }
}

/**
 * Simpan pesan flash satu kali pakai untuk pola Post-Redirect-Get (PRG).
 */
function set_flash(string $type, string $message): void
{
    $allowed = ['success', 'error', 'warning', 'info'];
    $safeType = in_array($type, $allowed, true) ? $type : 'info';

    $_SESSION['_flash'] = [
        'type'    => $safeType,
        'message' => $message,
    ];
}

/**
 * Ambil dan hapus pesan flash saat ini.
 *
 * @return array{type: string, message: string}|null
 */
function get_flash(): ?array
{
    if (empty($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
        return null;
    }

    $flash = $_SESSION['_flash'];
    unset($_SESSION['_flash']);

    if (!isset($flash['type'], $flash['message'])) {
        return null;
    }

    return [
        'type'    => (string) $flash['type'],
        'message' => (string) $flash['message'],
    ];
}

/**
 * Redirect aman untuk pola PRG (HTTP 303), mencegah header injection dan open redirect.
 */
function redirect_to(string $location, int $statusCode = 303): never
{
    $clean = trim($location);
    if (
        $clean === '' ||
        str_contains($clean, '\\') ||
        preg_match('/[\r\n]/', $clean) === 1 ||
        preg_match('#^(?:[a-z][a-z0-9+.-]*:|//)#i', $clean) === 1
    ) {
        $clean = 'index.php';
    }

    header('Location: ' . $clean, true, $statusCode);
    exit;
}

/**
 * Format angka nominal ke format mata uang Rupiah (contoh: Rp 25.000).
 */
function format_rupiah(int|float $nominal): string
{
    $rounded = (int) round($nominal);
    $prefix  = $rounded < 0 ? '-Rp ' : 'Rp ';

    return $prefix . number_format(abs($rounded), 0, ',', '.');
}

/**
 * Format tanggal SQL (YYYY-MM-DD / YYYY-MM-DD HH:MM:SS) ke format Indonesia.
 */
function format_tanggal_id(?string $tanggal, bool $withTime = false): string
{
    if ($tanggal === null || trim($tanggal) === '') {
        return '-';
    }

    $timestamp = strtotime($tanggal);
    if ($timestamp === false) {
        return '-';
    }

    $bulan = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    $hari       = date('d', $timestamp);
    $namaBulan  = $bulan[(int) date('n', $timestamp)];
    $tahun      = date('Y', $timestamp);
    $hasil      = $hari . ' ' . $namaBulan . ' ' . $tahun;

    if ($withTime) {
        $hasil .= ' ' . date('H:i', $timestamp);
    }

    return $hasil;
}

/**
 * Ambil alamat IP klien untuk pencatatan audit log (mengutamakan REMOTE_ADDR agar tidak di-spoof).
 */
function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    return is_string($ip) && $ip !== '' ? substr($ip, 0, 45) : '127.0.0.1';
}
