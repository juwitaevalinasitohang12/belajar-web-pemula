<?php
require_once __DIR__ . '/../koneksi.php';

if (!isset($_POST['simpan_ubah'])) {
    echo "<script>window.location.href='/webkelas3b/dashboard.php?p=dtbrg';</script>";
    exit;
}

$id    = (int) $_POST['id'];
$nama  = trim($_POST['nama_barang'] ?? '');
$satuan = trim($_POST['satuan'] ?? '');
$ket   = trim($_POST['keterangan'] ?? '');

$pesan = 'gagal';
if ($id > 0 && $nama !== '' && $satuan !== '') {
    $stmt = mysqli_prepare($konek, "UPDATE t_barang SET nama = ?, satuan = ?, ket = ? WHERE id = ? AND hapus = 0");
    mysqli_stmt_bind_param($stmt, "sssi", $nama, $satuan, $ket, $id);
    if (mysqli_stmt_execute($stmt)) {
        $pesan = 'ubah';
    }
    mysqli_stmt_close($stmt);
}

echo "<script>window.location.href='/webkelas3b/dashboard.php?p=dtbrg&pesan=$pesan';</script>";
exit;