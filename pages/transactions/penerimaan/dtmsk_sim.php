<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('penerimaan');
// Memvalidasi dan menyimpan satu transaksi penerimaan barang masuk.
require_once __DIR__ . '/../../../koneksi.php';

// Pastikan endpoint hanya menerima pengiriman form melalui POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../../dashboard.php?p=dtmsk');
    exit;
}

// Ambil nilai transaksi masuk dari form sebelum dilakukan validasi.
$noTransaksi = trim((string) ($_POST['no_transaksi'] ?? ''));
$tanggal = trim((string) ($_POST['tanggal'] ?? ''));
$supplierValue = trim((string) ($_POST['supplier_id'] ?? ''));
$operator = trim((string) ($_POST['user'] ?? ''));
$keterangan = trim((string) ($_POST['keterangan'] ?? ''));

// Validasi nomor, supplier, operator, keterangan, dan tanggal kalender.
if ($noTransaksi === '' || !ctype_digit($supplierValue) || $operator === '' || $keterangan === '' || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $dateParts) || !checkdate((int) ($dateParts[2] ?? 0), (int) ($dateParts[3] ?? 0), (int) ($dateParts[1] ?? 0))) {
    header('Location: ../../../dashboard.php?p=dtmsk&pesan=input');
    exit;
}

// Verifikasi supplier aktif lalu simpan catatan penerimaan barang.
try {
    // Ambil nama supplier aktif supaya catatan transaksi tetap mudah dibaca.
    $supplierId = (int) $supplierValue;
    $supplierStmt = mysqli_prepare($konek, 'SELECT nama_brg FROM t_sup WHERE id = ? AND hapus = 0 AND status = 1 LIMIT 1');
    mysqli_stmt_bind_param($supplierStmt, 'i', $supplierId);
    mysqli_stmt_execute($supplierStmt);
    $supplierRow = mysqli_fetch_assoc(mysqli_stmt_get_result($supplierStmt));
    mysqli_stmt_close($supplierStmt);
    if (!$supplierRow) {
        header('Location: ../../../dashboard.php?p=dtmsk&pesan=input');
        exit;
    }
    $supplier = $supplierRow['nama_brg'];
    $stmt = mysqli_prepare($konek, 'INSERT INTO t_masuk (no_transaksi, tanggal, supplier, user, keterangan, status) VALUES (?, ?, ?, ?, ?, 1)');
    mysqli_stmt_bind_param($stmt, 'sssss', $noTransaksi, $tanggal, $supplier, $operator, $keterangan);
    $saved = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
} catch (Throwable $error) {
    // Catat detail teknis ke log server tanpa menampilkannya ke pengguna.
    error_log('Gagal menyimpan transaksi barang masuk: ' . $error->getMessage());
    $saved = false;
}
header('Location: ../../../dashboard.php?p=dtmsk&pesan=' . ($saved ? 'tambah' : 'gagal'));
exit;
