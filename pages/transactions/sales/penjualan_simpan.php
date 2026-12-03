<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('penjualan');
// Simpan faktur penjualan, detail barang, pengurangan stok, dan riwayat mutasi bersama.
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['username'])) {
    header('Location: ../../../index.php');
    exit;
}

require_once __DIR__ . '/../../../koneksi.php';
require_once __DIR__ . '/../nomor_faktur.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../../inventory/inventori_schema.php';
require_once __DIR__ . '/penjualan_schema.php';
require_once __DIR__ . '/../../reports/tagihan_schema.php';

$kembali = static function (string $pesan): void {
    header('Location: ../../../dashboard.php?p=penjualan&pesan=' . rawurlencode($pesan));
    exit;
};
$role = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$role = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'][$role] ?? $role;
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($role, ['admin', 'penjual'], true)) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Hanya admin dan penjual yang boleh menyimpan penjualan.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=penjualan", 2000);</script>');
}
$csrfInput = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_penjualan']) || !is_string($csrfInput)
    || !hash_equals((string) $_SESSION['csrf_penjualan'], $csrfInput)) {
    $kembali('input');
}
if ($inventorySchemaError !== '') $kembali('gagal');

$tanggal = $_POST['tanggal'] ?? null;
$pelangganValue = $_POST['pelanggan_id'] ?? null;
$salesValue = $_POST['sales_id'] ?? null;
$jenisValue = $_POST['jenis'] ?? null;
$tempoInput = $_POST['jatuh_tempo'] ?? '';
$keterangan = $_POST['keterangan'] ?? '';
$barangIds = $_POST['barang_id'] ?? [];
$jumlahBarang = $_POST['jumlah'] ?? [];
$validDate = static function ($value): bool {
    if (!is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts)) return false;
    return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
};

if (!is_array($barangIds) || !is_array($jumlahBarang) || count($barangIds) !== count($jumlahBarang)
    || count($barangIds) < 1 || count($barangIds) > 30
    || !$validDate($tanggal)
    || !is_string($jenisValue) || !in_array($jenisValue, ['0', '1'], true)
    || ($jenisValue === '1' && !$validDate($tempoInput))
    || (!is_string($pelangganValue) && !is_int($pelangganValue))
    || !ctype_digit((string) $pelangganValue)
    || (!is_string($salesValue) && !is_int($salesValue))
    || !ctype_digit((string) $salesValue)
    || !is_string($keterangan) || strlen($keterangan) > 255) {
    $kembali('input');
}

$pelangganId = filter_var($pelangganValue, FILTER_VALIDATE_INT);
$salesId = filter_var($salesValue, FILTER_VALIDATE_INT);
$jenis = (int) $jenisValue;
$tanggalTempo = $jenis === 1 ? $tempoInput : $tanggal;
if (!$pelangganId || $pelangganId < 1 || !$salesId || $salesId < 1
    || ($jenis === 1 && $tanggalTempo < $tanggal)) {
    $kembali('input');
}

$itemsById = [];
foreach ($barangIds as $index => $barangValue) {
    $jumlahValue = $jumlahBarang[$index] ?? null;
    if ((!is_string($barangValue) && !is_int($barangValue))
        || (!is_string($jumlahValue) && !is_int($jumlahValue))
        || !ctype_digit((string) $barangValue) || !ctype_digit((string) $jumlahValue)) {
        $kembali('input');
    }
    $barangId = filter_var($barangValue, FILTER_VALIDATE_INT);
    $jumlah = filter_var($jumlahValue, FILTER_VALIDATE_INT);
    if (!$barangId || $barangId < 1 || !$jumlah || $jumlah < 1 || $jumlah > 2147483647) {
        $kembali('input');
    }
    $itemsById[$barangId] = ($itemsById[$barangId] ?? 0) + $jumlah;
    if ($itemsById[$barangId] > 2147483647) $kembali('input');
}
ksort($itemsById, SORT_NUMERIC);

$transactionStarted = false;
try {
    migrasiNomorFakturLama($konek);
    mysqli_begin_transaction($konek);
    $transactionStarted = true;

    $customerStmt = mysqli_prepare($konek, 'SELECT kode FROM t_pelanggan WHERE id = ? AND hapus = 0 AND aktif = 1 FOR UPDATE');
    mysqli_stmt_bind_param($customerStmt, 'i', $pelangganId);
    mysqli_stmt_execute($customerStmt);
    $customer = mysqli_fetch_assoc(mysqli_stmt_get_result($customerStmt));
    mysqli_stmt_close($customerStmt);
    if (!$customer) throw new RuntimeException('pelanggan');

    $salesStmt = mysqli_prepare($konek, 'SELECT kode FROM t_sales WHERE id = ? AND hapus = 0 AND aktif = 1 FOR UPDATE');
    mysqli_stmt_bind_param($salesStmt, 'i', $salesId);
    mysqli_stmt_execute($salesStmt);
    $sales = mysqli_fetch_assoc(mysqli_stmt_get_result($salesStmt));
    mysqli_stmt_close($salesStmt);
    if (!$sales) throw new RuntimeException('sales');

    $productStmt = mysqli_prepare($konek, 'SELECT b.kdbar, b.nama, b.satuan, h.harga FROM t_barang b INNER JOIN t_harga_jual h ON h.kdbrg = b.kdbar WHERE b.id = ? AND b.hapus = 0 AND b.aktif = 1 FOR UPDATE');
    $items = [];
    $total = 0;
    $maxTotal = 9000000000000000;
    foreach ($itemsById as $barangId => $jumlah) {
        mysqli_stmt_bind_param($productStmt, 'i', $barangId);
        mysqli_stmt_execute($productStmt);
        $product = mysqli_fetch_assoc(mysqli_stmt_get_result($productStmt));
        if (!$product || strlen((string) $product['kdbar']) > 20 || strlen((string) $product['satuan']) > 100) {
            throw new RuntimeException('harga');
        }
        $harga = filter_var($product['harga'], FILTER_VALIDATE_INT);
        if (!$harga || $harga < 1 || $harga > intdiv($maxTotal, $jumlah)) throw new RuntimeException('input');
        $subtotal = $harga * $jumlah;
        if ($total > $maxTotal - $subtotal) throw new RuntimeException('input');
        $items[] = [
            'id' => (int) $barangId,
            'kode' => (string) $product['kdbar'],
            'nama' => (string) $product['nama'],
            'satuan' => (string) $product['satuan'],
            'jumlah' => $jumlah,
            'harga' => $harga,
            'subtotal' => $subtotal,
        ];
        $total += $subtotal;
    }
    mysqli_stmt_close($productStmt);

    $stockSelect = mysqli_prepare($konek, 'SELECT id, jumlah FROM t_stock WHERE kdbar = ? AND hapus = 0 AND aktif = 1 ORDER BY id FOR UPDATE');
    foreach ($items as &$item) {
        $kodeBarang = $item['kode'];
        mysqli_stmt_bind_param($stockSelect, 's', $kodeBarang);
        mysqli_stmt_execute($stockSelect);
        $result = mysqli_stmt_get_result($stockSelect);
        $stockRows = [];
        $available = 0;
        while ($stock = mysqli_fetch_assoc($result)) {
            $stockRows[] = ['id' => (int) $stock['id'], 'jumlah' => (int) $stock['jumlah']];
            $available += max(0, (int) $stock['jumlah']);
        }
        mysqli_free_result($result);
        if ($available < $item['jumlah']) {
            mysqli_stmt_close($stockSelect);
            throw new RuntimeException('stok');
        }
        $item['stock_rows'] = $stockRows;
    }
    unset($item);
    mysqli_stmt_close($stockSelect);

    $nofaktur = buatNomorFaktur($konek, 'PJ');
    $kodePelanggan = (string) $customer['kode'];
    $kodeSales = (string) $sales['kode'];
    $headerStmt = mysqli_prepare($konek, 'INSERT INTO t_mstjual (nofaktur, kdplg, kdsales, tglfak, jnsjual, tgltmpo, ket, discount, totaljual, flag) VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, 1)');
    mysqli_stmt_bind_param($headerStmt, 'ssssissi', $nofaktur, $kodePelanggan, $kodeSales, $tanggal, $jenis, $tanggalTempo, $keterangan, $total);
    mysqli_stmt_execute($headerStmt);
    mysqli_stmt_close($headerStmt);
    $invoiceId = (int) mysqli_insert_id($konek);
    if ($jenis === 1) {
        $piutangStmt = mysqli_prepare($konek, 'INSERT INTO t_piutang (transaksi_id, nofaktur, tanggal, jatuh_tempo, jumlah, sisa) VALUES (?, ?, ?, ?, ?, ?)');
        mysqli_stmt_bind_param($piutangStmt, 'isssii', $invoiceId, $nofaktur, $tanggal, $tanggalTempo, $total, $total);
        mysqli_stmt_execute($piutangStmt);
        mysqli_stmt_close($piutangStmt);
    }

    $detailStmt = mysqli_prepare($konek, 'INSERT INTO t_detjual (nofaktur, tanggal, kdbrg, nama, satuan, jumlah, hrgstn, discbrg, total, flag) VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, 1)');
    $stockUpdate = mysqli_prepare($konek, 'UPDATE t_stock SET jumlah = jumlah - ? WHERE id = ? AND jumlah >= ? AND hapus = 0 AND aktif = 1');
    $mutationStmt = mysqli_prepare($konek, 'INSERT INTO t_mutasistok (no_transaksi, tanggal, jenis, kdbar, nama, jumlah, keterangan, user) VALUES (?, ?, \'keluar\', ?, ?, ?, ?, ?)');
    $petugas = substr((string) $_SESSION['username'], 0, 100);
    foreach ($items as $index => $item) {
        $kodeBarang = $item['kode'];
        $namaBarang = $item['nama'];
        $satuan = $item['satuan'];
        $jumlah = $item['jumlah'];
        $harga = $item['harga'];
        $subtotal = $item['subtotal'];
        mysqli_stmt_bind_param($detailStmt, 'sssssiii', $nofaktur, $tanggal, $kodeBarang, $namaBarang, $satuan, $jumlah, $harga, $subtotal);
        mysqli_stmt_execute($detailStmt);

        $remaining = $jumlah;
        foreach ($item['stock_rows'] as $stock) {
            $availableInRow = max(0, $stock['jumlah']);
            if ($availableInRow === 0 || $remaining === 0) continue;
            $decrease = min($availableInRow, $remaining);
            $stockId = $stock['id'];
            mysqli_stmt_bind_param($stockUpdate, 'iii', $decrease, $stockId, $decrease);
            mysqli_stmt_execute($stockUpdate);
            if (mysqli_stmt_affected_rows($stockUpdate) !== 1) throw new RuntimeException('stok');
            $remaining -= $decrease;
        }
        if ($remaining !== 0) throw new RuntimeException('stok');

        $noMutasi = 'J-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2))) . '-' . str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
        $catatanMutasi = 'Penjualan ' . $nofaktur;
        mysqli_stmt_bind_param($mutationStmt, 'ssssiss', $noMutasi, $tanggal, $kodeBarang, $namaBarang, $jumlah, $catatanMutasi, $petugas);
        mysqli_stmt_execute($mutationStmt);
    }
    mysqli_stmt_close($detailStmt);
    mysqli_stmt_close($stockUpdate);
    mysqli_stmt_close($mutationStmt);

    mysqli_commit($konek);
    lepasNomorFaktur($konek, 'PJ');
    $transactionStarted = false;
    header('Location: ../../../dashboard.php?p=penjualan&pesan=simpan&detail=' . $invoiceId);
    exit;
} catch (Throwable $error) {
    if ($transactionStarted) {
        try {
            mysqli_rollback($konek);
        } catch (Throwable $rollbackError) {
            error_log('Gagal membatalkan penjualan: ' . $rollbackError->getMessage());
        }
    }
    lepasNomorFaktur($konek, 'PJ');
    if ($error instanceof RuntimeException && in_array($error->getMessage(), ['input', 'stok', 'harga', 'pelanggan', 'sales'], true)) {
        $kembali($error->getMessage());
    }
    error_log('Gagal menyimpan penjualan PhoneVault: ' . $error->getMessage());
    $kembali('gagal');
}
