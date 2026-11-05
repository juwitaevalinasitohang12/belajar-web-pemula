<?php
require_once __DIR__ . "/../koneksi.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../dashboard.php?p=dtktgr");
    exit;
}

$kode = trim($_POST['kode_kategori'] ?? '');
$nama = trim($_POST['nama_kategori'] ?? '');
$desk = trim($_POST['deskripsi'] ?? '');

if ($kode === '') {
    die("Kode kategori tidak boleh kosong.");
}

// aktif = 1 (aktif), hapus = 0 (belum dihapus)
$stmt = mysqli_prepare($konek, "INSERT INTO t_kategori (kdkat, nama, desk, aktif, hapus) VALUES (?, ?, ?, 1, 0)");

if (!$stmt) {
    die("Query error: " . mysqli_error($konek));
}

mysqli_stmt_bind_param($stmt, "sss", $kode, $nama, $desk);

if (!mysqli_stmt_execute($stmt)) {
    die("Gagal menyimpan data: " . mysqli_stmt_error($stmt));
}
mysqli_stmt_close($stmt);

header("Location: ../dashboard.php?p=dtktgr&pesan=tambah");
exit;