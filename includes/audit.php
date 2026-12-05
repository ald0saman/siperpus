<?php

declare(strict_types=1);

require_once __DIR__ . '/init.php';

/**
 * Catat aktivitas kritikal ke tabel audit_logs secara append-only.
 */
function log_audit(
    PDO $pdo,
    string $aksi,
    string $entitas,
    ?int $entitasId,
    string $detail,
    ?int $userId = null
): bool {
    if ($userId === null && isset($_SESSION['user']['id'])) {
        $userId = (int) $_SESSION['user']['id'];
    }

    $cleanAksi    = substr(strtoupper(trim($aksi)), 0, 50);
    $cleanEntitas = substr(strtolower(trim($entitas)), 0, 50);
    $cleanDetail  = trim($detail);

    if ($cleanAksi === '' || $cleanEntitas === '' || $cleanDetail === '') {
        return false;
    }

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO audit_logs (user_id, aksi, entitas, entitas_id, detail, ip_address)
             VALUES (:user_id, :aksi, :entitas, :entitas_id, :detail, :ip_address)'
        );

        return $stmt->execute([
            'user_id'    => $userId,
            'aksi'       => $cleanAksi,
            'entitas'    => $cleanEntitas,
            'entitas_id' => $entitasId,
            'detail'     => $cleanDetail,
            'ip_address' => client_ip(),
        ]);
    } catch (PDOException $e) {
        error_log('Gagal menulis audit_logs: ' . $e->getMessage());
        return false;
    }
}
