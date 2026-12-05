<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/ui_components.php';

$adminUser = require_admin($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $action = trim((string) ($_POST['action'] ?? ''));

    if ($action === 'create') {
        $nama            = trim((string) ($_POST['nama'] ?? ''));
        $username        = trim((string) ($_POST['username'] ?? ''));
        $role            = trim((string) ($_POST['role'] ?? 'petugas'));
        $password        = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

        if (
            $nama === '' || strlen($nama) > 100 ||
            $username === '' || strlen($username) < 3 || strlen($username) > 50 ||
            preg_match('/^[a-zA-Z0-9._-]+$/', $username) !== 1 ||
            !in_array($role, ['admin', 'petugas'], true)
        ) {
            set_flash('error', 'Nama (maks. 100 karakter), username (3-50 huruf/angka/._-), dan peran wajib diisi dengan valid.');
            redirect_to('petugas.php');
        }

        if (strlen($password) < 8 || strlen($password) > 100) {
            set_flash('error', 'Password wajib minimal 8 karakter dan maksimal 100 karakter.');
            redirect_to('petugas.php');
        }

        if (!hash_equals($password, $passwordConfirm)) {
            set_flash('error', 'Konfirmasi password tidak cocok.');
            redirect_to('petugas.php');
        }

        $dupStmt = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
        $dupStmt->execute(['username' => $username]);
        if ($dupStmt->fetch()) {
            set_flash('error', 'Username tersebut sudah digunakan oleh akun lain.');
            redirect_to('petugas.php');
        }

        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins  = $pdo->prepare(
                'INSERT INTO users (nama, username, password_hash, role, is_active)
                 VALUES (:nama, :username, :password_hash, :role, 1)'
            );
            $ins->execute([
                'nama'          => $nama,
                'username'      => $username,
                'password_hash' => $hash,
                'role'          => $role,
            ]);

            $newId = (int) $pdo->lastInsertId();
            log_audit(
                $pdo,
                'CREATE_PETUGAS',
                'users',
                $newId,
                "Menambah akun {$role}: {$nama} ({$username})",
                $adminUser['id']
            );

            set_flash('success', "Akun {$username} berhasil ditambahkan.");
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                set_flash('error', 'Username tersebut sudah terdaftar.');
            } else {
                error_log('Gagal menambah petugas: ' . $e->getMessage());
                set_flash('error', 'Terjadi kesalahan saat menambah akun petugas.');
            }
        }

        redirect_to('petugas.php');
    }

    if ($action === 'update') {
        $id       = (int) ($_POST['id'] ?? 0);
        $nama     = trim((string) ($_POST['nama'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $role     = trim((string) ($_POST['role'] ?? 'petugas'));

        if (
            $id <= 0 ||
            $nama === '' || strlen($nama) > 100 ||
            $username === '' || strlen($username) < 3 || strlen($username) > 50 ||
            preg_match('/^[a-zA-Z0-9._-]+$/', $username) !== 1 ||
            !in_array($role, ['admin', 'petugas'], true)
        ) {
            set_flash('error', 'Data perubahan akun tidak valid.');
            redirect_to('petugas.php');
        }

        $targetStmt = $pdo->prepare('SELECT id, nama, username, role, is_active FROM users WHERE id = :id LIMIT 1');
        $targetStmt->execute(['id' => $id]);
        $target = $targetStmt->fetch();

        if (!$target) {
            set_flash('error', 'Akun petugas tidak ditemukan.');
            redirect_to('petugas.php');
        }

        // Cegah Admin menurunkan peran dirinya sendiri agar sistem tidak kehilangan akses admin
        if ($id === $adminUser['id'] && $role !== 'admin') {
            set_flash('error', 'Anda tidak dapat menurunkan peran akun Administrator Anda sendiri.');
            redirect_to('petugas.php');
        }

        $dupStmt = $pdo->prepare('SELECT id FROM users WHERE username = :username AND id <> :id LIMIT 1');
        $dupStmt->execute(['username' => $username, 'id' => $id]);
        if ($dupStmt->fetch()) {
            set_flash('error', 'Username tersebut sudah digunakan oleh akun lain.');
            redirect_to('petugas.php');
        }

        try {
            $upd = $pdo->prepare(
                'UPDATE users SET nama = :nama, username = :username, role = :role WHERE id = :id'
            );
            $upd->execute([
                'nama'     => $nama,
                'username' => $username,
                'role'     => $role,
                'id'       => $id,
            ]);

            if ($id === $adminUser['id']) {
                $_SESSION['user']['nama']     = $nama;
                $_SESSION['user']['username'] = $username;
            }

            log_audit(
                $pdo,
                'UPDATE_PETUGAS',
                'users',
                $id,
                "Mengubah akun {$username} (nama={$nama}, role={$role})",
                $adminUser['id']
            );

            set_flash('success', "Data akun {$username} berhasil diperbarui.");
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                set_flash('error', 'Username tersebut sudah terdaftar.');
            } else {
                error_log('Gagal mengubah petugas: ' . $e->getMessage());
                set_flash('error', 'Terjadi kesalahan saat memperbarui data akun.');
            }
        }

        redirect_to('petugas.php');
    }

    if ($action === 'reset_password') {
        $id              = (int) ($_POST['id'] ?? 0);
        $password        = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

        if ($id <= 0) {
            set_flash('error', 'Akun target tidak valid.');
            redirect_to('petugas.php');
        }

        if (strlen($password) < 8 || strlen($password) > 100) {
            set_flash('error', 'Password baru wajib minimal 8 karakter dan maksimal 100 karakter.');
            redirect_to('petugas.php');
        }

        if (!hash_equals($password, $passwordConfirm)) {
            set_flash('error', 'Konfirmasi password baru tidak cocok.');
            redirect_to('petugas.php');
        }

        $targetStmt = $pdo->prepare('SELECT id, username FROM users WHERE id = :id LIMIT 1');
        $targetStmt->execute(['id' => $id]);
        $target = $targetStmt->fetch();

        if (!$target) {
            set_flash('error', 'Akun petugas tidak ditemukan.');
            redirect_to('petugas.php');
        }

        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $upd  = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
            $upd->execute(['hash' => $hash, 'id' => $id]);

            log_audit(
                $pdo,
                'RESET_PASSWORD',
                'users',
                $id,
                'Mereset password akun ' . (string) $target['username'],
                $adminUser['id']
            );

            set_flash('success', 'Password untuk akun ' . (string) $target['username'] . ' berhasil direset.');
        } catch (PDOException $e) {
            error_log('Gagal reset password petugas: ' . $e->getMessage());
            set_flash('error', 'Terjadi kesalahan saat mereset password.');
        }

        redirect_to('petugas.php');
    }

    if ($action === 'toggle_status') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            set_flash('error', 'Akun target tidak valid.');
            redirect_to('petugas.php');
        }

        // Proteksi self-deactivation: Admin aktif tidak boleh menonaktifkan dirinya sendiri
        if ($id === $adminUser['id']) {
            set_flash('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            redirect_to('petugas.php');
        }

        $targetStmt = $pdo->prepare('SELECT id, nama, username, is_active FROM users WHERE id = :id LIMIT 1');
        $targetStmt->execute(['id' => $id]);
        $target = $targetStmt->fetch();

        if (!$target) {
            set_flash('error', 'Akun petugas tidak ditemukan.');
            redirect_to('petugas.php');
        }

        $newStatus = ((int) $target['is_active'] === 1) ? 0 : 1;

        try {
            $upd = $pdo->prepare('UPDATE users SET is_active = :is_active WHERE id = :id');
            $upd->execute(['is_active' => $newStatus, 'id' => $id]);

            $aksiAudit = $newStatus === 1 ? 'ACTIVATE_PETUGAS' : 'DEACTIVATE_PETUGAS';
            $aksiTeks  = $newStatus === 1 ? 'Mengaktifkan' : 'Menonaktifkan';
            log_audit(
                $pdo,
                $aksiAudit,
                'users',
                $id,
                $aksiTeks . ' akun ' . (string) $target['username'] . ' (' . (string) $target['nama'] . ')',
                $adminUser['id']
            );

            $statusLabel = $newStatus === 1 ? 'diaktifkan' : 'dinonaktifkan';
            set_flash('success', 'Akun ' . (string) $target['username'] . " berhasil {$statusLabel}.");
        } catch (PDOException $e) {
            error_log('Gagal mengubah status petugas: ' . $e->getMessage());
            set_flash('error', 'Terjadi kesalahan saat mengubah status akun.');
        }

        redirect_to('petugas.php');
    }

    set_flash('error', 'Aksi tidak dikenali.');
    redirect_to('petugas.php');
}

// Filter daftar akun
$q          = trim((string) ($_GET['q'] ?? ''));
$roleFilter = trim((string) ($_GET['role'] ?? ''));
$statFilter = trim((string) ($_GET['status'] ?? ''));

$where  = [];
$params = [];

if ($q !== '') {
    $where[]       = '(nama LIKE :q1 OR username LIKE :q2)';
    $params['q1']  = '%' . $q . '%';
    $params['q2']  = '%' . $q . '%';
}

if (in_array($roleFilter, ['admin', 'petugas'], true)) {
    $where[]        = 'role = :role';
    $params['role'] = $roleFilter;
} else {
    $roleFilter = '';
}

if ($statFilter === 'aktif') {
    $where[] = 'is_active = 1';
} elseif ($statFilter === 'nonaktif') {
    $where[] = 'is_active = 0';
} else {
    $statFilter = '';
}

$whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT id, nama, username, role, is_active, created_at
     FROM users
     {$whereSql}
     ORDER BY is_active DESC, role ASC, nama ASC"
);
$stmt->execute($params);
$usersList = $stmt->fetchAll();

$hasFilter = ($q !== '' || $roleFilter !== '' || $statFilter !== '');

$pageTitle  = 'Kelola Petugas';
$activeMenu = 'petugas';
require_once __DIR__ . '/../includes/layout_header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Kelola Petugas</h1>
        <p class="page-subtitle">Tambah akun, atur peran Admin/Petugas, reset password, serta kelola status aktif akun.</p>
    </div>
    <div>
        <button
            type="button"
            class="btn btn-primary"
            data-bs-toggle="modal"
            data-bs-target="#petugasFormModal"
            data-mode="create"
        >
            <i class="bi bi-person-plus" aria-hidden="true"></i>
            <span>Tambah Petugas</span>
        </button>
    </div>
</div>

<section class="surface surface--padded mb-4" aria-label="Filter daftar petugas">
    <form method="get" action="petugas.php" class="row g-2 align-items-end">
        <div class="col-12 col-md-5">
            <label for="filterQ" class="form-label">Cari Nama atau Username</label>
            <input
                type="search"
                id="filterQ"
                name="q"
                class="form-control"
                value="<?= aman($q) ?>"
                placeholder="Ketik nama lengkap atau username..."
            >
        </div>
        <div class="col-6 col-md-2">
            <label for="filterRole" class="form-label">Peran</label>
            <select id="filterRole" name="role" class="form-select">
                <option value="">Semua Peran</option>
                <option value="admin"<?= $roleFilter === 'admin' ? ' selected' : '' ?>>Admin</option>
                <option value="petugas"<?= $roleFilter === 'petugas' ? ' selected' : '' ?>>Petugas</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="filterStatus" class="form-label">Status</label>
            <select id="filterStatus" name="status" class="form-select">
                <option value="">Semua Status</option>
                <option value="aktif"<?= $statFilter === 'aktif' ? ' selected' : '' ?>>Aktif</option>
                <option value="nonaktif"<?= $statFilter === 'nonaktif' ? ' selected' : '' ?>>Nonaktif</option>
            </select>
        </div>
        <div class="col-12 col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-secondary flex-grow-1">
                <i class="bi bi-funnel" aria-hidden="true"></i>
                <span>Terapkan</span>
            </button>
            <?php if ($hasFilter): ?>
                <a href="petugas.php" class="btn btn-ghost" aria-label="Reset filter">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                    <span>Reset</span>
                </a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="surface surface--flush" aria-label="Daftar akun petugas">
    <?php if ($usersList === []): ?>
        <?= render_empty_state(
            $hasFilter ? 'Tidak ada akun yang cocok' : 'Belum ada data petugas',
            $hasFilter
                ? 'Ubah kata kunci pencarian atau reset filter untuk melihat seluruh akun.'
                : 'Tambahkan akun petugas baru untuk membantu layanan sirkulasi ruang baca.',
            'bi-person-badge',
            $hasFilter ? 'Reset Filter' : null,
            $hasFilter ? 'petugas.php' : null
        ) ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Nama &amp; Username</th>
                        <th scope="col">Peran</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="d-none d-md-table-cell">Terdaftar</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usersList as $u): ?>
                        <?php
                        $uid      = (int) $u['id'];
                        $isSelf   = ($uid === $adminUser['id']);
                        $isActive = ((int) $u['is_active'] === 1);
                        $uRole    = (string) $u['role'];
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold">
                                    <?= aman((string) $u['nama']) ?>
                                    <?php if ($isSelf): ?>
                                        <span class="badge bg-light text-dark border ms-1">Akun Anda</span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-mono text-body-sm text-secondary">@<?= aman((string) $u['username']) ?></div>
                            </td>
                            <td>
                                <?php if ($uRole === 'admin'): ?>
                                    <span class="status-badge status-badge--borrowed">
                                        <i class="bi bi-shield-check" aria-hidden="true"></i>
                                        <span>Administrator</span>
                                    </span>
                                <?php else: ?>
                                    <span class="status-badge status-badge--available">
                                        <i class="bi bi-person-badge" aria-hidden="true"></i>
                                        <span>Petugas</span>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= render_status_badge($isActive ? 'active' : 'inactive') ?>
                            </td>
                            <td class="d-none d-md-table-cell text-mono text-body-sm text-secondary">
                                <?= aman(date('d/m/Y', strtotime((string) $u['created_at']))) ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                    <button
                                        type="button"
                                        class="btn btn-secondary btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#petugasFormModal"
                                        data-mode="update"
                                        data-id="<?= $uid ?>"
                                        data-nama="<?= aman((string) $u['nama']) ?>"
                                        data-username="<?= aman((string) $u['username']) ?>"
                                        data-role="<?= aman($uRole) ?>"
                                        data-is-self="<?= $isSelf ? '1' : '0' ?>"
                                        aria-label="Ubah akun <?= aman((string) $u['username']) ?>"
                                    >
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                        <span>Ubah</span>
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-secondary btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#resetPasswordModal"
                                        data-id="<?= $uid ?>"
                                        data-nama="<?= aman((string) $u['nama']) ?>"
                                        data-username="<?= aman((string) $u['username']) ?>"
                                        aria-label="Reset password <?= aman((string) $u['username']) ?>"
                                    >
                                        <i class="bi bi-key" aria-hidden="true"></i>
                                        <span>Reset Password</span>
                                    </button>
                                    <?php if ($isSelf): ?>
                                        <button
                                            type="button"
                                            class="btn btn-ghost btn-sm"
                                            disabled
                                            title="Anda tidak dapat menonaktifkan akun sendiri"
                                            aria-label="Tidak dapat menonaktifkan akun sendiri"
                                        >
                                            <i class="bi bi-lock" aria-hidden="true"></i>
                                            <span>Aktif</span>
                                        </button>
                                    <?php else: ?>
                                        <button
                                            type="button"
                                            class="btn <?= $isActive ? 'btn-danger' : 'btn-secondary' ?> btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#toggleStatusModal"
                                            data-id="<?= $uid ?>"
                                            data-nama="<?= aman((string) $u['nama']) ?>"
                                            data-username="<?= aman((string) $u['username']) ?>"
                                            data-active="<?= $isActive ? '1' : '0' ?>"
                                        >
                                            <i class="bi <?= $isActive ? 'bi-person-slash' : 'bi-person-check' ?>" aria-hidden="true"></i>
                                            <span><?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?></span>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- Modal Tambah / Ubah Petugas -->
<div class="modal fade" id="petugasFormModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="petugasFormModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 560px;">
        <div class="modal-content">
            <form method="post" action="petugas.php" id="petugasCrudForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" id="petugasAction" value="create">
                <input type="hidden" name="id" id="petugasId" value="">

                <div class="modal-header">
                    <h2 class="modal-title h2" id="petugasFormModalLabel">Tambah Petugas</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label for="petugasNama" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" id="petugasNama" name="nama" class="form-control" required maxlength="100" placeholder="Nama lengkap petugas">
                    </div>

                    <div class="mb-3">
                        <label for="petugasUsername" class="form-label">Username <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            id="petugasUsername"
                            name="username"
                            class="form-control text-mono"
                            required
                            minlength="3"
                            maxlength="50"
                            pattern="[a-zA-Z0-9._-]+"
                            placeholder="petugas.ruangbaca"
                        >
                        <div class="form-text">3-50 karakter: huruf, angka, titik, garis bawah, atau tanda hubung.</div>
                    </div>

                    <div class="mb-3">
                        <label for="petugasRole" class="form-label">Peran <span class="text-danger">*</span></label>
                        <select id="petugasRole" name="role" class="form-select" required>
                            <option value="petugas">Petugas (Operasional Sirkulasi &amp; Katalog)</option>
                            <option value="admin">Administrator (Akses Penuh &amp; Pengaturan)</option>
                        </select>
                        <div id="selfRoleNotice" class="form-text d-none">
                            Peran akun Administrator Anda sendiri tidak dapat diturunkan.
                        </div>
                    </div>

                    <div id="createPasswordGroup">
                        <div class="mb-3">
                            <label for="petugasPassword" class="form-label">Password <span class="text-danger">*</span></label>
                            <input type="password" id="petugasPassword" name="password" class="form-control" minlength="8" maxlength="100" autocomplete="new-password">
                            <div class="form-text">Minimal 8 karakter.</div>
                        </div>

                        <div class="mb-0">
                            <label for="petugasPasswordConfirm" class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                            <input type="password" id="petugasPasswordConfirm" name="password_confirm" class="form-control" minlength="8" maxlength="100" autocomplete="new-password">
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitPetugas">
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        <span>Simpan Akun</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Reset Password -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="resetPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
        <div class="modal-content">
            <form method="post" action="petugas.php" id="resetPasswordForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="id" id="resetUserId" value="">

                <div class="modal-header">
                    <h2 class="modal-title h2" id="resetPasswordModalLabel">Reset Password</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
                </div>

                <div class="modal-body">
                    <p class="text-body-sm mb-3">
                        Tetapkan password baru untuk akun <strong id="resetUserLabel"></strong>.
                    </p>
                    <div class="mb-3">
                        <label for="resetNewPassword" class="form-label">Password Baru <span class="text-danger">*</span></label>
                        <input type="password" id="resetNewPassword" name="password" class="form-control" required minlength="8" maxlength="100" autocomplete="new-password">
                        <div class="form-text">Minimal 8 karakter.</div>
                    </div>
                    <div class="mb-0">
                        <label for="resetConfirmPassword" class="form-label">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                        <input type="password" id="resetConfirmPassword" name="password_confirm" class="form-control" required minlength="8" maxlength="100" autocomplete="new-password">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitReset">
                        <i class="bi bi-key" aria-hidden="true"></i>
                        <span>Simpan Password Baru</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Aktifkan / Nonaktifkan -->
<div class="modal fade" id="toggleStatusModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="toggleStatusModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
        <div class="modal-content">
            <form method="post" action="petugas.php" id="toggleStatusForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle_status">
                <input type="hidden" name="id" id="toggleUserId" value="">

                <div class="modal-header">
                    <h2 class="modal-title h2" id="toggleStatusModalLabel">Ubah Status Akun</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
                </div>

                <div class="modal-body">
                    <p class="mb-0" id="toggleStatusMessage"></p>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger" id="btnSubmitToggle">Konfirmasi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const crudModal = document.getElementById('petugasFormModal');
    if (crudModal) {
        crudModal.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            if (!btn) return;

            const mode = btn.getAttribute('data-mode') || 'create';
            const isSelf = btn.getAttribute('data-is-self') === '1';

            const titleEl = document.getElementById('petugasFormModalLabel');
            const actionEl = document.getElementById('petugasAction');
            const idEl = document.getElementById('petugasId');
            const namaEl = document.getElementById('petugasNama');
            const usernameEl = document.getElementById('petugasUsername');
            const roleEl = document.getElementById('petugasRole');
            const selfNotice = document.getElementById('selfRoleNotice');
            const pwGroup = document.getElementById('createPasswordGroup');
            const pwInput = document.getElementById('petugasPassword');
            const pwConfirm = document.getElementById('petugasPasswordConfirm');

            if (mode === 'update') {
                titleEl.textContent = 'Ubah Data Petugas';
                actionEl.value = 'update';
                idEl.value = btn.getAttribute('data-id') || '';
                namaEl.value = btn.getAttribute('data-nama') || '';
                usernameEl.value = btn.getAttribute('data-username') || '';
                roleEl.value = btn.getAttribute('data-role') || 'petugas';
                pwGroup.classList.add('d-none');
                pwInput.required = false;
                pwConfirm.required = false;
                pwInput.value = '';
                pwConfirm.value = '';

                const petugasOption = roleEl.querySelector('option[value="petugas"]');
                if (petugasOption) {
                    petugasOption.disabled = isSelf;
                }
                selfNotice.classList.toggle('d-none', !isSelf);
            } else {
                titleEl.textContent = 'Tambah Petugas';
                actionEl.value = 'create';
                idEl.value = '';
                namaEl.value = '';
                usernameEl.value = '';
                roleEl.value = 'petugas';
                pwGroup.classList.remove('d-none');
                pwInput.required = true;
                pwConfirm.required = true;
                pwInput.value = '';
                pwConfirm.value = '';

                const petugasOption = roleEl.querySelector('option[value="petugas"]');
                if (petugasOption) {
                    petugasOption.disabled = false;
                }
                selfNotice.classList.add('d-none');
            }
        });
    }

    const resetModal = document.getElementById('resetPasswordModal');
    if (resetModal) {
        resetModal.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            if (!btn) return;
            document.getElementById('resetUserId').value = btn.getAttribute('data-id') || '';
            document.getElementById('resetUserLabel').textContent =
                (btn.getAttribute('data-nama') || '') + ' (@' + (btn.getAttribute('data-username') || '') + ')';
            document.getElementById('resetNewPassword').value = '';
            document.getElementById('resetConfirmPassword').value = '';
        });
    }

    const toggleModal = document.getElementById('toggleStatusModal');
    if (toggleModal) {
        toggleModal.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            if (!btn) return;
            const isActive = btn.getAttribute('data-active') === '1';
            const nama = btn.getAttribute('data-nama') || '';
            const username = btn.getAttribute('data-username') || '';

            document.getElementById('toggleUserId').value = btn.getAttribute('data-id') || '';
            document.getElementById('toggleStatusModalLabel').textContent =
                isActive ? 'Nonaktifkan Akun Petugas' : 'Aktifkan Akun Petugas';
            document.getElementById('toggleStatusMessage').textContent = isActive
                ? 'Akun ' + nama + ' (@' + username + ') tidak akan dapat login ke sistem. Lanjutkan?'
                : 'Akun ' + nama + ' (@' + username + ') akan diaktifkan kembali agar dapat login. Lanjutkan?';

            const submitBtn = document.getElementById('btnSubmitToggle');
            submitBtn.className = isActive ? 'btn btn-danger' : 'btn btn-primary';
            submitBtn.textContent = isActive ? 'Nonaktifkan Akun' : 'Aktifkan Akun';
        });
    }

    [
        ['petugasCrudForm', 'btnSubmitPetugas', 'Menyimpan...'],
        ['resetPasswordForm', 'btnSubmitReset', 'Memproses...'],
        ['toggleStatusForm', 'btnSubmitToggle', 'Memproses...']
    ].forEach(function (item) {
        const form = document.getElementById(item[0]);
        const btn = document.getElementById(item[1]);
        if (form && btn) {
            form.addEventListener('submit', function () {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span><span>' + item[2] + '</span>';
            });
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/layout_footer.php'; ?>
