<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('supplier.kelola');
// Mengaktifkan supplier agar dapat dipilih untuk transaksi inventori.
require_once __DIR__ . "/../../../koneksi.php";

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin'], true)) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Anda tidak memiliki izin untuk mengaktifkan supplier.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=dtsup", 2000);</script>');
}

// Ambil ID supplier dari tautan aksi di daftar.
$id = (int) ($_GET['id'] ?? 0);

// Status 1 menandai supplier aktif dan tersedia untuk transaksi.
$stmt = mysqli_prepare($konek, "UPDATE t_sup SET status = 1 WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header("Location: ../../../dashboard.php?p=dtsup&pesan=aktif");
exit;
