<?php
require_once __DIR__ . "/../koneksi.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../dashboard.php?p=dtsup");
    exit;
}

$kode_brg = trim($_POST['kode_brg'] ?? '');
$nama_brg = trim($_POST['nama_brg'] ?? '');
$kontak   = trim($_POST['kontak'] ?? '');
$alamat   = trim($_POST['alamat'] ?? '');

$stmt = mysqli_prepare($konek, "INSERT INTO t_sup (kode_brg, nama_brg, kontak, alamat) VALUES (?, ?, ?, ?)");

if (!$stmt) {
    die("Query error: " . mysqli_error($konek));
}

mysqli_stmt_bind_param($stmt, "ssss", $kode_brg, $nama_brg, $kontak, $alamat);

if (!mysqli_stmt_execute($stmt)) {
    die("Gagal menyimpan data: " . mysqli_stmt_error($stmt));
}
mysqli_stmt_close($stmt);

header("Location: ../dashboard.php?p=dtsup&pesan=tambah");
exit;