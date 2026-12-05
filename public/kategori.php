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

    if ($action === 'create') {
        $nama    = trim((string) ($_POST['nama'] ?? ''));
        $kodeRak = trim((string) ($_POST['kode_rak'] ?? ''));

        if ($nama === '' || strlen($nama) > 100) {
            set_flash('error', 'Nama kategori wajib diisi (maksimal 100 karakter).');
            redirect_to('kategori.php');
        }
        if (strlen($kodeRak) > 20) {
            set_flash('error', 'Kode rak maksimal 20 karakter.');
            redirect_to('kategori.php');
        }

        $cek = $pdo->prepare('SELECT id FROM kategori WHERE nama = :nama LIMIT 1');
        $cek->execute(['nama' => $nama]);
        if ($cek->fetch()) {
            set_flash('error', 'Nama kategori "' . $nama . '" sudah terdaftar.');
            redirect_to('kategori.php');
        }

        try {
            $stmt = $pdo->prepare('INSERT INTO kategori (nama, kode_rak) VALUES (:nama, :kode_rak)');
            $stmt->execute([
                'nama'     => $nama,
                'kode_rak' => $kodeRak,
            ]);
            $newId = (int) $pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log('Gagal tambah kategori: ' . $e->getMessage());
            set_flash('error', 'Gagal menyimpan kategori. Pastikan nama kategori belum terdaftar.');
            redirect_to('kategori.php');
        }

        log_audit($pdo, 'CREATE', 'kategori', $newId, 'Menambahkan kategori: ' . $nama . ' (' . $kodeRak . ')', $currentUser['id']);
        set_flash('success', 'Kategori berhasil ditambahkan.');
        redirect_to('kategori.php');
    }

    if ($action === 'update') {
        $id      = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0, 'min_range' => 1]]);
        $nama    = trim((string) ($_POST['nama'] ?? ''));
        $kodeRak = trim((string) ($_POST['kode_rak'] ?? ''));

        if ($id <= 0 || $nama === '' || strlen($nama) > 100 || strlen($kodeRak) > 20) {
            set_flash('error', 'Data kategori tidak valid.');
            redirect_to('kategori.php');
        }

        $exists = $pdo->prepare('SELECT id FROM kategori WHERE id = :id LIMIT 1');
        $exists->execute(['id' => $id]);
        if (!$exists->fetch()) {
            set_flash('error', 'Kategori tidak ditemukan.');
            redirect_to('kategori.php');
        }

        $dup = $pdo->prepare('SELECT id FROM kategori WHERE nama = :nama AND id <> :id LIMIT 1');
        $dup->execute(['nama' => $nama, 'id' => $id]);
        if ($dup->fetch()) {
            set_flash('error', 'Nama kategori "' . $nama . '" sudah digunakan.');
            redirect_to('kategori.php');
        }

        try {
            $stmt = $pdo->prepare('UPDATE kategori SET nama = :nama, kode_rak = :kode_rak WHERE id = :id');
            $stmt->execute([
                'nama'     => $nama,
                'kode_rak' => $kodeRak,
                'id'       => $id,
            ]);
        } catch (PDOException $e) {
            error_log('Gagal ubah kategori: ' . $e->getMessage());
            set_flash('error', 'Gagal memperbarui kategori. Pastikan nama kategori belum digunakan.');
            redirect_to('kategori.php');
        }

        log_audit($pdo, 'UPDATE', 'kategori', $id, 'Memperbarui kategori: ' . $nama . ' (' . $kodeRak . ')', $currentUser['id']);
        set_flash('success', 'Kategori berhasil diperbarui.');
        redirect_to('kategori.php');
    }

    if ($action === 'delete') {
        $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0, 'min_range' => 1]]);
        if ($id <= 0) {
            set_flash('error', 'Kategori tidak valid.');
            redirect_to('kategori.php');
        }

        $katStmt = $pdo->prepare('SELECT id, nama FROM kategori WHERE id = :id LIMIT 1');
        $katStmt->execute(['id' => $id]);
        $katRow = $katStmt->fetch();
        if (!$katRow) {
            set_flash('error', 'Kategori tidak ditemukan.');
            redirect_to('kategori.php');
        }

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM buku WHERE kategori_id = :id');
        $countStmt->execute(['id' => $id]);
        $jumlahBuku = (int) $countStmt->fetchColumn();

        if ($jumlahBuku > 0) {
            set_flash('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh ' . $jumlahBuku . ' judul buku.');
            redirect_to('kategori.php');
        }

        try {
            $delStmt = $pdo->prepare('DELETE FROM kategori WHERE id = :id');
            $delStmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            error_log('Gagal hapus kategori: ' . $e->getMessage());
            set_flash('error', 'Kategori tidak dapat dihapus karena masih terkait dengan data buku.');
            redirect_to('kategori.php');
        }

        log_audit($pdo, 'DELETE', 'kategori', $id, 'Menghapus kategori: ' . $katRow['nama'], $currentUser['id']);
        set_flash('success', 'Kategori berhasil dihapus.');
        redirect_to('kategori.php');
    }

    set_flash('error', 'Aksi tidak dikenali.');
    redirect_to('kategori.php');
}

$kategoriList = $pdo->query(
    'SELECT k.id, k.nama, k.kode_rak, COUNT(b.id) AS jumlah_buku
     FROM kategori k
     LEFT JOIN buku b ON b.kategori_id = k.id
     GROUP BY k.id, k.nama, k.kode_rak
     ORDER BY k.nama ASC'
)->fetchAll();

$pageTitle     = 'Kategori & Rak';
$layoutVariant = 'admin';
$activeMenu    = 'kategori';

require_once __DIR__ . '/../includes/layout_header.php';
?>

<section class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <h1 class="h1-page mb-1">Kategori &amp; Kode Rak</h1>
        <p class="text-body-sm mb-0">Kelola pengelompokan koleksi buku dan penandaan rak ruang baca.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="buku.php" class="btn btn-secondary btn-sm">
            <i class="bi bi-book" aria-hidden="true"></i>
            <span>Kelola Buku</span>
        </a>
        <button
            type="button"
            class="btn btn-primary btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#kategoriFormModal"
            data-mode="create"
        >
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Tambah Kategori</span>
        </button>
    </div>
</section>

<section aria-label="Daftar kategori buku">
    <div class="content-surface content-surface--flush">
        <?php if ($kategoriList === []): ?>
            <?= render_empty_state(
                'Belum ada kategori',
                'Tambahkan kategori terlebih dahulu sebelum menambahkan koleksi buku.',
                'bi-tags'
            ) ?>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Nama Kategori</th>
                            <th scope="col">Kode Rak</th>
                            <th scope="col">Jumlah Judul</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kategoriList as $kat): ?>
                            <?php $jml = (int) $kat['jumlah_buku']; ?>
                            <tr>
                                <td class="fw-medium"><?= aman($kat['nama']) ?></td>
                                <td class="text-mono"><?= aman($kat['kode_rak'] !== '' ? $kat['kode_rak'] : '-') ?></td>
                                <td class="tabular-nums"><?= $jml ?> judul</td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <button
                                            type="button"
                                            class="btn btn-secondary btn-sm btn-edit-kategori"
                                            data-bs-toggle="modal"
                                            data-bs-target="#kategoriFormModal"
                                            data-mode="update"
                                            data-id="<?= (int) $kat['id'] ?>"
                                            data-nama="<?= aman($kat['nama']) ?>"
                                            data-kode-rak="<?= aman($kat['kode_rak']) ?>"
                                            aria-label="Ubah kategori <?= aman($kat['nama']) ?>"
                                        >
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                            <span class="d-none d-md-inline">Edit</span>
                                        </button>
                                        <button
                                            type="button"
                                            class="btn btn-ghost btn-sm text-danger btn-delete-kategori"
                                            data-bs-toggle="modal"
                                            data-bs-target="#kategoriDeleteModal"
                                            data-id="<?= (int) $kat['id'] ?>"
                                            data-nama="<?= aman($kat['nama']) ?>"
                                            aria-label="Hapus kategori <?= aman($kat['nama']) ?>"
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
</section>

<!-- Modal Tambah / Edit Kategori -->
<div class="modal fade" id="kategoriFormModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="kategoriFormModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="kategori.php" data-loading-submit>
                <?= csrf_field() ?>
                <input type="hidden" name="action" id="katAction" value="create">
                <input type="hidden" name="id" id="katId" value="">

                <div class="modal-header">
                    <h2 class="h2-section modal-title" id="kategoriFormModalLabel">Tambah Kategori</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="katNama" class="form-label">Nama Kategori</label>
                        <input type="text" id="katNama" name="nama" class="form-control" required maxlength="100" placeholder="Contoh: Rekayasa Perangkat Lunak">
                    </div>
                    <div class="mb-0">
                        <label for="katKodeRak" class="form-label">Kode Rak</label>
                        <input type="text" id="katKodeRak" name="kode_rak" class="form-control text-mono" maxlength="20" placeholder="Contoh: RAK-A1">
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

<!-- Modal Konfirmasi Hapus Kategori -->
<div class="modal fade" id="kategoriDeleteModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="kategoriDeleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <form method="post" action="kategori.php" data-loading-submit>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="delKatId" value="">

                <div class="modal-header">
                    <h2 class="h2-section modal-title" id="kategoriDeleteModalLabel">Hapus Kategori</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0">Yakin ingin menghapus kategori <strong id="delKatNama"></strong>?</p>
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

    var formModal = document.getElementById('kategoriFormModal');
    if (formModal) {
        formModal.addEventListener('show.bs.modal', function (event) {
            var btn = event.relatedTarget;
            if (!btn) { return; }
            var mode = btn.getAttribute('data-mode') || 'create';
            document.getElementById('katAction').value = mode;
            document.getElementById('kategoriFormModalLabel').textContent = mode === 'update' ? 'Ubah Kategori' : 'Tambah Kategori';
            document.getElementById('katId').value = mode === 'update' ? (btn.getAttribute('data-id') || '') : '';
            document.getElementById('katNama').value = mode === 'update' ? (btn.getAttribute('data-nama') || '') : '';
            document.getElementById('katKodeRak').value = mode === 'update' ? (btn.getAttribute('data-kode-rak') || '') : '';
        });
    }

    var delModal = document.getElementById('kategoriDeleteModal');
    if (delModal) {
        delModal.addEventListener('show.bs.modal', function (event) {
            var btn = event.relatedTarget;
            if (!btn) { return; }
            document.getElementById('delKatId').value = btn.getAttribute('data-id') || '';
            document.getElementById('delKatNama').textContent = btn.getAttribute('data-nama') || '';
        });
    }
})();
</script>

<?php require_once __DIR__ . '/../includes/layout_footer.php'; ?>
