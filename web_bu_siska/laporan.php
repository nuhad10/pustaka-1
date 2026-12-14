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

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$today = date('Y-m-d');
$firstDayOfMonth = date('Y-m-01');
$tanggalMulai = $_GET['mulai'] ?? $firstDayOfMonth;
$tanggalSelesai = $_GET['selesai'] ?? $today;
$error = "";
$reportReady = true;

$validStart = is_string($tanggalMulai)
    && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMulai)
    && checkdate(
        (int) substr($tanggalMulai, 5, 2),
        (int) substr($tanggalMulai, 8, 2),
        (int) substr($tanggalMulai, 0, 4)
    );
$validEnd = is_string($tanggalSelesai)
    && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalSelesai)
    && checkdate(
        (int) substr($tanggalSelesai, 5, 2),
        (int) substr($tanggalSelesai, 8, 2),
        (int) substr($tanggalSelesai, 0, 4)
    );

if (!$validStart || !$validEnd) {
    $error = "Rentang tanggal tidak valid. Pilih tanggal yang benar.";
    $tanggalMulai = $firstDayOfMonth;
    $tanggalSelesai = $today;
} elseif ($tanggalMulai > $tanggalSelesai) {
    $error = "Tanggal mulai tidak boleh melewati tanggal selesai.";
    $tanggalMulai = $firstDayOfMonth;
    $tanggalSelesai = $today;
}

try {
    $stmt = mysqli_prepare(
        $db,
        "SELECT
            SUM(CASE WHEN tgl_pinjam BETWEEN ? AND ? THEN 1 ELSE 0 END) AS peminjaman_periode,
            SUM(CASE WHEN tgl_kembali BETWEEN ? AND ? THEN 1 ELSE 0 END) AS pengembalian_periode,
            SUM(CASE WHEN status = 'dipinjam' THEN 1 ELSE 0 END) AS masih_dipinjam
         FROM peminjaman"
    );
    mysqli_stmt_bind_param(
        $stmt,
        "ssss",
        $tanggalMulai,
        $tanggalSelesai,
        $tanggalMulai,
        $tanggalSelesai
    );
    mysqli_stmt_execute($stmt);
    $ringkasan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare(
        $db,
        "SELECT b.judul, COUNT(p.id) AS jumlah_dipinjam
         FROM peminjaman p
         INNER JOIN buku b ON b.id = p.id_buku
         WHERE p.tgl_pinjam BETWEEN ? AND ?
         GROUP BY b.id, b.judul
         ORDER BY jumlah_dipinjam DESC, b.judul ASC
         LIMIT 5"
    );
    mysqli_stmt_bind_param($stmt, "ss", $tanggalMulai, $tanggalSelesai);
    mysqli_stmt_execute($stmt);
    $bukuTerpopuler = mysqli_fetch_all(
        mysqli_stmt_get_result($stmt),
        MYSQLI_ASSOC
    );
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare(
        $db,
        "SELECT p.id, p.tgl_pinjam, p.tgl_jatuh_tempo, p.tgl_kembali, p.status,
                a.nama, a.kelas, b.judul
         FROM peminjaman p
         INNER JOIN anggota a ON a.id = p.id_anggota
         INNER JOIN buku b ON b.id = p.id_buku
         WHERE (p.tgl_pinjam BETWEEN ? AND ?)
            OR (p.tgl_kembali BETWEEN ? AND ?)
         ORDER BY p.tgl_pinjam DESC, p.id DESC"
    );
    mysqli_stmt_bind_param(
        $stmt,
        "ssss",
        $tanggalMulai,
        $tanggalSelesai,
        $tanggalMulai,
        $tanggalSelesai
    );
    mysqli_stmt_execute($stmt);
    $transaksi = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $ringkasan = [
        'peminjaman_periode' => 0,
        'pengembalian_periode' => 0,
        'masih_dipinjam' => 0,
    ];
    $bukuTerpopuler = [];
    $transaksi = [];
    $reportReady = false;
    $error = "Laporan gagal dimuat. Silakan coba kembali.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Laporan Perpustakaan | PustakaSiswa</title>
<style>
*{box-sizing:border-box}
body{margin:0;font-family:Arial,sans-serif;background:#f1f5f9;color:#1e293b}
header{background:#173b70;color:white;padding:20px 6%;display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap}
header h1{font-size:22px;margin:0}
nav{display:flex;gap:10px;flex-wrap:wrap}
.nav-link{color:white;text-decoration:none;padding:10px 14px;border-radius:8px;background:#ffffff20;font-weight:bold}
.container{max-width:1180px;margin:30px auto;padding:0 20px}
.panel{background:white;border:1px solid #e2e8f0;border-radius:14px;padding:24px;margin-bottom:22px;box-shadow:0 4px 15px #0f172a0b}
.panel h2{margin-top:0;color:#173b70}
.filters{display:flex;align-items:end;gap:15px;flex-wrap:wrap}
label{display:block;font-weight:bold;font-size:14px;margin-bottom:7px}
input{padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:15px}
input:focus{outline:2px solid #93c5fd;border-color:#2563eb}
button{border:0;border-radius:8px;padding:11px 16px;font-weight:bold;cursor:pointer;font-size:14px;background:#1d4ed8;color:white}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:16px;margin-bottom:22px}
.stat{background:white;border:1px solid #e2e8f0;border-radius:14px;padding:21px;box-shadow:0 4px 15px #0f172a0b}
.stat p{margin:0 0 10px;color:#64748b;font-size:14px}
.stat strong{font-size:30px;color:#173b70}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:650px}
th,td{text-align:left;padding:12px;border-bottom:1px solid #e2e8f0;vertical-align:middle}
th{background:#eff6ff;color:#1e40af}
.message{padding:12px 14px;border-radius:8px;margin-bottom:18px}
.error{background:#fee2e2;color:#991b1b}
.badge{display:inline-block;padding:5px 9px;border-radius:20px;font-size:12px;font-weight:bold}
.borrowed{background:#fef3c7;color:#92400e}
.returned{background:#dcfce7;color:#166534}
.empty{color:#64748b;text-align:center;padding:24px}
footer{text-align:center;color:#64748b;padding:25px}
@media(max-width:650px){.panel{padding:17px}.container{padding:0 14px}.filters{align-items:stretch;flex-direction:column}.filters input,.filters button{width:100%}}
</style>
</head>
<body>
<header>
    <h1>📚 PustakaSiswa · Laporan</h1>
    <nav>
        <a class="nav-link" href="petugas.php">Dashboard Petugas</a>
        <a class="nav-link" href="peminjaman.php">Peminjaman</a>
        <a class="nav-link" href="log_out.php">Logout</a>
    </nav>
</header>

<main class="container">
    <?php if ($error !== ''): ?>
        <div class="message error"><?= h($error) ?></div>
    <?php endif; ?>

    <section class="panel">
        <h2>Filter Periode Laporan</h2>
        <form class="filters" method="GET" action="laporan.php">
            <div>
                <label for="mulai">Tanggal mulai</label>
                <input id="mulai" name="mulai" type="date" value="<?= h($tanggalMulai) ?>" required>
            </div>
            <div>
                <label for="selesai">Tanggal selesai</label>
                <input id="selesai" name="selesai" type="date" value="<?= h($tanggalSelesai) ?>" required>
            </div>
            <button type="submit">Tampilkan Laporan</button>
        </form>
    </section>

    <section class="stats">
        <article class="stat">
            <p>Peminjaman pada periode</p>
            <strong><?= $reportReady ? (int) ($ringkasan['peminjaman_periode'] ?? 0) : '-' ?></strong>
        </article>
        <article class="stat">
            <p>Pengembalian pada periode</p>
            <strong><?= $reportReady ? (int) ($ringkasan['pengembalian_periode'] ?? 0) : '-' ?></strong>
        </article>
        <article class="stat">
            <p>Sedang dipinjam saat ini</p>
            <strong><?= $reportReady ? (int) ($ringkasan['masih_dipinjam'] ?? 0) : '-' ?></strong>
        </article>
    </section>

    <section class="panel">
        <h2>📚 Buku Paling Sering Dipinjam</h2>
        <p>Diurutkan dari jumlah transaksi peminjaman pada periode yang dipilih.</p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Judul Buku</th>
                        <th>Jumlah Dipinjam</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($bukuTerpopuler) > 0): ?>
                        <?php foreach ($bukuTerpopuler as $buku): ?>
                            <tr>
                                <td><?= h($buku['judul']) ?></td>
                                <td><?= (int) $buku['jumlah_dipinjam'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php elseif ($reportReady): ?>
                        <tr><td class="empty" colspan="2">Belum ada peminjaman buku pada periode ini.</td></tr>
                    <?php else: ?>
                        <tr><td class="empty" colspan="2">Data laporan tidak tersedia.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <h2>🧾 Riwayat Aktivitas Transaksi</h2>
        <p>Menampilkan peminjaman atau pengembalian yang terjadi dalam periode yang dipilih.</p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Anggota</th>
                        <th>Kelas</th>
                        <th>Buku</th>
                        <th>Tanggal Pinjam</th>
                        <th>Rencana Kembali</th>
                        <th>Tanggal Kembali</th>
                        <th>Status Saat Ini</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($transaksi) > 0): ?>
                        <?php foreach ($transaksi as $item): ?>
                            <tr>
                                <td><?= h($item['nama']) ?></td>
                                <td><?= h($item['kelas'] ?: '-') ?></td>
                                <td><?= h($item['judul']) ?></td>
                                <td><?= h($item['tgl_pinjam']) ?></td>
                                <td><?= h($item['tgl_jatuh_tempo'] ?: '-') ?></td>
                                <td><?= h($item['tgl_kembali'] ?: '-') ?></td>
                                <td>
                                    <?php if ($item['status'] === 'dipinjam'): ?>
                                        <span class="badge borrowed">Dipinjam</span>
                                    <?php else: ?>
                                        <span class="badge returned">Dikembalikan</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php elseif ($reportReady): ?>
                        <tr><td class="empty" colspan="7">Tidak ada aktivitas pada periode ini.</td></tr>
                    <?php else: ?>
                        <tr><td class="empty" colspan="7">Data laporan tidak tersedia.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<footer>PustakaSiswa &copy; 2026 — Sistem Perpustakaan Sekolah</footer>
</body>
</html>