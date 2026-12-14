
<?php
$host = "localhost";
$user = "root";
$password = "";
$database = "perpustakaan";

$db = mysqli_connect($host, $user, $password, $database);

if (!$db) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>
