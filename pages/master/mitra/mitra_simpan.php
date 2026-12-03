<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('pelanggan.kelola');
// Menyimpan atau mengubah status data pelanggan dan sales.
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['username'])) { header('Location: ../../../index.php'); exit; }
require_once __DIR__ . '/../../../koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../../transactions/sales/penjualan_schema.php';
require_once __DIR__ . '/../kode_mitra.php';
$jenis = (string) ($_POST['jenis'] ?? '');
$route = $jenis === 'sales' ? 'sales' : 'pelanggan';
$back = static function (string $message) use ($route): void { header('Location: ../../../dashboard.php?p=' . $route . '&pesan=' . rawurlencode($message)); exit; };
$role = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$role = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'][$role] ?? $role;
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($role, ['admin', 'penjual'], true)) { header('Location: ../../../dashboard.php?p=' . $route); exit; }
if (empty($_SESSION['csrf_mitra']) || !hash_equals((string) $_SESSION['csrf_mitra'], (string) ($_POST['csrf_token'] ?? ''))) $back('input');

$tables = ['pelanggan' => 't_pelanggan', 'sales' => 't_sales'];
$table = $tables[$route];
$aksi = (string) ($_POST['aksi'] ?? 'simpan');
try {
    if ($aksi === 'status') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $aktif = filter_var($_POST['aktif'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || !in_array($aktif, [0, 1], true)) $back('input');
        $stmt = mysqli_prepare($konek, "SELECT id FROM {$table} WHERE id = ? AND hapus = 0");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $record = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if (!$record) $back('not_found');
        $stmt = mysqli_prepare($konek, "UPDATE {$table} SET aktif = ? WHERE id = ? AND hapus = 0");
        mysqli_stmt_bind_param($stmt, 'ii', $aktif, $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $back('status');
    }
    if ($aksi === 'ubah') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $kontak = trim((string) ($_POST['kontak'] ?? ''));
        $alamat = trim((string) ($_POST['alamat'] ?? ''));
        if (!$id || $id < 1 || $nama === '' || mb_strlen($nama) > 150
            || mb_strlen($kontak) > 50 || mb_strlen($alamat) > 255) $back('input');
        $stmt = mysqli_prepare($konek, "SELECT id FROM {$table} WHERE id = ? AND hapus = 0");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $record = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if (!$record) $back('not_found');
        if ($route === 'pelanggan') {
            $stmt = mysqli_prepare($konek, 'UPDATE t_pelanggan SET nama = ?, kontak = ?, alamat = ? WHERE id = ? AND hapus = 0');
            mysqli_stmt_bind_param($stmt, 'sssi', $nama, $kontak, $alamat, $id);
        } else {
            $stmt = mysqli_prepare($konek, 'UPDATE t_sales SET nama = ?, kontak = ? WHERE id = ? AND hapus = 0');
            mysqli_stmt_bind_param($stmt, 'ssi', $nama, $kontak, $id);
        }
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $back('ubah');
    }

    $nama = trim((string) ($_POST['nama'] ?? ''));
    $kontak = trim((string) ($_POST['kontak'] ?? ''));
    $alamat = trim((string) ($_POST['alamat'] ?? ''));
    if ($nama === '' || mb_strlen($nama) > 150 || mb_strlen($kontak) > 50 || mb_strlen($alamat) > 255) $back('input');
    $prefix = $route === 'pelanggan' ? 'PLG' : 'SLS';
    $kodeTerkunci = false;
    kunciKodeMitra($konek, $prefix);
    $kodeTerkunci = true;
    try {
        $kode = kodeMitraBerikutnya($konek, $table, 'kode', $prefix);
        if ($route === 'pelanggan') {
            $stmt = mysqli_prepare($konek, 'INSERT INTO t_pelanggan (kode, nama, kontak, alamat) VALUES (?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'ssss', $kode, $nama, $kontak, $alamat);
        } else {
            $stmt = mysqli_prepare($konek, 'INSERT INTO t_sales (kode, nama, kontak) VALUES (?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'sss', $kode, $nama, $kontak);
        }
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } catch (Throwable $error) {
        if ($kodeTerkunci) lepasKunciKodeMitra($konek, $prefix);
        error_log('Gagal membuat data ' . $route . ': ' . $error->getMessage());
        $back('gagal');
    }
    if ($kodeTerkunci) lepasKunciKodeMitra($konek, $prefix);
    $back('simpan');
} catch (Throwable $error) {
    error_log('Gagal menyimpan master ' . $route . ': ' . $error->getMessage());
    $back('gagal');
}
