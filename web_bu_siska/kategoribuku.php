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
$form = [
    'id' => '',
    'nama_kategori' => '',
    'jumlah_judul' => '0',
    'total_eksemplar' => '0',
];
$editMode = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($csrfToken, $token)) {
        $error = "Permintaan tidak valid. Muat ulang halaman lalu coba kembali.";
    } else {
        $action = $_POST['action'] ?? '';
        $rawId = $_POST['id'] ?? '';
        $id = filter_var($rawId, FILTER_VALIDATE_INT);

        if ($rawId !== '' && ($id === false || $id < 1)) {
            $error = "Kategori yang dipilih tidak valid.";
        } elseif ($action === 'save') {
            $namaKategori = trim($_POST['nama_kategori'] ?? '');
            $jumlahJudul = filter_var(
                $_POST['jumlah_judul'] ?? null,
                FILTER_VALIDATE_INT
            );
            $totalEksemplar = filter_var(
                $_POST['total_eksemplar'] ?? null,
                FILTER_VALIDATE_INT
            );
            $editMode = $id !== false && $id > 0;
            $form = [
                'id' => $editMode ? (string) $id : '',
                'nama_kategori' => $namaKategori,
                'jumlah_judul' => trim($_POST['jumlah_judul'] ?? ''),
                'total_eksemplar' => trim($_POST['total_eksemplar'] ?? ''),
            ];

            if ($namaKategori === '') {
                $error = "Nama kategori wajib diisi.";
            } elseif (strlen($namaKategori) > 100) {
                $error = "Nama kategori maksimal 100 karakter.";
            } elseif (
                $jumlahJudul === false ||
                $jumlahJudul < 0 ||
                $jumlahJudul > 2147483647 ||
                $totalEksemplar === false ||
                $totalEksemplar < 0 ||
                $totalEksemplar > 2147483647
            ) {
                $error = "Jumlah judul dan total eksemplar harus berupa bilangan bulat nol atau lebih.";
            } else {
                try {
                    if ($editMode) {
                        $stmt = mysqli_prepare(
                            $db,
                            "UPDATE kategori
                             SET nama_kategori = ?, jumlah_judul = ?, total_eksemplar = ?
                             WHERE id_kategori = ?"
                        );
                        mysqli_stmt_bind_param(
                            $stmt,
                            "siii",
                            $namaKategori,
                            $jumlahJudul,
                            $totalEksemplar,
                            $id
                        );
                        mysqli_stmt_execute($stmt);
                        $updated = mysqli_stmt_affected_rows($stmt);
                        mysqli_stmt_close($stmt);

                        if ($updated === 0) {
                            $stmt = mysqli_prepare(
                                $db,
                                "SELECT id_kategori FROM kategori WHERE id_kategori = ?"
                            );
                            mysqli_stmt_bind_param($stmt, "i", $id);
                            mysqli_stmt_execute($stmt);
                            $exists = mysqli_stmt_get_result($stmt);
                            $categoryExists = mysqli_num_rows($exists) > 0;
                            mysqli_stmt_close($stmt);

                            if (!$categoryExists) {
                                $error = "Kategori tidak ditemukan.";
                            } else {
                                header("Location: kategoribuku.php?status=updated");
                                exit;
                            }
                        } else {
                            header("Location: kategoribuku.php?status=updated");
                            exit;
                        }
                    } else {
                        $stmt = mysqli_prepare(
                            $db,
                            "INSERT INTO kategori (
                                nama_kategori,
                                jumlah_judul,
                                total_eksemplar
                             ) VALUES (?, ?, ?)"
                        );
                        mysqli_stmt_bind_param(
                            $stmt,
                            "sii",
                            $namaKategori,
                            $jumlahJudul,
                            $totalEksemplar
                        );
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);

                        header("Location: kategoribuku.php?status=added");
                        exit;
                    }
                } catch (mysqli_sql_exception $e) {
                    error_log($e->getMessage());
                    $error = $e->getCode() === 1062
                        ? "Nama kategori sudah digunakan."
                        : "Kategori gagal disimpan. Silakan coba kembali.";
                }
            }
        } elseif ($action === 'delete') {
            if ($id === false || $id < 1) {
                $error = "Kategori yang dipilih tidak valid.";
            } else {
                try {
                    $stmt = mysqli_prepare(
                        $db,
                        "SELECT COUNT(*) AS jumlah FROM buku WHERE id_kategori = ?"
                    );
                    mysqli_stmt_bind_param($stmt, "i", $id);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    $usage = mysqli_fetch_assoc($result);
                    mysqli_stmt_close($stmt);

                    if ((int) $usage['jumlah'] > 0) {
                        $error = "Kategori masih digunakan oleh buku. Ubah kategori buku tersebut sebelum menghapus kategori.";
                    } else {
                        $stmt = mysqli_prepare(
                            $db,
                            "DELETE FROM kategori WHERE id_kategori = ?"
                        );
                        mysqli_stmt_bind_param($stmt, "i", $id);
                        mysqli_stmt_execute($stmt);
                        $deleted = mysqli_stmt_affected_rows($stmt) > 0;
                        mysqli_stmt_close($stmt);

                        if ($deleted) {
                            header("Location: kategoribuku.php?status=deleted");
                            exit;
                        }

                        $error = "Kategori tidak ditemukan.";
                    }
                } catch (mysqli_sql_exception $e) {
                    error_log($e->getMessage());
                    $error = "Kategori gagal dihapus. Silakan coba kembali.";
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
        $error = "Kategori yang dipilih tidak valid.";
    } else {
        try {
            $stmt = mysqli_prepare(
                $db,
                "SELECT id_kategori, nama_kategori, jumlah_judul, total_eksemplar
                 FROM kategori
                 WHERE id_kategori = ?"
            );
            mysqli_stmt_bind_param($stmt, "i", $editId);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $category = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if ($category) {
                $form = [
                    'id' => (string) $category['id_kategori'],
                    'nama_kategori' => $category['nama_kategori'],
                    'jumlah_judul' => (string) $category['jumlah_judul'],
                    'total_eksemplar' => (string) $category['total_eksemplar'],
                ];
                $editMode = true;
            } else {
                $error = "Kategori tidak ditemukan.";
            }
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $error = "Kategori gagal dimuat. Silakan coba kembali.";
        }
    }
}

$statusMessages = [
    'added' => "Kategori berhasil ditambahkan.",
    'updated' => "Kategori berhasil diperbarui.",
    'deleted' => "Kategori berhasil dihapus.",
];
$statusKey = $_GET['status'] ?? '';
$status = is_string($statusKey) ? ($statusMessages[$statusKey] ?? '') : '';

try {
    $resultKategori = mysqli_query(
        $db,
        "SELECT k.id_kategori, k.nama_kategori,
                k.jumlah_judul, k.total_eksemplar,
                COUNT(b.id) AS jumlah_buku_terhubung
         FROM kategori k
         LEFT JOIN buku b ON b.id_kategori = k.id_kategori
         GROUP BY k.id_kategori, k.nama_kategori,
                  k.jumlah_judul, k.total_eksemplar
         ORDER BY k.nama_kategori ASC"
    );
    $kategoriList = mysqli_fetch_all($resultKategori, MYSQLI_ASSOC);
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $kategoriList = [];
    $error = "Daftar kategori gagal dimuat. Silakan coba kembali.";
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
<title>Kategori Buku | PustakaSiswa</title>
<style>
*{box-sizing:border-box}
body{margin:0;font-family:Arial,sans-serif;background:#f1f5f9;color:#1e293b}
header{background:#173b70;color:white;padding:20px 6%;display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap}
header h1{font-size:22px;margin:0}
nav{display:flex;gap:10px;flex-wrap:wrap}
.nav-link{color:white;text-decoration:none;padding:10px 14px;border-radius:8px;background:#ffffff20;font-weight:bold}
.container{max-width:1000px;margin:30px auto;padding:0 20px}
.panel{background:white;border:1px solid #e2e8f0;border-radius:14px;padding:24px;margin-bottom:22px;box-shadow:0 4px 15px #0f172a0b}
.panel h2{margin-top:0;color:#173b70}
label{display:block;font-weight:bold;font-size:14px;margin-bottom:7px}
input{width:100%;max-width:520px;padding:11px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:15px}
input:focus{outline:2px solid #93c5fd;border-color:#2563eb}
.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px;max-width:800px}
.form-grid input{max-width:none}
.field-help{display:block;color:#64748b;font-size:13px;margin-top:6px;line-height:1.4}
.actions{display:flex;gap:9px;align-items:center;margin-top:18px;flex-wrap:wrap}
button,.button{border:0;border-radius:8px;padding:10px 14px;font-weight:bold;text-decoration:none;cursor:pointer;font-size:14px}
.primary{background:#1d4ed8;color:white}
.secondary{background:#e2e8f0;color:#334155}
.danger{background:#fee2e2;color:#991b1b}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:540px}
th,td{text-align:left;padding:12px;border-bottom:1px solid #e2e8f0;vertical-align:middle}
th{background:#eff6ff;color:#1e40af}
.row-actions{display:flex;gap:7px;align-items:center}
.row-actions form{margin:0}
.message{padding:12px 14px;border-radius:8px;margin-bottom:18px}
.success{background:#dcfce7;color:#166534}
.error{background:#fee2e2;color:#991b1b}
.empty{color:#64748b;text-align:center;padding:24px}
footer{text-align:center;color:#64748b;padding:25px}
@media(max-width:650px){.panel{padding:17px}.container{padding:0 14px}.form-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<header>
    <h1>📚 PustakaSiswa · Kategori Buku</h1>
    <nav>
        <a class="nav-link" href="petugas.php">Dashboard Petugas</a>
        <a class="nav-link" href="buku.php">Data Buku</a>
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
        <h2><?= $editMode ? 'Ubah Kategori' : 'Tambah Kategori' ?></h2>
        <form method="POST" action="kategoribuku.php">
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h($form['id']) ?>">
            <div class="form-grid">
                <div>
                    <label for="nama_kategori">Nama kategori *</label>
                    <input id="nama_kategori" name="nama_kategori" maxlength="100" value="<?= h($form['nama_kategori']) ?>" required>
                </div>
                <div>
                    <label for="jumlah_judul">Jumlah judul *</label>
                    <input id="jumlah_judul" name="jumlah_judul" type="number" min="0" max="2147483647" step="1" value="<?= h($form['jumlah_judul']) ?>" required>
                    <small class="field-help">Isi jumlah judul buku untuk kategori ini.</small>
                </div>
                <div>
                    <label for="total_eksemplar">Total eksemplar *</label>
                    <input id="total_eksemplar" name="total_eksemplar" type="number" min="0" max="2147483647" step="1" value="<?= h($form['total_eksemplar']) ?>" required>
                    <small class="field-help">Isi jumlah seluruh salinan buku pada kategori ini.</small>
                </div>
            </div>
            <div class="actions">
                <button class="primary" type="submit"><?= $editMode ? 'Simpan Perubahan' : 'Tambah Kategori' ?></button>
                <?php if ($editMode): ?>
                    <a class="button secondary" href="kategoribuku.php">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="panel">
        <h2>Daftar Kategori</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama kategori</th>
                        <th>Jumlah judul</th>
                        <th>Total eksemplar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($kategoriList) > 0): ?>
                        <?php foreach ($kategoriList as $kategori): ?>
                            <tr>
                                <td><?= h($kategori['nama_kategori']) ?></td>
                                <td><?= (int) $kategori['jumlah_judul'] ?></td>
                                <td><?= (int) $kategori['total_eksemplar'] ?></td>
                                <td>
                                    <div class="row-actions">
                                        <a class="button secondary" href="kategoribuku.php?edit=<?= (int) $kategori['id_kategori'] ?>">Ubah</a>
                                        <?php if ((int) $kategori['jumlah_buku_terhubung'] === 0): ?>
                                            <form method="POST" action="kategoribuku.php" onsubmit="return confirm('Hapus kategori ini?')">
                                                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int) $kategori['id_kategori'] ?>">
                                                <button class="danger" type="submit">Hapus</button>
                                            </form>
                                        <?php else: ?>
                                            <span title="Pindahkan buku dari kategori ini sebelum menghapusnya">Kategori sedang digunakan</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td class="empty" colspan="4">Belum ada kategori buku.</td>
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