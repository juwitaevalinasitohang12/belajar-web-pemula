<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('retur');
// Menyimpan retur, mencatat mutasi keluar, dan mengurangi stok secara atomik.
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['username'])) {
    header('Location: ../../../index.php');
    exit;
}
require_once __DIR__ . '/../../../koneksi.php';
require_once __DIR__ . '/../../inventory/inventori_schema.php';
require_once __DIR__ . '/retur_schema.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$role = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$role = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'][$role] ?? $role;
$redirectRetur = static function (string $message): void {
    header('Location: ../../../dashboard.php?p=retur&pesan=' . rawurlencode($message));
    exit;
};
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($role, ['admin', 'pembeli'], true)) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Hanya admin dan pembeli yang boleh menyimpan retur.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=retur", 2000);</script>');
}
$token = (string) ($_POST['csrf_token'] ?? '');
if (empty($_SESSION['csrf_retur']) || !hash_equals((string) $_SESSION['csrf_retur'], $token)) $redirectRetur('input');

$detailId = filter_var($_POST['detail_beli_id'] ?? null, FILTER_VALIDATE_INT);
$jumlah = filter_var($_POST['jumlah'] ?? null, FILTER_VALIDATE_INT);
$tanggal = trim((string) ($_POST['tanggal'] ?? ''));
$keterangan = trim((string) ($_POST['keterangan'] ?? ''));
$parts = [];
if (!$detailId || $detailId < 1 || !$jumlah || $jumlah < 1 || $jumlah > 2147483647 || strlen($keterangan) > 255 || $keterangan === ''
    || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $parts)
    || !checkdate((int) ($parts[2] ?? 0), (int) ($parts[3] ?? 0), (int) ($parts[1] ?? 0)) || $tanggal > date('Y-m-d')) {
    $redirectRetur('input');
}

$transactionStarted = false;
try {
    mysqli_begin_transaction($konek);
    $transactionStarted = true;

    $sourceStmt = mysqli_prepare($konek, 'SELECT d.id, d.nofaktur, d.kdbrg, d.nama, d.satuan, d.jumlah, d.hrgstn, p.kdpem, p.tglfak
        FROM t_detbeli d JOIN t_mstbeli p ON p.nofaktur = d.nofaktur
        WHERE d.id = ? AND d.flag = 1 AND p.flag = 1 FOR UPDATE');
    mysqli_stmt_bind_param($sourceStmt, 'i', $detailId);
    mysqli_stmt_execute($sourceStmt);
    $source = mysqli_fetch_assoc(mysqli_stmt_get_result($sourceStmt));
    mysqli_stmt_close($sourceStmt);
    if (!$source || $tanggal < $source['tglfak']) throw new RuntimeException('faktur');

    $returnedStmt = mysqli_prepare($konek, 'SELECT COALESCE(SUM(d.jumlah), 0) AS jumlah
        FROM t_detreturbeli d JOIN t_mstreturbeli m ON m.id = d.retur_id
        WHERE d.detail_beli_id = ?');
    mysqli_stmt_bind_param($returnedStmt, 'i', $detailId);
    mysqli_stmt_execute($returnedStmt);
    $returned = mysqli_fetch_assoc(mysqli_stmt_get_result($returnedStmt));
    mysqli_stmt_close($returnedStmt);
    $sisa = (int) $source['jumlah'] - (int) ($returned['jumlah'] ?? 0);
    if ($jumlah > $sisa) throw new RuntimeException('jumlah');

    $stockStmt = mysqli_prepare($konek, 'SELECT id, jumlah FROM t_stock WHERE kdbar = ? AND hapus = 0 AND aktif = 1 ORDER BY id FOR UPDATE');
    mysqli_stmt_bind_param($stockStmt, 's', $source['kdbrg']);
    mysqli_stmt_execute($stockStmt);
    $stockResult = mysqli_stmt_get_result($stockStmt);
    $stockRows = [];
    $stokTersedia = 0;
    while ($stock = mysqli_fetch_assoc($stockResult)) {
        $stockRows[] = ['id' => (int) $stock['id'], 'jumlah' => (int) $stock['jumlah']];
        $stokTersedia += max(0, (int) $stock['jumlah']);
    }
    mysqli_free_result($stockResult);
    mysqli_stmt_close($stockStmt);
    if ($stokTersedia < $jumlah) throw new RuntimeException('stok');

    $harga = (int) $source['hrgstn'];
    if ($harga < 0 || $harga > intdiv(PHP_INT_MAX, $jumlah)) throw new RuntimeException('input');
    $total = $harga * $jumlah;
    $noRetur = 'RT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    $petugas = substr((string) $_SESSION['username'], 0, 100);
    $headerInsert = mysqli_prepare($konek, 'INSERT INTO t_mstreturbeli (no_retur, nofaktur, tglretur, kdpem, total, ket, user) VALUES (?, ?, ?, ?, ?, ?, ?)');
    mysqli_stmt_bind_param($headerInsert, 'ssssiss', $noRetur, $source['nofaktur'], $tanggal, $source['kdpem'], $total, $keterangan, $petugas);
    mysqli_stmt_execute($headerInsert);
    mysqli_stmt_close($headerInsert);
    $returId = (int) mysqli_insert_id($konek);

    $detailInsert = mysqli_prepare($konek, 'INSERT INTO t_detreturbeli (retur_id, detail_beli_id, kdbrg, nama, satuan, jumlah, hrgstn, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    mysqli_stmt_bind_param($detailInsert, 'iisssiii', $returId, $detailId, $source['kdbrg'], $source['nama'], $source['satuan'], $jumlah, $harga, $total);
    mysqli_stmt_execute($detailInsert);
    mysqli_stmt_close($detailInsert);

    $stockUpdate = mysqli_prepare($konek, 'UPDATE t_stock SET jumlah = jumlah - ? WHERE id = ? AND jumlah >= ? AND hapus = 0 AND aktif = 1');
    $sisaRetur = $jumlah;
    foreach ($stockRows as $stock) {
        $stokBaris = max(0, $stock['jumlah']);
        if ($stokBaris === 0 || $sisaRetur === 0) continue;
        $jumlahKeluar = min($stokBaris, $sisaRetur);
        $stockId = $stock['id'];
        mysqli_stmt_bind_param($stockUpdate, 'iii', $jumlahKeluar, $stockId, $jumlahKeluar);
        mysqli_stmt_execute($stockUpdate);
        if (mysqli_stmt_affected_rows($stockUpdate) !== 1) throw new RuntimeException('stok');
        $sisaRetur -= $jumlahKeluar;
    }
    if ($sisaRetur !== 0) throw new RuntimeException('stok');
    mysqli_stmt_close($stockUpdate);

    $noMutasi = $noRetur;
    $tanggalMutasi = $tanggal;
    $jenis = 'keluar';
    $kodeBarang = (string) $source['kdbrg'];
    $namaBarang = (string) $source['nama'];
    $catatan = 'Retur pembelian ' . $source['nofaktur'] . ': ' . $keterangan;
    $mutasi = mysqli_prepare($konek, 'INSERT INTO t_mutasistok (no_transaksi, tanggal, jenis, kdbar, nama, jumlah, keterangan, user) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    mysqli_stmt_bind_param($mutasi, 'sssssiss', $noMutasi, $tanggalMutasi, $jenis, $kodeBarang, $namaBarang, $jumlah, $catatan, $petugas);
    mysqli_stmt_execute($mutasi);
    mysqli_stmt_close($mutasi);

    mysqli_commit($konek);
    $transactionStarted = false;
    unset($_SESSION['csrf_retur']);
    $redirectRetur('simpan');
} catch (Throwable $error) {
    if ($transactionStarted) {
        try { mysqli_rollback($konek); } catch (Throwable $rollbackError) { error_log('Rollback retur PhoneVault gagal: ' . $rollbackError->getMessage()); }
    }
    if ($error instanceof RuntimeException && in_array($error->getMessage(), ['faktur', 'jumlah', 'stok', 'input'], true)) $redirectRetur($error->getMessage());
    error_log('Gagal menyimpan retur PhoneVault: ' . $error->getMessage());
    $redirectRetur('gagal');
}
