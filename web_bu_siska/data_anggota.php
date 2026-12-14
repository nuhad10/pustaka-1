<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'petugas') {
    http_response_code(403);
    exit("Akses ditolak. Halaman khusus petugas.");
}

require_once "koneksi.php";

try {
    $resultAnggota = mysqli_query(
        $db,
        "SELECT a.nama, a.kelas, a.alamat, a.no_hp, u.username
         FROM anggota a
         LEFT JOIN users u ON u.id_user = a.id_user
         ORDER BY a.nama ASC"
    );
    $anggotaList = mysqli_fetch_all($resultAnggota, MYSQLI_ASSOC);
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Data anggota gagal dimuat. Silakan coba kembali.");
}

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Data Anggota | PustakaSiswa</title>
<style>
*{box-sizing:border-box}
body{margin:0;font-family:Arial,sans-serif;background:#f1f5f9;color:#1e293b}
header{background:#173b70;color:white;padding:20px 6%;display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap}
header h1{font-size:22px;margin:0}
nav{display:flex;gap:10px;flex-wrap:wrap}
.nav-link{color:white;text-decoration:none;padding:10px 14px;border-radius:8px;background:#ffffff20;font-weight:bold}
.container{max-width:1180px;margin:30px auto;padding:0 20px}
.panel{background:white;border:1px solid #e2e8f0;border-radius:14px;padding:24px;box-shadow:0 4px 15px #0f172a0b}
.panel h2{margin-top:0;color:#173b70}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:760px}
th,td{text-align:left;padding:12px;border-bottom:1px solid #e2e8f0;vertical-align:middle}
th{background:#eff6ff;color:#1e40af}
.empty{color:#64748b;text-align:center;padding:24px}
footer{text-align:center;color:#64748b;padding:25px}
@media(max-width:650px){.panel{padding:17px}.container{padding:0 14px}}
</style>
</head>
<body>
<header>
    <h1>📚 PustakaSiswa · Data Anggota</h1>
    <nav>
        <a class="nav-link" href="petugas.php">Dashboard Petugas</a>
        <a class="nav-link" href="peminjaman.php">Peminjaman</a>
        <a class="nav-link" href="log_out.php">Logout</a>
    </nav>
</header>

<main class="container">
    <section class="panel">
        <h2>Daftar Anggota Terdaftar</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Kelas</th>
                        <th>Username</th>
                        <th>Nomor HP</th>
                        <th>Alamat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($anggotaList) > 0): ?>
                        <?php foreach ($anggotaList as $anggota): ?>
                            <tr>
                                <td><?= h($anggota['nama']) ?></td>
                                <td><?= h($anggota['kelas'] ?: '-') ?></td>
                                <td><?= h($anggota['username'] ?: 'Tidak terhubung') ?></td>
                                <td><?= h($anggota['no_hp'] ?: '-') ?></td>
                                <td><?= h($anggota['alamat'] ?: '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td class="empty" colspan="5">Belum ada anggota yang terdaftar.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<footer>PustakaSiswa &copy; 2026 — Sistem Perpustakaan Sekolah</footer>
</body>
</html>
