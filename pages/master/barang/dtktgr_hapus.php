<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('kategori.kelola');
// Menghapus kategori berdasarkan ID, kemudian kembali ke daftar kategori.
require_once __DIR__ . "/../../../koneksi.php";

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin'], true)) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Anda tidak memiliki izin untuk menghapus kategori.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=dtktgr", 2000);</script>');
}

// Ambil ID kategori yang akan dihapus.
$id = (int) ($_GET['id'] ?? 0);

// Hapus kategori berdasarkan ID.
$stmt = mysqli_prepare($konek, "DELETE FROM t_kategori WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header("Location: ../../../dashboard.php?p=dtktgr&pesan=hapus");
exit;
