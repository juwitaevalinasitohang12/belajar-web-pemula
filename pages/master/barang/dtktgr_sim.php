<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('kategori.kelola');
// Memeriksa input form lalu menyimpan kategori baru ke tabel t_kategori.
require_once __DIR__ . "/../../../koneksi.php";

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin'], true)) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Anda tidak memiliki izin untuk menambah kategori.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=dtktgr", 2000);</script>');
}

// Form kategori hanya boleh diproses melalui metode POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../../dashboard.php?p=dtktgr");
    exit;
}

// Ambil kode, nama, dan deskripsi kategori dari form.
$kode = trim($_POST['kode_kategori'] ?? '');
$nama = trim($_POST['nama_kategori'] ?? '');
$desk = trim($_POST['deskripsi'] ?? '');

if (!preg_match('/^\d{3}$/', $kode) || $nama === '' || mb_strlen($nama) > 50 || mb_strlen($desk) > 200) {
    header("Location: ../../../dashboard.php?p=dtktgr&pesan=input");
    exit;
}

// Kategori baru langsung berstatus aktif dan belum ditandai terhapus.
// Buat kategori baru dengan status aktif dan flag hapus bernilai nol.
$stmt = mysqli_prepare($konek, "INSERT INTO t_kategori (kdkat, nama, desk, aktif, hapus) VALUES (?, ?, ?, 1, 0)");

if (!$stmt) {
    die("Query error: " . mysqli_error($konek));
}

mysqli_stmt_bind_param($stmt, "sss", $kode, $nama, $desk);

if (!mysqli_stmt_execute($stmt)) {
    $pesan = mysqli_stmt_errno($stmt) === 1062 ? 'duplikat' : 'input';
    mysqli_stmt_close($stmt);
    header("Location: ../../../dashboard.php?p=dtktgr&pesan=" . $pesan);
    exit;
}
mysqli_stmt_close($stmt);

header("Location: ../../../dashboard.php?p=dtktgr&pesan=tambah");
exit;
