<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('cetak.penjualan');
// Memuat satu faktur penjualan aktif untuk dicetak atau disimpan sebagai PDF.
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['username'])) {
    header('Location: ../../../index.php');
    exit;
}
$role = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$role = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'][$role] ?? $role;
if (!in_array($role, ['admin', 'penjual'], true)) {
    http_response_code(403);
    exit('Anda tidak memiliki akses ke faktur ini.');
}

require_once __DIR__ . '/../../../koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/penjualan_schema.php';
$invoiceId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$invoiceId || $invoiceId < 1) {
    http_response_code(400);
    exit('Nomor faktur tidak valid.');
}

try {
    $stmt = mysqli_prepare($konek, "SELECT m.nofaktur, m.tglfak, m.jnsjual, m.tgltmpo, m.ket, m.totaljual,
            COALESCE(p.nama, m.kdplg) AS pelanggan, p.kontak, p.alamat,
            COALESCE(s.nama, m.kdsales) AS sales
        FROM t_mstjual m
        LEFT JOIN t_pelanggan p ON p.kode = m.kdplg AND p.hapus = 0
        LEFT JOIN t_sales s ON s.kode = m.kdsales AND s.hapus = 0
        WHERE m.id = ? AND m.flag = 1 LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $invoiceId);
    mysqli_stmt_execute($stmt);
    $header = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$header) {
        http_response_code(404);
        exit('Faktur tidak ditemukan.');
    }

    $stmt = mysqli_prepare($konek, 'SELECT kdbrg, nama, satuan, jumlah, hrgstn, total FROM t_detjual WHERE nofaktur = ? AND flag = 1 ORDER BY id');
    mysqli_stmt_bind_param($stmt, 's', $header['nofaktur']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $items = [];
    while ($row = mysqli_fetch_assoc($result)) $items[] = $row;
    mysqli_stmt_close($stmt);
} catch (Throwable $error) {
    error_log('Gagal memuat cetak faktur penjualan: ' . $error->getMessage());
    http_response_code(500);
    exit('Faktur tidak dapat dimuat. Silakan coba lagi.');
}

$e = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$rupiah = static fn($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Faktur <?= $e($header['nofaktur']); ?> | PhoneVault</title>
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; background: #f3f6f4; color: #233b33; font: 14px/1.55 Arial, sans-serif; }
    .toolbar { display: flex; justify-content: center; gap: 10px; padding: 18px; }
    .toolbar a, .toolbar button { padding: 10px 16px; border: 1px solid #cddbd2; border-radius: 7px; background: #fff; color: #315d4a; font: inherit; text-decoration: none; cursor: pointer; }
    .toolbar button { background: #315d4a; color: #fff; }
    .invoice { width: min(210mm, calc(100% - 32px)); min-height: 270mm; margin: 0 auto 28px; padding: 18mm 17mm; background: #fff; }
    header { display: flex; justify-content: space-between; gap: 20px; padding-bottom: 18px; border-bottom: 2px solid #79a58b; }
    h1, h2, p { margin: 0; }
    h1 { font-size: 19px; letter-spacing: .04em; }
    h2 { color: #315d4a; font-size: 23px; }
    .muted { margin-top: 4px; color: #718078; font-size: 12px; }
    .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 26px 0; }
    .meta strong { display: block; margin: 4px 0; }
    .meta p + p { margin-top: 3px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 10px 8px; border-bottom: 1px solid #e1e9e3; text-align: left; }
    th { background: #edf4ef; color: #526a5c; font-size: 11px; text-transform: uppercase; }
    .right { text-align: right; white-space: nowrap; }
    .total { display: flex; justify-content: flex-end; margin-top: 16px; }
    .total strong { min-width: 240px; padding: 12px; background: #edf4ef; color: #315d4a; text-align: right; }
    .note { margin-top: 26px; padding: 12px; border-left: 3px solid #79a58b; background: #f3f6f4; }
    @media (max-width: 600px) { .invoice { width: calc(100% - 16px); padding: 20px 14px; } header { flex-direction: column; } .meta { grid-template-columns: 1fr; } th, td { padding: 7px 4px; font-size: 11px; } }
    @page { size: A4; margin: 12mm; }
    @media print { body { background: #fff; } .toolbar { display: none; } .invoice { width: 100%; min-height: 0; margin: 0; padding: 4mm; } }
  </style>
</head>
<body>
  <nav class="toolbar" aria-label="Aksi faktur">
    <a href="../../../dashboard.php?p=penjualan&amp;detail=<?= (int) $invoiceId; ?>">Kembali</a>
    <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
  </nav>
  <main class="invoice">
    <header>
      <div><h1>PHONEVAULT</h1><p class="muted">INVENTORY MANAGEMENT SYSTEM</p></div>
      <div><h2>FAKTUR PENJUALAN</h2><p class="muted"><?= $e($header['nofaktur']); ?></p></div>
    </header>
    <section class="meta">
      <div><p class="muted">PELANGGAN</p><strong><?= $e($header['pelanggan']); ?></strong><?php if ($header['kontak']) { ?><p><?= $e($header['kontak']); ?></p><?php } ?><?php if ($header['alamat']) { ?><p><?= $e($header['alamat']); ?></p><?php } ?></div>
      <div><p class="muted">INFORMASI TRANSAKSI</p><strong>Tanggal: <?= $e($header['tglfak']); ?></strong><p>Pembayaran: <?= (int) $header['jnsjual'] === 1 ? 'Kredit' : 'Tunai'; ?></p><?php if ((int) $header['jnsjual'] === 1) { ?><p>Jatuh tempo: <?= $e($header['tgltmpo']); ?></p><?php } ?><p>Sales: <?= $e($header['sales']); ?></p></div>
    </section>
    <table>
      <thead><tr><th>No.</th><th>Barang</th><th>Satuan</th><th class="right">Jumlah</th><th class="right">Harga</th><th class="right">Subtotal</th></tr></thead>
      <tbody>
        <?php foreach ($items as $index => $item) { ?><tr><td><?= $index + 1; ?></td><td><strong><?= $e($item['kdbrg']); ?></strong><br><?= $e($item['nama']); ?></td><td><?= $e($item['satuan']); ?></td><td class="right"><?= number_format((int) $item['jumlah'], 0, ',', '.'); ?></td><td class="right"><?= $rupiah($item['hrgstn']); ?></td><td class="right"><?= $rupiah($item['total']); ?></td></tr><?php } ?>
        <?php if (!$items) { ?><tr><td colspan="6" style="text-align:center">Tidak ada rincian barang.</td></tr><?php } ?>
      </tbody>
    </table>
    <div class="total"><strong>Total pembayaran: <?= $rupiah($header['totaljual']); ?></strong></div>
    <?php if (trim((string) $header['ket']) !== '') { ?><section class="note"><strong>Catatan</strong><p><?= nl2br($e($header['ket'])); ?></p></section><?php } ?>
  </main>
</body>
</html>
