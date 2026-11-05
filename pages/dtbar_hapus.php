<?php
require_once __DIR__ . '/../koneksi.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$pesan = 'gagal';

if ($id > 0) {
    $stmt = mysqli_prepare($konek, "UPDATE t_barang SET hapus = 1 WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    if (mysqli_stmt_execute($stmt)) {
        $pesan = 'hapus';
    }
    mysqli_stmt_close($stmt);
}

echo "<script>window.location.href='/webkelas3b/dashboard.php?p=dtbrg&pesan=$pesan';</script>";
exit;