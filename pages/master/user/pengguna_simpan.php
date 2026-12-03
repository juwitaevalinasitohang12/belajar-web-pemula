<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('pengguna');
// Membuat akun baru atau mengubah status aktifnya tanpa menghapus riwayat akun.
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['username'])) {
    header('Location: ../../../index.php');
    exit;
}
require_once __DIR__ . '/../../../koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$routes = [
    'pengguna_user' => 'user',
    'pengguna_admin' => 'admin',
    'pengguna_pembeli' => 'pembeli',
    'pengguna_penjual' => 'penjual',
];
$route = $_POST['route'] ?? '';
if (!is_string($route) || ($route !== 'pengguna' && !isset($routes[$route]))) {
    header('Location: ../../../dashboard.php?p=pengguna_user');
    exit;
}
$semuaPengguna = $route === 'pengguna';
$kembali = static function (string $pesan) use ($route): void {
    header('Location: ../../../dashboard.php?p=' . $route . '&pesan=' . rawurlencode($pesan));
    exit;
};
$role = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$role = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'][$role] ?? $role;
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $role !== 'admin') {
    header('Location: ../../../dashboard.php?p=home');
    exit;
}
$csrfInput = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_pengguna']) || !is_string($csrfInput)
    || !hash_equals((string) $_SESSION['csrf_pengguna'], $csrfInput)) {
    $kembali('input');
}

$transaksiDimulai = false;
try {
    if (($_POST['aksi'] ?? '') === 'status') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $aktif = filter_var($_POST['aktif'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1 || !in_array($aktif, [0, 1], true)) $kembali('input');

        mysqli_begin_transaction($konek);
        $transaksiDimulai = true;
        $stmt = mysqli_prepare($konek, 'SELECT username, level, aktif FROM t_user WHERE id = ? AND hapus = 0 FOR UPDATE');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $akun = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if (!$akun) {
            mysqli_rollback($konek);
            $kembali('input');
        }
        if ($aktif === 0 && $akun['username'] === ($_SESSION['username'] ?? '')) {
            mysqli_rollback($konek);
            $kembali('diri');
        }
        if ($aktif === 0 && (int) $akun['aktif'] === 1
            && in_array(strtolower((string) $akun['level']), ['admin', 'admin 1'], true)) {
            $result = mysqli_query($konek, "SELECT id FROM t_user WHERE aktif = 1 AND hapus = 0 AND level IN ('admin', 'admin 1') FOR UPDATE");
            $jumlahAdmin = mysqli_num_rows($result);
            mysqli_free_result($result);
            if ($jumlahAdmin <= 1) {
                mysqli_rollback($konek);
                $transaksiDimulai = false;
                $kembali('admin_terakhir');
            }
        }
        $stmt = mysqli_prepare($konek, 'UPDATE t_user SET aktif = ? WHERE id = ? AND hapus = 0');
        mysqli_stmt_bind_param($stmt, 'ii', $aktif, $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        mysqli_commit($konek);
        $transaksiDimulai = false;
        $kembali('status');
    }

    $usernameInput = $_POST['username'] ?? null;
    $password = $_POST['password'] ?? null;
    if (!is_string($usernameInput)
        || !preg_match('/^[A-Za-z0-9._-]{3,100}$/', trim($usernameInput))
        || !is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
        $kembali('input');
    }
    $username = trim($usernameInput);
    $stmt = mysqli_prepare($konek, 'SELECT id FROM t_user WHERE username = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 's', $username);
    mysqli_stmt_execute($stmt);
    $sudahAda = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($sudahAda) $kembali('duplikat');

    if ($semuaPengguna) {
        $level = $_POST['level'] ?? null;
        if (!is_string($level) || !in_array($level, array_values($routes), true)) $kembali('input');
    } else {
        $level = $routes[$route];
    }
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($konek, "INSERT INTO t_user (level, username, password, log, aktif, hapus) VALUES (?, ?, ?, '', 1, 0)");
    mysqli_stmt_bind_param($stmt, 'sss', $level, $username, $passwordHash);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $kembali('simpan');
} catch (Throwable $error) {
    if ($transaksiDimulai) {
        try {
            mysqli_rollback($konek);
        } catch (Throwable $rollbackError) {
            error_log('Gagal membatalkan perubahan akun: ' . $rollbackError->getMessage());
        }
    }
    error_log('Gagal menyimpan master pengguna: ' . $error->getMessage());
    $kembali('gagal');
}
