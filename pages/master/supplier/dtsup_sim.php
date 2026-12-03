<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('supplier.kelola');
// Memproses form tambah supplier dan mengirim pesan hasilnya ke daftar supplier.
require_once __DIR__ . "/../../../koneksi.php";
require_once __DIR__ . "/helpers.php";
require_once __DIR__ . "/../kode_mitra.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin'], true)) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Anda tidak memiliki izin untuk menambah supplier.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=dtsup", 2000);</script>');
}

// Tambah supplier hanya menerima data yang dikirim melalui form POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../../dashboard.php?p=dtsup");
    exit;
}

// Ambil kode, nama, nomor kontak, dan alamat supplier dari form.
$nama_brg = trim($_POST['nama_brg'] ?? '');
$kontak   = trim($_POST['kontak'] ?? '');
$alamat   = trim($_POST['alamat'] ?? '');
if ($nama_brg === '' || mb_strlen($nama_brg) > 100 || $kontak === ''
    || mb_strlen($kontak) > 20 || $alamat === '' || mb_strlen($alamat) > 255) {
    header("Location: ../../../dashboard.php?p=dtsup&pesan=input");
    exit;
}
$alamat = normalisasiAlamatSupplier($alamat);
$kontakTerkunci = false;
$kodeTerkunci = false;
try {
    kunciKontakSupplier($konek);
    $kontakTerkunci = true;
    if (kontakSupplierDipakai($konek, $kontak)) {
        lepasKunciKontakSupplier($konek);
        $kontakTerkunci = false;
        header("Location: ../../../dashboard.php?p=dtsup&pesan=kontak_duplikat");
        exit;
    }

    kunciKodeMitra($konek, 'SUP');
    $kodeTerkunci = true;
    $kode_brg = kodeMitraBerikutnya($konek, 't_sup', 'kode_brg', 'SUP');
    $stmt = mysqli_prepare($konek, "INSERT INTO t_sup (kode_brg, nama_brg, kontak, alamat, aktif, hapus, status) VALUES (?, ?, ?, ?, 1, 0, 1)");
    mysqli_stmt_bind_param($stmt, "ssss", $kode_brg, $nama_brg, $kontak, $alamat);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
} catch (Throwable $error) {
    error_log('Gagal menambahkan supplier: ' . $error->getMessage());
    if ($kodeTerkunci) lepasKunciKodeMitra($konek, 'SUP');
    if ($kontakTerkunci) lepasKunciKontakSupplier($konek);
    header("Location: ../../../dashboard.php?p=dtsup&pesan=gagal");
    exit;
}
if ($kodeTerkunci) lepasKunciKodeMitra($konek, 'SUP');
if ($kontakTerkunci) lepasKunciKontakSupplier($konek);

header("Location: ../../../dashboard.php?p=dtsup&pesan=tambah");
exit;
