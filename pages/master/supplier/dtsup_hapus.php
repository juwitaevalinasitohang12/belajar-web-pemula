<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('supplier.kelola');
// Mengarsipkan supplier agar riwayat transaksi lama tetap utuh.
require_once __DIR__ . "/../../../koneksi.php";

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin'], true)) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Anda tidak memiliki izin untuk menghapus supplier.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=dtsup", 2000);</script>');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    header("Location: ../../../dashboard.php?p=dtsup&pesan=tidak_ada");
    exit;
}

$pesan = 'hapus_gagal';
try {
    // Gunakan soft delete karena supplier dapat direferensikan oleh faktur lama.
    $stmt = mysqli_prepare($konek, "UPDATE t_sup SET hapus = 1, status = 0 WHERE id = ? AND hapus = 0");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $pesan = mysqli_stmt_affected_rows($stmt) > 0 ? 'hapus' : 'tidak_ada';
    mysqli_stmt_close($stmt);
} catch (Throwable $error) {
    error_log('Gagal mengarsipkan supplier: ' . $error->getMessage());
}

header("Location: ../../../dashboard.php?p=dtsup&pesan=" . $pesan);
exit;
