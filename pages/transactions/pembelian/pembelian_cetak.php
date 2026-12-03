<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('cetak.pembelian');
// Mengambil satu faktur beserta rinciannya untuk halaman cetak atau simpan PDF.
require_once __DIR__ . '/../../../koneksi.php';

$invoiceId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$invoiceId || $invoiceId < 1) {
    http_response_code(400);
    exit('Nomor faktur tidak valid.');
}

// Data header dan barang rinci ditampilkan sebagai dokumen faktur.
$header = null;
$items = [];
try {
    $stmt = mysqli_prepare($konek, "SELECT p.nofaktur AS no_pembelian, p.tglfak AS tanggal,
        COALESCE((SELECT s.nama_brg FROM t_sup s WHERE s.kode_brg = p.kdpem AND s.hapus = 0 ORDER BY s.status DESC, s.id DESC LIMIT 1), p.kdpem) AS supplier_nama,
        p.kdpem, p.jnsbeli, p.tgltmpo, p.ket AS keterangan, p.discount, p.totalbeli AS total
        FROM t_mstbeli p WHERE p.id = ? AND p.flag = 1 LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $invoiceId);
    mysqli_stmt_execute($stmt);
    $header = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($header) {
        $invoiceNumber = $header['no_pembelian'];
        $stmt = mysqli_prepare($konek, 'SELECT kdbrg AS kode_barang, nama AS nama_barang, satuan, jumlah, hrgstn AS harga_satuan, total AS subtotal FROM t_detbeli WHERE nofaktur = ? AND flag = 1 ORDER BY id');
        mysqli_stmt_bind_param($stmt, 's', $invoiceNumber);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) $items[] = $row;
        mysqli_stmt_close($stmt);
    }
} catch (Throwable $error) {
    error_log('Gagal memuat cetak faktur pembelian: ' . $error->getMessage());
    http_response_code(500);
    exit('Faktur tidak dapat dimuat. Silakan coba lagi.');
}

if (!$header) {
    http_response_code(404);
    exit('Faktur tidak ditemukan.');
}

// Helper untuk mengamankan teks dan menampilkan nominal dalam format rupiah.
$e = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$rupiah = static fn($amount) => 'Rp ' . number_format((float) $amount, 0, ',', '.');
$timestamp = strtotime((string) $header['tanggal']);
$tanggal = $timestamp ? date('d/m/Y', $timestamp) : (string) $header['tanggal'];
$dueDateValue = (string) $header['tgltmpo'];
$dueDateTimestamp = strtotime($dueDateValue);
$dueDate = $dueDateTimestamp ? date('d/m/Y', $dueDateTimestamp) : $dueDateValue;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Faktur <?= $e($header['no_pembelian']); ?> | PhoneVault</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <!-- Gaya dokumen A4, toolbar layar, dan aturan khusus pencetakan. -->
  <style>
    * { box-sizing: border-box; }
    :root { color-scheme: light; --ink: #203b34; --muted: #657b73; --line: #dce7e1; --green: #315d4a; --green-soft: #edf4ef; --amber: #d9904f; }
    body { margin: 0; background: #f3f6f4; color: var(--ink); font: 14px/1.55 'Plus Jakarta Sans', system-ui, sans-serif; }
    .toolbar { display: flex; justify-content: center; gap: 10px; padding: 18px; }
    .toolbar a, .toolbar button { padding: 10px 16px; border: 1px solid #cddbd2; border-radius: 9px; background: #fff; color: var(--green); font: inherit; font-weight: 600; text-decoration: none; cursor: pointer; }
    .toolbar .print-button { border-color: var(--green); background: var(--green); color: #fff; }
    .toolbar a:hover { background: var(--green-soft); }
    .toolbar .print-button:hover { background: #244a39; }
    .invoice { width: min(210mm, calc(100% - 32px)); min-height: 270mm; margin: 0 auto 28px; padding: 16mm; border: 1px solid #e3ebe6; border-radius: 14px; background: #fff; box-shadow: 0 12px 38px rgba(35, 67, 52, .08); }
    .invoice-header { display: flex; align-items: center; justify-content: space-between; gap: 24px; padding-bottom: 22px; border-bottom: 2px solid var(--green); }
    .brand { display: flex; align-items: center; gap: 13px; }
    .brand-mark { display: block; width: 48px; height: 48px; }
    .brand h1 { margin: 0; color: var(--ink); font-size: 18px; font-weight: 800; letter-spacing: .02em; }
    .brand p { margin: 3px 0 0; color: var(--muted); font-size: 10px; letter-spacing: .12em; }
    .invoice-title { text-align: right; }
    .invoice-title span { display: block; margin-bottom: 3px; color: var(--muted); font-size: 9px; font-weight: 700; letter-spacing: .13em; text-transform: uppercase; }
    .invoice-title h2 { margin: 0; color: var(--green); font-size: 23px; letter-spacing: .02em; text-transform: uppercase; }
    .invoice-title p { margin: 4px 0 0; color: var(--muted); font-size: 12px; font-weight: 600; }
    .invoice-meta { display: grid; grid-template-columns: 1fr 1.15fr; gap: 14px; margin: 24px 0; }
    .meta-block { min-width: 0; padding: 15px 16px; border: 1px solid var(--line); border-radius: 11px; background: #fbfcfb; }
    .meta-block > span { display: block; margin-bottom: 9px; color: var(--muted); font-size: 9px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
    .meta-block > strong { display: block; font-size: 15px; overflow-wrap: anywhere; }
    .meta-block > p { margin: 5px 0 0; color: var(--muted); font-size: 12px; }
    .detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px 16px; }
    .detail-grid div { min-width: 0; }
    .detail-grid small { display: block; margin-bottom: 2px; color: var(--muted); font-size: 10px; }
    .detail-grid strong { font-size: 12px; overflow-wrap: anywhere; }
    .table-wrap { width: 100%; overflow-x: auto; }
    .invoice-table { width: 100%; border-collapse: collapse; }
    .invoice-table thead { background: var(--green-soft); }
    .invoice-table th { color: #456251; font-size: 9px; letter-spacing: .06em; text-align: left; text-transform: uppercase; }
    .invoice-table th, .invoice-table td { padding: 11px 9px; border-bottom: 1px solid var(--line); }
    .invoice-table .num { width: 42px; text-align: center; }
    .invoice-table .right { text-align: right; white-space: nowrap; }
    .invoice-table tbody tr { break-inside: avoid; }
    .product-code { display: block; margin-bottom: 2px; color: var(--muted); font-size: 10px; }
    .product-name { font-weight: 600; }
    .totals { display: flex; justify-content: flex-end; margin-top: 16px; }
    .total-box { width: min(100%, 330px); padding: 14px 16px; border: 1px solid #dce9e0; border-radius: 11px; background: var(--green-soft); }
    .total-line { display: flex; justify-content: space-between; gap: 18px; color: #526a5c; }
    .total-line + .total-line { margin-top: 4px; }
    .total-line strong { color: var(--green); font-size: 18px; }
    .notes { margin-top: 20px; padding: 12px 14px; border-left: 3px solid var(--amber); border-radius: 0 8px 8px 0; background: #fbf7f1; }
    .notes strong { display: block; margin-bottom: 4px; font-size: 10px; text-transform: uppercase; }
    .notes p { margin: 0; color: #526a5c; }
    .signatures { display: grid; grid-template-columns: 1fr 1fr; gap: 50px; margin-top: 38px; text-align: center; }
    .signature { color: var(--muted); font-size: 11px; }
    .signature span { display: block; height: 38px; }
    .signature strong { display: block; min-height: 24px; padding-top: 6px; border-top: 1px solid #9aafa3; color: var(--ink); }
    .footnote { margin-top: 22px; color: var(--muted); font-size: 9px; text-align: center; }
    @media (max-width: 600px) {
      .invoice { width: calc(100% - 16px); min-height: 0; padding: 22px 16px; }
      .invoice-header { align-items: flex-start; flex-direction: column; }
      .brand { gap: 9px; }
      .brand-mark { width: 40px; height: 40px; }
      .brand h1 { font-size: 15px; }
      .brand p { max-width: 150px; font-size: 8px; }
      .invoice-title h2 { font-size: 18px; }
      .invoice-title p { font-size: 10px; }
      .invoice-title { text-align: left; }
      .invoice-meta { grid-template-columns: 1fr; gap: 10px; margin: 18px 0; }
      .meta-block { padding: 13px; }
      .invoice-table { min-width: 650px; }
      .invoice-table th, .invoice-table td { padding: 8px 6px; font-size: 11px; }
      .signatures { gap: 24px; margin-top: 30px; }
    }
    @page { size: A4; margin: 12mm; }
    @media print {
      body { background: #fff; font-size: 11px; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
      .toolbar { display: none !important; }
      .invoice { width: 100%; min-height: 0; margin: 0; padding: 4mm; border: 0; border-radius: 0; box-shadow: none; }
      .invoice-header { break-inside: avoid; }
      .invoice-meta, .totals, .notes, .signatures { break-inside: avoid; }
      .table-wrap { overflow: visible; }
      .invoice-table { min-width: 0; }
    }
  </style>
</head>
<body>
  <!-- Tombol kembali dan cetak disembunyikan saat dokumen dicetak. -->
  <nav class="toolbar" aria-label="Aksi faktur">
    <a href="../../../dashboard.php?p=pembelian&amp;detail=<?= $invoiceId; ?>">Kembali</a>
    <button class="print-button" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
  </nav>
  <main class="invoice">
    <header class="invoice-header">
      <div class="brand"><img class="brand-mark" src="../../../images/phonevault-mark.svg" alt=""><div><h1>PhoneVault</h1><p>GADGET STORE MANAGEMENT</p></div></div>
      <div class="invoice-title"><span>Dokumen transaksi</span><h2>Faktur pembelian</h2><p><?= $e($header['no_pembelian']); ?></p></div>
    </header>
    <section class="invoice-meta">
      <div class="meta-block"><span>Pemasok</span><strong><?= $e($header['supplier_nama']); ?></strong><p>Kode pemasok: <?= $e($header['kdpem']); ?></p></div>
      <div class="meta-block"><span>Informasi transaksi</span><div class="detail-grid"><div><small>Tanggal</small><strong><?= $e($tanggal); ?></strong></div><div><small>Pembayaran</small><strong><?= (int) $header['jnsbeli'] === 1 ? 'Kredit' : 'Tunai'; ?></strong></div><?php if ((int) $header['jnsbeli'] === 1) { ?><div><small>Jatuh tempo</small><strong><?= $e($dueDate); ?></strong></div><?php } ?></div></div>
    </section>
    <div class="table-wrap"><table class="invoice-table">
      <thead><tr><th class="num">No</th><th>Barang</th><th>Satuan</th><th class="right">Jumlah</th><th class="right">Harga satuan</th><th class="right">Subtotal</th></tr></thead>
      <tbody>
        <?php foreach ($items as $index => $item) { ?>
          <tr><td class="num"><?= $index + 1; ?></td><td><span class="product-code"><?= $e($item['kode_barang']); ?></span><span class="product-name"><?= $e($item['nama_barang']); ?></span></td><td><?= $e($item['satuan']); ?></td><td class="right"><?= number_format((int) $item['jumlah'], 0, ',', '.'); ?></td><td class="right"><?= $rupiah($item['harga_satuan']); ?></td><td class="right"><?= $rupiah($item['subtotal']); ?></td></tr>
        <?php } ?>
        <?php if (!$items) { ?><tr><td colspan="6" style="text-align:center;color:#657b73">Tidak ada rincian barang.</td></tr><?php } ?>
      </tbody>
    </table></div>
    <div class="totals"><div class="total-box"><?php if ((float) $header['discount'] > 0) { ?><div class="total-line"><span>Diskon faktur</span><span><?= number_format((float) $header['discount'], 2, ',', '.'); ?>%</span></div><?php } ?><div class="total-line"><span>Total pembayaran</span><strong><?= $rupiah($header['total']); ?></strong></div></div></div>
    <?php if (trim((string) $header['keterangan']) !== '') { ?><section class="notes"><strong>Catatan</strong><p><?= nl2br($e($header['keterangan'])); ?></p></section><?php } ?>
    <section class="signatures"><div class="signature"><span></span><strong><?= $e($header['supplier_nama']); ?></strong>Pemasok</div><div class="signature"><span></span><strong>&nbsp;</strong>Penerima / pencatat</div></section>
    <p class="footnote">Dokumen ini diterbitkan melalui sistem pengelolaan toko PhoneVault.</p>
  </main>
</body>
</html>
