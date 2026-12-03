<?php
require_once __DIR__ . '/../../includes/akses.php';
pvWajib('stok.mutasi');
// Menyimpan mutasi stok dan memperbarui jumlah secara atomik.
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['username'])) {
    header('Location: ../../index.php');
    exit;
}
require_once __DIR__ . '/../../koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require __DIR__ . '/inventori_schema.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin', 'user', 'pembeli', 'penjual'], true)) $roleAktif = 'user';
$bolehMutasiStok = $roleAktif === 'admin';

// Pastikan jenis mutasi dan peran pengguna sesuai sebelum menerima data.
$jenis = (string) ($_POST['jenis'] ?? '');
$jenisValid = ['masuk', 'keluar'];
$roleAllowed = $roleAktif === 'admin';
$backRoute = $jenis === 'keluar' ? 'inventori_keluar' : 'inventori_masuk';
$redirect = static function (string $message) use ($backRoute): void {
    header('Location: ../../dashboard.php?p=' . $backRoute . '&pesan=' . rawurlencode($message));
    exit;
};

// Tolak akses langsung dan permintaan yang tidak dikirim dari formulir POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($jenis, $jenisValid, true) || !$roleAllowed || !$bolehMutasiStok) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Anda tidak memiliki izin untuk mencatat barang masuk/keluar manual.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=inventori", 2000);</script>');
}

$barangId = filter_var($_POST['barang_id'] ?? null, FILTER_VALIDATE_INT);
$jumlah = filter_var($_POST['jumlah'] ?? null, FILTER_VALIDATE_INT);
$tanggal = trim((string) ($_POST['tanggal'] ?? ''));
$keterangan = trim((string) ($_POST['keterangan'] ?? ''));
$tanggalBagian = [];
// Validasi semua isian sebelum transaksi database dimulai.
if (!$barangId || $barangId < 1 || !$jumlah || $jumlah < 1 || $jumlah > 2147483647 || $keterangan === '' || strlen($keterangan) > 255
    || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $tanggalBagian)
    || !checkdate((int) ($tanggalBagian[2] ?? 0), (int) ($tanggalBagian[3] ?? 0), (int) ($tanggalBagian[1] ?? 0))) {
    $redirect('input');
}
if ($inventorySchemaError !== '') $redirect('gagal');

$transaksiDimulai = false;
try {
    // Kunci baris stok selama proses agar dua mutasi bersamaan tidak merusak jumlah.
    mysqli_begin_transaction($konek);
    $transaksiDimulai = true;

    $barangStmt = mysqli_prepare($konek, 'SELECT kdbar, nama, satuan FROM t_barang WHERE id = ? AND hapus = 0 AND aktif = 1 FOR UPDATE');
    mysqli_stmt_bind_param($barangStmt, 'i', $barangId);
    mysqli_stmt_execute($barangStmt);
    $barang = mysqli_fetch_assoc(mysqli_stmt_get_result($barangStmt));
    mysqli_stmt_close($barangStmt);
    if (!$barang) throw new RuntimeException('input');

    $kodeBarang = (string) $barang['kdbar'];
    $namaBarang = (string) $barang['nama'];
    $satuan = (string) $barang['satuan'];
    $stockStmt = mysqli_prepare($konek, 'SELECT id, jumlah FROM t_stock WHERE kdbar = ? AND hapus = 0 AND aktif = 1 ORDER BY id FOR UPDATE');
    mysqli_stmt_bind_param($stockStmt, 's', $kodeBarang);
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

    if ($jenis === 'keluar' && $stokTersedia < $jumlah) throw new RuntimeException('stok_kurang');
    if ($jenis === 'masuk' && $stockRows && $stockRows[0]['jumlah'] > 2147483647 - $jumlah) throw new RuntimeException('input');

    // Perbarui stok aktif; pengeluaran dibagi ke beberapa baris bila diperlukan.
    if ($jenis === 'keluar') {
        $stockUpdate = mysqli_prepare($konek, 'UPDATE t_stock SET jumlah = jumlah - ? WHERE id = ? AND jumlah >= ? AND hapus = 0 AND aktif = 1');
        $sisaKeluar = $jumlah;
        foreach ($stockRows as $stock) {
            $stokBaris = max(0, $stock['jumlah']);
            if ($stokBaris === 0 || $sisaKeluar === 0) continue;
            $jumlahKeluar = min($stokBaris, $sisaKeluar);
            $stockId = $stock['id'];
            mysqli_stmt_bind_param($stockUpdate, 'iii', $jumlahKeluar, $stockId, $jumlahKeluar);
            mysqli_stmt_execute($stockUpdate);
            if (mysqli_stmt_affected_rows($stockUpdate) !== 1) throw new RuntimeException('stok_kurang');
            $sisaKeluar -= $jumlahKeluar;
        }
        mysqli_stmt_close($stockUpdate);
        if ($sisaKeluar !== 0) throw new RuntimeException('stok_kurang');
    } elseif ($stockRows) {
        $delta = $jumlah;
        $stockUpdate = mysqli_prepare($konek, 'UPDATE t_stock SET jumlah = jumlah + ?, nama = ?, satuan = ? WHERE id = ? AND hapus = 0 AND aktif = 1');
        $stockId = $stockRows[0]['id'];
        mysqli_stmt_bind_param($stockUpdate, 'issi', $delta, $namaBarang, $satuan, $stockId);
        mysqli_stmt_execute($stockUpdate);
        mysqli_stmt_close($stockUpdate);
    } else {
        $catatanStok = 'Stok awal dari mutasi barang masuk';
        $stockInsert = mysqli_prepare($konek, 'INSERT INTO t_stock (kdbar, nama, satuan, jumlah, ket, aktif, hapus) VALUES (?, ?, ?, ?, ?, 1, 0)');
        mysqli_stmt_bind_param($stockInsert, 'sssis', $kodeBarang, $namaBarang, $satuan, $jumlah, $catatanStok);
        mysqli_stmt_execute($stockInsert);
        mysqli_stmt_close($stockInsert);
    }

    // Catat mutasi dan perubahan stok dalam transaksi database yang sama.
    $prefix = $jenis === 'masuk' ? 'IN-' : 'OUT-';
    $noTransaksi = $prefix . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
    $petugas = substr((string) $_SESSION['username'], 0, 100);
    $mutasiStmt = mysqli_prepare($konek, 'INSERT INTO t_mutasistok (no_transaksi, tanggal, jenis, kdbar, nama, jumlah, keterangan, user) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    mysqli_stmt_bind_param($mutasiStmt, 'sssssiss', $noTransaksi, $tanggal, $jenis, $kodeBarang, $namaBarang, $jumlah, $keterangan, $petugas);
    mysqli_stmt_execute($mutasiStmt);
    mysqli_stmt_close($mutasiStmt);

    mysqli_commit($konek);
    $transaksiDimulai = false;
    header('Location: ../../dashboard.php?p=inventori&pesan=' . $jenis);
    exit;
} catch (Throwable $error) {
    // Batalkan perubahan jika salah satu langkah dalam transaksi gagal.
    if ($transaksiDimulai) {
        try { mysqli_rollback($konek); } catch (Throwable $rollbackError) { error_log('Rollback mutasi inventori gagal: ' . $rollbackError->getMessage()); }
    }
    if ($error instanceof RuntimeException && in_array($error->getMessage(), ['input', 'stok_kurang'], true)) $redirect($error->getMessage());
    error_log('Gagal menyimpan mutasi inventori: ' . $error->getMessage());
    $redirect('gagal');
}
