<?php
session_start();
require_once __DIR__ . '/koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || !is_string($_POST['usr'] ?? null)
    || !is_string($_POST['psw'] ?? null)) {
    header('Location: index.php');
    exit;
}

$username = trim($_POST['usr']);
$password = $_POST['psw'];
if ($username === '' || strlen($username) > 100 || $password === '' || strlen($password) > 72) {
    header('Location: index.php?login=gagal');
    exit;
}

try {
    $stmt = mysqli_prepare($konek, 'SELECT id, username, password, level FROM t_user WHERE username = ? AND aktif = 1 AND hapus = 0 LIMIT 1');
    mysqli_stmt_bind_param($stmt, 's', $username);
    mysqli_stmt_execute($stmt);
    $akun = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    $passwordBenar = $akun && password_verify($password, (string) $akun['password']);

    $level = strtolower(trim((string) ($akun['level'] ?? '')));
    $aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
    $role = $aliasPeran[$level] ?? $level;
    if (!$akun || !$passwordBenar || !in_array($role, ['admin', 'user', 'pembeli', 'penjual'], true)) {
        header('Location: index.php?login=gagal');
        exit;
    }

    if (password_needs_rehash((string) $akun['password'], PASSWORD_DEFAULT)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($konek, 'UPDATE t_user SET password = ? WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'si', $hash, $akun['id']);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    session_regenerate_id(true);
    $_SESSION['username'] = $akun['username'];
    $_SESSION['level'] = $akun['level'];
    $_SESSION['role'] = $role;
    header('Location: dashboard.php');
    exit;
} catch (Throwable $error) {
    error_log('Gagal memproses login: ' . $error->getMessage());
    http_response_code(500);
    exit('Login belum dapat diproses. Silakan hubungi admin.');
}
