
<?php
require_once "koneksi.php";

$nama = "Budi Santoso";
$kelas = "X PPLG 1";
$alamat = "Depok";
$no_hp = "081234567890";
$username = "anggota";
$password = "Anggota123!";
$role = "anggota";

// Periksa username
$cek = mysqli_prepare(
    $db,
    "SELECT id_user FROM users WHERE username = ?"
);
mysqli_stmt_bind_param($cek, "s", $username);
mysqli_stmt_execute($cek);
mysqli_stmt_store_result($cek);

if (mysqli_stmt_num_rows($cek) > 0) {
    mysqli_stmt_close($cek);
    exit("Username anggota sudah digunakan.");
}
mysqli_stmt_close($cek);

$password_hash = password_hash($password, PASSWORD_DEFAULT);

try {
    mysqli_begin_transaction($db);

    // Buat akun login
    $stmt = mysqli_prepare(
        $db,
        "INSERT INTO users (username, password, role)
         VALUES (?, ?, ?)"
    );
    mysqli_stmt_bind_param(
        $stmt, "sss", $username, $password_hash, $role
    );
    mysqli_stmt_execute($stmt);

    $id_user = mysqli_insert_id($db);
    mysqli_stmt_close($stmt);

    // Simpan profil anggota
    $stmt = mysqli_prepare(
        $db,
        "INSERT INTO anggota
         (id_user, nama, kelas, alamat, no_hp)
         VALUES (?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param(
        $stmt, "issss", $id_user, $nama, $kelas, $alamat, $no_hp
    );
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    mysqli_commit($db);

    echo "Akun anggota berhasil dibuat!<br>";
    echo "Username: anggota<br>";
    echo "Password: Anggota123!<br>";
    echo '<a href="login.php">Login sekarang</a>';

} catch (Throwable $e) {
    mysqli_rollback($db);
    error_log($e->getMessage());
    echo "Gagal membuat akun. Periksa error di log PHP.";
}
?>
