<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('pembelian');
// Endpoint penyimpanan faktur: validasi input, simpan header/detail, dan perbarui stok.
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['username'])) {
    header('Location: ../../../index.php');
    exit;
}
require_once __DIR__ . '/../../../koneksi.php';
require_once __DIR__ . '/../nomor_faktur.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../../inventory/inventori_schema.php';
require_once __DIR__ . '/../../transactions/sales/penjualan_schema.php';

// Mengembalikan pengguna ke modul pembelian dengan kode pesan tertentu.
function kembaliKePembelian(string $pesan): void
{
    header('Location: ../../../dashboard.php?p=pembelian&pesan=' . rawurlencode($pesan));
    exit;
}

$role = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$role = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'][$role] ?? $role;
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($role, ['admin', 'pembeli'], true)) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Hanya admin dan pembeli yang boleh menyimpan pembelian.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=pembelian", 2000);</script>');
}
if ($inventorySchemaError !== '') kembaliKePembelian('gagal');
require_once __DIR__ . '/../../reports/tagihan_schema.php';

$tanggal = $_POST['tanggal'] ?? null;
$supplierValue = $_POST['supplier_id'] ?? null;
$jenisValue = $_POST['jenis_beli'] ?? null;
$tempoInput = $_POST['tanggal_tempo'] ?? '';
$keterangan = $_POST['keterangan'] ?? '';
$discountInput = $_POST['discount'] ?? '0';
$barangIds = $_POST['barang_id'] ?? [];
$jumlahBarang = $_POST['jumlah'] ?? [];
$hargaBarang = $_POST['harga_satuan'] ?? [];

// Memastikan tanggal POST berbentuk YYYY-MM-DD dan benar-benar valid.
$validDate = static function ($value): bool {
    return is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts)
        && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
};

if (!is_array($barangIds) || !is_array($jumlahBarang) || !is_array($hargaBarang)
    || !is_string($tanggal) || !$validDate($tanggal)
    || (!is_string($supplierValue) && !is_int($supplierValue))
    || !preg_match('/^\d+$/', (string) $supplierValue)
    || !in_array((string) $jenisValue, ['0', '1'], true)
    || !is_string($tempoInput) || !is_string($keterangan) || strlen($keterangan) > 255
    || !is_string($discountInput) || !preg_match('/^(?:100(?:\.0{1,2})?|\d{1,2}(?:\.\d{1,2})?)$/', $discountInput)) {
    kembaliKePembelian('input');
}

// Validasi jenis pembayaran, jatuh tempo, diskon, serta batas jumlah item.
$supplierId = filter_var($supplierValue, FILTER_VALIDATE_INT);
if ($supplierId === false || $supplierId === null || $supplierId < 1) kembaliKePembelian('input');
$jenisBeli = (int) $jenisValue; // 0=tunai, 1=kredit
$tanggalTempo = null;
if ($jenisBeli === 1) {
    if (!$validDate($tempoInput) || $tempoInput < $tanggal) kembaliKePembelian('input');
    $tanggalTempo = $tempoInput;
} else {
    $tanggalTempo = $tanggal;
}
$discount = (float) $discountInput;

$rowCount = max(count($barangIds), count($jumlahBarang), count($hargaBarang));
if ($rowCount < 1 || $rowCount > 30) kembaliKePembelian('batas');

// Validasi setiap baris barang dan hitung subtotal/total sebelum transaksi database.
$items = [];
$totalKotor = 0;
$maxTotal = 9000000000000000;
for ($index = 0; $index < $rowCount; $index++) {
    $barangId = $barangIds[$index] ?? null;
    $jumlah = $jumlahBarang[$index] ?? null;
    $harga = $hargaBarang[$index] ?? null;
    if (!is_scalar($barangId) || !is_scalar($jumlah) || !is_scalar($harga)) kembaliKePembelian('input');
    $barangId = trim((string) $barangId);
    $jumlah = trim((string) $jumlah);
    $harga = trim((string) $harga);
    if ($barangId === '' || !ctype_digit($barangId) || $jumlah === '' || !ctype_digit($jumlah)
        || $harga === '' || !preg_match('/^\d{1,15}$/', $harga)) kembaliKePembelian('input');
    $barangId = (int) $barangId;
    $jumlah = (int) $jumlah;
    $harga = (int) $harga;
    if ($barangId < 1 || $jumlah < 1 || $jumlah > 2147483647 || $harga < 1
        || $harga > intdiv($maxTotal, $jumlah)) kembaliKePembelian('input');
    $subtotal = $harga * $jumlah;
    if ($totalKotor > $maxTotal - $subtotal) kembaliKePembelian('input');
    $items[] = ['barang_id' => $barangId, 'jumlah' => $jumlah, 'harga' => $harga, 'subtotal' => $subtotal];
    $totalKotor += $subtotal;
}

// Buat nomor faktur, lalu mulai transaksi supaya semua perubahan tersimpan bersama.
$totalBeli = (int) round($totalKotor * (1 - ($discount / 100)));
$stokDimulai = false;
migrasiNomorFakturLama($konek);

try {
    mysqli_begin_transaction($konek);
    $stokDimulai = true;

    // Kunci supplier dan barang sementara agar referensi tetap valid selama simpan.
    $supplierStmt = mysqli_prepare($konek, 'SELECT kode_brg FROM t_sup WHERE id = ? AND hapus = 0 AND status = 1 FOR UPDATE');
    mysqli_stmt_bind_param($supplierStmt, 'i', $supplierId);
    mysqli_stmt_execute($supplierStmt);
    $supplier = mysqli_fetch_assoc(mysqli_stmt_get_result($supplierStmt));
    mysqli_stmt_close($supplierStmt);
    if (!$supplier || strlen((string) $supplier['kode_brg']) > 20) {
        mysqli_rollback($konek);
        kembaliKePembelian('supplier');
    }
    $kodeSupplier = (string) $supplier['kode_brg'];

    $produkStmt = mysqli_prepare($konek, 'SELECT kdbar, nama, satuan FROM t_barang WHERE id = ? AND hapus = 0 FOR UPDATE');
    $produk = [];
    foreach ($items as $item) {
        $barangId = $item['barang_id'];
        mysqli_stmt_bind_param($produkStmt, 'i', $barangId);
        mysqli_stmt_execute($produkStmt);
        $rowProduk = mysqli_fetch_assoc(mysqli_stmt_get_result($produkStmt));
        if (!$rowProduk || strlen((string) $rowProduk['kdbar']) > 20 || strlen((string) $rowProduk['satuan']) > 100) {
            mysqli_stmt_close($produkStmt);
            mysqli_rollback($konek);
            kembaliKePembelian('barang');
        }
        $produk[] = $rowProduk;
    }
    mysqli_stmt_close($produkStmt);

    // Simpan header faktur, kemudian siapkan query untuk detail dan stok barang.
    $nofaktur = buatNomorFaktur($konek, 'PB');
    $tglTempoSimpan = $tanggalTempo;
    $headerStmt = mysqli_prepare($konek, 'INSERT INTO t_mstbeli (nofaktur, kdpem, tglfak, jnsbeli, tgltmpo, ket, discount, totalbeli, flag) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)');
    mysqli_stmt_bind_param($headerStmt, 'sssissdi', $nofaktur, $kodeSupplier, $tanggal, $jenisBeli, $tglTempoSimpan, $keterangan, $discount, $totalBeli);
    mysqli_stmt_execute($headerStmt);
    mysqli_stmt_close($headerStmt);
    $transaksiBeliId = (int) mysqli_insert_id($konek);
    if ($jenisBeli === 1) {
        $utangStmt = mysqli_prepare($konek, 'INSERT INTO t_utang (transaksi_id, nofaktur, tanggal, jatuh_tempo, jumlah, sisa) VALUES (?, ?, ?, ?, ?, ?)');
        mysqli_stmt_bind_param($utangStmt, 'isssii', $transaksiBeliId, $nofaktur, $tanggal, $tanggalTempo, $totalBeli, $totalBeli);
        mysqli_stmt_execute($utangStmt);
        mysqli_stmt_close($utangStmt);
    }

    $detailStmt = mysqli_prepare($konek, 'INSERT INTO t_detbeli (nofaktur, tanggal, kdbrg, nama, satuan, jumlah, hrgstn, discbrg, total, flag) VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, 1)');
    $lastBuyStmt = mysqli_prepare($konek, 'SELECT d.hrgstn
        FROM t_detbeli d INNER JOIN t_mstbeli m ON m.nofaktur = d.nofaktur
        WHERE d.kdbrg = ? AND d.flag = 1 AND m.flag = 1
        ORDER BY m.tglfak DESC, m.id DESC, d.id DESC LIMIT 1');
    $historyStmt = mysqli_prepare($konek, "INSERT INTO t_hargahistori (barang_id, kdbrg, jenis_harga, harga_lama, harga_baru, diubah_oleh) VALUES (?, ?, 'beli', ?, ?, ?)");
    $stockSelect = mysqli_prepare($konek, 'SELECT id, jumlah FROM t_stock WHERE kdbar = ? AND hapus = 0 ORDER BY id FOR UPDATE');
    $stockUpdate = mysqli_prepare($konek, 'UPDATE t_stock SET jumlah = jumlah + ?, aktif = 1 WHERE id = ? AND hapus = 0');
    $stockInsert = mysqli_prepare($konek, 'INSERT INTO t_stock (kdbar, nama, satuan, jumlah, ket, aktif, hapus) VALUES (?, ?, ?, ?, ?, 1, 0)');
    $mutationStmt = mysqli_prepare($konek, "INSERT INTO t_mutasistok (no_transaksi, tanggal, jenis, kdbar, nama, jumlah, keterangan, user) VALUES (?, ?, 'masuk', ?, ?, ?, ?, ?)");
    $stockNote = 'Stok ditambahkan dari pembelian ' . $nofaktur;
    $catatanMutasi = 'Pembelian ' . $nofaktur;
    $petugas = substr((string) ($_SESSION['username'] ?? ''), 0, 100);

    // Simpan setiap baris faktur; stok lama ditambah atau record baru dibuat, lalu catat mutasi masuk.
    foreach ($items as $index => $item) {
        $rowProduk = $produk[$index];
        $kodeBarang = (string) $rowProduk['kdbar'];
        $namaBarang = (string) $rowProduk['nama'];
        $satuan = (string) $rowProduk['satuan'];
        $jumlah = $item['jumlah'];
        $harga = $item['harga'];
        $subtotal = $item['subtotal'];

        mysqli_stmt_bind_param($lastBuyStmt, 's', $kodeBarang);
        mysqli_stmt_execute($lastBuyStmt);
        $hargaBeliTerakhir = mysqli_fetch_assoc(mysqli_stmt_get_result($lastBuyStmt));
        $hargaLama = $hargaBeliTerakhir ? (string) $hargaBeliTerakhir['hrgstn'] : null;

        mysqli_stmt_bind_param($detailStmt, 'sssssiii', $nofaktur, $tanggal, $kodeBarang, $namaBarang, $satuan, $jumlah, $harga, $subtotal);
        mysqli_stmt_execute($detailStmt);

        $barangId = $item['barang_id'];
        mysqli_stmt_bind_param($historyStmt, 'isssis', $barangId, $kodeBarang, $hargaLama, $harga, $petugas);
        mysqli_stmt_execute($historyStmt);

        mysqli_stmt_bind_param($stockSelect, 's', $kodeBarang);
        mysqli_stmt_execute($stockSelect);
        $stockRows = mysqli_stmt_get_result($stockSelect);
        $stock = mysqli_fetch_assoc($stockRows);
        mysqli_free_result($stockRows);
        if ($stock) {
            if ((int) $stock['jumlah'] > 2147483647 - $jumlah) throw new RuntimeException('Jumlah stok melewati batas penyimpanan.');
            $stockId = (int) $stock['id'];
            mysqli_stmt_bind_param($stockUpdate, 'ii', $jumlah, $stockId);
            mysqli_stmt_execute($stockUpdate);
        } else {
            mysqli_stmt_bind_param($stockInsert, 'sssis', $kodeBarang, $namaBarang, $satuan, $jumlah, $stockNote);
            mysqli_stmt_execute($stockInsert);
        }

        $noMutasi = 'B-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2))) . '-' . str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
        mysqli_stmt_bind_param($mutationStmt, 'ssssiss', $noMutasi, $tanggal, $kodeBarang, $namaBarang, $jumlah, $catatanMutasi, $petugas);
        mysqli_stmt_execute($mutationStmt);
    }

    mysqli_stmt_close($detailStmt);
    mysqli_stmt_close($lastBuyStmt);
    mysqli_stmt_close($historyStmt);
    mysqli_stmt_close($stockSelect);
    mysqli_stmt_close($stockUpdate);
    mysqli_stmt_close($stockInsert);
    mysqli_stmt_close($mutationStmt);
    // Commit menandai seluruh data faktur dan pembaruan stok berhasil disimpan.
    mysqli_commit($konek);
    lepasNomorFaktur($konek, 'PB');
    $stokDimulai = false;
    kembaliKePembelian('simpan');
} catch (Throwable $error) {
    if ($stokDimulai) {
        try { mysqli_rollback($konek); } catch (Throwable $rollbackError) { error_log('Gagal membatalkan pembelian: ' . $rollbackError->getMessage()); }
    }
    lepasNomorFaktur($konek, 'PB');
    error_log('Gagal menyimpan pembelian: ' . $error->getMessage());
    kembaliKePembelian($error instanceof RuntimeException ? 'stok' : 'gagal');
}
