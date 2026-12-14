
<?php
session_start();
require_once "koneksi.php";

// Session guard: hanya petugas yang boleh masuk
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'petugas') {
    http_response_code(403);
    exit("Akses ditolak. Halaman khusus admin.");
}

$nama = htmlspecialchars(
    $_SESSION['username'],
    ENT_QUOTES,
    'UTF-8'
);

// Menghitung jumlah data
function hitungData($db, $sql) {
    $result = mysqli_query($db, $sql);
    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_row($result);
    return (int) ($row[0] ?? 0);
}

$totalBuku = hitungData($db, "SELECT COUNT(*) FROM buku");
$totalKategori = hitungData($db, "SELECT COUNT(*) FROM kategori");
$totalAnggota = hitungData($db, "SELECT COUNT(*) FROM anggota");
$totalPinjam = hitungData(
    $db,
    "SELECT COUNT(*) FROM peminjaman WHERE status = 'dipinjam'"
);
$totalDikembalikan = hitungData(
    $db,
    "SELECT COUNT(*) FROM peminjaman WHERE status = 'dikembalikan'"
);

// Mengambil lima buku terbaru
$bukuTerbaru = mysqli_query(
    $db,
    "SELECT b.judul, b.penulis, b.penerbit, b.tahun, b.stok,
            k.nama_kategori
     FROM buku b
     LEFT JOIN kategori k ON k.id_kategori = b.id_kategori
     ORDER BY b.id DESC
     LIMIT 5"
);

$bukuPerKategori = mysqli_query(
    $db,
    "SELECT nama_kategori, jumlah_judul, total_eksemplar
     FROM kategori
     ORDER BY nama_kategori ASC"
);
$resultTanpaKategori = mysqli_query(
    $db,
    "SELECT COUNT(*) AS jumlah_judul,
            COALESCE(SUM(stok), 0) AS jumlah_eksemplar
     FROM buku
     WHERE id_kategori IS NULL"
);
$bukuTanpaKategori = mysqli_fetch_assoc($resultTanpaKategori);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Admin | PustakaSiswa</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f7fb;
    color: #1e293b;
}

.layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */
.sidebar {
    width: 250px;
    background: #142d4e;
    color: white;
    padding: 25px 17px;
    flex-shrink: 0;
}

.brand {
    font-size: 22px;
    font-weight: bold;
    padding: 8px 10px 30px;
}

.brand span {
    color: #60a5fa;
}

.menu-title {
    color: #94a3b8;
    font-size: 11px;
    letter-spacing: 1.5px;
    padding: 10px;
}

.menu {
    display: block;
    color: #dbeafe;
    text-decoration: none;
    padding: 13px;
    margin: 5px 0;
    border-radius: 9px;
    font-size: 14px;
}

.menu:hover,
.menu.active {
    background: #2563eb;
    color: white;
}

.sidebar-bottom {
    margin-top: 35px;
    border-top: 1px solid #334968;
    padding-top: 18px;
}

/* MAIN CONTENT */
.main {
    flex: 1;
    min-width: 0;
}

.topbar {
    background: white;
    padding: 20px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    border-bottom: 1px solid #e2e8f0;
}

.topbar h2 {
    font-size: 20px;
    margin: 0;
}

.admin-info {
    font-size: 14px;
    color: #475569;
}

.content {
    padding: 30px;
}

.welcome {
    background: linear-gradient(120deg, #1d4ed8, #60a5fa);
    color: white;
    padding: 27px;
    border-radius: 16px;
    margin-bottom: 25px;
}

.welcome h1 {
    margin: 0 0 10px;
    font-size: 25px;
}

.welcome p {
    margin: 0;
    line-height: 1.6;
    color: #eff6ff;
}

/* STATISTIK */
.stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 28px;
}

.stat-card {
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 21px;
    box-shadow: 0 4px 15px #0f172a08;
}

.stat-icon {
    font-size: 28px;
}

.stat-card p {
    color: #64748b;
    font-size: 13px;
    margin: 16px 0 8px;
}

.stat-card h2 {
    margin: 0;
    font-size: 28px;
    color: #173b70;
}

/* TABEL */
.panel {
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 23px;
    overflow-x: auto;
}

.panel h3 {
    margin: 0 0 20px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 520px;
}

th, td {
    padding: 14px 12px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
    font-size: 13px;
}

th {
    background: #eff6ff;
    color: #1e40af;
}

.status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    background: #dcfce7;
    color: #166534;
    font-size: 12px;
}

.status.empty {
    background: #fee2e2;
    color: #991b1b;
}

.quick-menu {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 15px;
    margin-top: 25px;
}

.quick-card {
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 20px;
}

.quick-card h3 {
    font-size: 15px;
}

.quick-card p {
    color: #64748b;
    font-size: 13px;
    line-height: 1.5;
}

.footer {
    padding: 25px 0 5px;
    text-align: center;
    color: #94a3b8;
    font-size: 12px;
}

@media (max-width: 1000px) {
    .stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .quick-menu {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 650px) {
    .layout {
        display: block;
    }

    .sidebar {
        width: 100%;
        padding: 15px;
    }

    .brand {
        padding-bottom: 15px;
    }

    .sidebar .menu-title,
    .sidebar-bottom {
        display: none;
    }

    .sidebar nav {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
    }

    .menu {
        margin: 0;
        padding: 10px;
    }

    .topbar {
        padding: 17px;
    }

    .content {
        padding: 17px;
    }

    .stats {
        gap: 10px;
    }

    .stat-card {
        padding: 15px;
    }

    .stat-card h2 {
        font-size: 23px;
    }

    .quick-menu {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>
<div class="layout">

    <aside class="sidebar">
        <div class="brand">📚 Pustaka<span>Siswa</span></div>

        <div class="menu-title">MENU UTAMA</div>

        <nav>
            <a class="menu active" href="petugas.php">🏠 Dashboard</a>
            <a class="menu" href="dasboard.php">📊 Ringkasan</a>
            <a class="menu" href="buku.php">📖 Data Buku</a>
            <a class="menu" href="kategoribuku.php">🏷️ Kategori Buku</a>
            <a class="menu" href="dataanggota.php">👥 Data Anggota</a>
            <a class="menu" href="peminjaman.php">🔄 Peminjaman</a>
            <a class="menu" href="laporan.php">📊 Laporan</a>
        </nav>

        <div class="menu-title">AKUN</div>
        <div class="sidebar-bottom">
            <a class="menu" href="log_out.php">🚪 Logout</a>
        </div>
    </aside>

    <main class="main">
        <header class="topbar">
            <h2>Dashboard Admin</h2>
            <div class="admin-info">
                👤 <?= $nama ?> · Petugas
            </div>
        </header>

        <div class="content">

            <section class="welcome">
                <h1>Selamat datang, <?= $nama ?>! 👋</h1>
                <p>
                    Kelola data perpustakaan dengan mudah.
                    Berikut ringkasan informasi PustakaSiswa.
                </p>
            </section>

            <section class="stats">
                <div class="stat-card">
                    <div class="stat-icon">📚</div>
                    <p>Total Buku</p>
                    <h2><?= $totalBuku ?></h2>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">🏷️</div>
                    <p>Kategori Buku</p>
                    <h2><?= $totalKategori ?></h2>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <p>Total Anggota</p>
                    <h2><?= $totalAnggota ?></h2>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">🔄</div>
                    <p>Sedang Dipinjam</p>
                    <h2><?= $totalPinjam ?></h2>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">✅</div>
                    <p>Sudah Dikembalikan</p>
                    <h2><?= $totalDikembalikan ?></h2>
                </div>
            </section>

            <section class="panel">
                <h3>📖 Koleksi Buku Terbaru</h3>

                <table>
                    <thead>
                        <tr>
                            <th>Judul Buku</th>
                            <th>Kategori</th>
                            <th>Penulis</th>
                            <th>Penerbit</th>
                            <th>Tahun</th>
                            <th>Stok</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($bukuTerbaru && mysqli_num_rows($bukuTerbaru) > 0): ?>
                        <?php while ($buku = mysqli_fetch_assoc($bukuTerbaru)): ?>
                            <tr>
                                <td><?= htmlspecialchars($buku['judul']) ?></td>
                                <td><?= htmlspecialchars($buku['nama_kategori'] ?? 'Tanpa kategori') ?></td>
                                <td><?= htmlspecialchars($buku['penulis']) ?></td>
                                <td><?= htmlspecialchars($buku['penerbit'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($buku['tahun'] ?? '-') ?></td>
                                <td><?= (int)$buku['stok'] ?></td>
                                <td>
                                    <?php if ((int)$buku['stok'] > 0): ?>
                                        <span class="status">Tersedia</span>
                                    <?php else: ?>
                                        <span class="status empty">Stok habis</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">
                                Belum ada data buku di database.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </section>

            <section class="panel" style="margin-top: 25px;">
                <h3>🏷️ Pengelompokan Buku per Kategori</h3>
                <p>Jumlah judul dan eksemplar mengikuti angka yang diisi pada halaman kategori.</p>
                <table>
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th>Jumlah Judul</th>
                            <th>Total Eksemplar</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($bukuPerKategori && mysqli_num_rows($bukuPerKategori) > 0): ?>
                        <?php while ($kategori = mysqli_fetch_assoc($bukuPerKategori)): ?>
                            <tr>
                                <td><?= htmlspecialchars($kategori['nama_kategori']) ?></td>
                                <td><?= (int) $kategori['jumlah_judul'] ?></td>
                                <td><?= (int) $kategori['total_eksemplar'] ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                        <tr>
                            <td>Buku belum dikategorikan (data buku)</td>
                            <td><?= (int) $bukuTanpaKategori['jumlah_judul'] ?></td>
                            <td><?= (int) $bukuTanpaKategori['jumlah_eksemplar'] ?></td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section class="quick-menu">
                <div class="quick-card">
                    <div class="stat-icon">📘</div>
                    <h3>Manajemen Buku</h3>
                    <p>Ringkasan koleksi buku yang tersimpan di database.</p>
                </div>

                <div class="quick-card">
                    <div class="stat-icon">🧑‍🎓</div>
                    <h3>Data Anggota</h3>
                    <p>Ringkasan jumlah anggota perpustakaan.</p>
                </div>

                <div class="quick-card">
                    <div class="stat-icon">📋</div>
                    <h3>Transaksi</h3>
                    <p>Pantau jumlah peminjaman yang masih berlangsung.</p>
                </div>
            </section>

            <div class="footer">
                PustakaSiswa &copy; 2026 — Sistem Informasi Perpustakaan
            </div>

        </div>
    </main>
</div>
</body>
</html>
