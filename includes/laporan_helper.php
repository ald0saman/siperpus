<?php

declare(strict_types=1);

require_once __DIR__ . '/init.php';

/**
 * Daftar nama bulan Indonesia (1-12).
 *
 * @return array<int, string>
 */
function nama_bulan_id(): array
{
    return [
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
}

/**
 * Validasi dan normalisasi parameter periode laporan (Harian / Bulanan / Tahunan).
 *
 * @param array<string, mixed> $query
 * @return array<string, mixed>
 */
function parse_laporan_params(array $query): array
{
    $jenis = (string) ($query['jenis'] ?? 'harian');
    $bulanMap = nama_bulan_id();

    $result = [
        'valid'         => true,
        'error'         => '',
        'jenis'         => in_array($jenis, ['harian', 'bulanan', 'tahunan'], true) ? $jenis : 'harian',
        'tanggal'       => date('Y-m-d'),
        'bulan'         => (int) date('n'),
        'tahun'         => (int) date('Y'),
        'start_date'    => date('Y-m-d'),
        'end_date'      => date('Y-m-d'),
        'label_periode' => '',
        'filename'      => '',
    ];

    if (!in_array($jenis, ['harian', 'bulanan', 'tahunan'], true)) {
        $result['valid'] = false;
        $result['error'] = 'Jenis laporan tidak valid. Pilih Harian, Bulanan, atau Tahunan.';
        return $result;
    }

    if ($jenis === 'harian') {
        $tanggal = trim((string) ($query['tanggal'] ?? date('Y-m-d')));
        $dt      = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
        if ($dt === false || $dt->format('Y-m-d') !== $tanggal) {
            $result['valid']   = false;
            $result['error']   = 'Periode tanggal tidak valid. Pilih rentang tanggal yang benar.';
            $result['tanggal'] = $tanggal;
            return $result;
        }

        $result['tanggal']       = $tanggal;
        $result['start_date']    = $tanggal;
        $result['end_date']      = $tanggal;
        $result['label_periode'] = format_tanggal_id($tanggal);
        $result['filename']      = 'laporan_harian_' . $tanggal . '.pdf';
        return $result;
    }

    if ($jenis === 'bulanan') {
        $bulanRaw = $query['bulan'] ?? date('n');
        $tahunRaw = $query['tahun'] ?? date('Y');
        $bulan    = filter_var($bulanRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 12]]);
        $tahun    = filter_var($tahunRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 2000, 'max_range' => 2100]]);

        if ($bulan === false || $tahun === false) {
            $result['valid'] = false;
            $result['error'] = 'Periode bulan atau tahun tidak valid.';
            return $result;
        }

        $startDate = sprintf('%04d-%02d-01', $tahun, $bulan);
        $endDate   = date('Y-m-t', (int) strtotime($startDate));

        $result['bulan']         = $bulan;
        $result['tahun']         = $tahun;
        $result['start_date']    = $startDate;
        $result['end_date']      = $endDate;
        $result['label_periode'] = $bulanMap[$bulan] . ' ' . $tahun;
        $result['filename']      = sprintf('laporan_bulanan_%04d-%02d.pdf', $tahun, $bulan);
        return $result;
    }

    // Tahunan
    $tahunRaw = $query['tahun'] ?? date('Y');
    $tahun    = filter_var($tahunRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 2000, 'max_range' => 2100]]);
    if ($tahun === false) {
        $result['valid'] = false;
        $result['error'] = 'Periode tahun tidak valid. Pilih tahun antara 2000 hingga 2100.';
        return $result;
    }

    $result['tahun']         = $tahun;
    $result['start_date']    = sprintf('%04d-01-01', $tahun);
    $result['end_date']      = sprintf('%04d-12-31', $tahun);
    $result['label_periode'] = 'Tahun ' . $tahun;
    $result['filename']      = sprintf('laporan_tahunan_%04d.pdf', $tahun);
    return $result;
}

/**
 * Ambil seluruh data agregasi laporan (KPI, rincian/rekap 12 bulan, 5 buku terpopuler).
 * Dipakai bersama oleh pratinjau web (laporan.php) dan PDF (laporan_pdf.php).
 *
 * @param array<string, mixed> $params
 * @return array<string, mixed>
 */
function fetch_laporan_data(PDO $pdo, array $params): array
{
    $jenis = (string) $params['jenis'];
    $start = (string) $params['start_date'];
    $end   = (string) $params['end_date'];

    // 1. KPI Peminjaman
    $pinjamStmt = $pdo->prepare(
        'SELECT COUNT(DISTINCT p.id) AS total_transaksi,
                COUNT(dp.id) AS total_eksemplar_pinjam
         FROM peminjaman p
         LEFT JOIN detail_peminjaman dp ON dp.peminjaman_id = p.id
         WHERE p.tanggal_pinjam BETWEEN :start AND :end'
    );
    $pinjamStmt->execute(['start' => $start, 'end' => $end]);
    $pinjamStats = $pinjamStmt->fetch() ?: [];

    // 2. KPI Pengembalian & Rincian Denda
    $kembaliStmt = $pdo->prepare(
        "SELECT COUNT(*) AS total_kembali,
                COALESCE(SUM(denda_terlambat), 0) AS denda_terlambat,
                COALESCE(SUM(CASE WHEN kondisi_kembali = 'rusak' THEN denda_kondisi ELSE 0 END), 0) AS denda_rusak,
                COALESCE(SUM(CASE WHEN kondisi_kembali = 'hilang' THEN denda_kondisi ELSE 0 END), 0) AS denda_hilang,
                COALESCE(SUM(total_denda), 0) AS total_denda
         FROM detail_peminjaman
         WHERE status = 'kembali'
           AND tanggal_kembali BETWEEN :start AND :end"
    );
    $kembaliStmt->execute(['start' => $start, 'end' => $end]);
    $kembaliStats = $kembaliStmt->fetch() ?: [];

    $kpi = [
        'total_transaksi'        => (int) ($pinjamStats['total_transaksi'] ?? 0),
        'total_eksemplar_pinjam' => (int) ($pinjamStats['total_eksemplar_pinjam'] ?? 0),
        'total_kembali'          => (int) ($kembaliStats['total_kembali'] ?? 0),
        'denda_terlambat'        => (int) ($kembaliStats['denda_terlambat'] ?? 0),
        'denda_rusak'            => (int) ($kembaliStats['denda_rusak'] ?? 0),
        'denda_hilang'           => (int) ($kembaliStats['denda_hilang'] ?? 0),
        'total_denda'            => (int) ($kembaliStats['total_denda'] ?? 0),
    ];

    $items        = [];
    $rekapBulanan = [];
    $topBuku      = [];

    // 3. Detail Item (untuk Harian & Bulanan)
    if ($jenis === 'harian' || $jenis === 'bulanan') {
        $itemStmt = $pdo->prepare(
            'SELECT p.kode_transaksi, p.tanggal_pinjam,
                    a.nomor_anggota, a.nama AS anggota_nama,
                    b.kode AS buku_kode, b.judul AS buku_judul,
                    dp.tanggal_jatuh_tempo, dp.tanggal_kembali,
                    dp.kondisi_kembali, dp.denda_terlambat, dp.denda_kondisi, dp.total_denda, dp.status
             FROM detail_peminjaman dp
             INNER JOIN peminjaman p ON p.id = dp.peminjaman_id
             INNER JOIN anggota a ON a.id = p.anggota_id
             INNER JOIN buku b ON b.id = dp.buku_id
             WHERE (p.tanggal_pinjam BETWEEN :s1 AND :e1)
                OR (dp.tanggal_kembali BETWEEN :s2 AND :e2)
             ORDER BY p.tanggal_pinjam DESC, dp.id DESC'
        );
        $itemStmt->execute([
            's1' => $start,
            'e1' => $end,
            's2' => $start,
            'e2' => $end,
        ]);
        $items = $itemStmt->fetchAll();
    }

    // 4. Rekap 12 Bulan (untuk Tahunan)
    if ($jenis === 'tahunan') {
        $bulanMap = nama_bulan_id();
        for ($m = 1; $m <= 12; $m++) {
            $rekapBulanan[$m] = [
                'bulan'           => $m,
                'nama_bulan'      => $bulanMap[$m],
                'total_transaksi' => 0,
                'eksemplar_pinjam' => 0,
                'eksemplar_kembali' => 0,
                'denda_terlambat' => 0,
                'denda_kondisi'   => 0,
                'total_denda'     => 0,
            ];
        }

        $pBulanStmt = $pdo->prepare(
            'SELECT MONTH(p.tanggal_pinjam) AS bln,
                    COUNT(DISTINCT p.id) AS total_transaksi,
                    COUNT(dp.id) AS eksemplar_pinjam
             FROM peminjaman p
             LEFT JOIN detail_peminjaman dp ON dp.peminjaman_id = p.id
             WHERE p.tanggal_pinjam BETWEEN :start AND :end
             GROUP BY bln'
        );
        $pBulanStmt->execute(['start' => $start, 'end' => $end]);
        foreach ($pBulanStmt->fetchAll() as $row) {
            $m = (int) $row['bln'];
            if (isset($rekapBulanan[$m])) {
                $rekapBulanan[$m]['total_transaksi']  = (int) $row['total_transaksi'];
                $rekapBulanan[$m]['eksemplar_pinjam'] = (int) $row['eksemplar_pinjam'];
            }
        }

        $kBulanStmt = $pdo->prepare(
            "SELECT MONTH(tanggal_kembali) AS bln,
                    COUNT(*) AS eksemplar_kembali,
                    COALESCE(SUM(denda_terlambat), 0) AS denda_terlambat,
                    COALESCE(SUM(denda_kondisi), 0) AS denda_kondisi,
                    COALESCE(SUM(total_denda), 0) AS total_denda
             FROM detail_peminjaman
             WHERE status = 'kembali'
               AND tanggal_kembali BETWEEN :start AND :end
             GROUP BY bln"
        );
        $kBulanStmt->execute(['start' => $start, 'end' => $end]);
        foreach ($kBulanStmt->fetchAll() as $row) {
            $m = (int) $row['bln'];
            if (isset($rekapBulanan[$m])) {
                $rekapBulanan[$m]['eksemplar_kembali'] = (int) $row['eksemplar_kembali'];
                $rekapBulanan[$m]['denda_terlambat']   = (int) $row['denda_terlambat'];
                $rekapBulanan[$m]['denda_kondisi']     = (int) $row['denda_kondisi'];
                $rekapBulanan[$m]['total_denda']       = (int) $row['total_denda'];
            }
        }
    }

    // 5. 5 Buku Terpopuler (untuk Bulanan & Tahunan)
    if ($jenis === 'bulanan' || $jenis === 'tahunan') {
        $topStmt = $pdo->prepare(
            'SELECT b.kode, b.judul, b.penulis, COUNT(dp.id) AS jumlah_pinjam
             FROM detail_peminjaman dp
             INNER JOIN peminjaman p ON p.id = dp.peminjaman_id
             INNER JOIN buku b ON b.id = dp.buku_id
             WHERE p.tanggal_pinjam BETWEEN :start AND :end
             GROUP BY b.id, b.kode, b.judul, b.penulis
             ORDER BY jumlah_pinjam DESC, b.judul ASC
             LIMIT 5'
        );
        $topStmt->execute(['start' => $start, 'end' => $end]);
        $topBuku = $topStmt->fetchAll();
    }

    return [
        'kpi'           => $kpi,
        'items'         => $items,
        'rekap_bulanan' => array_values($rekapBulanan),
        'top_buku'      => $topBuku,
        'has_data'      => ($kpi['total_transaksi'] > 0 || $kpi['total_kembali'] > 0),
    ];
}
