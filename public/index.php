<?php
require __DIR__ . '/../config/database.php';

function aman(string $teks): string {
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}

$q = trim($_GET['q'] ?? '');

if ($q !== '') {
    $stmt = $pdo->prepare('SELECT id, kode, judul, penulis, penerbit, stok FROM buku WHERE judul LIKE :q ORDER BY id DESC');
    $stmt->execute(['q' => '%' . $q . '%']);
    $daftarBuku = $stmt->fetchAll();
} else {
    $daftarBuku = $pdo->query('SELECT id, kode, judul, penulis, penerbit, stok FROM buku ORDER BY id DESC')->fetchAll();
}

$status = $_GET['status'] ?? '';
$pesanStatus = match ($status) {
    'sukses'  => 'Data buku berhasil disimpan.',
    'updated' => 'Data buku berhasil diperbarui.',
    'deleted' => 'Data buku berhasil dihapus.',
    default   => '',
};
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Katalog Perpustakaan</title>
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

        form.card,
        table {
            background: white;
            padding: 15px;
            border-radius: 8px;
        }

        label {
            display: block;
            margin: 10px 0;
        }

        input {
            padding: 8px;
            width: min(100%, 360px);
            box-sizing: border-box;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        td,
        th {
            padding: 10px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        button {
            padding: 10px 14px;
            background: #0c6581;
            color: white;
            border: 0;
            border-radius: 5px;
            cursor: pointer;
        }

        .btn-edit {
            display: inline-block;
            padding: 6px 10px;
            background: #d97706;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-size: 14px;
        }

        .btn-hapus {
            padding: 6px 10px;
            background: #dc2626;
            color: white;
            border: 0;
            border-radius: 4px;
            font-size: 14px;
            cursor: pointer;
        }

        .aksi {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .aksi form {
            margin: 0;
        }

        .search-bar {
            display: flex;
            gap: 10px;
            margin: 15px 0;
            align-items: center;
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
    <h1>Sistem Perpustakaan Mini</h1>
    <nav>
        <a href="index.php">Katalog</a>
        <a href="anggota.php">Daftar Anggota</a>
        <a href="tambah_anggota.php">Tambah Anggota</a>
    </nav>

    <?php if ($pesanStatus !== ''): ?>
        <p role="status" class="status-msg"><?= aman($pesanStatus) ?></p>
    <?php endif; ?>

    <h2>Tambah Buku</h2>
    <form class="card" method="post" action="simpan_buku.php">
        <label>Kode <br><input name="kode" maxlength="20" required></label>
        <label>Judul <br><input name="judul" maxlength="150" required></label>
        <label>Penulis <br><input name="penulis" maxlength="100" required></label>
        <label>Penerbit <br><input name="penerbit" maxlength="100" required></label>
        <label>Stok <br><input type="number" name="stok" min="0" value="0" required></label>
        <button type="submit">Simpan Buku</button>
    </form>

    <h2>Katalog Buku</h2>
    <form class="search-bar" method="get" action="index.php">
        <input type="search" name="q" placeholder="Cari judul buku..." value="<?= aman($q) ?>">
        <button type="submit">Cari</button>
        <?php if ($q !== ''): ?>
            <a href="index.php">Reset</a>
        <?php endif; ?>
    </form>

    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Judul</th>
                <th>Penulis</th>
                <th>Penerbit</th>
                <th>Stok</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($daftarBuku) === 0): ?>
                <tr>
                    <td colspan="6">Data buku tidak ditemukan.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($daftarBuku as $buku): ?>
                    <tr>
                        <td><?= aman($buku['kode']) ?></td>
                        <td><?= aman($buku['judul']) ?></td>
                        <td><?= aman($buku['penulis']) ?></td>
                        <td><?= aman($buku['penerbit']) ?></td>
                        <td><?= (int) $buku['stok'] ?></td>
                        <td>
                            <div class="aksi">
                                <a class="btn-edit" href="edit_buku.php?id=<?= (int) $buku['id'] ?>">Edit</a>
                                <form method="post" action="hapus_buku.php" onsubmit="return confirm('Yakin ingin menghapus buku ini?');">
                                    <input type="hidden" name="id" value="<?= (int) $buku['id'] ?>">
                                    <button type="submit" class="btn-hapus">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>

</html>
