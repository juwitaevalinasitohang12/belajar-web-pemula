<?php
require_once __DIR__ . '/../includes/akses.php';
pvWajib('masuk');
// Ringkasan inventori, transaksi harian, tagihan, dan stok yang perlu diperiksa.
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/transactions/nomor_faktur.php';
$homeErrors = [];
try {
    migrasiNomorFakturLama($konek);
} catch (Throwable $error) {
    $homeErrors[] = 'Nomor faktur lama belum dapat disusun ulang.';
    error_log('Gagal menormalkan nomor faktur dashboard: ' . $error->getMessage());
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    require_once __DIR__ . '/transactions/sales/penjualan_schema.php';
    require_once __DIR__ . '/reports/tagihan_schema.php';
} catch (Throwable $error) {
    $homeErrors[] = 'Sebagian ringkasan penjualan belum dapat dimuat.';
    error_log('Gagal menyiapkan tabel ringkasan dashboard: ' . $error->getMessage());
}

function homeCount(mysqli $db, string $sql): int
{
    global $homeErrors;
    try {
        $result = mysqli_query($db, $sql);
        $row = mysqli_fetch_row($result);
        mysqli_free_result($result);
        return (int) ($row[0] ?? 0);
    } catch (Throwable $error) {
        $homeErrors[] = 'Beberapa angka ringkasan tidak dapat dimuat.';
        error_log('Gagal mengambil angka dashboard: ' . $error->getMessage());
        return 0;
    }
}

function homeRows(mysqli $db, string $sql): array
{
    global $homeErrors;
    try {
        $result = mysqli_query($db, $sql);
        $rows = [];
        while ($row = mysqli_fetch_assoc($result)) $rows[] = $row;
        mysqli_free_result($result);
        return $rows;
    } catch (Throwable $error) {
        $homeErrors[] = 'Sebagian daftar dashboard tidak dapat dimuat.';
        error_log('Gagal mengambil daftar dashboard: ' . $error->getMessage());
        return [];
    }
}

$peranHome = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$peranHome = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'][$peranHome] ?? $peranHome;
$dapatBeli = in_array($peranHome, ['admin', 'pembeli'], true);
$dapatJual = in_array($peranHome, ['admin', 'penjual'], true);
$dapatUtang = $dapatBeli;
$dapatPiutang = $dapatJual;

$totalBarang = homeCount($konek, 'SELECT COUNT(*) FROM t_barang WHERE hapus = 0 AND aktif = 1');
$jumlahStok = homeCount($konek, 'SELECT COALESCE(SUM(GREATEST(s.jumlah, 0)), 0)
    FROM t_stock s JOIN t_barang b ON b.kdbar = s.kdbar AND b.hapus = 0 AND b.aktif = 1
    WHERE s.hapus = 0 AND s.aktif = 1');
$nilaiPembelianHariIni = homeCount($konek, 'SELECT COALESCE(SUM(totalbeli), 0) FROM t_mstbeli WHERE flag = 1 AND tglfak = CURRENT_DATE()');
$jumlahPembelianHariIni = homeCount($konek, 'SELECT COUNT(*) FROM t_mstbeli WHERE flag = 1 AND tglfak = CURRENT_DATE()');
$nilaiPenjualanHariIni = homeCount($konek, 'SELECT COALESCE(SUM(totaljual), 0) FROM t_mstjual WHERE flag = 1 AND tglfak = CURRENT_DATE()');
$jumlahPenjualanHariIni = homeCount($konek, 'SELECT COUNT(*) FROM t_mstjual WHERE flag = 1 AND tglfak = CURRENT_DATE()');
$totalUtang = homeCount($konek, 'SELECT COALESCE(SUM(u.sisa), 0)
    FROM t_utang u JOIN t_mstbeli m ON m.id = u.transaksi_id
    WHERE m.flag = 1 AND m.jnsbeli = 1 AND u.sisa > 0');
$jumlahUtang = homeCount($konek, 'SELECT COUNT(*)
    FROM t_utang u JOIN t_mstbeli m ON m.id = u.transaksi_id
    WHERE m.flag = 1 AND m.jnsbeli = 1 AND u.sisa > 0');
$totalPiutang = homeCount($konek, 'SELECT COALESCE(SUM(p.sisa), 0)
    FROM t_piutang p JOIN t_mstjual m ON m.id = p.transaksi_id
    WHERE m.flag = 1 AND m.jnsjual = 1 AND p.sisa > 0');
$jumlahPiutang = homeCount($konek, 'SELECT COUNT(*)
    FROM t_piutang p JOIN t_mstjual m ON m.id = p.transaksi_id
    WHERE m.flag = 1 AND m.jnsjual = 1 AND p.sisa > 0');

$stokPerluDiperiksa = homeRows($konek, "SELECT b.kdbar, b.nama, b.merek, b.satuan, COALESCE(st.jumlah, 0) AS stok
    FROM t_barang b
    LEFT JOIN (
        SELECT kdbar, SUM(GREATEST(jumlah, 0)) AS jumlah
        FROM t_stock WHERE hapus = 0 AND aktif = 1 GROUP BY kdbar
    ) st ON st.kdbar = b.kdbar
    WHERE b.hapus = 0 AND b.aktif = 1 AND COALESCE(st.jumlah, 0) <= 5
    ORDER BY COALESCE(st.jumlah, 0), b.nama LIMIT 10");

$recent = [];
if ($dapatBeli) {
    foreach (homeRows($konek, "SELECT p.id, p.nofaktur, p.tglfak,
        COALESCE((SELECT s.nama_brg FROM t_sup s WHERE s.kode_brg = p.kdpem AND s.hapus = 0 ORDER BY s.status DESC, s.id DESC LIMIT 1), p.kdpem) AS pihak,
        p.totalbeli AS total
        FROM t_mstbeli p WHERE p.flag = 1 ORDER BY p.tglfak DESC, p.id DESC LIMIT 5") as $item) {
        $item['jenis'] = 'Pembelian';
        $item['route'] = 'pembelian';
        $recent[] = $item;
    }
}
if ($dapatJual) {
    foreach (homeRows($konek, "SELECT m.id, m.nofaktur, m.tglfak,
        COALESCE(p.nama, m.kdplg) AS pihak, m.totaljual AS total
        FROM t_mstjual m LEFT JOIN t_pelanggan p ON p.kode = m.kdplg AND p.hapus = 0
        WHERE m.flag = 1 ORDER BY m.tglfak DESC, m.id DESC LIMIT 5") as $item) {
        $item['jenis'] = 'Penjualan';
        $item['route'] = 'penjualan';
        $recent[] = $item;
    }
}
usort($recent, static function ($first, $second) {
    $dateOrder = strcmp((string) $second['tglfak'], (string) $first['tglfak']);
    if ($dateOrder !== 0) return $dateOrder;
    $idOrder = (int) $second['id'] <=> (int) $first['id'];
    return $idOrder !== 0 ? $idOrder : strcmp((string) $first['route'], (string) $second['route']);
});
$recent = array_slice($recent, 0, 5);

$rupiahHome = static fn($amount) => 'Rp ' . number_format((float) $amount, 0, ',', '.');
$eHome = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$formatTanggal = static function ($date) {
    $time = strtotime((string) $date);
    return $time ? date('d/m/Y', $time) : '-';
};
?>
<div class="inventory-module dashboard-home">
  <header class="home-heading">
    <div>
      <span class="module-kicker">Ringkasan</span>
      <h2>Dashboard</h2>
      <p>Ringkasan persediaan dan aktivitas transaksi hari ini.</p>
    </div>
    <div class="home-heading-actions">
      <?php if ($dapatBeli) { ?><a class="btn btn-outline-primary" href="dashboard.php?p=pembelian">+ Pembelian</a><?php } ?>
      <?php if ($dapatJual) { ?><a class="btn btn-primary" href="dashboard.php?p=penjualan">+ Penjualan</a><?php } ?>
    </div>
  </header>

  <section class="home-callout" aria-labelledby="home-callout-title">
    <div class="home-callout-copy">
      <span class="home-callout-eyebrow">Katalog barang</span>
      <h3 id="home-callout-title">Periksa barang sebelum transaksi</h3>
      <p>Pilih produk dari katalog untuk melihat jumlah stok dan menyiapkan transaksi.</p>
      <a class="home-callout-link" href="dashboard.php?p=dtbrg">Buka katalog <span aria-hidden="true">→</span></a>
    </div>
    <div class="home-callout-art" aria-hidden="true">
      <img src="images/dashboard-inventory.svg" alt="">
    </div>
  </section>

  <?php if ($homeErrors) { ?><div class="alert alert-warning" role="status"><?= $eHome(implode(' ', array_unique($homeErrors))); ?></div><?php } ?>

  <section class="dashboard-metrics" aria-label="Ringkasan persediaan dan transaksi hari ini">
    <a class="metric-card" href="dashboard.php?p=dtbrg"><span class="metric-icon" aria-hidden="true"><?= pvIkon('box'); ?></span><div><span>Barang aktif</span><strong><?= number_format($totalBarang); ?></strong><small>Jenis barang yang aktif</small></div></a>
    <a class="metric-card" href="dashboard.php?p=inventori"><span class="metric-icon metric-icon-teal" aria-hidden="true"><?= pvIkon('gudang'); ?></span><div><span>Jumlah stok</span><strong><?= number_format($jumlahStok, 0, ',', '.'); ?></strong><small>Total unit dari semua barang aktif</small></div></a>
    <?php if ($dapatBeli) { ?><a class="metric-card" href="dashboard.php?p=pembelian"><span class="metric-icon metric-icon-amber" aria-hidden="true"><?= pvIkon('keranjang'); ?></span><div><span>Pembelian hari ini</span><strong><?= $eHome($rupiahHome($nilaiPembelianHariIni)); ?></strong><small><?= number_format($jumlahPembelianHariIni); ?> faktur hari ini</small></div></a><?php } ?>
    <?php if ($dapatJual) { ?><a class="metric-card" href="dashboard.php?p=penjualan"><span class="metric-icon metric-icon-green" aria-hidden="true"><?= pvIkon('struk'); ?></span><div><span>Penjualan hari ini</span><strong><?= $eHome($rupiahHome($nilaiPenjualanHariIni)); ?></strong><small><?= number_format($jumlahPenjualanHariIni); ?> faktur hari ini</small></div></a><?php } ?>
  </section>

  <?php if ($dapatUtang || $dapatPiutang) { ?>
  <section class="dashboard-metrics finance-metrics" aria-label="Ringkasan utang dan piutang">
    <?php if ($dapatUtang) { ?><a class="metric-card" href="dashboard.php?p=utang_piutang"><span class="metric-icon metric-icon-amber" aria-hidden="true"><?= pvIkon('dompet'); ?></span><div><span>Sisa utang supplier</span><strong><?= $eHome($rupiahHome($totalUtang)); ?></strong><small><?= number_format($jumlahUtang); ?> faktur belum lunas</small></div></a><?php } ?>
    <?php if ($dapatPiutang) { ?><a class="metric-card" href="dashboard.php?p=utang_piutang"><span class="metric-icon metric-icon-teal" aria-hidden="true"><?= pvIkon('koin'); ?></span><div><span>Sisa piutang pelanggan</span><strong><?= $eHome($rupiahHome($totalPiutang)); ?></strong><small><?= number_format($jumlahPiutang); ?> faktur belum lunas</small></div></a><?php } ?>
  </section>
  <?php } ?>

  <section class="home-panel recent-panel">
    <div class="panel-heading">
      <div><h3>Transaksi terbaru</h3><p>Lima transaksi terakhir yang tersimpan.</p></div>
      <div class="panel-heading-actions">
        <label class="recent-search"><span class="visually-hidden">Cari nomor faktur atau pemasok/pelanggan</span><input type="search" data-recent-search placeholder="Cari transaksi" autocomplete="off"><span class="visually-hidden" data-recent-status role="status"></span></label>
        <?php if ($dapatBeli || $dapatJual) { ?><a href="dashboard.php?p=riwayat">Semua transaksi</a><?php } ?>
      </div>
    </div>
    <div class="table-responsive"><table class="table module-table recent-table">
      <thead><tr><th>Nomor faktur</th><th>Tanggal</th><th>Jenis</th><th>Pemasok / pelanggan</th><th class="text-end">Total</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (!$recent) { ?><tr><td colspan="6" class="empty-row">Belum ada transaksi.</td></tr><?php } ?>
        <?php foreach ($recent as $transaction) { ?>
          <tr><td><strong><?= $eHome($transaction['nofaktur']); ?></strong></td><td><?= $eHome($formatTanggal($transaction['tglfak'])); ?></td><td><span class="transaction-type"><?= $eHome($transaction['jenis']); ?></span></td><td><?= $eHome($transaction['pihak']); ?></td><td class="text-end fw-semibold"><?= $eHome($rupiahHome($transaction['total'])); ?></td><td><a class="transaction-view" href="dashboard.php?p=<?= $eHome($transaction['route']); ?>&amp;detail=<?= (int) $transaction['id']; ?>">Lihat</a></td></tr>
        <?php } ?>
        <?php if ($recent) { ?><tr class="recent-no-match" hidden><td colspan="6" class="empty-row">Tidak ada transaksi yang cocok dengan pencarian.</td></tr><?php } ?>
      </tbody>
    </table></div>
  </section>

  <section class="home-panel stock-check-panel">
    <div class="panel-heading"><div><h3>Stok perlu diperiksa</h3><p><?= number_format(count($stokPerluDiperiksa)); ?> barang memiliki stok 5 atau kurang.</p></div><a href="dashboard.php?p=dtbrg">Kelola barang</a></div>
    <div class="table-responsive"><table class="table module-table low-stock-table align-middle mb-0">
      <thead><tr><th>Kode barang</th><th>Nama barang</th><th>Merek</th><th>Satuan</th><th class="text-end">Jumlah stok</th><th>Status</th></tr></thead>
      <tbody>
        <?php if (!$stokPerluDiperiksa) { ?><tr><td colspan="6" class="empty-row">Semua stok barang lebih dari 5 unit.</td></tr><?php } ?>
        <?php foreach ($stokPerluDiperiksa as $item) { ?><tr><td><?= $eHome($item['kdbar']); ?></td><td><strong><?= $eHome($item['nama']); ?></strong></td><td><?= $eHome($item['merek']); ?></td><td><?= $eHome($item['satuan']); ?></td><td class="text-end"><span class="stock-level<?= (int) $item['stok'] === 0 ? ' is-empty' : ''; ?>"><?= number_format((int) $item['stok']); ?></span></td><td><?= (int) $item['stok'] === 0 ? '<span class="badge bg-warning text-dark">Stok kosong</span>' : '<span class="badge bg-success">Stok menipis</span>'; ?></td></tr><?php } ?>
      </tbody>
    </table></div>
  </section>
</div>
