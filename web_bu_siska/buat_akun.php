<?php
require_once "koneksi.php";

$username = "petugas";
$password = "Petugas123!";
$role = "petugas";

$stmt = mysqli_prepare(
    $db,
    "SELECT id_user FROM users WHERE username = ?"
);

mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);

if (mysqli_stmt_num_rows($stmt) > 0) {
    $pesan = "Akun petugas sudah tersedia.";
} else {
    mysqli_stmt_close($stmt);

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = mysqli_prepare(
        $db,
        "INSERT INTO users (username, password, role)
         VALUES (?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "sss",
        $username,
        $hash,
        $role
    );

    mysqli_stmt_execute($stmt);
    $pesan = "Akun petugas berhasil dibuat.";
}

if (isset($stmt) && $stmt instanceof mysqli_stmt) {
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pembuatan Akun</title>
</head>
<body style="font-family:Arial;padding:40px;background:#f1f5f9">
    <h2><?= htmlspecialchars($pesan) ?></h2>
    <p>Username: petugas</p>
    <p>Password awal: Petugas123!</p>
    <a href="login.php">Ke halaman login</a>
</body>
</html>
