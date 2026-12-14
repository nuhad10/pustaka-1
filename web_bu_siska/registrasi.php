
<?php
session_start();
require_once "koneksi.php";

if (isset($_SESSION['id_user'])) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST['nama'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if (
        $nama === '' ||
        $kelas === '' ||
        $username === '' ||
        $password === '' ||
        $konfirmasi === ''
    ) {
        $error = "Semua kolom wajib diisi.";
    } elseif (strlen($username) < 4) {
        $error = "Username minimal 4 karakter.";
    } elseif (strlen($password) < 8) {
        $error = "Password minimal 8 karakter.";
    } elseif ($password !== $konfirmasi) {
        $error = "Konfirmasi password tidak cocok.";
    } else {
        try {
            mysqli_begin_transaction($db);

            // Periksa apakah username sudah digunakan
            $cek = mysqli_prepare(
                $db,
                "SELECT id_user FROM users WHERE username = ?"
            );

            mysqli_stmt_bind_param($cek, "s", $username);
            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {
                mysqli_stmt_close($cek);
                mysqli_rollback($db);
                $error = "Username sudah digunakan. Silakan pilih username lain.";
            } else {
                mysqli_stmt_close($cek);

                // Registrasi hanya untuk anggota
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $role = "anggota";

                $stmt = mysqli_prepare(
                    $db,
                    "INSERT INTO users (username, password, role)
                     VALUES (?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "sss",
                    $username,
                    $hash,
                    $role
                );

                mysqli_stmt_execute($stmt);
                $idUser = mysqli_insert_id($db);
                mysqli_stmt_close($stmt);

                // Simpan data anggota
                $stmtAnggota = mysqli_prepare(
                    $db,
                    "INSERT INTO anggota
                     (id_user, nama, kelas)
                     VALUES (?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmtAnggota,
                    "iss",
                    $idUser,
                    $nama,
                    $kelas
                );

                mysqli_stmt_execute($stmtAnggota);
                mysqli_stmt_close($stmtAnggota);

                mysqli_commit($db);

                header("Location: login.php?registrasi=berhasil");
                exit;
            }
        } catch (mysqli_sql_exception $e) {
            mysqli_rollback($db);
            error_log($e->getMessage());
            $error = "Registrasi gagal. Silakan coba kembali.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Registrasi | PustakaSiswa</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    padding: 25px 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #dbeafe, #f8fafc);
    color: #1e293b;
}

.card {
    background: white;
    width: 100%;
    max-width: 460px;
    padding: 32px;
    border-radius: 18px;
    box-shadow: 0 15px 45px #1e3a8a18;
}

.logo {
    text-align: center;
    font-size: 42px;
}

h1 {
    text-align: center;
    color: #173b70;
    margin: 10px 0;
}

.subtitle {
    text-align: center;
    color: #64748b;
    margin-bottom: 25px;
    line-height: 1.5;
}

label {
    display: block;
    font-weight: bold;
    font-size: 14px;
    margin: 15px 0 7px;
}

input {
    width: 100%;
    padding: 12px 13px;
    border: 1px solid #cbd5e1;
    border-radius: 9px;
    font-size: 15px;
}

input:focus {
    outline: 2px solid #93c5fd;
    border-color: #2563eb;
}

button {
    width: 100%;
    border: none;
    padding: 13px;
    margin-top: 22px;
    border-radius: 9px;
    color: white;
    background: #1d4ed8;
    font-weight: bold;
    font-size: 15px;
    cursor: pointer;
}

button:hover {
    background: #1e40af;
}

.error {
    padding: 12px;
    background: #fee2e2;
    color: #991b1b;
    border-radius: 8px;
    font-size: 14px;
}

.footer {
    text-align: center;
    margin-top: 22px;
    font-size: 14px;
    color: #64748b;
}

a {
    color: #1d4ed8;
    text-decoration: none;
    font-weight: bold;
}

a:hover {
    text-decoration: underline;
}
</style>
</head>

<body>
<div class="card">
    <div class="logo">📚</div>
    <h1>Buat Akun</h1>
    <p class="subtitle">
        Daftar sebagai anggota dan mulai jelajahi koleksi buku PustakaSiswa.
    </p>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="registrasi.php">
        <label for="nama">Nama lengkap</label>
        <input
            type="text"
            id="nama"
            name="nama"
            maxlength="100"
            value="<?= htmlspecialchars($_POST['nama'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label for="kelas">Kelas</label>
        <input
            type="text"
            id="kelas"
            name="kelas"
            maxlength="30"
            value="<?= htmlspecialchars($_POST['kelas'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            placeholder="Contoh: XI PPLG 1"
            required
        >

        <label for="username">Username</label>
        <input
            type="text"
            id="username"
            name="username"
            minlength="4"
            maxlength="50"
            autocomplete="username"
            value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label for="password">Password</label>
        <input
            type="password"
            id="password"
            name="password"
            minlength="8"
            autocomplete="new-password"
            required
        >

        <label for="konfirmasi">Konfirmasi password</label>
        <input
            type="password"
            id="konfirmasi"
            name="konfirmasi"
            minlength="8"
            autocomplete="new-password"
            required
        >

        <button type="submit">Daftar Sekarang</button>
    </form>

    <div class="footer">
        Sudah punya akun?
        <a href="login.php">Login di sini</a>
    </div>
</div>
</body>
</html>
