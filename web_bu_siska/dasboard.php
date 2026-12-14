
<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION['role'] ?? '') === 'petugas') {
    header("Location: petugas.php");
    exit;
}

if (($_SESSION['role'] ?? '') === 'anggota') {
    header("Location: anggota.php");
    exit;
}

$_SESSION = [];
session_destroy();

header("Location: login.php?error=1");
exit;
?>
