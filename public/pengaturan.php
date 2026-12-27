<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/ui_components.php';

$adminUser = require_admin($pdo);
$settings  = get_all_settings($pdo);

$formValues  = $settings;
$fieldErrors = [];
$inlineFlash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $input = [
        'nama_perpustakaan'    => trim((string) ($_POST['nama_perpustakaan'] ?? '')),
        'alamat_perpustakaan'  => trim((string) ($_POST['alamat_perpustakaan'] ?? '')),
        'kepala_perpustakaan'  => trim((string) ($_POST['kepala_perpustakaan'] ?? '')),
        'lama_pinjam_hari'     => trim((string) ($_POST['lama_pinjam_hari'] ?? '')),
        'max_pinjam_buku'      => trim((string) ($_POST['max_pinjam_buku'] ?? '')),
        'max_perpanjangan'     => trim((string) ($_POST['max_perpanjangan'] ?? '')),
        'denda_per_hari'       => trim((string) ($_POST['denda_per_hari'] ?? '')),
        'denda_rusak_persen'   => trim((string) ($_POST['denda_rusak_persen'] ?? '')),
        'denda_hilang_persen'  => trim((string) ($_POST['denda_hilang_persen'] ?? '')),
    ];

    $formValues = $input;

    $textRules = [
        'nama_perpustakaan'   => 'Nama perpustakaan wajib diisi (maksimal 255 karakter).',
        'alamat_perpustakaan' => 'Alamat perpustakaan wajib diisi (maksimal 255 karakter).',
        'kepala_perpustakaan' => 'Nama kepala perpustakaan wajib diisi (maksimal 255 karakter).',
    ];

    foreach ($textRules as $key => $message) {
        if ($input[$key] === '' || strlen($input[$key]) > 255) {
            $fieldErrors[$key] = $message;
        }
    }

    $intRules = [
        'lama_pinjam_hari'     => ['min' => 1, 'max' => 365,      'label' => 'Lama pinjam harus berupa bilangan bulat antara 1 sampai 365 hari.'],
        'max_pinjam_buku'      => ['min' => 1, 'max' => 20,       'label' => 'Maksimal pinjam buku harus berupa bilangan bulat antara 1 sampai 20 buku.'],
        'max_perpanjangan'     => ['min' => 0, 'max' => 10,       'label' => 'Batas perpanjangan harus berupa bilangan bulat antara 0 sampai 10 kali.'],
        'denda_per_hari'       => ['min' => 0, 'max' => 1000000, 'label' => 'Tarif denda keterlambatan harus berupa angka >= 0 (maksimal Rp 1.000.000).'],
        'denda_rusak_persen'   => ['min' => 0, 'max' => 500,     'label' => 'Persentase denda rusak harus berupa bilangan bulat antara 0% sampai 500%.'],
        'denda_hilang_persen'  => ['min' => 0, 'max' => 500,     'label' => 'Persentase denda hilang harus berupa bilangan bulat antara 0% sampai 500%.'],
    ];

    $validatedInts = [];
    foreach ($intRules as $key => $rule) {
        $parsed = filter_var($input[$key], FILTER_VALIDATE_INT);
        if ($parsed === false || $parsed < $rule['min'] || $parsed > $rule['max']) {
            $fieldErrors[$key] = $rule['label'];
        } else {
            $validatedInts[$key] = (string) $parsed;
        }
    }

    if ($fieldErrors !== []) {
        http_response_code(422);
        $inlineFlash = [
            'type'    => 'error',
            'message' => 'Pengaturan gagal disimpan. Periksa kembali kolom yang ditandai.',
        ];
    } else {
        $newValues = array_merge(
            [
                'nama_perpustakaan'   => $input['nama_perpustakaan'],
                'alamat_perpustakaan' => $input['alamat_perpustakaan'],
                'kepala_perpustakaan' => $input['kepala_perpustakaan'],
            ],
            $validatedInts
        );

        $changedKeys = [];
        foreach ($newValues as $key => $val) {
            if (($settings[$key] ?? '') !== $val) {
                $changedKeys[] = $key;
            }
        }

        try {
            save_settings($pdo, $newValues);

            $auditDetail = $changedKeys === []
                ? 'Menyimpan pengaturan sistem tanpa perubahan nilai.'
                : 'Mengubah pengaturan sistem (' . implode(', ', $changedKeys) . ').';
            log_audit($pdo, 'UPDATE_PENGATURAN', 'pengaturan', null, $auditDetail, $adminUser['id']);

            set_flash('success', 'Pengaturan sistem berhasil disimpan dan langsung berlaku.');
            redirect_to('pengaturan.php');
        } catch (Throwable $e) {
            error_log('Gagal menyimpan pengaturan: ' . $e->getMessage());
            http_response_code(500);
            $inlineFlash = [
                'type'    => 'error',
                'message' => 'Terjadi kesalahan saat menyimpan pengaturan. Silakan coba lagi.',
            ];
        }
    }
}

$pageTitle  = 'Pengaturan Sistem';
$activeMenu = 'pengaturan';
require_once __DIR__ . '/../includes/layout_header.php';
?>

<?php if ($inlineFlash !== null): ?>
    <?= render_toast_alert($inlineFlash) ?>
<?php endif; ?>

<div class="page-header">
    <div>
        <h1 class="page-title">Pengaturan Sistem</h1>
        <p class="page-subtitle">Atur identitas kop dokumen PDF serta aturan sirkulasi dan tarif denda perpustakaan.</p>
    </div>
</div>

<form method="post" action="pengaturan.php" id="pengaturanForm" novalidate>
    <?= csrf_field() ?>

    <section class="surface surface--padded mb-4" aria-labelledby="headingKopPdf">
        <div class="d-flex align-items-start gap-3 mb-3 pb-3 border-bottom">
            <i class="bi bi-building fs-4 text-primary mt-1" aria-hidden="true"></i>
            <div>
                <h2 class="h2 mb-1" id="headingKopPdf">Identitas &amp; Kop Dokumen PDF</h2>
                <p class="text-body-sm text-secondary mb-0">
                    Nilai di bawah ini otomatis digunakan pada header aplikasi, Kartu Anggota PDF, Struk Peminjaman PDF, dan kop serta tanda tangan Laporan PDF.
                </p>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-12">
                <label for="nama_perpustakaan" class="form-label">Nama Perpustakaan / Instansi <span class="text-danger">*</span></label>
                <input
                    type="text"
                    id="nama_perpustakaan"
                    name="nama_perpustakaan"
                    class="form-control<?= isset($fieldErrors['nama_perpustakaan']) ? ' is-invalid' : '' ?>"
                    value="<?= aman($formValues['nama_perpustakaan'] ?? '') ?>"
                    required
                    maxlength="255"
                    <?= isset($fieldErrors['nama_perpustakaan']) ? 'aria-invalid="true" aria-describedby="err-nama_perpustakaan"' : '' ?>
                >
                <?php if (isset($fieldErrors['nama_perpustakaan'])): ?>
                    <div id="err-nama_perpustakaan" class="invalid-feedback d-flex align-items-center gap-1">
                        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                        <span><?= aman($fieldErrors['nama_perpustakaan']) ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-12">
                <label for="alamat_perpustakaan" class="form-label">Alamat Perpustakaan <span class="text-danger">*</span></label>
                <input
                    type="text"
                    id="alamat_perpustakaan"
                    name="alamat_perpustakaan"
                    class="form-control<?= isset($fieldErrors['alamat_perpustakaan']) ? ' is-invalid' : '' ?>"
                    value="<?= aman($formValues['alamat_perpustakaan'] ?? '') ?>"
                    required
                    maxlength="255"
                    <?= isset($fieldErrors['alamat_perpustakaan']) ? 'aria-invalid="true" aria-describedby="err-alamat_perpustakaan"' : '' ?>
                >
                <?php if (isset($fieldErrors['alamat_perpustakaan'])): ?>
                    <div id="err-alamat_perpustakaan" class="invalid-feedback d-flex align-items-center gap-1">
                        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                        <span><?= aman($fieldErrors['alamat_perpustakaan']) ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-12 col-md-8">
                <label for="kepala_perpustakaan" class="form-label">Nama Kepala Ruang Baca / Penandatangan <span class="text-danger">*</span></label>
                <input
                    type="text"
                    id="kepala_perpustakaan"
                    name="kepala_perpustakaan"
                    class="form-control<?= isset($fieldErrors['kepala_perpustakaan']) ? ' is-invalid' : '' ?>"
                    value="<?= aman($formValues['kepala_perpustakaan'] ?? '') ?>"
                    required
                    maxlength="255"
                    <?= isset($fieldErrors['kepala_perpustakaan']) ? 'aria-invalid="true" aria-describedby="err-kepala_perpustakaan"' : '' ?>
                >
                <?php if (isset($fieldErrors['kepala_perpustakaan'])): ?>
                    <div id="err-kepala_perpustakaan" class="invalid-feedback d-flex align-items-center gap-1">
                        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                        <span><?= aman($fieldErrors['kepala_perpustakaan']) ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="surface surface--padded mb-4" aria-labelledby="headingAturanSirkulasi">
        <div class="d-flex align-items-start gap-3 mb-3 pb-3 border-bottom">
            <i class="bi bi-sliders fs-4 text-primary mt-1" aria-hidden="true"></i>
            <div>
                <h2 class="h2 mb-1" id="headingAturanSirkulasi">Aturan Sirkulasi &amp; Tarif Denda</h2>
                <p class="text-body-sm text-secondary mb-0">
                    Perubahan batas pinjam dan nominal denda langsung berlaku untuk transaksi peminjaman dan pengembalian berikutnya.
                </p>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-12 col-md-4">
                <label for="lama_pinjam_hari" class="form-label">Lama Pinjam (Hari) <span class="text-danger">*</span></label>
                <input
                    type="number"
                    id="lama_pinjam_hari"
                    name="lama_pinjam_hari"
                    class="form-control text-mono<?= isset($fieldErrors['lama_pinjam_hari']) ? ' is-invalid' : '' ?>"
                    value="<?= aman($formValues['lama_pinjam_hari'] ?? '7') ?>"
                    min="1"
                    max="365"
                    step="1"
                    required
                    <?= isset($fieldErrors['lama_pinjam_hari']) ? 'aria-invalid="true" aria-describedby="err-lama_pinjam_hari"' : 'aria-describedby="help-lama_pinjam_hari"' ?>
                >
                <?php if (isset($fieldErrors['lama_pinjam_hari'])): ?>
                    <div id="err-lama_pinjam_hari" class="invalid-feedback d-flex align-items-center gap-1">
                        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                        <span><?= aman($fieldErrors['lama_pinjam_hari']) ?></span>
                    </div>
                <?php else: ?>
                    <div id="help-lama_pinjam_hari" class="form-text">Durasi jatuh tempo standar (default: 7 hari).</div>
                <?php endif; ?>
            </div>

            <div class="col-12 col-md-4">
                <label for="max_pinjam_buku" class="form-label">Maksimal Buku Dipinjam <span class="text-danger">*</span></label>
                <input
                    type="number"
                    id="max_pinjam_buku"
                    name="max_pinjam_buku"
                    class="form-control text-mono<?= isset($fieldErrors['max_pinjam_buku']) ? ' is-invalid' : '' ?>"
                    value="<?= aman($formValues['max_pinjam_buku'] ?? '3') ?>"
                    min="1"
                    max="20"
                    step="1"
                    required
                    <?= isset($fieldErrors['max_pinjam_buku']) ? 'aria-invalid="true" aria-describedby="err-max_pinjam_buku"' : 'aria-describedby="help-max_pinjam_buku"' ?>
                >
                <?php if (isset($fieldErrors['max_pinjam_buku'])): ?>
                    <div id="err-max_pinjam_buku" class="invalid-feedback d-flex align-items-center gap-1">
                        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                        <span><?= aman($fieldErrors['max_pinjam_buku']) ?></span>
                    </div>
                <?php else: ?>
                    <div id="help-max_pinjam_buku" class="form-text">Total eksemplar aktif per anggota (default: 3).</div>
                <?php endif; ?>
            </div>

            <div class="col-12 col-md-4">
                <label for="max_perpanjangan" class="form-label">Batas Perpanjangan <span class="text-danger">*</span></label>
                <input
                    type="number"
                    id="max_perpanjangan"
                    name="max_perpanjangan"
                    class="form-control text-mono<?= isset($fieldErrors['max_perpanjangan']) ? ' is-invalid' : '' ?>"
                    value="<?= aman($formValues['max_perpanjangan'] ?? '1') ?>"
                    min="0"
                    max="10"
                    step="1"
                    required
                    <?= isset($fieldErrors['max_perpanjangan']) ? 'aria-invalid="true" aria-describedby="err-max_perpanjangan"' : 'aria-describedby="help-max_perpanjangan"' ?>
                >
                <?php if (isset($fieldErrors['max_perpanjangan'])): ?>
                    <div id="err-max_perpanjangan" class="invalid-feedback d-flex align-items-center gap-1">
                        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                        <span><?= aman($fieldErrors['max_perpanjangan']) ?></span>
                    </div>
                <?php else: ?>
                    <div id="help-max_perpanjangan" class="form-text">Maksimal perpanjangan per buku (0 = nonaktif).</div>
                <?php endif; ?>
            </div>

            <div class="col-12 col-md-4">
                <label for="denda_per_hari" class="form-label">Denda Keterlambatan / Hari <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text">Rp</span>
                    <input
                        type="number"
                        id="denda_per_hari"
                        name="denda_per_hari"
                        class="form-control text-mono<?= isset($fieldErrors['denda_per_hari']) ? ' is-invalid' : '' ?>"
                        value="<?= aman($formValues['denda_per_hari'] ?? '1000') ?>"
                        min="0"
                        max="1000000"
                        step="1"
                        required
                        <?= isset($fieldErrors['denda_per_hari']) ? 'aria-invalid="true" aria-describedby="err-denda_per_hari"' : 'aria-describedby="help-denda_per_hari"' ?>
                    >
                </div>
                <?php if (isset($fieldErrors['denda_per_hari'])): ?>
                    <div id="err-denda_per_hari" class="invalid-feedback d-flex align-items-center gap-1">
                        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                        <span><?= aman($fieldErrors['denda_per_hari']) ?></span>
                    </div>
                <?php else: ?>
                    <div id="help-denda_per_hari" class="form-text">Tarif harian per eksemplar terlambat.</div>
                <?php endif; ?>
            </div>

            <div class="col-12 col-md-4">
                <label for="denda_rusak_persen" class="form-label">Persentase Denda Buku Rusak (%) <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input
                        type="number"
                        id="denda_rusak_persen"
                        name="denda_rusak_persen"
                        class="form-control text-mono<?= isset($fieldErrors['denda_rusak_persen']) ? ' is-invalid' : '' ?>"
                        value="<?= aman($formValues['denda_rusak_persen'] ?? '50') ?>"
                        min="0"
                        max="500"
                        step="1"
                        required
                        <?= isset($fieldErrors['denda_rusak_persen']) ? 'aria-invalid="true" aria-describedby="err-denda_rusak_persen"' : 'aria-describedby="help-denda_rusak_persen"' ?>
                    >
                    <span class="input-group-text">%</span>
                </div>
                <?php if (isset($fieldErrors['denda_rusak_persen'])): ?>
                    <div id="err-denda_rusak_persen" class="invalid-feedback d-flex align-items-center gap-1">
                        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                        <span><?= aman($fieldErrors['denda_rusak_persen']) ?></span>
                    </div>
                <?php else: ?>
                    <div id="help-denda_rusak_persen" class="form-text">Persentase dari harga buku saat buku kembali rusak.</div>
                <?php endif; ?>
            </div>

            <div class="col-12 col-md-4">
                <label for="denda_hilang_persen" class="form-label">Persentase Denda Buku Hilang (%) <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input
                        type="number"
                        id="denda_hilang_persen"
                        name="denda_hilang_persen"
                        class="form-control text-mono<?= isset($fieldErrors['denda_hilang_persen']) ? ' is-invalid' : '' ?>"
                        value="<?= aman($formValues['denda_hilang_persen'] ?? '100') ?>"
                        min="0"
                        max="500"
                        step="1"
                        required
                        <?= isset($fieldErrors['denda_hilang_persen']) ? 'aria-invalid="true" aria-describedby="err-denda_hilang_persen"' : 'aria-describedby="help-denda_hilang_persen"' ?>
                    >
                    <span class="input-group-text">%</span>
                </div>
                <?php if (isset($fieldErrors['denda_hilang_persen'])): ?>
                    <div id="err-denda_hilang_persen" class="invalid-feedback d-flex align-items-center gap-1">
                        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                        <span><?= aman($fieldErrors['denda_hilang_persen']) ?></span>
                    </div>
                <?php else: ?>
                    <div id="help-denda_hilang_persen" class="form-text">Persentase dari harga buku saat buku dinyatakan hilang.</div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span class="text-body-sm text-secondary">
            <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>
            Kredensial database dikelola melalui konfigurasi server dan tidak ditampilkan di halaman ini.
        </span>
        <div class="d-flex gap-2">
            <a href="pengaturan.php" class="btn btn-secondary">
                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                <span>Muat Ulang</span>
            </a>
            <button type="submit" class="btn btn-primary" id="btnSimpanPengaturan">
                <i class="bi bi-check-lg" aria-hidden="true"></i>
                <span>Simpan Pengaturan</span>
            </button>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('pengaturanForm');
    const btn = document.getElementById('btnSimpanPengaturan');
    if (form && btn) {
        form.addEventListener('submit', function () {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span><span>Menyimpan...</span>';
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/layout_footer.php'; ?>
