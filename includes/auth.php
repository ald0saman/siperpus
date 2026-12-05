<?php

declare(strict_types=1);

require_once __DIR__ . '/init.php';

/**
 * Ambil data user yang sedang login dari session, atau null jika belum login.
 *
 * @return array{id: int, nama: string, username: string, role: string}|null
 */
function current_user(): ?array
{
    if (empty($_SESSION['user']) || !is_array($_SESSION['user'])) {
        return null;
    }

    $user = $_SESSION['user'];
    if (
        !isset($user['id'], $user['nama'], $user['username'], $user['role']) ||
        !in_array($user['role'], ['admin', 'petugas'], true)
    ) {
        return null;
    }

    return [
        'id'       => (int) $user['id'],
        'nama'     => (string) $user['nama'],
        'username' => (string) $user['username'],
        'role'     => (string) $user['role'],
    ];
}

/**
 * Simpan identitas user terautentikasi ke session dengan regenerasi ID session.
 *
 * @param array<string, mixed> $user
 */
function login_user(array $user): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    // Regenerasi token CSRF pasca-login agar sesi terautentikasi memakai token segar
    $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['user'] = [
        'id'       => (int) $user['id'],
        'nama'     => (string) $user['nama'],
        'username' => (string) $user['username'],
        'role'     => (string) $user['role'],
    ];
}

/**
 * Hapus seluruh sesi pengguna dan cookie session secara bersih.
 */
function logout_user(): void
{
    $_SESSION = [];

    if (session_status() === PHP_SESSION_ACTIVE) {
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'],
                    'domain'   => $params['domain'],
                    'secure'   => (bool) $params['secure'],
                    'httponly' => (bool) $params['httponly'],
                    'samesite' => $params['samesite'] ?: 'Lax',
                ]
            );
        }

        session_destroy();
    }
}

/**
 * Wajibkan pengguna sudah login dan akunnya masih aktif di database.
 *
 * @return array{id: int, nama: string, username: string, role: string}
 */
function require_login(?PDO $pdo = null, string $loginUrl = 'login.php'): array
{
    $user = current_user();
    if ($user === null) {
        set_flash('error', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        redirect_to($loginUrl);
    }

    // Validasi ulang status aktif & role terkini di DB agar akun yang dinonaktifkan segera terblokir
    if ($pdo === null && isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
        $pdo = $GLOBALS['pdo'];
    }

    if ($pdo instanceof PDO) {
        $stmt = $pdo->prepare('SELECT id, nama, username, role, is_active FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $user['id']]);
        $row = $stmt->fetch();

        if (!$row || (int) $row['is_active'] !== 1) {
            logout_user();
            start_secure_session();
            set_flash('error', 'Sesi Anda telah berakhir atau akun tidak aktif.');
            redirect_to($loginUrl);
        }

        $user = [
            'id'       => (int) $row['id'],
            'nama'     => (string) $row['nama'],
            'username' => (string) $row['username'],
            'role'     => (string) $row['role'],
        ];
        $_SESSION['user'] = $user;
    }

    return $user;
}

/**
 * Wajibkan pengguna memiliki peran admin; tolak petugas dengan HTTP 403.
 *
 * @return array{id: int, nama: string, username: string, role: string}
 */
function require_admin(?PDO $pdo = null): array
{
    $user = require_login($pdo);

    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('Akses ditolak: halaman ini hanya dapat diakses oleh Administrator.');
    }

    return $user;
}
