<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('retur');
// Retur pembelian ke supplier: pilih item dari faktur yang sudah tersimpan.
require_once __DIR__ . '/../../../koneksi.php';
require_once __DIR__ . '/../../inventory/inventori_schema.php';
require_once __DIR__ . '/retur_schema.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin', 'user', 'pembeli', 'penjual'], true)) $roleAktif = 'user';

// Hanya admin dan pembeli yang boleh mengakses retur
if ($roleAktif === 'penjual') {
    http_response_code(403);
    exit('<div class="alert alert-danger">Anda tidak memiliki izin untuk mengakses retur pembelian.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=home", 2000);</script>');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$eRetur = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$rupiahRetur = static fn($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
$pesanRetur = [
    'simpan' => ['success', 'Retur berhasil disimpan dan stok sudah dikurangi.'],
    'input' => ['danger', 'Periksa kembali faktur, tanggal, jumlah, dan keterangan retur.'],
    'jumlah' => ['warning', 'Jumlah retur melebihi sisa barang pada faktur.'],
    'stok' => ['warning', 'Stok yang tersedia tidak cukup untuk retur sebanyak itu.'],
    'faktur' => ['warning', 'Faktur atau barang tidak ditemukan, atau barang sudah dinonaktifkan.'],
    'gagal' => ['danger', 'Retur belum dapat disimpan. Silakan coba lagi.'],
];
$kodePesanRetur = $_GET['pesan'] ?? '';
$pesanAktifRetur = is_string($kodePesanRetur) ? ($pesanRetur[$kodePesanRetur] ?? null) : null;
if (empty($_SESSION['csrf_retur'])) $_SESSION['csrf_retur'] = bin2hex(random_bytes(32));

$itemPembelian = [];
$riwayatRetur = [];
$jumlahReturHariIni = 0;
$nilaiReturHariIni = 0.0;
$errorRetur = '';
try {
    $sqlItem = "SELECT d.id, d.nofaktur, d.kdbrg, d.nama, d.satuan, d.jumlah AS jumlah_beli,
                       d.hrgstn, p.tglfak, COALESCE(s.nama_brg, p.kdpem) AS supplier,
                       GREATEST(d.jumlah - COALESCE(r.jumlah_retur, 0), 0) AS sisa
                FROM t_detbeli d
                JOIN t_mstbeli p ON p.nofaktur = d.nofaktur AND p.flag = 1
                LEFT JOIN t_sup s ON s.kode_brg = p.kdpem AND s.hapus = 0
                LEFT JOIN (SELECT dr.detail_beli_id, SUM(dr.jumlah) AS jumlah_retur
                           FROM t_detreturbeli dr
                           JOIN t_mstreturbeli mr ON mr.id = dr.retur_id
                           GROUP BY dr.detail_beli_id) r ON r.detail_beli_id = d.id
                WHERE d.flag = 1
                ORDER BY p.tglfak DESC, p.id DESC, d.id";
    $resultItem = mysqli_query($konek, $sqlItem);
    while ($row = mysqli_fetch_assoc($resultItem)) $itemPembelian[] = $row;
    mysqli_free_result($resultItem);

    $resultRetur = mysqli_query($konek, "SELECT mr.id, mr.no_retur, mr.nofaktur, mr.tglretur, dr.nama, dr.kdbrg, dr.satuan, dr.jumlah, dr.total, mr.ket, mr.dibuat_pada,
                                                 COALESCE((SELECT s.nama_brg FROM t_sup s WHERE s.kode_brg = mr.kdpem AND s.hapus = 0 ORDER BY s.status DESC, s.id DESC LIMIT 1), mr.kdpem) AS supplier
                                          FROM t_mstreturbeli mr
                                          JOIN t_detreturbeli dr ON dr.retur_id = mr.id
                                          ORDER BY mr.tglretur DESC, mr.id DESC, dr.id LIMIT 50");
    while ($row = mysqli_fetch_assoc($resultRetur)) $riwayatRetur[] = $row;
    mysqli_free_result($resultRetur);

    $resultHariIni = mysqli_query($konek, 'SELECT COUNT(*) AS jumlah, COALESCE(SUM(total), 0) AS nilai FROM t_mstreturbeli WHERE tglretur = CURRENT_DATE()');
    $ringkasanHariIni = mysqli_fetch_assoc($resultHariIni) ?: [];
    $jumlahReturHariIni = (int) ($ringkasanHariIni['jumlah'] ?? 0);
    $nilaiReturHariIni = (float) ($ringkasanHariIni['nilai'] ?? 0);
    mysqli_free_result($resultHariIni);
} catch (Throwable $error) {
    $errorRetur = 'Data retur tidak dapat dimuat. Periksa koneksi dan struktur database.';
    error_log('Gagal memuat modul retur PhoneVault: ' . $error->getMessage());
}

$jumlahBarisTersedia = count(array_filter($itemPembelian, static fn($item) => (int) $item['sisa'] > 0));
?>
<div class="inventory-module return-page">
  <header class="module-heading">
    <div><span class="module-kicker">Transaksi / Retur pembelian</span><h2>Retur barang ke supplier</h2><p>Catat barang dari faktur pembelian yang dikembalikan. Stok akan berkurang setelah retur disimpan.</p></div>
  </header>

  <?php if ($pesanAktifRetur) { ?><div class="alert alert-<?= $eRetur($pesanAktifRetur[0]); ?>" role="status"><?= $eRetur($pesanAktifRetur[1]); ?></div><?php } ?>
  <?php if ($errorRetur !== '') { ?><div class="alert alert-danger" role="alert"><?= $eRetur($errorRetur); ?></div><?php } ?>

  <div class="supplier-stats return-stats">
    <article class="metric-card"><span class="metric-icon metric-icon-amber" aria-hidden="true"><?= pvIkon('putar'); ?></span><div><span>Retur hari ini</span><strong><?= number_format($jumlahReturHariIni); ?></strong><small>Transaksi retur tercatat</small></div></article>
    <article class="metric-card"><span class="metric-icon metric-icon-amber" aria-hidden="true"><?= pvIkon('koin'); ?></span><div><span>Nilai retur hari ini</span><strong><?= $rupiahRetur($nilaiReturHariIni); ?></strong><small>Dihitung dari harga beli barang</small></div></article>
    <article class="metric-card"><span class="metric-icon metric-icon-green" aria-hidden="true"><?= pvIkon('box'); ?></span><div><span>Barang tersedia</span><strong><?= number_format($jumlahBarisTersedia); ?></strong><small>Baris faktur masih bisa diretur</small></div></article>
  </div>

  <section class="edit-form-card return-form-card">
    <div class="return-section-heading"><span class="return-section-icon" aria-hidden="true">↩</span><div><h3>Catat retur</h3><p>Pilih barang dari faktur pembelian yang sesuai.</p></div></div>
    <form method="post" action="pages/transactions/return/retur_simpan.php" class="return-form">
      <input type="hidden" name="csrf_token" value="<?= $eRetur($_SESSION['csrf_retur']); ?>">
      <div class="return-field return-field-wide"><label class="form-label" for="returnItem">Faktur dan barang</label>
        <select class="form-select" name="detail_beli_id" id="returnItem" required <?= ($jumlahBarisTersedia === 0 || $errorRetur !== '') ? 'disabled' : ''; ?>>
          <option value="">Pilih barang dari faktur</option>
          <?php foreach ($itemPembelian as $item) { if ((int) $item['sisa'] < 1) continue; ?>
            <option value="<?= (int) $item['id']; ?>" data-sisa="<?= (int) $item['sisa']; ?>" data-tanggal="<?= $eRetur($item['tglfak']); ?>"><?= $eRetur($item['nofaktur'] . ' · ' . $item['nama'] . ' · ' . $item['supplier'] . ' · sisa ' . $item['sisa'] . ' ' . $item['satuan']); ?></option>
          <?php } ?>
        </select>
        <?php if ($jumlahBarisTersedia === 0 && $errorRetur === '') { ?><small class="return-help">Belum ada barang dari faktur pembelian yang dapat diretur.</small><?php } ?>
      </div>
      <div class="return-field"><label class="form-label" for="returnDate">Tanggal retur</label><input class="form-control" type="date" id="returnDate" name="tanggal" value="<?= date('Y-m-d'); ?>" max="<?= date('Y-m-d'); ?>" required></div>
      <div class="return-field"><label class="form-label" for="returnQuantity">Jumlah</label><input class="form-control" type="number" id="returnQuantity" name="jumlah" min="1" step="1" inputmode="numeric" required disabled><small class="return-help" id="returnQuantityHelp">Pilih barang untuk melihat jumlah maksimal.</small></div>
      <div class="return-field return-field-wide"><label class="form-label" for="returnReason">Alasan / keterangan</label><textarea class="form-control" id="returnReason" name="keterangan" rows="3" maxlength="255" placeholder="Contoh: barang rusak atau tidak sesuai pesanan" required></textarea></div>
      <div class="return-actions"><button class="btn btn-primary" type="submit" <?= ($jumlahBarisTersedia === 0 || $errorRetur !== '') ? 'disabled' : ''; ?>>Simpan retur</button><a class="btn btn-outline-secondary" href="dashboard.php?p=pembelian">Lihat faktur pembelian</a></div>
    </form>
  </section>

  <section class="home-panel return-history">
    <div class="panel-heading"><div><h3>Riwayat retur</h3><p><?= count($riwayatRetur); ?> transaksi terakhir, maksimal 50 data.</p></div></div>
    <div class="table-responsive"><table class="table module-table align-middle mb-0">
      <thead><tr><th>No. retur</th><th>Tanggal</th><th>Faktur asal</th><th>Supplier</th><th>Barang</th><th class="text-end">Jumlah</th><th class="text-end">Nilai</th><th>Keterangan</th></tr></thead>
      <tbody>
        <?php if (!$riwayatRetur) { ?><tr><td colspan="8" class="empty-row">Belum ada retur. Retur yang disimpan akan tampil di sini.</td></tr><?php } ?>
        <?php foreach ($riwayatRetur as $item) { ?><tr><td><strong><?= $eRetur($item['no_retur']); ?></strong></td><td><?= $eRetur(date('d M Y', strtotime($item['tglretur']))); ?></td><td><a href="dashboard.php?p=pembelian&amp;cari=<?= rawurlencode($item['nofaktur']); ?>"><?= $eRetur($item['nofaktur']); ?></a></td><td><?= $eRetur($item['supplier']); ?></td><td><?= $eRetur($item['nama']); ?><small class="d-block text-muted"><?= $eRetur($item['kdbrg']); ?></small></td><td class="text-end"><?= number_format((int) $item['jumlah']); ?> <?= $eRetur($item['satuan']); ?></td><td class="text-end"><?= $rupiahRetur($item['total']); ?></td><td><?= $eRetur($item['ket']); ?></td></tr><?php } ?>
      </tbody>
    </table></div>
    <p class="return-footnote">Nilai retur memakai harga beli pada faktur asal. Stok berkurang dan riwayat mutasi dicatat saat retur disimpan.</p>
  </section>
</div>
<script>
  (() => {
    const itemSelect = document.getElementById('returnItem');
    const quantityInput = document.getElementById('returnQuantity');
    const quantityHelp = document.getElementById('returnQuantityHelp');
    const returnDate = document.getElementById('returnDate');
    if (!itemSelect || !quantityInput) return;
    const syncReturnLimit = () => {
      const option = itemSelect.selectedOptions[0];
      const max = Number(option?.dataset.sisa || 0);
      quantityInput.max = String(max || 1);
      quantityInput.disabled = max < 1;
      quantityInput.value = '';
      quantityHelp.textContent = max ? `Maksimal ${max} unit dapat diretur.` : 'Pilih barang untuk melihat jumlah maksimal.';
      if (returnDate && option?.dataset.tanggal) returnDate.min = option.dataset.tanggal;
    };
    itemSelect.addEventListener('change', syncReturnLimit);
  })();
</script>
