<?php
require __DIR__ . '/../config/database.php';

function aman(string $teks): string {
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $kode     = strtoupper(trim($_POST['kode'] ?? ''));
    $judul    = trim($_POST['judul'] ?? '');
    $penulis  = trim($_POST['penulis'] ?? '');
    $penerbit = trim($_POST['penerbit'] ?? '');
    $stok     = filter_var($_POST['stok'] ?? null, FILTER_VALIDATE_INT);

    if (
        $id === false || $id <= 0 ||
        $kode === '' || strlen($kode) > 20 ||
        $judul === '' || strlen($judul) > 150 ||
        $penulis === '' || strlen($penulis) > 100 ||
        $penerbit === '' || strlen($penerbit) > 100 ||
        $stok === false || $stok < 0
    ) {
        http_response_code(422);
        exit('Input tidak valid. Periksa data buku.');
    }

    try {
        $stmt = $pdo->prepare('UPDATE buku SET kode = :kode, judul = :judul, penulis = :penulis, penerbit = :penerbit, stok = :stok WHERE id = :id');
        $stmt->execute([
            'kode'     => $kode,
            'judul'    => $judul,
            'penulis'  => $penulis,
            'penerbit' => $penerbit,
            'stok'     => $stok,
            'id'       => $id,
        ]);
        header('Location: index.php?status=updated', true, 303);
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        http_response_code(500);
        exit('Gagal memperbarui data. Periksa apakah kode sudah digunakan.');
    }
}

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($id === false || $id <= 0) {
    http_response_code(400);
    exit('ID buku tidak valid.');
}

$stmt = $pdo->prepare('SELECT id, kode, judul, penulis, penerbit, stok FROM buku WHERE id = :id');
$stmt->execute(['id' => $id]);
$buku = $stmt->fetch();

if (!$buku) {
    http_response_code(404);
    exit('Data buku tidak ditemukan.');
}
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Edit Buku</title>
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

        form {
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

        button {
            padding: 10px 14px;
            background: #0c6581;
            color: white;
            border: 0;
            border-radius: 5px;
            cursor: pointer;
        }
    </style>
</head>

<body>
    <h1>Edit Buku</h1>
    <nav>
        <a href="index.php">Kembali ke Katalog</a>
    </nav>

    <form method="post" action="edit_buku.php">
        <input type="hidden" name="id" value="<?= (int) $buku['id'] ?>">
        <label>Kode <br><input name="kode" maxlength="20" value="<?= aman($buku['kode']) ?>" required></label>
        <label>Judul <br><input name="judul" maxlength="150" value="<?= aman($buku['judul']) ?>" required></label>
        <label>Penulis <br><input name="penulis" maxlength="100" value="<?= aman($buku['penulis']) ?>" required></label>
        <label>Penerbit <br><input name="penerbit" maxlength="100" value="<?= aman($buku['penerbit']) ?>" required></label>
        <label>Stok <br><input type="number" name="stok" min="0" value="<?= (int) $buku['stok'] ?>" required></label>
        <button type="submit">Simpan Perubahan</button>
    </form>
</body>

</html>
