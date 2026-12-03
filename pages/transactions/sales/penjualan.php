<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('penjualan');
// Penjualan menghubungkan harga master, stok, pelanggan, dan sales.
require_once __DIR__ . '/../../../koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../../inventory/inventori_schema.php';
require_once __DIR__ . '/penjualan_schema.php';
if (empty($_SESSION['csrf_penjualan'])) $_SESSION['csrf_penjualan'] = bin2hex(random_bytes(32));

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin', 'user', 'pembeli', 'penjual'], true)) $roleAktif = 'user';

// Hanya admin dan penjual yang boleh akses penjualan
if ($roleAktif === 'pembeli') {
    http_response_code(403);
    exit('<div class="alert alert-danger">Anda tidak memiliki izin untuk mengakses penjualan.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=home", 2000);</script>');
}

$eJual = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$roleJual = $roleAktif; // dipakai untuk label tombol harga jual
$rupiahJual = static fn($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
$pesanJual = ['simpan' => ['success', 'Transaksi penjualan berhasil disimpan dan stok sudah diperbarui.'], 'input' => ['danger', 'Periksa data pelanggan, barang, jumlah, tanggal, dan pembayaran.'], 'stok' => ['warning', 'Jumlah barang melebihi stok yang tersedia.'], 'harga' => ['warning', 'Salah satu barang belum memiliki harga jual aktif. Atur harga terlebih dahulu.'], 'pelanggan' => ['warning', 'Pelanggan tidak ditemukan atau sudah dinonaktifkan.'], 'sales' => ['warning', 'Data sales tidak ditemukan atau sudah dinonaktifkan.'], 'gagal' => ['danger', 'Transaksi gagal disimpan. Silakan coba lagi.']];
$kodePesanJual = $_GET['pesan'] ?? '';
$pesanAktifJual = is_string($kodePesanJual) ? ($pesanJual[$kodePesanJual] ?? null) : null;
$pelangganAktif = [];
$salesAktif = [];
$barangJual = [];
$transaksiJual = [];
$detailJual = null;
$barisDetailJual = [];
$errorJual = '';
try {
    foreach (mysqli_query($konek, 'SELECT id, kode, nama FROM t_pelanggan WHERE hapus = 0 AND aktif = 1 ORDER BY nama') as $row) $pelangganAktif[] = $row;
    foreach (mysqli_query($konek, 'SELECT id, kode, nama FROM t_sales WHERE hapus = 0 AND aktif = 1 ORDER BY nama') as $row) $salesAktif[] = $row;
    $sqlBarang = 'SELECT b.id, b.kdbar, b.nama, b.satuan, COALESCE(st.jumlah, 0) AS stok, h.harga FROM t_barang b LEFT JOIN (SELECT kdbar, SUM(GREATEST(jumlah, 0)) AS jumlah FROM t_stock WHERE hapus = 0 AND aktif = 1 GROUP BY kdbar) st ON st.kdbar = b.kdbar LEFT JOIN t_harga_jual h ON h.kdbrg = b.kdbar WHERE b.hapus = 0 AND b.aktif = 1 ORDER BY b.nama';
    foreach (mysqli_query($konek, $sqlBarang) as $row) $barangJual[] = $row;
    $sqlRiwayat = "SELECT m.id, m.nofaktur, m.tglfak, m.jnsjual, m.totaljual, COALESCE(p.nama, m.kdplg) AS pelanggan, COALESCE(s.nama, m.kdsales) AS sales
                   FROM t_mstjual m LEFT JOIN t_pelanggan p ON p.kode = m.kdplg AND p.hapus = 0 LEFT JOIN t_sales s ON s.kode = m.kdsales AND s.hapus = 0
                   WHERE m.flag = 1 ORDER BY m.tglfak DESC, m.id DESC LIMIT 50";
    foreach (mysqli_query($konek, $sqlRiwayat) as $row) $transaksiJual[] = $row;
    $detailId = filter_input(INPUT_GET, 'detail', FILTER_VALIDATE_INT);
    if ($detailId) {
        $stmt = mysqli_prepare($konek, "SELECT m.*, COALESCE(p.nama, m.kdplg) AS pelanggan, COALESCE(s.nama, m.kdsales) AS sales FROM t_mstjual m LEFT JOIN t_pelanggan p ON p.kode = m.kdplg AND p.hapus = 0 LEFT JOIN t_sales s ON s.kode = m.kdsales AND s.hapus = 0 WHERE m.id = ? AND m.flag = 1 LIMIT 1");
        mysqli_stmt_bind_param($stmt, 'i', $detailId);
        mysqli_stmt_execute($stmt);
        $detailJual = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if ($detailJual) {
            $stmt = mysqli_prepare($konek, 'SELECT kdbrg, nama, satuan, jumlah, hrgstn, total FROM t_detjual WHERE nofaktur = ? AND flag = 1 ORDER BY id');
            mysqli_stmt_bind_param($stmt, 's', $detailJual['nofaktur']);
            mysqli_stmt_execute($stmt);
            $resultDetail = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($resultDetail)) $barisDetailJual[] = $row;
            mysqli_stmt_close($stmt);
        }
    }
} catch (Throwable $error) { $errorJual = 'Data penjualan belum dapat dimuat. Periksa master barang, harga, pelanggan, dan sales.'; error_log('Gagal memuat penjualan PhoneVault: ' . $error->getMessage()); }
$barangSiapJual = array_values(array_filter($barangJual, static fn($item) => (int) $item['stok'] > 0 && $item['harga'] !== null && (int) $item['harga'] > 0));
// Penjelasan kenapa barang belum bisa dipilih, supaya penjual tahu apa yang harus diperbaiki.
$barangTanpaHarga = count(array_filter($barangJual, static fn($item) => $item['harga'] === null || (int) $item['harga'] <= 0));
$barangTanpaStok = count(array_filter($barangJual, static fn($item) => (int) $item['stok'] <= 0));
?>
<div class="inventory-module sale-page">
  <header class="module-heading"><div><span class="module-kicker">Transaksi / Master jual &amp; detail jual</span><h2>Penjualan</h2><p>Buat faktur, kurangi stok otomatis, dan catat piutang untuk transaksi kredit.</p></div><a class="btn btn-outline-primary" href="dashboard.php?p=harga"><?= $roleJual === 'admin' ? 'Atur harga jual' : 'Lihat harga jual'; ?></a></header>
  <?php if ($pesanAktifJual) { ?><div class="alert alert-<?= $eJual($pesanAktifJual[0]); ?>" role="status"><?= $eJual($pesanAktifJual[1]); ?></div><?php } ?>
  <?php if ($errorJual !== '') { ?><div class="alert alert-danger" role="alert"><?= $eJual($errorJual); ?></div><?php } ?>
  <?php if (!$pelangganAktif || !$salesAktif || !$barangSiapJual) { ?><div class="alert alert-info" role="status"><?php if (!$pelangganAktif || !$salesAktif) { ?>Sebelum membuat penjualan, siapkan <a href="dashboard.php?p=pelanggan">pelanggan</a> dan <a href="dashboard.php?p=sales">sales</a> terlebih dahulu. <?php } ?><?php if (!$barangSiapJual) { ?><strong>Belum ada barang yang bisa dijual.</strong> Barang hanya muncul jika punya <em>stok lebih dari 0</em> dan <em>harga jual</em>. <?= (int) $barangTanpaHarga; ?> barang belum punya harga jual (atur di <a href="dashboard.php?p=harga">Data harga</a>), dan <?= (int) $barangTanpaStok; ?> barang stoknya 0 (catat pembelian atau barang masuk dulu).<?php } ?></div><?php } ?>

  <section class="sale-form-card">
    <div class="sale-section-heading"><span class="sale-icon" aria-hidden="true">↗</span><div><h3>Buat transaksi</h3><p>Harga diambil dari Data Harga dan stok diperbarui setelah transaksi disimpan.</p></div></div>
    <form method="post" action="pages/transactions/sales/penjualan_simpan.php" id="saleForm">
      <input type="hidden" name="csrf_token" value="<?= $eJual($_SESSION['csrf_penjualan']); ?>">
      <div class="sale-meta-grid">
        <div><label class="form-label" for="saleDate">Tanggal transaksi</label><input class="form-control" type="date" id="saleDate" name="tanggal" value="<?= date('Y-m-d'); ?>" max="<?= date('Y-m-d'); ?>" required></div>
        <div><label class="form-label" for="saleCustomer">Pelanggan</label><select class="form-select" id="saleCustomer" name="pelanggan_id" required><option value="">Pilih pelanggan</option><?php foreach ($pelangganAktif as $item) { ?><option value="<?= (int) $item['id']; ?>"><?= $eJual($item['kode'] . ' · ' . $item['nama']); ?></option><?php } ?></select></div>
        <div><label class="form-label" for="saleStaff">Sales</label><select class="form-select" id="saleStaff" name="sales_id" required><option value="">Pilih sales</option><?php foreach ($salesAktif as $item) { ?><option value="<?= (int) $item['id']; ?>"><?= $eJual($item['kode'] . ' · ' . $item['nama']); ?></option><?php } ?></select></div>
        <div><label class="form-label" for="saleType">Pembayaran</label><select class="form-select" id="saleType" name="jenis" required><option value="0">Tunai</option><option value="1">Kredit</option></select></div>
        <div id="saleDueField" class="d-none"><label class="form-label" for="saleDue">Jatuh tempo</label><input class="form-control" type="date" id="saleDue" name="jatuh_tempo" value="<?= date('Y-m-d'); ?>" min="<?= date('Y-m-d'); ?>" disabled></div>
      </div>
      <div class="sale-items-heading"><div><h4>Barang dijual</h4><p>Barang tanpa harga atau stok tidak muncul di pilihan.</p></div><button class="btn btn-outline-primary btn-sm" type="button" id="addSaleRow" <?= !$barangSiapJual ? 'disabled' : ''; ?>>+ Tambah barang</button></div>
      <div class="table-responsive sale-table-wrap"><table class="table align-middle sale-items-table"><thead><tr><th>Barang</th><th class="text-end">Stok</th><th class="text-end">Harga</th><th>Jumlah</th><th class="text-end">Subtotal</th><th></th></tr></thead><tbody id="saleItems"></tbody></table></div>
      <template id="saleRowTemplate"><tr class="sale-row"><td><select class="form-select sale-product" name="barang_id[]" required><option value="">Pilih barang</option><?php foreach ($barangSiapJual as $item) { ?><option value="<?= (int) $item['id']; ?>" data-stock="<?= (int) $item['stok']; ?>" data-price="<?= (int) $item['harga']; ?>"><?= $eJual($item['kdbar'] . ' · ' . $item['nama'] . ' (' . $item['satuan'] . ')'); ?></option><?php } ?></select></td><td class="text-end sale-stock">—</td><td class="text-end sale-price">—</td><td><input class="form-control sale-quantity" type="number" name="jumlah[]" min="1" step="1" value="1" required disabled></td><td class="text-end sale-subtotal">Rp 0</td><td><button class="sale-remove" type="button" aria-label="Hapus barang">×</button></td></tr></template>
      <div class="sale-summary"><label class="sale-note"><span class="form-label">Catatan</span><input class="form-control" type="text" name="keterangan" maxlength="255" placeholder="Catatan transaksi (opsional)"></label><div class="sale-total"><span>Total transaksi</span><strong id="saleTotal">Rp 0</strong></div></div>
      <button class="btn btn-primary sale-submit" type="submit" <?= (!$pelangganAktif || !$salesAktif || !$barangSiapJual || $errorJual !== '') ? 'disabled' : ''; ?>>Simpan penjualan</button>
    </form>
  </section>

  <?php if ($detailJual) { ?><section class="home-panel sale-detail-panel"><div class="panel-heading"><div><h3>Detail <?= $eJual($detailJual['nofaktur']); ?></h3><p><?= $eJual($detailJual['pelanggan']); ?> · <?= $eJual($detailJual['tglfak']); ?> · <?= (int) $detailJual['jnsjual'] === 1 ? 'Kredit' : 'Tunai'; ?></p></div><a class="btn btn-sm btn-outline-primary" href="pages/transactions/sales/penjualan_cetak.php?id=<?= (int) $detailJual['id']; ?>" target="_blank" rel="noopener">Cetak faktur</a></div><div class="table-responsive"><table class="table module-table align-middle mb-0"><thead><tr><th>Barang</th><th>Kode</th><th class="text-end">Jumlah</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th></tr></thead><tbody><?php foreach ($barisDetailJual as $item) { ?><tr><td><?= $eJual($item['nama']); ?></td><td><?= $eJual($item['kdbrg']); ?></td><td class="text-end"><?= number_format((int) $item['jumlah']); ?> <?= $eJual($item['satuan']); ?></td><td class="text-end"><?= $rupiahJual($item['hrgstn']); ?></td><td class="text-end"><?= $rupiahJual($item['total']); ?></td></tr><?php } ?><tr><td colspan="4" class="text-end fw-bold">Total</td><td class="text-end fw-bold"><?= $rupiahJual($detailJual['totaljual']); ?></td></tr></tbody></table></div></section><?php } ?>

  <section class="home-panel sale-history"><div class="panel-heading"><div><h3>Riwayat penjualan</h3><p>50 transaksi terakhir.</p></div></div><div class="table-responsive"><table class="table module-table align-middle mb-0"><thead><tr><th>No. faktur</th><th>Tanggal</th><th>Pelanggan</th><th>Sales</th><th>Pembayaran</th><th class="text-end">Total</th><th>Aksi</th></tr></thead><tbody><?php if (!$transaksiJual) { ?><tr><td colspan="7" class="empty-row">Belum ada transaksi penjualan.</td></tr><?php } ?><?php foreach ($transaksiJual as $item) { ?><tr><td><strong><?= $eJual($item['nofaktur']); ?></strong></td><td><?= $eJual(date('d M Y', strtotime($item['tglfak']))); ?></td><td><?= $eJual($item['pelanggan']); ?></td><td><?= $eJual($item['sales']); ?></td><td><span class="sale-payment <?= (int) $item['jnsjual'] === 1 ? 'is-credit' : ''; ?>"><?= (int) $item['jnsjual'] === 1 ? 'Kredit' : 'Tunai'; ?></span></td><td class="text-end"><?= $rupiahJual($item['totaljual']); ?></td><td><a class="btn btn-sm btn-outline-primary" href="dashboard.php?p=penjualan&amp;detail=<?= (int) $item['id']; ?>">Lihat</a></td></tr><?php } ?></tbody></table></div></section>
</div>
<script>
  (() => {
    const list = document.getElementById('saleItems');
    const template = document.getElementById('saleRowTemplate');
    const addButton = document.getElementById('addSaleRow');
    const totalNode = document.getElementById('saleTotal');
    const payment = document.getElementById('saleType');
    const due = document.getElementById('saleDue');
    if (!list || !template || !addButton) return;
    const money = (value) => 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
    const updateTotal = () => {
      let total = 0;
      list.querySelectorAll('.sale-row').forEach((row) => {
        const product = row.querySelector('.sale-product');
        const option = product.selectedOptions[0];
        const price = Number(option?.dataset.price || 0);
        const quantity = Number(row.querySelector('.sale-quantity').value || 0);
        total += price * quantity;
        row.querySelector('.sale-subtotal').textContent = money(price * quantity);
      });
      totalNode.textContent = money(total);
    };
    const bindRow = (row) => {
      const product = row.querySelector('.sale-product');
      const quantity = row.querySelector('.sale-quantity');
      const refresh = () => {
        const option = product.selectedOptions[0];
        const stock = Number(option?.dataset.stock || 0);
        const price = Number(option?.dataset.price || 0);
        row.querySelector('.sale-stock').textContent = stock ? new Intl.NumberFormat('id-ID').format(stock) : '—';
        row.querySelector('.sale-price').textContent = price ? money(price) : '—';
        quantity.max = String(stock || 1);
        quantity.disabled = !stock;
        if (Number(quantity.value) > stock) quantity.value = String(stock || 1);
        updateTotal();
      };
      product.addEventListener('change', refresh);
      quantity.addEventListener('input', updateTotal);
      row.querySelector('.sale-remove').addEventListener('click', () => { row.remove(); updateTotal(); });
      refresh();
    };
    const addRow = () => {
      if (list.children.length >= 30) return;
      const row = template.content.firstElementChild.cloneNode(true);
      list.appendChild(row);
      bindRow(row);
      if (list.children.length >= 30) addButton.disabled = true;
    };
    addButton.addEventListener('click', addRow);
    const dueField = document.getElementById('saleDueField');
    const updateDueField = () => {
      if (!payment || !due || !dueField) return;
      const isCredit = payment.value === '1';
      dueField.classList.toggle('d-none', !isCredit);
      due.disabled = !isCredit;
      due.required = isCredit;
      due.min = document.getElementById('saleDate').value;
      if (!isCredit || !due.value || due.value < due.min) due.value = due.min;
    };
    if (payment && due) {
      payment.addEventListener('change', updateDueField);
      updateDueField();
    }
    document.getElementById('saleDate')?.addEventListener('change', (event) => {
      if (due) due.min = event.target.value;
      if (due && (!due.value || due.value < event.target.value)) due.value = event.target.value;
    });
    addRow();
  })();
</script>
