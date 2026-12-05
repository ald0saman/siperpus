<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

require_valid_csrf();

$user = current_user();
if ($user !== null) {
    log_audit(
        $pdo,
        'LOGOUT',
        'users',
        $user['id'],
        'Pengguna ' . $user['username'] . ' keluar dari sistem',
        $user['id']
    );
}

logout_user();
start_secure_session();
set_flash('success', 'Anda telah berhasil keluar dari sistem.');
redirect_to('index.php');
