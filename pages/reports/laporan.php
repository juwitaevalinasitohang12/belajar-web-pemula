<?php
// Laporan sesuai peran: pembeli dan admin melihat pembelian, penjual melihat penjualan, semua peran melihat stok.
require_once __DIR__ . '/../../includes/akses.php';
pvWajib('laporan');

require_once __DIR__ . '/../../koneksi.php';
require __DIR__ . '/../inventory/inventori_schema.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../transactions/sales/penjualan_schema.php';
require_once __DIR__ . '/tagihan_schema.php';

$peranLaporan = pvPeranAktif();
$lihatPembelian = in_array($peranLaporan, ['admin', 'pembeli'], true);
$lihatPenjualan = in_array($peranLaporan, ['admin', 'penjual'], true);
$lihatUtang = $lihatPembelian;
$lihatPiutang = $lihatPenjualan;

$tanggalValid = static function ($value): bool {
    return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)
        && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4));
};
$tanggalMulai = $tanggalValid($_GET['mulai'] ?? null) ? $_GET['mulai'] : date('Y-m-01');
$tanggalAkhir = $tanggalValid($_GET['akhir'] ?? null) ? $_GET['akhir'] : date('Y-m-d');

$eLaporan = static fn($nilai) => htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
$rupiahLaporan = static fn($nilai) => 'Rp ' . number_format((float) $nilai, 0, ',', '.');

$laporanError = '';
$ringkasanBeli = ['jumlah' => 0, 'total' => 0];
$rincianBeli = [];
$ringkasanJual = ['jumlah' => 0, 'total' => 0];
$rincianJual = [];
$ringkasanStok = ['jenis' => 0, 'unit' => 0];
$sisaUtang = 0;
$sisaPiutang = 0;

try {
    if ($tanggalMulai > $tanggalAkhir) {
        throw new RuntimeException('Tanggal awal tidak boleh lebih akhir daripada tanggal akhir.');
    }

    if ($lihatPembelian) {
        $stmt = mysqli_prepare($konek, 'SELECT COUNT(*) AS jumlah, COALESCE(SUM(totalbeli), 0) AS total FROM t_mstbeli WHERE flag = 1 AND tglfak BETWEEN ? AND ?');
        mysqli_stmt_bind_param($stmt, 'ss', $tanggalMulai, $tanggalAkhir);
        mysqli_stmt_execute($stmt);
        $ringkasanBeli = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: $ringkasanBeli;
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare($konek, "SELECT m.id, m.nofaktur, m.tglfak,
            COALESCE((SELECT s.nama_brg FROM t_sup s WHERE s.kode_brg = m.kdpem AND s.hapus = 0 ORDER BY s.status DESC, s.id DESC LIMIT 1), m.kdpem) AS supplier,
            m.totalbeli, m.jnsbeli
            FROM t_mstbeli m
            WHERE m.flag = 1 AND m.tglfak BETWEEN ? AND ?
            ORDER BY m.tglfak DESC, m.id DESC LIMIT 200");
        mysqli_stmt_bind_param($stmt, 'ss', $tanggalMulai, $tanggalAkhir);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) $rincianBeli[] = $row;
        mysqli_stmt_close($stmt);
    }

    if ($lihatPenjualan) {
        $stmt = mysqli_prepare($konek, 'SELECT COUNT(*) AS jumlah, COALESCE(SUM(totaljual), 0) AS total FROM t_mstjual WHERE flag = 1 AND tglfak BETWEEN ? AND ?');
        mysqli_stmt_bind_param($stmt, 'ss', $tanggalMulai, $tanggalAkhir);
        mysqli_stmt_execute($stmt);
        $ringkasanJual = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: $ringkasanJual;
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare($konek, "SELECT m.id, m.nofaktur, m.tglfak, m.jnsjual, m.totaljual,
            COALESCE(p.nama, m.kdplg) AS pelanggan
            FROM t_mstjual m
            LEFT JOIN t_pelanggan p ON p.kode = m.kdplg AND p.hapus = 0
            WHERE m.flag = 1 AND m.tglfak BETWEEN ? AND ?
            ORDER BY m.tglfak DESC, m.id DESC LIMIT 200");
        mysqli_stmt_bind_param($stmt, 'ss', $tanggalMulai, $tanggalAkhir);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) $rincianJual[] = $row;
        mysqli_stmt_close($stmt);
    }

    $stokResult = mysqli_query($konek, 'SELECT COUNT(*) AS jenis, COALESCE(SUM(COALESCE(st.jumlah, 0)), 0) AS unit
        FROM t_barang b
        LEFT JOIN (
            SELECT kdbar, SUM(GREATEST(jumlah, 0)) AS jumlah
            FROM t_stock WHERE hapus = 0 AND aktif = 1 GROUP BY kdbar
        ) st ON st.kdbar = b.kdbar
        WHERE b.hapus = 0 AND b.aktif = 1');
    $ringkasanStok = mysqli_fetch_assoc($stokResult) ?: $ringkasanStok;
    mysqli_free_result($stokResult);

    if ($lihatUtang) {
        $hasil = mysqli_query($konek, 'SELECT COALESCE(SUM(u.sisa), 0) AS sisa
            FROM t_utang u JOIN t_mstbeli m ON m.id = u.transaksi_id
            WHERE m.flag = 1 AND m.jnsbeli = 1 AND u.sisa > 0');
        $sisaUtang = (float) (mysqli_fetch_assoc($hasil)['sisa'] ?? 0);
        mysqli_free_result($hasil);
    }
    if ($lihatPiutang) {
        $hasil = mysqli_query($konek, 'SELECT COALESCE(SUM(p.sisa), 0) AS sisa
            FROM t_piutang p JOIN t_mstjual m ON m.id = p.transaksi_id
            WHERE m.flag = 1 AND m.jnsjual = 1 AND p.sisa > 0');
        $sisaPiutang = (float) (mysqli_fetch_assoc($hasil)['sisa'] ?? 0);
        mysqli_free_result($hasil);
    }
} catch (Throwable $error) {
    $laporanError = $error instanceof RuntimeException
        ? $error->getMessage()
        : 'Laporan belum dapat dimuat. Pastikan tabel transaksi dan inventori sudah tersedia.';
    error_log('Gagal memuat laporan PhoneVault: ' . $error->getMessage());
}

// Judul dan isi mengikuti peran yang login.
if ($lihatPenjualan && !$lihatPembelian) {
    $judulLaporan = 'Laporan penjualan & stok';
    $deskripsiLaporan = 'Pantau nilai penjualan dalam periode tertentu, piutang pelanggan, dan posisi persediaan saat ini.';
} elseif ($lihatPembelian && !$lihatPenjualan) {
    $judulLaporan = 'Laporan pembelian & stok';
    $deskripsiLaporan = 'Pantau nilai pembelian dalam periode tertentu, utang supplier, dan posisi persediaan saat ini.';
} else {
    $judulLaporan = 'Laporan pembelian, penjualan & stok';
    $deskripsiLaporan = 'Pantau nilai transaksi, utang, piutang, dan posisi persediaan dalam periode tertentu.';
}
?>
<div class="inventory-module report-page">
  <header class="module-heading">
    <div>
      <span class="module-kicker">Ringkasan / Laporan</span>
      <h2><?= $eLaporan($judulLaporan); ?></h2>
      <p><?= $eLaporan($deskripsiLaporan); ?></p>
    </div>
    <button class="btn btn-outline-secondary" type="button" onclick="window.print()">Cetak laporan</button>
  </header>

  <?php if ($laporanError !== '') { ?><div class="alert alert-warning" role="status"><?= $eLaporan($laporanError); ?></div><?php } ?>

  <form method="get" action="dashboard.php" class="module-toolbar report-filter">
    <input type="hidden" name="p" value="laporan">
    <label class="d-flex align-items-center gap-2">Dari <input class="form-control" type="date" name="mulai" value="<?= $eLaporan($tanggalMulai); ?>" required></label>
    <label class="d-flex align-items-center gap-2">Sampai <input class="form-control" type="date" name="akhir" value="<?= $eLaporan($tanggalAkhir); ?>" required></label>
    <button class="btn btn-primary" type="submit">Tampilkan</button>
  </form>

  <div class="supplier-stats report-stats">
    <?php if ($lihatPembelian) { ?>
      <article class="metric-card"><span class="metric-icon metric-icon-amber" aria-hidden="true"><?= pvIkon('keranjang'); ?></span><div><span>Transaksi pembelian</span><strong><?= number_format((int) $ringkasanBeli['jumlah']); ?></strong><small><?= $eLaporan($tanggalMulai); ?> s.d. <?= $eLaporan($tanggalAkhir); ?></small></div></article>
      <article class="metric-card"><span class="metric-icon metric-icon-amber" aria-hidden="true"><?= pvIkon('koin'); ?></span><div><span>Total pembelian</span><strong><?= $rupiahLaporan($ringkasanBeli['total']); ?></strong><small>Nilai faktur aktif pada periode terpilih</small></div></article>
    <?php } ?>
    <?php if ($lihatPenjualan) { ?>
      <article class="metric-card"><span class="metric-icon metric-icon-green" aria-hidden="true"><?= pvIkon('struk'); ?></span><div><span>Transaksi penjualan</span><strong><?= number_format((int) $ringkasanJual['jumlah']); ?></strong><small><?= $eLaporan($tanggalMulai); ?> s.d. <?= $eLaporan($tanggalAkhir); ?></small></div></article>
      <article class="metric-card"><span class="metric-icon metric-icon-green" aria-hidden="true"><?= pvIkon('koin'); ?></span><div><span>Total penjualan</span><strong><?= $rupiahLaporan($ringkasanJual['total']); ?></strong><small>Nilai faktur aktif pada periode terpilih</small></div></article>
    <?php } ?>
    <article class="metric-card"><span class="metric-icon metric-icon-teal" aria-hidden="true"><?= pvIkon('gudang'); ?></span><div><span>Persediaan saat ini</span><strong><?= number_format((int) $ringkasanStok['unit']); ?></strong><small><?= number_format((int) $ringkasanStok['jenis']); ?> jenis barang aktif</small></div></article>
    <?php if ($lihatUtang) { ?><article class="metric-card"><span class="metric-icon metric-icon-amber" aria-hidden="true"><?= pvIkon('dompet'); ?></span><div><span>Sisa utang supplier</span><strong><?= $rupiahLaporan($sisaUtang); ?></strong><small>Sama dengan ringkasan dashboard</small></div></article><?php } ?>
    <?php if ($lihatPiutang) { ?><article class="metric-card"><span class="metric-icon metric-icon-teal" aria-hidden="true"><?= pvIkon('koin'); ?></span><div><span>Sisa piutang pelanggan</span><strong><?= $rupiahLaporan($sisaPiutang); ?></strong><small>Sama dengan ringkasan dashboard</small></div></article><?php } ?>
  </div>

  <?php if ($lihatPembelian) { ?>
  <section class="home-panel">
    <div class="panel-heading">
      <div><h3>Rincian pembelian</h3><p>Maksimal 200 faktur dalam periode terpilih</p></div>
      <a href="dashboard.php?p=pembelian">Buka transaksi</a>
    </div>
    <div class="module-table-wrap"><div class="table-responsive"><table class="table module-table align-middle">
      <thead><tr><th>No. faktur</th><th>Tanggal</th><th>Supplier</th><th>Pembayaran</th><th class="text-end">Total</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (!$rincianBeli) { ?><tr><td colspan="6" class="empty-row">Belum ada pembelian pada periode ini.</td></tr><?php } ?>
        <?php foreach ($rincianBeli as $item) { ?>
          <tr>
            <td><strong><?= $eLaporan($item['nofaktur']); ?></strong></td>
            <td><?= $eLaporan(date('d/m/Y', strtotime((string) $item['tglfak']))); ?></td>
            <td><?= $eLaporan($item['supplier']); ?></td>
            <td><span class="sale-payment<?= (int) $item['jnsbeli'] === 1 ? ' is-credit' : ''; ?>"><?= (int) $item['jnsbeli'] === 1 ? 'Kredit' : 'Tunai'; ?></span></td>
            <td class="text-end fw-semibold"><?= $rupiahLaporan($item['totalbeli']); ?></td>
            <td><a class="btn btn-sm btn-outline-primary" href="pages/transactions/pembelian/pembelian_cetak.php?id=<?= (int) $item['id']; ?>" target="_blank" rel="noopener">Cetak</a></td>
          </tr>
        <?php } ?>
      </tbody>
    </table></div></div>
  </section>
  <?php } ?>

  <?php if ($lihatPenjualan) { ?>
  <section class="home-panel">
    <div class="panel-heading">
      <div><h3>Rincian penjualan</h3><p>Maksimal 200 faktur dalam periode terpilih</p></div>
      <a href="dashboard.php?p=penjualan">Buka transaksi</a>
    </div>
    <div class="module-table-wrap"><div class="table-responsive"><table class="table module-table align-middle">
      <thead><tr><th>No. faktur</th><th>Tanggal</th><th>Pelanggan</th><th>Pembayaran</th><th class="text-end">Total</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (!$rincianJual) { ?><tr><td colspan="6" class="empty-row">Belum ada penjualan pada periode ini.</td></tr><?php } ?>
        <?php foreach ($rincianJual as $item) { ?>
          <tr>
            <td><strong><?= $eLaporan($item['nofaktur']); ?></strong></td>
            <td><?= $eLaporan(date('d/m/Y', strtotime((string) $item['tglfak']))); ?></td>
            <td><?= $eLaporan($item['pelanggan']); ?></td>
            <td><span class="sale-payment<?= (int) $item['jnsjual'] === 1 ? ' is-credit' : ''; ?>"><?= (int) $item['jnsjual'] === 1 ? 'Kredit' : 'Tunai'; ?></span></td>
            <td class="text-end fw-semibold"><?= $rupiahLaporan($item['totaljual']); ?></td>
            <td><a class="btn btn-sm btn-outline-primary" href="pages/transactions/sales/penjualan_cetak.php?id=<?= (int) $item['id']; ?>" target="_blank" rel="noopener">Cetak</a></td>
          </tr>
        <?php } ?>
      </tbody>
    </table></div></div>
  </section>
  <?php } ?>
</div>
<style>@media print { .app-sidebar,.workspace-header,.report-filter,.module-heading button,.app-footer { display:none!important } .app-layout { padding:0!important } .app-main-content { border:0!important; box-shadow:none!important; padding:0!important } }</style>
