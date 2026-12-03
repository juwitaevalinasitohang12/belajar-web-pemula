<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('kategori.kelola');
// Menyimpan perubahan nama dan deskripsi tanpa mengubah kode relasi barang.
require_once __DIR__ . "/../../../koneksi.php";

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin'], true)) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Anda tidak memiliki izin untuk mengubah kategori.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=dtktgr", 2000);</script>');
}

// Tolak akses langsung; perubahan harus berasal dari form edit kategori.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../../dashboard.php?p=dtktgr");
    exit;
}

// Ambil identitas kategori dan nilai yang dikirim dari form edit.
$id   = (int) ($_POST['id'] ?? 0);
$nama = trim($_POST['nama_kategori'] ?? '');
$desk = trim($_POST['deskripsi'] ?? '');
if ($id <= 0 || $nama === '' || mb_strlen($nama) > 50 || mb_strlen($desk) > 200) {
    header("Location: ../../../dashboard.php?p=dtktgr&pesan=input");
    exit;
}

// Kode kategori dipertahankan karena menjadi bagian dari kode barang.
$stmt = mysqli_prepare($konek, "UPDATE t_kategori SET nama = ?, desk = ? WHERE id = ? AND hapus = 0");

if (!$stmt) {
    die("Query error: " . mysqli_error($konek));
}

mysqli_stmt_bind_param($stmt, "ssi", $nama, $desk, $id);

if (!mysqli_stmt_execute($stmt)) {
    die("Gagal mengubah data: " . mysqli_stmt_error($stmt));
}
mysqli_stmt_close($stmt);

header("Location: ../../../dashboard.php?p=dtktgr&pesan=ubah");
exit;
