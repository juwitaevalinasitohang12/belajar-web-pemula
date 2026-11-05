<?php
require_once __DIR__ . "/../koneksi.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../dashboard.php?p=dtktgr");
    exit;
}

$id   = (int) ($_POST['id'] ?? 0);
$kode = trim($_POST['kode_kategori'] ?? '');
$nama = trim($_POST['nama_kategori'] ?? '');
$desk = trim($_POST['deskripsi'] ?? '');

$stmt = mysqli_prepare($konek, "UPDATE t_kategori SET kdkat = ?, nama = ?, desk = ? WHERE id = ?");

if (!$stmt) {
    die("Query error: " . mysqli_error($konek));
}

mysqli_stmt_bind_param($stmt, "sssi", $kode, $nama, $desk, $id);

if (!mysqli_stmt_execute($stmt)) {
    die("Gagal mengubah data: " . mysqli_stmt_error($stmt));
}
mysqli_stmt_close($stmt);

header("Location: ../dashboard.php?p=dtktgr&pesan=ubah");
exit;