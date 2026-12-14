
<?php
session_start();

if (isset($_SESSION['id_user'], $_SESSION['role'])) {
    if ($_SESSION['role'] === 'petugas') {
        header("Location: petugas.php");
        exit;
    }

    if ($_SESSION['role'] === 'anggota') {
        header("Location: anggota.php");
        exit;
    }
}

header("Location: login.php");
exit;
?>
