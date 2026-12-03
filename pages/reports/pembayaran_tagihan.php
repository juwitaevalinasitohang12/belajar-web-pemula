<?php
require_once __DIR__ . '/../../includes/akses.php';
pvWajib('tagihan');
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../../koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$role = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$role = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'][$role] ?? $role;
$jenis = $_POST['jenis'] ?? '';
$ruteKembali = $_POST['kembali'] ?? 'utang_piutang';
if (!is_string($ruteKembali) || !in_array($ruteKembali, ['utang', 'piutang', 'utang_piutang'], true)) {
    $ruteKembali = 'utang_piutang';
}
$kembali = static function (string $pesan) use ($ruteKembali): void {
    header('Location: ../../dashboard.php?p=' . rawurlencode($ruteKembali) . '&pesan=' . rawurlencode($pesan));
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['username'])) {
    header('Location: ../../index.php');
    exit;
}
if (empty($_SESSION['csrf_tagihan']) || !is_string($_POST['csrf_token'] ?? null)
    || !hash_equals((string) $_SESSION['csrf_tagihan'], (string) $_POST['csrf_token'])) {
    $kembali('input');
}
if (!in_array($jenis, ['utang', 'piutang'], true)
    || ($jenis === 'utang' && !in_array($role, ['admin', 'pembeli'], true))
    || ($jenis === 'piutang' && !in_array($role, ['admin', 'penjual'], true))) {
    http_response_code(403);
    exit('Akses pencatatan pembayaran tidak diizinkan.');
}
require_once __DIR__ . '/../transactions/sales/penjualan_schema.php';
require_once __DIR__ . '/tagihan_schema.php';

$transaksiId = filter_var($_POST['transaksi_id'] ?? null, FILTER_VALIDATE_INT);
$jumlahInput = $_POST['jumlah'] ?? null;
$tanggal = $_POST['tanggal'] ?? null;
$keterangan = trim((string) ($_POST['keterangan'] ?? ''));
if (!$transaksiId || $transaksiId < 1 || !is_string($jumlahInput)
    || !preg_match('/^\d{1,16}$/', $jumlahInput) || !is_string($tanggal)
    || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)
    || !checkdate((int) substr($tanggal, 5, 2), (int) substr($tanggal, 8, 2), (int) substr($tanggal, 0, 4))
    || $tanggal > date('Y-m-d') || mb_strlen($keterangan) > 255) {
    $kembali('input');
}
$jumlah = (int) $jumlahInput;
if ($jumlah < 1) $kembali('input');

$tabel = $jenis === 'utang' ? 't_mstbeli' : 't_mstjual';
$tabelTagihan = $jenis === 'utang' ? 't_utang' : 't_piutang';
$kolomTotal = $jenis === 'utang' ? 'totalbeli' : 'totaljual';
$kolomJenis = $jenis === 'utang' ? 'jnsbeli' : 'jnsjual';
$transaksiDimulai = false;
try {
    mysqli_begin_transaction($konek);
    $transaksiDimulai = true;
    $stmt = mysqli_prepare($konek, "SELECT {$kolomTotal} AS total, tglfak FROM {$tabel} WHERE id = ? AND flag = 1 AND {$kolomJenis} = 1 FOR UPDATE");
    mysqli_stmt_bind_param($stmt, 'i', $transaksiId);
    mysqli_stmt_execute($stmt);
    $faktur = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$faktur || $tanggal < $faktur['tglfak']) {
        mysqli_rollback($konek);
        $transaksiDimulai = false;
        $kembali('input');
    }

    $stmt = mysqli_prepare($konek, "SELECT jumlah, sisa FROM {$tabelTagihan} WHERE transaksi_id = ? FOR UPDATE");
    mysqli_stmt_bind_param($stmt, 'i', $transaksiId);
    mysqli_stmt_execute($stmt);
    $dataTagihan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$dataTagihan || (int) $dataTagihan['jumlah'] !== (int) $faktur['total']) {
        mysqli_rollback($konek);
        $transaksiDimulai = false;
        $kembali('input');
    }
    if ($jumlah > (int) $dataTagihan['sisa']) {
        mysqli_rollback($konek);
        $transaksiDimulai = false;
        $kembali('lebih_bayar');
    }

    $stmt = mysqli_prepare($konek, 'INSERT INTO t_pembayaran_tagihan (jenis, transaksi_id, tanggal, jumlah, keterangan, dicatat_oleh) VALUES (?, ?, ?, ?, ?, ?)');
    $username = (string) $_SESSION['username'];
    mysqli_stmt_bind_param($stmt, 'sisiss', $jenis, $transaksiId, $tanggal, $jumlah, $keterangan, $username);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($konek, "UPDATE {$tabelTagihan} SET sisa = sisa - ? WHERE transaksi_id = ? AND sisa >= ?");
    mysqli_stmt_bind_param($stmt, 'iii', $jumlah, $transaksiId, $jumlah);
    mysqli_stmt_execute($stmt);
    $tagihanDiperbarui = mysqli_stmt_affected_rows($stmt) === 1;
    mysqli_stmt_close($stmt);
    if (!$tagihanDiperbarui) throw new RuntimeException('Saldo tagihan berubah saat pembayaran disimpan.');
    mysqli_commit($konek);
    $transaksiDimulai = false;
    $kembali('bayar');
} catch (Throwable $error) {
    if ($transaksiDimulai) mysqli_rollback($konek);
    error_log('Gagal mencatat pembayaran tagihan: ' . $error->getMessage());
    $kembali('gagal');
}
