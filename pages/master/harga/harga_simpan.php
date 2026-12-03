<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('harga.kelola');
// Membuat atau memperbarui harga jual satu barang.
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['username'])) { header('Location: ../../../index.php'); exit; }
require_once __DIR__ . '/../../../koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../../transactions/sales/penjualan_schema.php';
$backHarga = static function (string $message): void { header('Location: ../../../dashboard.php?p=harga&pesan=' . rawurlencode($message)); exit; };
$role = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$role = $aliasPeran[$role] ?? $role;
if (!in_array($role, ['admin', 'user', 'pembeli', 'penjual'], true)) $role = 'user';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $role !== 'admin') {
    http_response_code(403);
    exit('<div class="alert alert-danger">Hanya admin yang boleh mengubah harga jual.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=harga", 2000);</script>');
}
if (empty($_SESSION['csrf_harga']) || !hash_equals((string) $_SESSION['csrf_harga'], (string) ($_POST['csrf_token'] ?? ''))) $backHarga('input');
$barangId = filter_var($_POST['barang_id'] ?? null, FILTER_VALIDATE_INT);
$harga = filter_var($_POST['harga'] ?? null, FILTER_VALIDATE_INT);
if (!$barangId || $barangId < 1 || !$harga || $harga < 1 || $harga > 9000000000000000) $backHarga('input');
$transaksiDimulai = false;
try {
    mysqli_begin_transaction($konek);
    $transaksiDimulai = true;
    $barangStmt = mysqli_prepare($konek, 'SELECT kdbar FROM t_barang WHERE id = ? AND hapus = 0 AND aktif = 1 LIMIT 1');
    mysqli_stmt_bind_param($barangStmt, 'i', $barangId);
    mysqli_stmt_execute($barangStmt);
    $barang = mysqli_fetch_assoc(mysqli_stmt_get_result($barangStmt));
    mysqli_stmt_close($barangStmt);
    if (!$barang || strlen((string) $barang['kdbar']) > 20) {
        mysqli_rollback($konek);
        $transaksiDimulai = false;
        $backHarga('input');
    }
    $kode = (string) $barang['kdbar'];
    $petugas = substr((string) $_SESSION['username'], 0, 100);
    $hargaLama = null;
    $hargaLamaStmt = mysqli_prepare($konek, 'SELECT harga FROM t_harga_jual WHERE kdbrg = ? FOR UPDATE');
    mysqli_stmt_bind_param($hargaLamaStmt, 's', $kode);
    mysqli_stmt_execute($hargaLamaStmt);
    $hargaSebelumnya = mysqli_fetch_assoc(mysqli_stmt_get_result($hargaLamaStmt));
    mysqli_stmt_close($hargaLamaStmt);
    if ($hargaSebelumnya) $hargaLama = (int) $hargaSebelumnya['harga'];
    $stmt = mysqli_prepare($konek, 'INSERT INTO t_harga_jual (kdbrg, harga, diubah_oleh) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE harga = VALUES(harga), diubah_oleh = VALUES(diubah_oleh)');
    mysqli_stmt_bind_param($stmt, 'sis', $kode, $harga, $petugas);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    if ($hargaLama !== $harga) {
        $historyStmt = mysqli_prepare($konek, "INSERT INTO t_hargahistori (barang_id, kdbrg, jenis_harga, harga_lama, harga_baru, diubah_oleh) VALUES (?, ?, 'jual', ?, ?, ?)");
        mysqli_stmt_bind_param($historyStmt, 'isiis', $barangId, $kode, $hargaLama, $harga, $petugas);
        mysqli_stmt_execute($historyStmt);
        mysqli_stmt_close($historyStmt);
    }
    mysqli_commit($konek);
    $transaksiDimulai = false;
    $backHarga('simpan');
} catch (Throwable $error) {
    if ($transaksiDimulai) {
        try { mysqli_rollback($konek); } catch (Throwable $rollbackError) { error_log('Gagal membatalkan perubahan harga: ' . $rollbackError->getMessage()); }
    }
    error_log('Gagal menyimpan harga jual: ' . $error->getMessage());
    $backHarga('gagal');
}
