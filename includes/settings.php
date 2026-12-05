<?php

declare(strict_types=1);

require_once __DIR__ . '/init.php';

/**
 * Nilai fallback pengaturan sistem bila kunci belum tersedia di database.
 *
 * @return array<string, string>
 */
function default_settings(): array
{
    return [
        'nama_perpustakaan'    => 'Ruang Baca Program Studi Teknologi Rekayasa Perangkat Lunak UNG',
        'alamat_perpustakaan'  => 'Jl. Prof. Dr. Ing. B. J. Habibie, Tilongkabila, Bone Bolango, Gorontalo',
        'kepala_perpustakaan'  => 'Dr. Moh. Hidayat Koniyo, S.T., M.Kom.',
        'lama_pinjam_hari'     => '7',
        'max_pinjam_buku'      => '3',
        'max_perpanjangan'     => '1',
        'denda_per_hari'       => '1000',
        'denda_rusak_default'  => '25000',
        'denda_hilang_default' => '75000',
    ];
}

/**
 * Ambil seluruh pengaturan dari tabel pengaturan dengan cache per-request.
 *
 * @return array<string, string>
 */
function get_all_settings(PDO $pdo, bool $forceRefresh = false): array
{
    static $cache = null;

    if ($cache !== null && !$forceRefresh) {
        return $cache;
    }

    $settings = default_settings();

    $stmt = $pdo->query('SELECT kunci, nilai FROM pengaturan');
    $rows = $stmt->fetchAll();

    foreach ($rows as $row) {
        if (isset($row['kunci'])) {
            $settings[(string) $row['kunci']] = (string) ($row['nilai'] ?? '');
        }
    }

    $cache = $settings;
    return $cache;
}

/**
 * Ambil satu nilai pengaturan berdasarkan kunci.
 */
function get_setting(PDO $pdo, string $key, string $default = ''): string
{
    $settings = get_all_settings($pdo);
    return $settings[$key] ?? $default;
}

/**
 * Simpan beberapa kunci pengaturan secara atomik lalu segarkan cache.
 *
 * @param array<string, scalar> $data
 */
function save_settings(PDO $pdo, array $data): void
{
    if ($data === []) {
        return;
    }

    $allowedKeys = default_settings();

    $manageTransaction = !$pdo->inTransaction();
    if ($manageTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO pengaturan (kunci, nilai) VALUES (:kunci, :nilai)
             ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)'
        );

        foreach ($data as $key => $value) {
            $cleanKey = trim((string) $key);
            if ($cleanKey === '' || strlen($cleanKey) > 64 || !array_key_exists($cleanKey, $allowedKeys)) {
                throw new InvalidArgumentException('Kunci pengaturan tidak valid atau tidak diizinkan.');
            }

            $cleanValue = trim((string) $value);
            if (strlen($cleanValue) > 255) {
                throw new InvalidArgumentException('Nilai pengaturan melebihi 255 karakter.');
            }

            $stmt->execute([
                'kunci' => $cleanKey,
                'nilai' => $cleanValue,
            ]);
        }

        if ($manageTransaction) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($manageTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    // Segarkan cache per-request setelah perubahan berhasil disimpan
    get_all_settings($pdo, true);
}
