<?php
require __DIR__ . '/../config/database.php';

function aman(string $teks): string {
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}

$anggota = $pdo->query('SELECT nama, email FROM anggota ORDER BY id DESC')->fetchAll();
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Anggota Perpustakaan</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1000px;
            margin: 30px auto;
            padding: 0 16px;
            background: #f4f8fc;
        }

        nav {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }

        ul {
            background: white;
            padding: 20px 35px;
            border-radius: 8px;
        }

        li {
            margin: 8px 0;
        }

        .status-msg {
            padding: 10px 14px;
            background: #dcfce7;
            color: #166534;
            border-radius: 6px;
        }
    </style>
</head>

<body>
    <h1>Daftar Anggota</h1>
    <nav>
        <a href="index.php">Kembali ke Katalog</a>
        <a href="tambah_anggota.php">Tambah Anggota</a>
    </nav>

    <?php if (($_GET['status'] ?? '') === 'sukses'): ?>
        <p role="status" class="status-msg">Data anggota berhasil disimpan.</p>
    <?php endif; ?>

    <?php if (count($anggota) === 0): ?>
        <p>Belum ada data anggota.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($anggota as $item): ?>
                <li><?= aman($item['nama']) ?> - <?= aman($item['email']) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</body>

</html>
