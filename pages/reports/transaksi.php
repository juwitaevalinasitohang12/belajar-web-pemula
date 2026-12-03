<?php
require_once __DIR__ . '/../../includes/akses.php';
pvWajib('riwayat');
// Riwayat gabungan pembelian dan penjualan sesuai peran pengguna.
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$dipanggilDariDashboard = basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) === 'dashboard.php';
if (empty($_SESSION['username'])) {
    header('Location: ' . ($dipanggilDariDashboard ? 'index.php' : '../../index.php'));
    exit;
}
if (!$dipanggilDariDashboard) {
    header('Location: ../../dashboard.php?p=riwayat');
    exit;
}
require_once __DIR__ . '/../../koneksi.php';

$peranRiwayat = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$peranRiwayat = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'][$peranRiwayat] ?? $peranRiwayat;
$bolehBeliRiwayat = in_array($peranRiwayat, ['admin', 'pembeli'], true);
$bolehJualRiwayat = in_array($peranRiwayat, ['admin', 'penjual'], true);
if (!$bolehBeliRiwayat && !$bolehJualRiwayat) {
    header('Location: ' . ($dipanggilDariDashboard ? 'dashboard.php?p=home' : '../../dashboard.php?p=home'));
    exit;
}
$jenisRiwayat = $_GET['jenis'] ?? 'semua';
$jenisRiwayat = is_string($jenisRiwayat) && in_array($jenisRiwayat, ['semua', 'pembelian', 'penjualan'], true) ? $jenisRiwayat : 'semua';
$cariRiwayat = $_GET['cari'] ?? '';
$cariRiwayat = is_string($cariRiwayat) ? trim($cariRiwayat) : '';
$rowsRiwayat = [];
$errorRiwayat = '';
$eRiwayat = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$rupiahRiwayat = static fn($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');

try {
    $bagianRiwayat = [];
    if ($bolehBeliRiwayat) {
        $bagianRiwayat[] = "SELECT p.id, p.nofaktur, p.tglfak, p.jnsbeli AS jenis_bayar, p.totalbeli AS total,
            'Pembelian' AS jenis_transaksi, 'pembelian' AS rute,
            COALESCE((SELECT s.nama_brg FROM t_sup s WHERE s.kode_brg = p.kdpem AND s.hapus = 0 ORDER BY s.status DESC, s.id DESC LIMIT 1), p.kdpem) AS pihak
            FROM t_mstbeli p WHERE p.flag = 1";
    }
    if ($bolehJualRiwayat) {
        require_once __DIR__ . '/../transactions/sales/penjualan_schema.php';
        $bagianRiwayat[] = "SELECT m.id, m.nofaktur, m.tglfak, m.jnsjual AS jenis_bayar, m.totaljual AS total,
            'Penjualan' AS jenis_transaksi, 'penjualan' AS rute,
            COALESCE(p.nama, m.kdplg) AS pihak
            FROM t_mstjual m LEFT JOIN t_pelanggan p ON p.kode = m.kdplg AND p.hapus = 0 WHERE m.flag = 1";
    }
    $sqlRiwayat = 'SELECT * FROM (' . implode(' UNION ALL ', $bagianRiwayat) . ') riwayat';
    $kondisiRiwayat = [];
    $parameterRiwayat = [];
    $tipeParameterRiwayat = '';
    if ($jenisRiwayat !== 'semua') {
        $kondisiRiwayat[] = 'riwayat.rute = ?';
        $parameterRiwayat[] = $jenisRiwayat;
        $tipeParameterRiwayat .= 's';
    }
    if ($cariRiwayat !== '') {
        $kondisiRiwayat[] = '(riwayat.nofaktur LIKE ? OR riwayat.pihak LIKE ?)';
        $cariLike = '%' . $cariRiwayat . '%';
        $parameterRiwayat[] = $cariLike;
        $parameterRiwayat[] = $cariLike;
        $tipeParameterRiwayat .= 'ss';
    }
    if ($kondisiRiwayat) $sqlRiwayat .= ' WHERE ' . implode(' AND ', $kondisiRiwayat);
    $sqlRiwayat .= ' ORDER BY riwayat.tglfak DESC, riwayat.id DESC LIMIT 200';
    $stmtRiwayat = mysqli_prepare($konek, $sqlRiwayat);
    if ($parameterRiwayat) mysqli_stmt_bind_param($stmtRiwayat, $tipeParameterRiwayat, ...$parameterRiwayat);
    mysqli_stmt_execute($stmtRiwayat);
    $resultRiwayat = mysqli_stmt_get_result($stmtRiwayat);
    while ($row = mysqli_fetch_assoc($resultRiwayat)) $rowsRiwayat[] = $row;
    mysqli_stmt_close($stmtRiwayat);
} catch (Throwable $error) {
    $errorRiwayat = 'Riwayat transaksi belum dapat dimuat. Pastikan tabel transaksi tersedia.';
    error_log('Gagal memuat riwayat transaksi: ' . $error->getMessage());
}
$totalRiwayat = array_sum(array_map(static fn($row) => (float) $row['total'], $rowsRiwayat));
?>
<div class="inventory-module">
  <header class="module-heading"><div><span class="module-kicker">Operasional / Riwayat</span><h2>Riwayat transaksi</h2><p>Gabungan faktur pembelian dan penjualan sesuai akses akun.</p></div>
    <div class="d-flex flex-wrap gap-2"><?php if ($bolehBeliRiwayat) { ?><a class="btn btn-outline-primary" href="dashboard.php?p=pembelian">+ Pembelian</a><?php } ?><?php if ($bolehJualRiwayat) { ?><a class="btn btn-primary" href="dashboard.php?p=penjualan">+ Penjualan</a><?php } ?></div>
  </header>
  <?php if ($errorRiwayat !== '') { ?><div class="alert alert-warning" role="status"><?= $eRiwayat($errorRiwayat); ?></div><?php } ?>
  <div class="supplier-stats">
    <article class="metric-card"><span class="metric-icon" aria-hidden="true"><?= pvIkon('dokumen'); ?></span><div><span>Faktur ditampilkan</span><strong><?= number_format(count($rowsRiwayat)); ?></strong><small>Maksimal 200 transaksi terbaru yang cocok</small></div></article>
    <article class="metric-card"><span class="metric-icon metric-icon-teal" aria-hidden="true"><?= pvIkon('koin'); ?></span><div><span>Nilai transaksi</span><strong><?= $rupiahRiwayat($totalRiwayat); ?></strong><small>Jumlah nilai faktur yang ditampilkan</small></div></article>
  </div>
  <form method="get" action="dashboard.php" class="module-toolbar">
    <input type="hidden" name="p" value="riwayat">
    <label class="d-flex align-items-center gap-2">Jenis
      <select class="form-select" name="jenis">
        <option value="semua" <?= $jenisRiwayat === 'semua' ? 'selected' : ''; ?>>Semua transaksi</option>
        <?php if ($bolehBeliRiwayat) { ?><option value="pembelian" <?= $jenisRiwayat === 'pembelian' ? 'selected' : ''; ?>>Pembelian</option><?php } ?>
        <?php if ($bolehJualRiwayat) { ?><option value="penjualan" <?= $jenisRiwayat === 'penjualan' ? 'selected' : ''; ?>>Penjualan</option><?php } ?>
      </select>
    </label>
    <label class="d-flex align-items-center gap-2">Cari
      <input class="form-control" type="search" name="cari" value="<?= $eRiwayat($cariRiwayat); ?>" placeholder="No. faktur atau pemasok/pelanggan">
    </label>
    <button class="btn btn-primary" type="submit">Cari transaksi</button>
  </form>
  <section class="home-panel">
    <div class="panel-heading"><div><h3>Daftar transaksi</h3><p>Diurutkan dari tanggal terbaru.</p></div></div>
    <div class="module-table-wrap"><div class="table-responsive"><table class="table module-table align-middle mb-0">
      <thead><tr><th>No. faktur</th><th>Tanggal</th><th>Jenis</th><th>Pemasok / pelanggan</th><th>Pembayaran</th><th class="text-end">Total</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (!$rowsRiwayat) { ?><tr><td colspan="7" class="empty-row">Belum ada transaksi yang sesuai.</td></tr><?php } ?>
        <?php foreach ($rowsRiwayat as $item) { ?>
          <tr><td><strong><?= $eRiwayat($item['nofaktur']); ?></strong></td><td><?= $eRiwayat(date('d/m/Y', strtotime($item['tglfak']))); ?></td><td><?= $eRiwayat($item['jenis_transaksi']); ?></td><td><?= $eRiwayat($item['pihak']); ?></td><td><?= (int) $item['jenis_bayar'] === 1 ? 'Kredit' : 'Tunai'; ?></td><td class="text-end"><?= $rupiahRiwayat($item['total']); ?></td><td><?php if ($item['rute'] === 'pembelian') { ?><a class="btn btn-sm btn-outline-primary" href="pages/transactions/pembelian/pembelian_cetak.php?id=<?= (int) $item['id']; ?>" target="_blank" rel="noopener">Lihat</a><?php } else { ?><a class="btn btn-sm btn-outline-primary" href="dashboard.php?p=penjualan&amp;detail=<?= (int) $item['id']; ?>">Lihat</a><?php } ?></td></tr>
        <?php } ?>
      </tbody>
    </table></div></div>
  </section>
</div>
