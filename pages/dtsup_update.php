<?php
require_once __DIR__ . "/../koneksi.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../dashboard.php?p=dtsup");
    exit;
}

$id       = (int) ($_POST['id'] ?? 0);
$kode_brg = trim($_POST['kode_brg'] ?? '');
$nama_brg = trim($_POST['nama_brg'] ?? '');
$kontak   = trim($_POST['kontak'] ?? '');
$alamat   = trim($_POST['alamat'] ?? '');

$stmt = mysqli_prepare($konek, "UPDATE t_sup SET kode_brg = ?, nama_brg = ?, kontak = ?, alamat = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt, "ssssi", $kode_brg, $nama_brg, $kontak, $alamat, $id);

if (!mysqli_stmt_execute($stmt)) {
    die("Gagal mengubah data: " . htmlspecialchars(mysqli_error($konek)));
}
mysqli_stmt_close($stmt);

header("Location: ../dashboard.php?p=dtsup&pesan=ubah");
exit;