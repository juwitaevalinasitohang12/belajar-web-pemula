<?php
require_once __DIR__ . '/../../includes/akses.php';
pvWajib('tagihan');
// Ringkasan faktur kredit pembelian dan penjualan sesuai peran pengguna.
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$dipanggilDariDashboard = basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) === 'dashboard.php';
if (empty($_SESSION['username'])) {
    header('Location: ' . ($dipanggilDariDashboard ? 'index.php' : '../../index.php'));
    exit;
}
if (!$dipanggilDariDashboard) {
    header('Location: ../../dashboard.php?p=utang_piutang');
    exit;
}
require_once __DIR__ . '/../../koneksi.php';
require_once __DIR__ . '/../transactions/sales/penjualan_schema.php';
require_once __DIR__ . '/tagihan_schema.php';

$peranTagihan = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$peranTagihan = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'][$peranTagihan] ?? $peranTagihan;
$bolehUtang = in_array($peranTagihan, ['admin', 'pembeli'], true);
$bolehPiutang = in_array($peranTagihan, ['admin', 'penjual'], true);
if (!$bolehUtang && !$bolehPiutang) {
    header('Location: ' . ($dipanggilDariDashboard ? 'dashboard.php?p=home' : '../../dashboard.php?p=home'));
    exit;
}
$ruteTagihan = is_string($halamanAktif ?? null) && in_array($halamanAktif, ['utang', 'piutang', 'utang_piutang'], true)
    ? $halamanAktif
    : 'utang_piutang';
$jenisFilter = $_GET['jenis'] ?? ($ruteTagihan === 'utang' ? 'utang' : ($ruteTagihan === 'piutang' ? 'piutang' : 'semua'));
$jenisFilter = is_string($jenisFilter) && in_array($jenisFilter, ['semua', 'utang', 'piutang'], true) ? $jenisFilter : 'semua';
if (!$bolehUtang && $jenisFilter === 'utang') $jenisFilter = 'piutang';
if (!$bolehPiutang && $jenisFilter === 'piutang') $jenisFilter = 'utang';
$tampilUtang = $bolehUtang && ($jenisFilter === 'semua' || $jenisFilter === 'utang');
$tampilPiutang = $bolehPiutang && ($jenisFilter === 'semua' || $jenisFilter === 'piutang');
$judulTagihan = $jenisFilter === 'utang' ? 'Data Utang' : ($jenisFilter === 'piutang' ? 'Data Piutang' : 'Utang & Piutang');
$subjudulTagihan = $jenisFilter === 'utang'
    ? 'Faktur pembelian kredit kepada supplier beserta tanggal jatuh tempo.'
    : ($jenisFilter === 'piutang'
        ? 'Faktur penjualan kredit kepada pelanggan beserta tanggal jatuh tempo.'
        : 'Faktur pembelian dan penjualan kredit beserta tanggal jatuh tempo.');
$rowsTagihan = [];
$riwayatPembayaran = [];
$errorTagihan = '';
$pesanTagihan = [
    'bayar' => ['success', 'Pembayaran berhasil dicatat.'],
    'input' => ['danger', 'Data pembayaran tidak valid atau faktur tidak ditemukan.'],
    'lebih_bayar' => ['warning', 'Pembayaran melebihi sisa tagihan.'],
    'gagal' => ['danger', 'Pembayaran gagal dicatat. Silakan coba lagi.'],
];
$kodePesanTagihan = $_GET['pesan'] ?? '';
$statusPesanTagihan = is_string($kodePesanTagihan) ? ($pesanTagihan[$kodePesanTagihan] ?? null) : null;
if (empty($_SESSION['csrf_tagihan'])) $_SESSION['csrf_tagihan'] = bin2hex(random_bytes(32));
$eTagihan = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$rupiahTagihan = static fn($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
$todayTagihan = date('Y-m-d');

try {
    $bagianTagihan = [];
    if ($tampilUtang) {
        $bagianTagihan[] = "SELECT m.id, u.nofaktur, u.tanggal AS tglfak, u.jatuh_tempo AS tgltmpo, u.jumlah AS total,
            GREATEST(u.jumlah - u.sisa, 0) AS terbayar, u.sisa AS sisa,
            'Utang' AS jenis_tagihan, 'pembelian' AS rute,
            COALESCE((SELECT s.nama_brg FROM t_sup s WHERE s.kode_brg = m.kdpem AND s.hapus = 0 ORDER BY s.status DESC, s.id DESC LIMIT 1), m.kdpem) AS pihak
            FROM t_utang u JOIN t_mstbeli m ON m.id = u.transaksi_id
            WHERE m.flag = 1 AND m.jnsbeli = 1";
    }
    if ($tampilPiutang) {
        $bagianTagihan[] = "SELECT m.id, ptag.nofaktur, ptag.tanggal AS tglfak, ptag.jatuh_tempo AS tgltmpo, ptag.jumlah AS total,
            GREATEST(ptag.jumlah - ptag.sisa, 0) AS terbayar, ptag.sisa AS sisa,
            'Piutang' AS jenis_tagihan, 'penjualan' AS rute,
            COALESCE(p.nama, m.kdplg) AS pihak
            FROM t_piutang ptag JOIN t_mstjual m ON m.id = ptag.transaksi_id
            LEFT JOIN t_pelanggan p ON p.kode = m.kdplg AND p.hapus = 0
            WHERE m.flag = 1 AND m.jnsjual = 1";
    }
    $sqlTagihan = 'SELECT * FROM (' . implode(' UNION ALL ', $bagianTagihan) . ') tagihan ORDER BY tagihan.tgltmpo ASC, tagihan.id DESC';
    $resultTagihan = mysqli_query($konek, $sqlTagihan);
    while ($row = mysqli_fetch_assoc($resultTagihan)) {
        if ((float) $row['sisa'] <= 0) {
            $row['status_tempo'] = 'lunas';
        } elseif ($row['tgltmpo'] < $todayTagihan) {
            $row['status_tempo'] = 'terlambat';
        } elseif ($row['tgltmpo'] === $todayTagihan) {
            $row['status_tempo'] = 'hari_ini';
        } else {
            $row['status_tempo'] = 'belum';
        }
        $rowsTagihan[] = $row;
    }
    mysqli_free_result($resultTagihan);

    $filterBayarSql = '';
    if ($tampilUtang && !$tampilPiutang) {
        $filterBayarSql = " WHERE bayar.jenis = 'utang'";
    } elseif ($tampilPiutang && !$tampilUtang) {
        $filterBayarSql = " WHERE bayar.jenis = 'piutang'";
    }
    $resultPembayaran = mysqli_query($konek, "SELECT bayar.tanggal, bayar.jenis, bayar.jumlah, bayar.keterangan, bayar.dicatat_oleh,
        COALESCE(beli.nofaktur, jual.nofaktur, '—') AS nofaktur,
        CASE WHEN bayar.jenis = 'utang'
            THEN COALESCE((SELECT s.nama_brg FROM t_sup s WHERE s.kode_brg = beli.kdpem AND s.hapus = 0 ORDER BY s.status DESC, s.id DESC LIMIT 1), beli.kdpem, '—')
            ELSE COALESCE((SELECT p.nama FROM t_pelanggan p WHERE p.kode = jual.kdplg AND p.hapus = 0 LIMIT 1), jual.kdplg, '—')
        END AS pihak
        FROM t_pembayaran_tagihan bayar
        LEFT JOIN t_mstbeli beli ON bayar.jenis = 'utang' AND beli.id = bayar.transaksi_id
        LEFT JOIN t_mstjual jual ON bayar.jenis = 'piutang' AND jual.id = bayar.transaksi_id"
        . $filterBayarSql . "
        ORDER BY bayar.tanggal DESC, bayar.id DESC
        LIMIT 20");
    while ($row = mysqli_fetch_assoc($resultPembayaran)) $riwayatPembayaran[] = $row;
    mysqli_free_result($resultPembayaran);
} catch (Throwable $error) {
    $errorTagihan = 'Data utang dan piutang belum dapat dimuat. Pastikan tabel transaksi tersedia.';
    error_log('Gagal memuat ringkasan utang/piutang: ' . $error->getMessage());
}
$totalTagihan = array_sum(array_map(static fn($row) => (float) $row['sisa'], $rowsTagihan));
$totalDibayar = array_sum(array_map(static fn($row) => (float) $row['terbayar'], $rowsTagihan));
$jumlahTerlambat = count(array_filter($rowsTagihan, static fn($row) => $row['status_tempo'] === 'terlambat'));
$jumlahHariIni = count(array_filter($rowsTagihan, static fn($row) => $row['status_tempo'] === 'hari_ini'));
$statusLabel = ['lunas' => 'Lunas', 'terlambat' => 'Lewat tempo', 'hari_ini' => 'Jatuh tempo hari ini', 'belum' => 'Belum jatuh tempo'];
$statusClass = ['lunas' => 'bg-success', 'terlambat' => 'bg-danger', 'hari_ini' => 'bg-warning text-dark', 'belum' => 'bg-secondary'];
?>
<div class="inventory-module">
  <header class="module-heading">
    <div><span class="module-kicker">Stock &amp; Tagihan / Keuangan</span><h2><?= $eTagihan($judulTagihan); ?></h2><p><?= $eTagihan($subjudulTagihan); ?></p></div>
    <?php if ($bolehUtang && $bolehPiutang) { ?>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-sm <?= $jenisFilter === 'semua' ? 'btn-primary' : 'btn-outline-primary'; ?>" href="dashboard.php?p=utang_piutang">Semua</a>
        <a class="btn btn-sm <?= $jenisFilter === 'utang' ? 'btn-primary' : 'btn-outline-primary'; ?>" href="dashboard.php?p=utang">Data utang</a>
        <a class="btn btn-sm <?= $jenisFilter === 'piutang' ? 'btn-primary' : 'btn-outline-primary'; ?>" href="dashboard.php?p=piutang">Data piutang</a>
      </div>
    <?php } ?>
  </header>
  <?php if ($errorTagihan !== '') { ?><div class="alert alert-warning" role="status"><?= $eTagihan($errorTagihan); ?></div><?php } ?>
  <?php if ($statusPesanTagihan) { ?><div class="alert alert-<?= $eTagihan($statusPesanTagihan[0]); ?>" role="status"><?= $eTagihan($statusPesanTagihan[1]); ?></div><?php } ?>
  <div class="supplier-stats">
    <article class="metric-card"><span class="metric-icon" aria-hidden="true"><?= pvIkon('kartu'); ?></span><div><span>Faktur kredit</span><strong><?= number_format(count($rowsTagihan)); ?></strong><small>Faktur aktif yang tercatat</small></div></article>
    <article class="metric-card"><span class="metric-icon metric-icon-amber" aria-hidden="true"><?= pvIkon('dompet'); ?></span><div><span>Sisa tagihan</span><strong><?= $rupiahTagihan($totalTagihan); ?></strong><small>Setelah pembayaran yang sudah dicatat</small></div></article>
    <article class="metric-card"><span class="metric-icon metric-icon-green" aria-hidden="true"><?= pvIkon('cek'); ?></span><div><span>Pembayaran tercatat</span><strong><?= $rupiahTagihan($totalDibayar); ?></strong><small>Lewat tempo: <?= number_format($jumlahTerlambat); ?> · Hari ini: <?= number_format($jumlahHariIni); ?></small></div></article>
  </div>
  <section class="home-panel">
    <div class="panel-heading"><div><h3>Daftar faktur kredit</h3><p>Catat pembayaran penuh atau cicilan; saldo dan status dihitung otomatis.</p></div></div>
    <div class="invoice-list">
      <?php if (!$rowsTagihan) { ?><p class="invoice-empty">Belum ada faktur kredit yang sesuai.</p><?php } ?>
      <?php foreach ($rowsTagihan as $item) { ?>
        <article class="invoice-card">
          <div class="invoice-card-top">
            <div class="invoice-identity">
              <div class="invoice-title-line">
                <strong><?= $eTagihan($item['nofaktur']); ?></strong>
                <span class="invoice-kind"><?= $eTagihan($item['jenis_tagihan']); ?></span>
              </div>
              <span class="invoice-party"><?= $eTagihan($item['pihak']); ?></span>
              <span class="invoice-date">Tanggal faktur <?= $eTagihan(date('d/m/Y', strtotime($item['tglfak']))); ?></span>
            </div>
            <span class="badge <?= $statusClass[$item['status_tempo']]; ?>"><?= $statusLabel[$item['status_tempo']]; ?></span>
          </div>
          <div class="invoice-card-details">
            <div><span>Nilai faktur</span><strong><?= $rupiahTagihan($item['total']); ?></strong></div>
            <div><span>Terbayar</span><strong><?= $rupiahTagihan($item['terbayar']); ?></strong></div>
            <div class="invoice-balance"><span>Sisa tagihan</span><strong><?= $rupiahTagihan($item['sisa']); ?></strong></div>
            <div><span>Jatuh tempo</span><strong><?= $eTagihan(date('d/m/Y', strtotime($item['tgltmpo']))); ?></strong></div>
          </div>
          <div class="invoice-card-actions">
            <?php if ($item['rute'] === 'pembelian') { ?><a class="btn btn-sm btn-outline-primary" href="pages/transactions/pembelian/pembelian_cetak.php?id=<?= (int) $item['id']; ?>" target="_blank" rel="noopener">Lihat faktur</a><?php } else { ?><a class="btn btn-sm btn-outline-primary" href="dashboard.php?p=penjualan&amp;detail=<?= (int) $item['id']; ?>">Lihat faktur</a><?php } ?>
            <?php if ((float) $item['sisa'] > 0) { ?>
              <details class="invoice-payment">
                <summary>Catat pembayaran</summary>
                <form method="post" action="pages/reports/pembayaran_tagihan.php" class="invoice-payment-form">
                  <input type="hidden" name="csrf_token" value="<?= $eTagihan($_SESSION['csrf_tagihan']); ?>">
                  <input type="hidden" name="kembali" value="<?= $eTagihan($ruteTagihan); ?>">
                  <input type="hidden" name="jenis" value="<?= $eTagihan($item['rute'] === 'pembelian' ? 'utang' : 'piutang'); ?>">
                  <input type="hidden" name="transaksi_id" value="<?= (int) $item['id']; ?>">
                  <label><span>Nominal pembayaran</span><input class="form-control form-control-sm" type="number" name="jumlah" min="1" max="<?= (int) $item['sisa']; ?>" placeholder="Maks. <?= $rupiahTagihan($item['sisa']); ?>" aria-label="Nominal pembayaran <?= $eTagihan($item['nofaktur']); ?>" required></label>
                  <label><span>Tanggal pembayaran</span><input class="form-control form-control-sm" type="date" name="tanggal" value="<?= $eTagihan($todayTagihan); ?>" min="<?= $eTagihan($item['tglfak']); ?>" max="<?= $eTagihan($todayTagihan); ?>" aria-label="Tanggal pembayaran <?= $eTagihan($item['nofaktur']); ?>" required></label>
                  <label class="invoice-payment-note"><span>Catatan <small>(opsional)</small></span><input class="form-control form-control-sm" type="text" name="keterangan" maxlength="255" placeholder="Tambahkan catatan" aria-label="Catatan pembayaran <?= $eTagihan($item['nofaktur']); ?>"></label>
                  <button class="btn btn-sm btn-primary" type="submit">Simpan pembayaran</button>
                </form>
              </details>
            <?php } ?>
          </div>
        </article>
      <?php } ?>
    </div>
    <p class="text-muted small mt-3 mb-0">Pembayaran disimpan sebagai riwayat; total cicilan tidak boleh melebihi sisa faktur.</p>
  </section>
  <section class="home-panel">
    <div class="panel-heading"><div><h3>Riwayat pembayaran</h3><p>20 pembayaran terbaru yang sudah dicatat.</p></div></div>
    <div class="module-table-wrap"><div class="table-responsive"><table class="table module-table align-middle mb-0">
      <thead><tr><th>Tanggal</th><th>Jenis</th><th>No. faktur</th><th>Pemasok / pelanggan</th><th class="text-end">Nominal</th><th>Catatan</th><th>Dicatat oleh</th></tr></thead>
      <tbody>
        <?php if (!$riwayatPembayaran) { ?><tr><td colspan="7" class="empty-row">Belum ada pembayaran yang dicatat.</td></tr><?php } ?>
        <?php foreach ($riwayatPembayaran as $item) { ?><tr><td><?= $eTagihan(date('d/m/Y', strtotime($item['tanggal']))); ?></td><td><?= $item['jenis'] === 'utang' ? 'Utang' : 'Piutang'; ?></td><td><strong><?= $eTagihan($item['nofaktur']); ?></strong></td><td><?= $eTagihan($item['pihak']); ?></td><td class="text-end"><?= $rupiahTagihan($item['jumlah']); ?></td><td><?= $eTagihan($item['keterangan']); ?></td><td><?= $eTagihan($item['dicatat_oleh']); ?></td></tr><?php } ?>
      </tbody>
    </table></div></div>
  </section>
</div>
<style>
  .invoice-list { display:grid; gap:12px; }
  .invoice-card { padding:18px; border:1px solid var(--pv-border); border-radius:12px; background:var(--pv-surface); transition: border-color 150ms var(--pv-ease); }
  .invoice-card:hover { border-color: var(--pv-border-strong); }
  .invoice-card-top { display:flex; align-items:flex-start; justify-content:space-between; gap:16px; }
  .invoice-identity { display:grid; gap:4px; min-width:0; }
  .invoice-title-line { display:flex; align-items:center; flex-wrap:wrap; gap:8px; }
  .invoice-title-line > strong { color:var(--pv-ink); font-size:1rem; font-family:'Fira Code', monospace; }
  .invoice-kind { padding:3px 9px; border-radius:999px; background:var(--pv-accent-soft); color:var(--pv-brand); font-size:.72rem; font-weight:700; }
  .invoice-party { overflow-wrap:anywhere; color:var(--pv-ink); font-weight:600; }
  .invoice-date, .invoice-card-details span { color:var(--pv-muted); font-size:.78rem; }
  .invoice-card-top > .badge { flex:0 0 auto; padding:6px 10px; }
  .invoice-card-details { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:12px; margin-top:16px; padding:14px 0; border-top:1px solid var(--pv-border); border-bottom:1px solid var(--pv-border); }
  .invoice-card-details > div { display:grid; gap:4px; min-width:0; }
  .invoice-card-details strong { overflow-wrap:anywhere; color:var(--pv-ink); font-size:.9rem; font-variant-numeric:tabular-nums; }
  .invoice-card-details .invoice-balance strong { color:var(--pv-brand); }
  .invoice-card-actions { display:flex; align-items:flex-start; flex-wrap:wrap; gap:10px; padding-top:14px; }
  .invoice-card-actions > .btn, .invoice-payment > summary { min-height:36px; }
  .invoice-payment { position:relative; }
  .invoice-payment > summary { display:flex; align-items:center; justify-content:center; padding:6px 12px; border:1px solid var(--pv-border-strong); border-radius:8px; color:var(--pv-ink); background:var(--pv-surface-2); cursor:pointer; font-size:.82rem; font-weight:600; list-style:none; }
  .invoice-payment > summary::-webkit-details-marker { display:none; }
  .invoice-payment > summary::after { margin-left:8px; content:"+"; font-size:1rem; }
  .invoice-payment[open] > summary::after { content:"−"; }
  .invoice-payment[open] { flex:1 1 100%; }
  .invoice-payment-form { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:10px; margin-top:12px; padding:14px; border:1px solid var(--pv-border); border-radius:10px; background:var(--pv-surface-2); }
  .invoice-payment-form label { display:grid; gap:5px; color:var(--pv-muted); font-size:.78rem; }
  .invoice-payment-form .invoice-payment-note { grid-column:1 / -1; }
  .invoice-payment-form button { justify-self:start; }
  .invoice-empty { margin:0; padding:24px; border:1px dashed var(--pv-border); border-radius:10px; color:var(--pv-muted); text-align:center; }
  @media (max-width:700px) {
    .invoice-card { padding:14px; }
    .invoice-card-details { grid-template-columns:repeat(2, minmax(0, 1fr)); gap:12px 8px; }
    .invoice-card-details strong { font-size:.82rem; }
  }
  @media (max-width:420px) {
    .invoice-card-top { gap:8px; }
    .invoice-payment-form { grid-template-columns:1fr; }
    .invoice-payment-form .invoice-payment-note { grid-column:auto; }
  }
</style>
