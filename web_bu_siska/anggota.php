
<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'anggota') {
    http_response_code(403);
    exit("Akses ditolak. Halaman khusus anggota.");
}

$nama = htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8');
require_once "koneksi.php";

$error = "";
$statusMessages = [
    'borrowed' => "Peminjaman berhasil dicatat. Silakan hubungi petugas untuk informasi pengembalian.",
];
$statusKey = $_GET['status'] ?? '';
$status = is_string($statusKey) ? ($statusMessages[$statusKey] ?? '') : '';

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
$anggotaId = null;
$anggota = null;
$today = date('Y-m-d');
$formPeminjaman = [
    'nama' => '',
    'kelas' => '',
    'no_hp' => '',
    'tgl_pinjam' => $today,
    'tgl_jatuh_tempo' => date('Y-m-d', strtotime('+7 days')),
];

function isValidLoanDate($date)
{
    return is_string($date)
        && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1
        && checkdate(
            (int) substr($date, 5, 2),
            (int) substr($date, 8, 2),
            (int) substr($date, 0, 4)
        );
}

try {
    $stmt = mysqli_prepare(
        $db,
        "SELECT id, nama, kelas, no_hp
         FROM anggota
         WHERE id_user = ?
         LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['id_user']);
    mysqli_stmt_execute($stmt);
    $anggota = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($anggota) {
        $anggotaId = (int) $anggota['id'];
        $nama = htmlspecialchars($anggota['nama'], ENT_QUOTES, 'UTF-8');
        $formPeminjaman = [
            'nama' => $anggota['nama'],
            'kelas' => (string) ($anggota['kelas'] ?? ''),
            'no_hp' => (string) ($anggota['no_hp'] ?? ''),
            'tgl_pinjam' => $today,
            'tgl_jatuh_tempo' => date('Y-m-d', strtotime('+7 days')),
        ];
    }
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $error = "Data anggota gagal dimuat. Silakan coba kembali.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    $token = $_POST['csrf_token'] ?? '';
    $bukuId = filter_var($_POST['id_buku'] ?? null, FILTER_VALIDATE_INT);
    $rawNama = $_POST['nama'] ?? '';
    $rawKelas = $_POST['kelas'] ?? '';
    $rawNoHp = $_POST['no_hp'] ?? '';
    $rawTanggalPinjam = $_POST['tgl_pinjam'] ?? '';
    $rawTanggalJatuhTempo = $_POST['tgl_jatuh_tempo'] ?? '';
    $namaPinjam = is_string($rawNama) ? trim($rawNama) : '';
    $kelasPinjam = is_string($rawKelas) ? trim($rawKelas) : '';
    $noHpPinjam = is_string($rawNoHp) ? trim($rawNoHp) : '';
    $tanggalPinjam = is_string($rawTanggalPinjam) ? $rawTanggalPinjam : '';
    $tanggalJatuhTempo = is_string($rawTanggalJatuhTempo) ? $rawTanggalJatuhTempo : '';
    $formPeminjaman = [
        'nama' => $namaPinjam,
        'kelas' => $kelasPinjam,
        'no_hp' => $noHpPinjam,
        'tgl_pinjam' => $tanggalPinjam,
        'tgl_jatuh_tempo' => $tanggalJatuhTempo,
    ];

    if (!is_string($token) || !hash_equals($csrfToken, $token)) {
        $error = "Permintaan tidak valid. Muat ulang halaman lalu coba kembali.";
    } elseif ($anggotaId === null) {
        $error = "Akun ini belum terhubung dengan data anggota. Hubungi petugas perpustakaan.";
    } elseif (($_POST['action'] ?? '') !== 'pinjam' || $bukuId === false || $bukuId < 1) {
        $error = "Pilih buku yang valid untuk dipinjam.";
    } elseif ($namaPinjam === '' || $kelasPinjam === '' || $noHpPinjam === '') {
        $error = "Nama, kelas, dan nomor HP wajib diisi untuk meminjam buku.";
    } elseif (strlen($namaPinjam) > 100 || strlen($kelasPinjam) > 50 || strlen($noHpPinjam) > 15) {
        $error = "Nama maksimal 100 karakter, kelas 50 karakter, dan nomor HP 15 karakter.";
    } elseif (!isValidLoanDate($tanggalPinjam) || !isValidLoanDate($tanggalJatuhTempo)) {
        $error = "Tanggal peminjaman dan rencana pengembalian wajib diisi dengan tanggal yang benar.";
    } elseif ($tanggalJatuhTempo < $tanggalPinjam) {
        $error = "Tanggal rencana pengembalian tidak boleh lebih awal dari tanggal peminjaman.";
    } else {
        try {
            mysqli_begin_transaction($db);

            $stmt = mysqli_prepare(
                $db,
                "SELECT stok FROM buku WHERE id = ? FOR UPDATE"
            );
            mysqli_stmt_bind_param($stmt, "i", $bukuId);
            mysqli_stmt_execute($stmt);
            $book = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if (!$book) {
                mysqli_rollback($db);
                $error = "Buku tidak ditemukan.";
            } elseif ((int) $book['stok'] < 1) {
                mysqli_rollback($db);
                $error = "Stok buku habis dan tidak dapat dipinjam.";
            } else {
                $userId = (int) $_SESSION['id_user'];
                $stmt = mysqli_prepare(
                    $db,
                    "UPDATE anggota
                     SET nama = ?, kelas = ?, no_hp = ?
                     WHERE id = ? AND id_user = ?"
                );
                mysqli_stmt_bind_param(
                    $stmt,
                    "sssii",
                    $namaPinjam,
                    $kelasPinjam,
                    $noHpPinjam,
                    $anggotaId,
                    $userId
                );
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                $stmt = mysqli_prepare(
                    $db,
                    "UPDATE buku SET stok = stok - 1
                     WHERE id = ? AND stok > 0"
                );
                mysqli_stmt_bind_param($stmt, "i", $bukuId);
                mysqli_stmt_execute($stmt);
                $stockUpdated = mysqli_stmt_affected_rows($stmt) > 0;
                mysqli_stmt_close($stmt);

                if (!$stockUpdated) {
                    mysqli_rollback($db);
                    $error = "Stok buku habis dan tidak dapat dipinjam.";
                } else {
                    $stmt = mysqli_prepare(
                        $db,
                        "INSERT INTO peminjaman
                         (id_buku, id_anggota, tgl_pinjam, tgl_jatuh_tempo, status)
                         VALUES (?, ?, ?, ?, 'dipinjam')"
                    );
                    mysqli_stmt_bind_param(
                        $stmt,
                        "iiss",
                        $bukuId,
                        $anggotaId,
                        $tanggalPinjam,
                        $tanggalJatuhTempo
                    );
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);

                    mysqli_commit($db);
                    header("Location: anggota.php?status=borrowed");
                    exit;
                }
            }
        } catch (mysqli_sql_exception $e) {
            mysqli_rollback($db);
            error_log($e->getMessage());
            $error = "Peminjaman gagal dicatat. Silakan coba kembali.";
        }
    }
}

try {
    $query_buku = mysqli_query(
        $db,
        "SELECT b.id, b.judul, b.penulis, b.penerbit, b.tahun, b.stok,
                k.nama_kategori
         FROM buku b
         LEFT JOIN kategori k ON k.id_kategori = b.id_kategori
         ORDER BY k.nama_kategori IS NULL, k.nama_kategori ASC, b.judul ASC"
    );
    $bukuList = mysqli_fetch_all($query_buku, MYSQLI_ASSOC);

    $riwayat = [];
    if ($anggotaId !== null) {
        $stmt = mysqli_prepare(
            $db,
            "SELECT p.id, p.tgl_pinjam, p.tgl_jatuh_tempo, p.tgl_kembali,
                    p.status, b.judul
             FROM peminjaman p
             INNER JOIN buku b ON b.id = p.id_buku
             WHERE p.id_anggota = ?
             ORDER BY p.id DESC"
        );
        mysqli_stmt_bind_param($stmt, "i", $anggotaId);
        mysqli_stmt_execute($stmt);
        $riwayat = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
        mysqli_stmt_close($stmt);
    }
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $bukuList = [];
    $riwayat = [];
    $error = "Katalog atau riwayat peminjaman gagal dimuat. Silakan coba kembali.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard Anggota | PustakaSiswa</title>
<style>
*{box-sizing:border-box}
body{margin:0;font-family:Arial,sans-serif;background:#f1f5f9;color:#1e293b}
header{background:#173b70;color:white;padding:22px 6%;
display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap}
header h2{margin:0}
header p{margin:6px 0 0;color:#dbeafe}
.logout{background:#ef4444;color:white;text-decoration:none;padding:10px 16px;border-radius:8px}
.container{max-width:1100px;margin:35px auto;padding:0 20px}
.hero{padding:28px;border-radius:16px;background:linear-gradient(120deg,#1d4ed8,#60a5fa);color:white}
.hero h1{margin-top:0}
.section{background:white;padding:24px;border-radius:14px;margin-top:25px;
box-shadow:0 4px 15px #0f172a0b;overflow-x:auto}
.message{padding:12px 14px;border-radius:8px;margin-top:18px}
.success{background:#dcfce7;color:#166534}
.error{background:#fee2e2;color:#991b1b}
.borrow-button{border:0;border-radius:7px;padding:8px 11px;background:#1d4ed8;color:white;font-weight:bold;cursor:pointer}
.borrow-button:disabled{background:#cbd5e1;color:#475569;cursor:not-allowed}
.loan-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px;max-width:780px}
.loan-form label{display:block;font-weight:bold;font-size:14px;margin-bottom:7px}
.loan-form input,.loan-form select{width:100%;padding:11px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:15px;background:white}
.loan-form input:focus,.loan-form select:focus{outline:2px solid #93c5fd;border-color:#2563eb}
.loan-form .full{grid-column:1/-1}
.loan-form button{border:0;border-radius:8px;padding:11px 15px;background:#1d4ed8;color:white;font-weight:bold;cursor:pointer}
.badge{display:inline-block;padding:5px 9px;border-radius:20px;font-size:12px;font-weight:bold}
.borrowed{background:#fef3c7;color:#92400e}
.returned{background:#dcfce7;color:#166534}
.helper{color:#64748b;font-size:14px;line-height:1.5}
table{width:100%;border-collapse:collapse;margin-top:15px}
th,td{text-align:left;padding:13px;border-bottom:1px solid #e2e8f0}
th{background:#eff6ff;color:#1e40af}
.available{color:#15803d;font-weight:bold}
.empty{color:#64748b}
footer{text-align:center;padding:30px;color:#64748b}
</style>
</head>
<body>
<header>
    <div>
        <h2>📚 PustakaSiswa</h2>
        <p>Area Anggota Perpustakaan</p>
    </div>
    <a class="logout" href="log_out.php">Logout</a>
</header>

<main class="container">
    <section class="hero">
        <h1>Halo, <?= $nama ?>!</h1>
        <p>Temukan buku, ajukan peminjaman, dan lihat riwayatmu.</p>
    </section>

    <?php if ($status !== ''): ?>
        <div class="message success"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="message error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($anggotaId === null && $error === ''): ?>
        <div class="message error">Akun ini belum terhubung dengan data anggota. Hubungi petugas perpustakaan agar dapat meminjam buku.</div>
    <?php endif; ?>

    <section class="section">
        <h2>📝 Formulir Peminjaman</h2>
        <p class="helper">Lengkapi identitas dan tanggal peminjaman serta rencana pengembalian. Rencana pengembalian bukan tanggal buku benar-benar diterima kembali oleh petugas.</p>
        <?php if ($anggotaId !== null && count($bukuList) > 0): ?>
            <form class="loan-form" method="POST" action="anggota.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="pinjam">
                <div>
                    <label for="nama">Nama lengkap *</label>
                    <input id="nama" name="nama" maxlength="100" value="<?= htmlspecialchars($formPeminjaman['nama'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div>
                    <label for="kelas">Kelas *</label>
                    <input id="kelas" name="kelas" maxlength="50" value="<?= htmlspecialchars($formPeminjaman['kelas'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div>
                    <label for="no_hp">Nomor HP *</label>
                    <input id="no_hp" name="no_hp" type="tel" maxlength="15" value="<?= htmlspecialchars($formPeminjaman['no_hp'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div>
                    <label for="id_buku">Pilih buku *</label>
                    <select id="id_buku" name="id_buku" required>
                        <option value="">Pilih buku yang tersedia</option>
                        <?php foreach ($bukuList as $buku): ?>
                            <?php if ((int) $buku['stok'] > 0): ?>
                                <option value="<?= (int) $buku['id'] ?>">
                                    <?= htmlspecialchars($buku['judul'], ENT_QUOTES, 'UTF-8') ?> — stok <?= (int) $buku['stok'] ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="tgl_pinjam">Tanggal peminjaman *</label>
                    <input id="tgl_pinjam" name="tgl_pinjam" type="date" value="<?= htmlspecialchars($formPeminjaman['tgl_pinjam'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div>
                    <label for="tgl_jatuh_tempo">Rencana tanggal pengembalian *</label>
                    <input id="tgl_jatuh_tempo" name="tgl_jatuh_tempo" type="date" min="<?= htmlspecialchars($formPeminjaman['tgl_pinjam'], ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($formPeminjaman['tgl_jatuh_tempo'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="full">
                    <button type="submit">Pinjam Buku</button>
                </div>
            </form>
        <?php elseif ($anggotaId !== null): ?>
            <p class="helper">Saat ini tidak ada buku dengan stok tersedia untuk dipinjam.</p>
        <?php else: ?>
            <p class="helper">Akun Anda belum terhubung ke data anggota. Silakan hubungi petugas perpustakaan.</p>
        <?php endif; ?>
    </section>

    <section class="section">
        <h2>📖 Katalog Buku</h2>
        <p class="helper">Daftar koleksi dan jumlah buku yang tersedia. Pengembalian dicatat oleh petugas perpustakaan.</p>

        <table>
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th>Judul Buku</th>
                    <th>Penulis</th>
                    <th>Penerbit</th>
                    <th>Tahun</th>
                    <th>Jumlah tersedia</th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($bukuList) > 0): ?>
                <?php foreach ($bukuList as $buku): ?>
                <tr>
                    <td><?= htmlspecialchars($buku['nama_kategori'] ?? 'Tanpa kategori', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($buku['judul'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($buku['penulis'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($buku['penerbit'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($buku['tahun'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="<?= $buku['stok'] > 0 ? 'available' : '' ?>">
                        <?= (int)$buku['stok'] > 0
                            ? 'Tersedia (' . (int)$buku['stok'] . ')'
                            : 'Stok habis' ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="empty">
                        Belum ada data buku. Silakan cek kembali nanti.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </section>

    <section class="section">
        <h2>🔄 Riwayat Peminjaman Saya</h2>
        <div style="overflow-x:auto">
            <table>
                <thead>
                    <tr>
                        <th>Judul Buku</th>
                        <th>Tanggal Pinjam</th>
                        <th>Rencana Kembali</th>
                        <th>Tanggal Kembali</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($riwayat) > 0): ?>
                        <?php foreach ($riwayat as $transaksi): ?>
                            <tr>
                                <td><?= htmlspecialchars($transaksi['judul'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($transaksi['tgl_pinjam'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($transaksi['tgl_jatuh_tempo'] ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($transaksi['tgl_kembali'] ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <?php if ($transaksi['status'] === 'dipinjam'): ?>
                                        <span class="badge borrowed">Dipinjam — hubungi petugas saat mengembalikan</span>
                                    <?php else: ?>
                                        <span class="badge returned">Dikembalikan</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty">Belum ada riwayat peminjaman.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<footer>PustakaSiswa &copy; 2026 — Selamat Membaca!</footer>
<script>
const tanggalPinjam = document.getElementById('tgl_pinjam');
const tanggalJatuhTempo = document.getElementById('tgl_jatuh_tempo');

if (tanggalPinjam && tanggalJatuhTempo) {
    tanggalPinjam.addEventListener('change', () => {
        tanggalJatuhTempo.min = tanggalPinjam.value;
        if (tanggalJatuhTempo.value < tanggalPinjam.value) {
            tanggalJatuhTempo.value = tanggalPinjam.value;
        }
    });
}
</script>
</body>
</html>
