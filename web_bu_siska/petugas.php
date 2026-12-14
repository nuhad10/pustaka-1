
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

$nama = htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard Petugas | PustakaSiswa</title>
<style>
*{box-sizing:border-box}
body{margin:0;font-family:Arial,sans-serif;background:#f1f5f9;color:#1e293b}
header{background:#173b70;color:white;padding:22px 6%;
display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap}
header h2{margin:0}
header p{margin:6px 0 0;color:#dbeafe}
.logout{background:#ef4444;color:white;text-decoration:none;padding:10px 16px;
border-radius:8px;font-weight:bold}
.container{max-width:1100px;margin:35px auto;padding:0 20px}
.welcome{background:linear-gradient(120deg,#1d4ed8,#3b82f6);
color:white;padding:28px;border-radius:16px;margin-bottom:25px}
.welcome h1{margin-top:0}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:18px}
.card{background:white;padding:23px;border-radius:14px;
box-shadow:0 4px 15px #0f172a0b;border:1px solid #e2e8f0}
.card-link{display:block;color:inherit;text-decoration:none;transition:transform .15s,box-shadow .15s}
.card-link:hover{transform:translateY(-3px);box-shadow:0 8px 22px #0f172a18}
.card-link:focus-visible{outline:3px solid #60a5fa;outline-offset:3px}
.card .icon{font-size:32px}
.card h3{margin:14px 0 8px}
.card p{color:#64748b;line-height:1.5}
.tag{font-size:12px;background:#dbeafe;color:#1d4ed8;
padding:5px 9px;border-radius:20px}
footer{text-align:center;color:#64748b;padding:30px}
</style>
</head>
<body>
<header>
    <div>
        <h2>📚 PustakaSiswa</h2>
        <p>Panel Petugas Perpustakaan</p>
    </div>
    <a class="logout" href="log_out.php">Logout</a>
</header>

<main class="container">
    <section class="welcome">
        <h1>Selamat datang, <?= $nama ?>!</h1>
        <p>Kelola kegiatan dan data perpustakaan sekolah melalui dashboard ini.</p>
    </section>

    <div class="grid">
        <a class="card card-link" href="buku.php">
            <div class="icon">📖</div>
            <h3>Data Buku</h3>
            <p>Menu untuk mengelola koleksi buku perpustakaan.</p>
            <span class="tag">Kelola buku</span>
        </a>
        <a class="card card-link" href="kategoribuku.php">
            <div class="icon">🏷️</div>
            <h3>Kategori Buku</h3>
            <p>Pengelompokan buku berdasarkan kategori.</p>
            <span class="tag">Kelola kategori</span>
        </a>
        <a class="card card-link" href="dataanggota.php">
            <div class="icon">👥</div>
            <h3>Data Anggota</h3>
            <p>Informasi anggota atau siswa yang terdaftar.</p>
            <span class="tag">Kelola anggota</span>
        </a>
        <a class="card card-link" href="peminjaman.php">
            <div class="icon">🔄</div>
            <h3>Peminjaman</h3>
            <p>Pencatatan peminjaman dan pengembalian buku.</p>
            <span class="tag">Kelola peminjaman</span>
        </a>
        <a class="card card-link" href="laporan.php">
            <div class="icon">📊</div>
            <h3>Laporan</h3>
            <p>Rekap aktivitas dan transaksi perpustakaan.</p>
            <span class="tag">Lihat laporan</span>
        </a>
    </div>
</main>
<footer>PustakaSiswa &copy; 2026 — Sistem Perpustakaan Sekolah</footer>
</body>
</html>
