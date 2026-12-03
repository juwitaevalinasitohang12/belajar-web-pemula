<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('supplier.kelola');
// Memvalidasi permintaan POST dan menyimpan perubahan informasi supplier.
require_once __DIR__ . "/../../../koneksi.php";
require_once __DIR__ . "/helpers.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin'], true)) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Anda tidak memiliki izin untuk mengubah supplier.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=dtsup", 2000);</script>');
}

// Tolak akses langsung; data perubahan harus dikirim dari form edit supplier.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../../dashboard.php?p=dtsup");
    exit;
}

// Ambil ID supplier serta informasi terbaru dari form.
$id       = (int) ($_POST['id'] ?? 0);
$nama_brg = trim($_POST['nama_brg'] ?? '');
$kontak   = trim($_POST['kontak'] ?? '');
$alamat   = trim($_POST['alamat'] ?? '');
if ($id <= 0 || $nama_brg === '' || mb_strlen($nama_brg) > 100
    || $kontak === '' || mb_strlen($kontak) > 30 || trim($alamat) === '' || mb_strlen($alamat) > 255) {
    header("Location: ../../../dashboard.php?p=dtsup&pesan=input");
    exit;
}

$alamat = normalisasiAlamatSupplier($alamat);
$kontakTerkunci = false;
try {
    kunciKontakSupplier($konek);
    $kontakTerkunci = true;
    $stmt = mysqli_prepare($konek, 'SELECT kontak FROM t_sup WHERE id = ? AND hapus = 0');
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $supplierLama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$supplierLama) {
        lepasKunciKontakSupplier($konek);
        $kontakTerkunci = false;
        header("Location: ../../../dashboard.php?p=dtsup&pesan=tidak_ada");
        exit;
    }
    if (normalisasiKontakSupplier($kontak) !== normalisasiKontakSupplier((string) $supplierLama['kontak'])
        && kontakSupplierDipakai($konek, $kontak, $id)) {
        lepasKunciKontakSupplier($konek);
        $kontakTerkunci = false;
        header("Location: ../../../dashboard.php?p=dtsup&pesan=kontak_duplikat");
        exit;
    }
    $stmt = mysqli_prepare($konek, "UPDATE t_sup SET nama_brg = ?, kontak = ?, alamat = ? WHERE id = ? AND hapus = 0");
    mysqli_stmt_bind_param($stmt, "sssi", $nama_brg, $kontak, $alamat, $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
} catch (Throwable $error) {
    error_log('Gagal memperbarui supplier: ' . $error->getMessage());
    if ($kontakTerkunci) lepasKunciKontakSupplier($konek);
    header("Location: ../../../dashboard.php?p=dtsup&pesan=gagal");
    exit;
}
if ($kontakTerkunci) lepasKunciKontakSupplier($konek);

header("Location: ../../../dashboard.php?p=dtsup&pesan=ubah");
exit;
