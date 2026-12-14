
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login | PustakaSiswa</title>
<style>
*{box-sizing:border-box}
body{margin:0;font-family:Arial,sans-serif;background:#eef4ff;
display:flex;justify-content:center;align-items:center;min-height:100vh;padding:20px}
.card{background:white;width:100%;max-width:420px;padding:35px;
border-radius:18px;box-shadow:0 12px 35px #17315b20}
.logo{font-size:42px;text-align:center}
h1{text-align:center;color:#173b70;margin-bottom:8px}
.sub{text-align:center;color:#64748b;margin-bottom:28px}
label{display:block;margin:14px 0 7px;color:#334155;font-weight:bold}
input{width:100%;padding:13px;border:1px solid #cbd5e1;
border-radius:9px;font-size:15px}
input:focus{outline:2px solid #93c5fd;border-color:#2563eb}
button{width:100%;padding:13px;margin-top:22px;border:0;
border-radius:9px;background:#1d4ed8;color:white;font-size:16px;
font-weight:bold;cursor:pointer}
button:hover{background:#1e40af}
.error{padding:12px;background:#fee2e2;color:#991b1b;border-radius:8px}
.footer{text-align:center;color:#64748b;font-size:13px;margin-top:24px}
</style>
</head>
<body>
<div class="card">
    <div class="logo">📚</div>
    <h1>PustakaSiswa</h1>
    <p class="sub">Sistem Informasi Perpustakaan Sekolah</p>

    <?php if (isset($_GET['error'])): ?>
        <p class="error">Username atau password salah. Silakan coba lagi.</p>
    <?php endif; ?>

    <form action="proses_login.php" method="POST">
        <label for="username">Username</label>
        <input id="username" type="text" name="username"
               autocomplete="username" required>

        <label for="password">Password</label>
        <input id="password" type="password" name="password"
               autocomplete="current-password" required>

        <button type="submit">Masuk ke Perpustakaan</button>
    </form>

    <div class="footer">
        PustakaSiswa &copy; 2026<br>
        Membaca Hari Ini, Membangun Masa Depan
    </div>
</div>
</body>
</html>
