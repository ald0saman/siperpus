<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/ui_components.php';

if (current_user() !== null) {
    redirect_to('dashboard.php');
}

$username      = '';
$errorMsg      = '';
$maxAttempts   = 5;
$lockoutWindow = 60;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $lockedUntil = (int) ($_SESSION['_login_locked_until'] ?? 0);
    $now         = time();

    if ($lockedUntil > $now) {
        $sisa = $lockedUntil - $now;
        http_response_code(429);
        $errorMsg = 'Terlalu banyak percobaan login gagal. Coba lagi dalam ' . $sisa . ' detik.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $errorMsg = 'Username dan password wajib diisi.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT id, nama, username, password_hash, role, is_active
                 FROM users
                 WHERE username = :username
                 LIMIT 1'
            );
            $stmt->execute(['username' => substr($username, 0, 50)]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, (string) $user['password_hash'])) {
                $attempts = (int) ($_SESSION['_login_attempts'] ?? 0) + 1;
                $_SESSION['_login_attempts'] = $attempts;
                if ($attempts >= $maxAttempts) {
                    $_SESSION['_login_locked_until'] = $now + $lockoutWindow;
                    $_SESSION['_login_attempts']     = 0;
                }

                $errorMsg = 'Username atau password salah.';
                log_audit($pdo, 'LOGIN_FAILED', 'users', $user ? (int) $user['id'] : null, 'Percobaan login gagal untuk username: ' . substr($username, 0, 50));
            } elseif ((int) $user['is_active'] !== 1) {
                $errorMsg = 'Akun Anda sedang nonaktif. Hubungi Administrator.';
                log_audit($pdo, 'LOGIN_BLOCKED', 'users', (int) $user['id'], 'Percobaan login ditolak karena akun nonaktif: ' . $user['username'], (int) $user['id']);
            } else {
                unset($_SESSION['_login_attempts'], $_SESSION['_login_locked_until']);
                login_user($user);
                log_audit($pdo, 'LOGIN', 'users', (int) $user['id'], 'Pengguna ' . $user['username'] . ' masuk ke sistem', (int) $user['id']);
                set_flash('success', 'Selamat datang kembali, ' . $user['nama'] . '.');
                redirect_to('dashboard.php');
            }
        }
    }
}

$pageTitle     = 'Login Petugas';
$layoutVariant = 'public';

require_once __DIR__ . '/../includes/layout_header.php';
?>

<div class="mx-auto my-4" style="max-width: 400px;">
    <section class="content-surface content-surface--padded" aria-labelledby="login-heading">
        <div class="mb-4">
            <h1 id="login-heading" class="h1-page mb-1">Login Petugas</h1>
            <p class="text-body-sm mb-0">Masuk dengan akun Administrator atau Petugas Ruang Baca.</p>
        </div>

        <?php if ($errorMsg !== ''): ?>
            <div class="alert alert-danger d-flex align-items-start gap-2 py-2 px-3 mb-3" role="alert">
                <i class="bi bi-exclamation-circle-fill mt-1" aria-hidden="true"></i>
                <span id="err-login"><?= aman($errorMsg) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="login.php" novalidate data-loading-submit>
            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    class="form-control<?= $errorMsg !== '' ? ' is-invalid' : '' ?>"
                    value="<?= aman($username) ?>"
                    autocomplete="username"
                    required
                    autofocus
                    maxlength="50"
                    <?= $errorMsg !== '' ? 'aria-invalid="true" aria-describedby="err-login"' : '' ?>
                >
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control<?= $errorMsg !== '' ? ' is-invalid' : '' ?>"
                    autocomplete="current-password"
                    required
                    <?= $errorMsg !== '' ? 'aria-invalid="true" aria-describedby="err-login"' : '' ?>
                >
            </div>

            <button type="submit" class="btn btn-primary w-100" data-loading-text="Memeriksa...">
                <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                <span>Masuk</span>
            </button>
        </form>

        <div class="mt-4 pt-3 border-top text-center">
            <a href="index.php" class="text-body-sm text-decoration-none">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke Katalog OPAC
            </a>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/../includes/layout_footer.php'; ?>
