<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('barang.kelola');
// Mengaktifkan kembali barang dan mengarahkan pengguna ke daftar barang.
require_once __DIR__ . '/../../../koneksi.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin'], true)) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Anda tidak memiliki izin untuk mengaktifkan barang.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=dtbrg", 2000);</script>');
}

// Ambil ID dari tautan aksi dan ubah menjadi bilangan bulat.
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$pesan = 'gagal';

// Hanya record barang yang valid dan belum terhapus yang dapat diaktifkan.
if ($id > 0) {
    $stmt = mysqli_prepare($konek, "UPDATE t_barang SET aktif = 1 WHERE id = ? AND hapus = 0");
    mysqli_stmt_bind_param($stmt, "i", $id);
    if (mysqli_stmt_execute($stmt)) {
        $pesan = 'aktif';
    }
    mysqli_stmt_close($stmt);
}

echo "<script>window.location.href='/webkelas3b/dashboard.php?p=dtbrg&pesan=$pesan';</script>";
exit;
