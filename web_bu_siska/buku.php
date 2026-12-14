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

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];
$error = "";
$kategoriList = [];
$kategoriIds = [];
$form = [
    'id' => '',
    'id_kategori' => '',
    'judul' => '',
    'penulis' => '',
    'penerbit' => '',
    'tahun' => '',
    'stok' => '0',
];
$editMode = false;

try {
    $resultKategori = mysqli_query(
        $db,
        "SELECT id_kategori, nama_kategori
         FROM kategori
         ORDER BY nama_kategori ASC"
    );
    $kategoriList = mysqli_fetch_all($resultKategori, MYSQLI_ASSOC);
    $kategoriIds = array_map(
        static fn($kategori) => (int) $kategori['id_kategori'],
        $kategoriList
    );
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $error = "Daftar kategori gagal dimuat. Silakan coba kembali.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($csrfToken, $token)) {
        $error = "Permintaan tidak valid. Muat ulang halaman lalu coba kembali.";
    } else {
        $action = $_POST['action'] ?? '';
        $rawId = $_POST['id'] ?? '';
        $id = filter_var($rawId, FILTER_VALIDATE_INT);
        $rawCategoryId = $_POST['id_kategori'] ?? '';
        $categoryId = $rawCategoryId === ''
            ? null
            : filter_var($rawCategoryId, FILTER_VALIDATE_INT);

        if ($action === 'save' && (
            ($rawId !== '' && ($id === false || $id < 1)) ||
            ($rawCategoryId !== '' && (
                $categoryId === false ||
                !in_array($categoryId, $kategoriIds, true)
            ))
        )) {
            $error = "Data buku yang dipilih tidak valid.";
        } elseif ($action === 'delete') {
            if ($id === false || $id < 1) {
                $error = "Data buku yang dipilih tidak valid.";
            } else {
                try {
                    $stmt = mysqli_prepare($db, "DELETE FROM buku WHERE id = ?");
                    mysqli_stmt_bind_param($stmt, "i", $id);
                    mysqli_stmt_execute($stmt);
                    $deleted = mysqli_stmt_affected_rows($stmt) > 0;
                    mysqli_stmt_close($stmt);

                    if ($deleted) {
                        header("Location: buku.php?status=deleted");
                        exit;
                    }

                    $error = "Data buku tidak ditemukan.";
                } catch (mysqli_sql_exception $e) {
                    error_log($e->getMessage());
                    $error = "Buku gagal dihapus. Periksa apakah buku sedang digunakan.";
                }
            }
        } elseif ($action === 'save') {
            $form = [
                'id' => $id === false ? '' : (string) $id,
                'id_kategori' => $categoryId === null || $categoryId === false
                    ? ''
                    : (string) $categoryId,
                'judul' => trim($_POST['judul'] ?? ''),
                'penulis' => trim($_POST['penulis'] ?? ''),
                'penerbit' => trim($_POST['penerbit'] ?? ''),
                'tahun' => trim($_POST['tahun'] ?? ''),
                'stok' => trim($_POST['stok'] ?? ''),
            ];
            $editMode = $id !== false && $id > 0;
            $stok = filter_var($form['stok'], FILTER_VALIDATE_INT);

            if ($form['judul'] === '' || $form['penulis'] === '') {
                $error = "Judul dan penulis wajib diisi.";
            } elseif (strlen($form['judul']) > 100 || strlen($form['penulis']) > 100) {
                $error = "Judul dan penulis maksimal 100 karakter.";
            } elseif (strlen($form['penerbit']) > 100) {
                $error = "Penerbit maksimal 100 karakter.";
            } elseif ($form['tahun'] !== '' && !preg_match('/^\d{4}$/', $form['tahun'])) {
                $error = "Tahun terbit harus terdiri dari 4 angka.";
            } elseif ($stok === false || $stok < 0) {
                $error = "Stok harus berupa bilangan bulat nol atau lebih.";
            } else {
                $penerbit = $form['penerbit'] === '' ? null : $form['penerbit'];
                $tahun = $form['tahun'] === '' ? null : $form['tahun'];

                try {
                    if ($editMode) {
                        $stmt = mysqli_prepare(
                            $db,
                            "SELECT id FROM buku WHERE id = ?"
                        );
                        mysqli_stmt_bind_param($stmt, "i", $id);
                        mysqli_stmt_execute($stmt);
                        $exists = mysqli_stmt_get_result($stmt);
                        $bookExists = mysqli_num_rows($exists) > 0;
                        mysqli_stmt_close($stmt);

                        if (!$bookExists) {
                            $error = "Data buku tidak ditemukan.";
                        } else {
                            $stmt = mysqli_prepare(
                                $db,
                                "UPDATE buku
                                 SET id_kategori = ?, judul = ?, penulis = ?, penerbit = ?, tahun = ?, stok = ?
                                 WHERE id = ?"
                            );
                            mysqli_stmt_bind_param(
                                $stmt,
                                "issssii",
                                $categoryId,
                                $form['judul'],
                                $form['penulis'],
                                $penerbit,
                                $tahun,
                                $stok,
                                $id
                            );
                            mysqli_stmt_execute($stmt);
                            mysqli_stmt_close($stmt);

                            header("Location: buku.php?status=updated");
                            exit;
                        }
                    } else {
                        $stmt = mysqli_prepare(
                            $db,
                            "INSERT INTO buku (id_kategori, judul, penulis, penerbit, tahun, stok)
                             VALUES (?, ?, ?, ?, ?, ?)"
                        );
                        mysqli_stmt_bind_param(
                            $stmt,
                            "issssi",
                            $categoryId,
                            $form['judul'],
                            $form['penulis'],
                            $penerbit,
                            $tahun,
                            $stok
                        );
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);

                        header("Location: buku.php?status=added");
                        exit;
                    }
                } catch (mysqli_sql_exception $e) {
                    error_log($e->getMessage());
                    $error = "Data buku gagal disimpan. Silakan coba kembali.";
                }
            }
        } else {
            $error = "Aksi yang diminta tidak dikenal.";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($editId === false || $editId < 1) {
        $error = "Data buku yang dipilih tidak valid.";
    } else {
        try {
            $stmt = mysqli_prepare(
                $db,
                "SELECT id, id_kategori, judul, penulis, penerbit, tahun, stok
                 FROM buku
                 WHERE id = ?"
            );
            mysqli_stmt_bind_param($stmt, "i", $editId);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $bukuEdit = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if ($bukuEdit) {
                $form = array_map(
                    static fn($value) => (string) ($value ?? ''),
                    $bukuEdit
                );
                $editMode = true;
            } else {
                $error = "Data buku tidak ditemukan.";
            }
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $error = "Data buku gagal dimuat. Silakan coba kembali.";
        }
    }
}

$statusMessages = [
    'added' => "Buku berhasil ditambahkan.",
    'updated' => "Data buku berhasil diperbarui.",
    'deleted' => "Buku berhasil dihapus.",
];
$statusKey = $_GET['status'] ?? '';
$status = is_string($statusKey) ? ($statusMessages[$statusKey] ?? '') : '';

try {
    $resultBuku = mysqli_query(
        $db,
        "SELECT b.id, b.judul, b.penulis, b.penerbit, b.tahun, b.stok,
                k.nama_kategori
         FROM buku b
         LEFT JOIN kategori k ON k.id_kategori = b.id_kategori
         ORDER BY k.nama_kategori IS NULL, k.nama_kategori ASC, b.judul ASC"
    );
    $bukuList = mysqli_fetch_all($resultBuku, MYSQLI_ASSOC);
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $bukuList = [];
    $error = "Daftar buku gagal dimuat. Silakan coba kembali.";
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
<title>Data Buku | PustakaSiswa</title>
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
.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}
label{display:block;font-weight:bold;font-size:14px;margin-bottom:7px}
input{width:100%;padding:11px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:15px}
select{width:100%;padding:11px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:15px;background:white}
input:focus{outline:2px solid #93c5fd;border-color:#2563eb}
.actions{display:flex;gap:9px;align-items:center;margin-top:18px;flex-wrap:wrap}
button,.button{border:0;border-radius:8px;padding:10px 14px;font-weight:bold;text-decoration:none;cursor:pointer;font-size:14px}
.primary{background:#1d4ed8;color:white}
.secondary{background:#e2e8f0;color:#334155}
.danger{background:#fee2e2;color:#991b1b}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:760px}
th,td{text-align:left;padding:12px;border-bottom:1px solid #e2e8f0;vertical-align:middle}
th{background:#eff6ff;color:#1e40af}
.row-actions{display:flex;gap:7px;align-items:center}
.row-actions form{margin:0}
.message{padding:12px 14px;border-radius:8px;margin-bottom:18px}
.success{background:#dcfce7;color:#166534}
.error{background:#fee2e2;color:#991b1b}
.empty{color:#64748b;text-align:center;padding:24px}
footer{text-align:center;color:#64748b;padding:25px}
@media(max-width:650px){.form-grid{grid-template-columns:1fr}.panel{padding:17px}.container{padding:0 14px}}
</style>
</head>
<body>
<header>
    <h1>📚 PustakaSiswa · Data Buku</h1>
    <nav>
        <a class="nav-link" href="petugas.php">Dashboard Petugas</a>
        <a class="nav-link" href="log_out.php">Logout</a>
    </nav>
</header>

<main class="container">
    <?php if ($status !== ''): ?>
        <div class="message success"><?= h($status) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="message error"><?= h($error) ?></div>
    <?php endif; ?>

    <section class="panel">
        <h2><?= $editMode ? 'Ubah Data Buku' : 'Tambah Buku' ?></h2>
        <form method="POST" action="buku.php">
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h($form['id']) ?>">
            <div class="form-grid">
                <div>
                    <label for="judul">Judul buku *</label>
                    <input id="judul" name="judul" maxlength="100" value="<?= h($form['judul']) ?>" required>
                </div>
                <div>
                    <label for="penulis">Penulis *</label>
                    <input id="penulis" name="penulis" maxlength="100" value="<?= h($form['penulis']) ?>" required>
                </div>
                <div>
                    <label for="penerbit">Penerbit</label>
                    <input id="penerbit" name="penerbit" maxlength="100" value="<?= h($form['penerbit']) ?>">
                </div>
                <div>
                    <label for="id_kategori">Kategori</label>
                    <select id="id_kategori" name="id_kategori">
                        <option value="">Tanpa kategori</option>
                        <?php foreach ($kategoriList as $kategori): ?>
                            <option value="<?= (int) $kategori['id_kategori'] ?>" <?= (string) $kategori['id_kategori'] === $form['id_kategori'] ? 'selected' : '' ?>>
                                <?= h($kategori['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="tahun">Tahun terbit</label>
                    <input id="tahun" name="tahun" type="number" min="1000" max="9999" value="<?= h($form['tahun']) ?>" placeholder="Contoh: 2024">
                </div>
                <div>
                    <label for="stok">Jumlah buku / eksemplar *</label>
                    <input id="stok" name="stok" type="number" min="0" step="1" value="<?= h($form['stok']) ?>" required>
                    <small>Masukkan total eksemplar buku yang tersedia di perpustakaan.</small>
                </div>
            </div>
            <div class="actions">
                <button class="primary" type="submit"><?= $editMode ? 'Simpan Perubahan' : 'Tambah Buku' ?></button>
                <a class="button secondary" href="kategoribuku.php">Kelola Kategori</a>
                <?php if ($editMode): ?>
                    <a class="button secondary" href="buku.php">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="panel">
        <h2>Daftar Buku</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Judul</th>
                        <th>Penulis</th>
                        <th>Penerbit</th>
                        <th>Tahun</th>
                        <th>Jumlah eksemplar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($bukuList) > 0): ?>
                        <?php foreach ($bukuList as $buku): ?>
                            <tr>
                                <td><?= h($buku['nama_kategori'] ?: 'Tanpa kategori') ?></td>
                                <td><?= h($buku['judul']) ?></td>
                                <td><?= h($buku['penulis']) ?></td>
                                <td><?= h($buku['penerbit'] ?: '-') ?></td>
                                <td><?= h($buku['tahun'] ?: '-') ?></td>
                                <td><?= (int) $buku['stok'] ?></td>
                                <td>
                                    <div class="row-actions">
                                        <a class="button secondary" href="buku.php?edit=<?= (int) $buku['id'] ?>">Ubah</a>
                                        <form method="POST" action="buku.php" onsubmit="return confirm('Hapus buku ini?')">
                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $buku['id'] ?>">
                                            <button class="danger" type="submit">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td class="empty" colspan="7">Belum ada data buku.</td>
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
