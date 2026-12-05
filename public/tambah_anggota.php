<?php
function aman(string $teks): string {
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Tambah Anggota</title>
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
    <h1>Tambah Anggota</h1>
    <nav>
        <a href="index.php">Katalog</a>
        <a href="anggota.php">Daftar Anggota</a>
    </nav>

    <form method="post" action="simpan_anggota.php">
        <label>Nama <br><input name="nama" maxlength="100" required></label>
        <label>Email <br><input type="email" name="email" maxlength="150" required></label>
        <button type="submit">Simpan Anggota</button>
    </form>
</body>

</html>
