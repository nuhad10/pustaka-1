
<?php
session_start();
require_once "koneksi.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    header("Location: login.php?error=1");
    exit;
}

$stmt = mysqli_prepare(
    $db,
    "SELECT id_user, username, password, role
     FROM users
     WHERE username = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);


if (password_verify($password, $user['password'])) {
    session_regenerate_id(true);

    $_SESSION['id_user'] = $user['id_user'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];

    // Redirect sesuai role pengguna
    if ( $user['role'] === 'petugas') {
        header("Location: petugas.php");
        exit;
    } elseif ($user['role'] === 'anggota') {
        header("Location: anggota.php");
        exit;
    } else {
        session_destroy();
        header("Location: login.php?error=1");
        exit;
    }
}


$_SESSION = [];
session_destroy();

header("Location: login.php?error=1");
exit;
?>
