<?php
require_once __DIR__ . '/../../includes/akses.php';
pvWajib('stok.lihat');
// Menampilkan stok aktif dan riwayat perubahan stok PhoneVault.
require_once __DIR__ . '/../../koneksi.php';
require __DIR__ . '/inventori_schema.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin', 'user', 'pembeli', 'penjual'], true)) $roleAktif = 'user';
$bolehMutasiStok = $roleAktif === 'admin';

// Pesan ini ditampilkan setelah barang masuk atau keluar diproses.
$pesanMutasi = [
    'masuk' => 'Barang masuk berhasil dicatat dan stok telah ditambahkan.',
    'keluar' => 'Barang keluar berhasil dicatat dan stok telah diperbarui.',
    'stok_kurang' => 'Barang keluar tidak dapat diproses karena stok tidak mencukupi.',
    'input' => 'Periksa kembali barang, jumlah, tanggal, dan keterangan.',
    'gagal' => 'Perubahan stok gagal disimpan. Silakan coba lagi.',
];
$kodePesan = (string) ($_GET['pesan'] ?? '');
$stok = [];
$riwayat = [];
$queryError = '';
// Ambil stok aktif dan dua belas perubahan terakhir untuk ditampilkan di halaman.
if ($inventorySchemaError === '') {
    try {
        $stokResult = mysqli_query($konek, 'SELECT b.kdbar, b.nama, b.merek, b.satuan, COALESCE(st.jumlah, 0) AS jumlah, b.ket
            FROM t_barang b
            LEFT JOIN (
                SELECT kdbar, SUM(GREATEST(jumlah, 0)) AS jumlah
                FROM t_stock WHERE hapus = 0 AND aktif = 1 GROUP BY kdbar
            ) st ON st.kdbar = b.kdbar
            WHERE b.hapus = 0 AND b.aktif = 1
            ORDER BY b.nama, b.kdbar');
        while ($row = mysqli_fetch_assoc($stokResult)) $stok[] = $row;
        mysqli_free_result($stokResult);
        $riwayatResult = mysqli_query($konek, 'SELECT no_transaksi, tanggal, jenis, kdbar, nama, jumlah, keterangan, user FROM t_mutasistok ORDER BY id DESC LIMIT 12');
        while ($row = mysqli_fetch_assoc($riwayatResult)) $riwayat[] = $row;
        mysqli_free_result($riwayatResult);
    } catch (Throwable $error) {
        $queryError = 'Data inventori tidak dapat dimuat.';
        error_log('Gagal memuat inventori: ' . $error->getMessage());
    }
}
// Jumlah stok yang ditampilkan hanya menghitung nilai nol ke atas.
$totalUnit = array_sum(array_map(static fn($row) => max(0, (int) $row['jumlah']), $stok));
?>
<div class="inventory-module">
  <header class="module-heading">
    <div><span class="module-kicker">Inventori / PhoneVault</span><h2>Data inventori</h2><p>Pantau stok dan catat setiap pergerakan barang.</p></div>
  </header>

  <?php if ($inventorySchemaError !== '') { ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($inventorySchemaError, ENT_QUOTES, 'UTF-8'); ?></div><?php } ?>
  <?php if ($queryError !== '') { ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($queryError, ENT_QUOTES, 'UTF-8'); ?></div><?php } ?>
  <?php if (isset($pesanMutasi[$kodePesan])) { ?><div class="alert <?= in_array($kodePesan, ['input', 'gagal', 'stok_kurang'], true) ? 'alert-danger' : 'alert-success'; ?>" role="status"><?= htmlspecialchars($pesanMutasi[$kodePesan], ENT_QUOTES, 'UTF-8'); ?></div><?php } ?>

  <!-- Ringkasan cepat jumlah jenis barang, unit, dan catatan mutasi. -->
  <div class="supplier-stats" aria-label="Ringkasan stok">
    <article class="metric-card"><span class="metric-icon" aria-hidden="true"><?= pvIkon('box'); ?></span><div><span>Jenis barang aktif</span><strong><?= count($stok); ?></strong><small>Termasuk barang yang stoknya 0</small></div></article>
    <article class="metric-card"><span class="metric-icon metric-icon-teal" aria-hidden="true"><?= pvIkon('gudang'); ?></span><div><span>Total unit stok</span><strong><?= number_format($totalUnit); ?></strong><small>Total unit dari semua barang aktif</small></div></article>
    <article class="metric-card"><span class="metric-icon" aria-hidden="true"><?= pvIkon('jam'); ?></span><div><span>Riwayat terbaru</span><strong><?= count($riwayat); ?></strong><small>Catatan pergerakan stok terbaru</small></div></article>
  </div>

  <div class="module-toolbar">
    <div class="module-actions">
<?php if ($bolehMutasiStok) { ?>
      <a class="btn btn-primary" href="dashboard.php?p=inventori_masuk">+ Barang masuk</a>
      <a class="btn btn-outline-primary" href="dashboard.php?p=inventori_keluar">− Barang keluar</a>
<?php } ?>
<?php if ($roleAktif === 'admin') { ?>
      <a class="btn btn-outline-secondary" href="dashboard.php?p=dtbrg">Kelola data barang</a>
<?php } else { ?>
      <a class="btn btn-outline-secondary" href="dashboard.php?p=dtbrg">Lihat data barang</a>
<?php } ?>
    </div>
  </div>

  <!-- Daftar stok saat ini dipisahkan dari daftar riwayat pergerakan. -->
  <section class="home-panel mb-3">
    <div class="panel-heading"><div><h3>Stok barang</h3><p>Jumlah saat ini di inventori</p></div></div>
    <div class="module-table-wrap"><div class="table-responsive"><table class="table module-table align-middle">
      <thead><tr><th>No</th><th>Kode</th><th>Nama barang</th><th>Merek</th><th>Satuan</th><th>Jumlah stok</th><th>Status stok</th></tr></thead>
      <tbody>
        <?php if (!$stok) { ?><tr><td colspan="7" class="empty-row">Belum ada barang aktif pada data master.</td></tr><?php } ?>
        <?php foreach ($stok as $index => $item) { ?>
          <tr><td><?= $index + 1; ?></td><td><?= htmlspecialchars($item['kdbar'], ENT_QUOTES, 'UTF-8'); ?></td><td class="fw-semibold"><?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8'); ?></td><td><?= htmlspecialchars($item['merek'], ENT_QUOTES, 'UTF-8'); ?></td><td><?= htmlspecialchars($item['satuan'], ENT_QUOTES, 'UTF-8'); ?></td><td><?= number_format((int) $item['jumlah']); ?></td><td><?= (int) $item['jumlah'] === 0 ? '<span class="badge bg-warning text-dark">Stok kosong</span>' : '<span class="badge bg-success">Tersedia</span>'; ?></td></tr>
        <?php } ?>
      </tbody>
    </table></div></div>
  </section>

  <section class="home-panel">
    <div class="panel-heading"><div><h3>Riwayat barang masuk dan keluar</h3><p>12 perubahan stok terakhir</p></div></div>
    <div class="module-table-wrap"><div class="table-responsive"><table class="table module-table align-middle">
      <thead><tr><th>No. transaksi</th><th>Tanggal</th><th>Jenis</th><th>Barang</th><th>Jumlah</th><th>Keterangan</th><th>Petugas</th></tr></thead>
      <tbody>
        <?php if (!$riwayat) { ?><tr><td colspan="7" class="empty-row">Riwayat pergerakan stok belum tersedia.</td></tr><?php } ?>
        <?php foreach ($riwayat as $item) { ?>
          <tr><td><?= htmlspecialchars($item['no_transaksi'], ENT_QUOTES, 'UTF-8'); ?></td><td><?= htmlspecialchars($item['tanggal'], ENT_QUOTES, 'UTF-8'); ?></td><td><?= $item['jenis'] === 'masuk' ? 'Masuk' : 'Keluar'; ?></td><td class="text-start"><?= htmlspecialchars($item['kdbar'] . ' · ' . $item['nama'], ENT_QUOTES, 'UTF-8'); ?></td><td><?= number_format((int) $item['jumlah']); ?></td><td class="text-start"><?= htmlspecialchars($item['keterangan'], ENT_QUOTES, 'UTF-8'); ?></td><td><?= htmlspecialchars($item['user'], ENT_QUOTES, 'UTF-8'); ?></td></tr>
        <?php } ?>
      </tbody>
    </table></div></div>
  </section>
</div>
