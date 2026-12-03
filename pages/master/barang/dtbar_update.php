<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('barang.kelola');
// Memvalidasi form edit barang dan memperbarui nama, merek, satuan, serta keterangan.
require_once __DIR__ . '/../../../koneksi.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin'], true)) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Anda tidak memiliki izin untuk mengubah barang.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=dtbrg", 2000);</script>');
}

// Jika tombol simpan tidak dikirim, batalkan akses ke endpoint update.
if (!isset($_POST['simpan_ubah'])) {
    echo "<script>window.location.href='/webkelas3b/dashboard.php?p=dtbrg';</script>";
    exit;
}

// Ambil ID record dan nilai baru yang boleh diedit.
$id    = (int) $_POST['id'];
$nama  = trim($_POST['nama_barang'] ?? '');
$merek = trim($_POST['merek'] ?? '');
$satuan = trim($_POST['satuan'] ?? '');
$ket   = trim($_POST['keterangan'] ?? '');

// Default pesan gagal; ubah menjadi berhasil hanya setelah query sukses.
$pesan = 'gagal';
if ($id > 0 && $nama !== '' && mb_strlen($nama) <= 50 && mb_strlen($merek) <= 100
    && $satuan !== '' && mb_strlen($satuan) <= 200 && mb_strlen($ket) <= 100) {
    // Update hanya barang yang belum ditandai terhapus.
    $stmt = mysqli_prepare($konek, "UPDATE t_barang SET nama = ?, merek = ?, satuan = ?, ket = ? WHERE id = ? AND hapus = 0");
    mysqli_stmt_bind_param($stmt, "ssssi", $nama, $merek, $satuan, $ket, $id);
    if (mysqli_stmt_execute($stmt)) {
        $pesan = 'ubah';
    }
    mysqli_stmt_close($stmt);
}

echo "<script>window.location.href='/webkelas3b/dashboard.php?p=dtbrg&pesan=$pesan';</script>";
exit;
