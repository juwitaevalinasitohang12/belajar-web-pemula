<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('pembelian');
// Modul pembelian: menyiapkan daftar pilihan, menyimpan form lewat endpoint terpisah,
// lalu menampilkan riwayat faktur dan detail transaksi yang dipilih.
require_once __DIR__ . '/../../../koneksi.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin', 'user', 'pembeli', 'penjual'], true)) $roleAktif = 'user';

// Hanya admin dan pembeli yang boleh akses pembelian
if ($roleAktif === 'penjual') {
    http_response_code(403);
    exit('<div class="alert alert-danger">Anda tidak memiliki izin untuk mengakses pembelian.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=home", 2000);</script>');
}

// Pesan hasil simpan/validasi ditentukan oleh kode pada parameter URL.
$pesanList = [
    'simpan' => ['success', 'Faktur pembelian berhasil disimpan di t_mstbeli dan t_detbeli. Stok barang juga diperbarui.'],
    'input' => ['danger', 'Lengkapi tanggal, supplier, jenis pembayaran, barang, jumlah, harga, dan diskon dengan benar.'],
    'batas' => ['danger', 'Satu transaksi dapat berisi paling banyak 30 baris barang.'],
    'supplier' => ['danger', 'Supplier tidak ditemukan atau sudah dinonaktifkan.'],
    'barang' => ['danger', 'Salah satu barang tidak ditemukan atau sudah dihapus.'],
    'stok' => ['danger', 'Jumlah stok melewati batas penyimpanan. Transaksi tidak disimpan.'],
    'gagal' => ['danger', 'Transaksi gagal disimpan. Periksa log aplikasi atau hubungi administrator.'],
];
$pesan = $_GET['pesan'] ?? '';
if (!is_string($pesan) || !isset($pesanList[$pesan])) {
    $pesan = '';
}

// Ambil supplier aktif dan barang yang belum dihapus untuk pilihan formulir.
$supplier = [];
$barang = [];
$queryError = false;

$result = mysqli_query($konek, "SELECT id, kode_brg, nama_brg FROM t_sup WHERE hapus = 0 AND status = 1 ORDER BY nama_brg");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $supplier[] = $row;
    }
    mysqli_free_result($result);
} else {
    error_log('Gagal memuat supplier pembelian: ' . mysqli_error($konek));
    $queryError = true;
}

$result = mysqli_query($konek, "SELECT b.id, b.kdbar, b.nama, b.merek, b.satuan, b.aktif,
    (SELECT d.hrgstn
     FROM t_detbeli d
     INNER JOIN t_mstbeli h ON h.nofaktur = d.nofaktur
     WHERE d.kdbrg = b.kdbar AND d.flag = 1 AND h.flag = 1
     ORDER BY h.tglfak DESC, h.id DESC, d.id DESC
     LIMIT 1) AS harga_beli_terakhir
    FROM t_barang b WHERE b.hapus = 0 ORDER BY b.nama");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $barang[] = $row;
    }
    mysqli_free_result($result);
} else {
    error_log('Gagal memuat barang pembelian: ' . mysqli_error($konek));
    $queryError = true;
}

// Susun query daftar faktur; kata kunci opsional mencari nomor atau nama supplier.
$cari = $_GET['cari'] ?? '';
if (!is_string($cari)) {
    $cari = '';
}
$cari = trim($cari);
$sql = "SELECT p.id, p.nofaktur AS no_pembelian, p.tglfak AS tanggal,
               COALESCE((SELECT s.nama_brg FROM t_sup s WHERE s.kode_brg = p.kdpem AND s.hapus = 0 ORDER BY s.status DESC, s.id DESC LIMIT 1), p.kdpem) AS supplier_nama,
               p.kdpem, p.jnsbeli, p.totalbeli AS total, COUNT(d.id) AS jumlah_baris
        FROM t_mstbeli p
        LEFT JOIN t_detbeli d ON d.nofaktur = p.nofaktur
        WHERE p.flag = 1";
$params = [];
$types = '';
if ($cari !== '') {
    $sql .= " AND (p.nofaktur LIKE ? OR p.kdpem LIKE ? OR EXISTS (SELECT 1 FROM t_sup s WHERE s.kode_brg = p.kdpem AND s.hapus = 0 AND s.nama_brg LIKE ?))";
    $like = '%' . $cari . '%';
    $params = [$like, $like, $like];
    $types = 'sss';
}
$sql .= " GROUP BY p.id ORDER BY p.tglfak DESC, p.id DESC LIMIT 100";
$stmt = mysqli_prepare($konek, $sql);
$transaksi = false;
if ($stmt) {
    if ($params) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    if (mysqli_stmt_execute($stmt)) {
        $transaksi = mysqli_stmt_get_result($stmt);
    } else {
        error_log('Gagal memuat daftar pembelian: ' . mysqli_stmt_error($stmt));
    }
    mysqli_stmt_close($stmt);
} else {
    error_log('Gagal menyiapkan daftar pembelian: ' . mysqli_error($konek));
}

// Bila parameter detail ada, muat header faktur dan baris barangnya.
$detailId = filter_input(INPUT_GET, 'detail', FILTER_VALIDATE_INT);
$detailHeader = null;
$detailRows = [];
if ($detailId !== false && $detailId !== null && $detailId > 0) {
    $stmt = mysqli_prepare($konek, "SELECT p.nofaktur AS no_pembelian, p.tglfak AS tanggal,
        COALESCE((SELECT s.nama_brg FROM t_sup s WHERE s.kode_brg = p.kdpem AND s.hapus = 0 ORDER BY s.status DESC, s.id DESC LIMIT 1), p.kdpem) AS supplier_nama,
        p.kdpem, p.jnsbeli, p.tgltmpo, p.ket AS keterangan, p.discount, p.totalbeli AS total
        FROM t_mstbeli p WHERE p.id = ? AND p.flag = 1");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $detailId);
        if (mysqli_stmt_execute($stmt)) {
            $detailHeader = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        } else {
            error_log('Gagal memuat detail pembelian: ' . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
    } else {
        error_log('Gagal menyiapkan detail pembelian: ' . mysqli_error($konek));
    }

    if ($detailHeader) {
        $stmt = mysqli_prepare($konek, "SELECT kdbrg AS kode_barang, nama AS nama_barang, satuan, jumlah, hrgstn AS harga_satuan, total AS subtotal FROM t_detbeli WHERE nofaktur = ? AND flag = 1 ORDER BY id");
        if ($stmt) {
            $detailInvoice = $detailHeader['no_pembelian'];
            mysqli_stmt_bind_param($stmt, 's', $detailInvoice);
            if (mysqli_stmt_execute($stmt)) {
                $result = mysqli_stmt_get_result($stmt);
                while ($row = mysqli_fetch_assoc($result)) {
                    $detailRows[] = $row;
                }
            } else {
                error_log('Gagal memuat baris detail pembelian: ' . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);
        } else {
            error_log('Gagal menyiapkan baris detail pembelian: ' . mysqli_error($konek));
        }
    }
}
$detailSubtotal = array_sum(array_map(static fn($item) => (float) $item['subtotal'], $detailRows));

// Helper escaping HTML dan format rupiah yang dipakai di seluruh tampilan modul.
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$rupiah = static function ($value) {
    return 'Rp ' . number_format((float) $value, 2, ',', '.');
};
?>

<!-- Form pembelian dan daftar faktur yang sudah tersimpan. -->
<div class="purchase-page">
  <div class="purchase-heading">
    <div>
      <span class="purchase-kicker">Transaksi / Master &amp; Detail Beli</span>
      <h2>Pembelian Barang</h2>
      <p>Catat pembelian supplier dan perbarui stok otomatis.</p>
    </div>
    <button type="button" class="btn btn-outline-primary" id="addPurchaseTop" <?= (!$supplier || !$barang) ? 'disabled' : ''; ?>>
      <span aria-hidden="true">+</span> Tambah baris barang
    </button>
  </div>

<?php if ($pesan !== '') { ?>
  <div class="alert alert-<?= $e($pesanList[$pesan][0]); ?>" role="alert"><?= $e($pesanList[$pesan][1]); ?></div>
<?php } ?>
<?php if ($queryError) { ?>
  <div class="alert alert-danger" role="alert">Data supplier atau barang tidak dapat dimuat. Silakan coba lagi.</div>
<?php } ?>

<!-- Form membuat faktur baru; ditampilkan jika supplier dan barang tersedia. -->
<section class="card purchase-form-card">
  <div class="card-body">
    <div class="purchase-section-heading">
      <span class="purchase-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none"><path d="M5 4h14v16H5zM8 7h8M8 10h8M8 13h8M8 16h5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </span>
      <div>
        <h3>Informasi faktur</h3>
        <p>Data pemasok dan detail pembelian.</p>
      </div>
    </div>

    <?php if (!$supplier) { ?>
      <div class="alert alert-warning mb-0">Belum ada supplier aktif. <a href="dashboard.php?p=dtsup">Tambah supplier, misalnya CV Angkasa Jaya</a>, lalu pilih namanya di formulir pembelian.</div>
    <?php } elseif (!$barang) { ?>
      <div class="alert alert-warning mb-0">Belum ada barang yang tersedia. Tambahkan barang terlebih dahulu sebelum membuat pembelian.</div>
    <?php } else { ?>
      <form method="POST" action="pages/transactions/pembelian/pembelian_simpan.php" id="purchaseForm">
        <div class="row g-3 mb-4 purchase-invoice-fields">
          <div class="col-md-6">
            <label for="tanggal" class="form-label">Tanggal faktur</label>
            <input type="date" id="tanggal" name="tanggal" class="form-control" value="<?= $e(date('Y-m-d')); ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Nomor faktur</label>
            <div class="purchase-meta-card">
              <span aria-hidden="true">#</span>
              <span><strong>Dibuat otomatis</strong><small>Nomor faktur terbit setelah transaksi disimpan.</small></span>
            </div>
          </div>
          <div class="col-md-6">
            <label for="jenisBeli" class="form-label">Jenis pembayaran</label>
            <select id="jenisBeli" name="jenis_beli" class="form-select" required>
              <option value="0">Tunai</option>
              <option value="1">Kredit</option>
            </select>
          </div>
          <div class="col-md-6 d-none" id="tempoField">
            <label for="tanggalTempo" class="form-label">Tanggal jatuh tempo</label>
            <input type="date" id="tanggalTempo" name="tanggal_tempo" class="form-control" value="<?= $e(date('Y-m-d')); ?>">
          </div>
          <div class="col-md-6">
            <div class="d-flex align-items-center justify-content-between gap-2"><label for="supplier_id" class="form-label mb-0">Pemasok</label><a href="dashboard.php?p=dtsup" class="small text-success">Kelola supplier</a></div>
            <select id="supplier_id" name="supplier_id" class="form-select" required>
              <option value="">Pilih nama supplier</option>
              <?php foreach ($supplier as $item) { ?>
                <option value="<?= (int) $item['id']; ?>" data-name="<?= $e($item['nama_brg']); ?>" data-code="<?= $e($item['kode_brg']); ?>"><?= $e($item['nama_brg']); ?></option>
              <?php } ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Informasi pemasok</label>
            <div class="purchase-meta-card" id="supplierInfo" aria-live="polite">
              <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 20V5h14v15M8 8h2m4 0h2m-8 4h2m4 0h2m-8 4h2m4 0h2M3 20h18" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
              <small>Pilih pemasok untuk melihat detailnya.</small>
            </div>
          </div>
          <div class="col-md-6">
            <label for="discount" class="form-label">Diskon faktur (%)</label>
            <input type="number" id="discount" name="discount" class="form-control" min="0" max="100" step="0.01" value="0" required>
          </div>
          <div class="col-md-6">
            <label for="keterangan" class="form-label">Keterangan <span class="text-muted">(opsional)</span></label>
            <input type="text" id="keterangan" name="keterangan" class="form-control" maxlength="255" placeholder="Catatan untuk transaksi ini">
          </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <div class="purchase-section-heading mb-0">
            <span class="purchase-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none"><path d="m12 3 9 5v8l-9 5-9-5V8l9-5Z M3.5 8.3 12 13l8.5-4.7M12 13v8M7.5 5.5l9 5" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
            </span>
            <div>
              <h4>Barang pembelian</h4>
              <p>Atur jumlah dan harga langsung pada tabel.</p>
            </div>
          </div>
          <button type="reset" class="btn btn-purchase-outline btn-sm">Kosongkan</button>
        </div>
        <div class="table-responsive purchase-table-wrap">
          <table class="table align-middle" id="purchaseItems">
            <thead>
              <tr>
                <th>No</th>
                <th style="min-width: 190px;">Kode barang</th>
                <th style="min-width: 160px;">Nama</th>
                <th style="min-width: 85px;">Satuan</th>
                <th style="min-width: 100px;">Jumlah</th>
                <th style="min-width: 145px;">Harga satuan</th>
                <th class="text-end" style="min-width: 130px;">Total</th>
                <th style="width: 64px;">Aksi</th>
              </tr>
            </thead>
            <tbody id="purchaseRows">
              <tr class="purchase-row">
                <td class="purchase-row-number">1</td>
                <td>
                  <select name="barang_id[]" class="form-select purchase-product" required>
                    <option value="">Pilih barang</option>
                    <?php foreach ($barang as $item) { ?>
                      <option value="<?= (int) $item['id']; ?>" data-code="<?= $e($item['kdbar']); ?>" data-name="<?= $e($item['nama']); ?>" data-brand="<?= $e($item['merek']); ?>" data-unit="<?= $e($item['satuan']); ?>" data-last-buy="<?= (float) $item['harga_beli_terakhir'] > 0 ? (int) $item['harga_beli_terakhir'] : ''; ?>">
                        <?= $e($item['kdbar']); ?> · <?= $e($item['nama']); ?><?= $item['merek'] !== '' ? ' · ' . $e($item['merek']) : ''; ?><?= (int) $item['aktif'] === 1 ? '' : ' - nonaktif'; ?>
                      </option>
                    <?php } ?>
                  </select>
                </td>
                <td class="purchase-product-name">—</td>
                <td class="purchase-product-unit">—</td>
                <td><input type="number" name="jumlah[]" class="form-control purchase-quantity" min="1" max="2147483647" step="1" required></td>
                <td><input type="number" name="harga_satuan[]" class="form-control purchase-price" min="1" max="9000000000000000" step="1" placeholder="Harga (Rp)" required><small class="purchase-price-reference text-muted"></small></td>
                <td class="text-end purchase-row-total purchase-subtotal">Rp 0</td>
                <td class="text-center"><button type="button" class="btn btn-purchase-outline btn-sm remove-purchase-row" aria-label="Hapus baris barang" disabled>&times;</button></td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="purchase-summary">
          <span><strong id="purchaseItemCount">1 item di transaksi</strong></span>
          <span>Subtotal &nbsp;<strong id="purchaseTotal">Rp 0</strong></span>
          <span>Total setelah diskon &nbsp;<strong class="purchase-summary-total" id="purchaseGrandTotal">Rp 0</strong></span>
        </div>
        <div class="purchase-actions">
          <span class="purchase-actions-note">ⓘ &nbsp; Harga beli terakhir menjadi acuan dan tetap dapat Anda ubah.</span>
          <div class="d-flex flex-wrap justify-content-end gap-2">
            <button type="button" class="btn btn-purchase-outline" id="addPurchaseRow">＋ &nbsp; Tambah barang</button>
            <button type="submit" class="btn btn-purchase-primary px-4"><?= pvIkon('cek'); ?> Simpan pembelian</button>
          </div>
        </div>
      </form>
    <?php } ?>
  </div>
</section>

<!-- Rincian faktur ditampilkan saat pengguna memilih tombol Lihat. -->
<?php if ($detailHeader) { ?>
  <section class="card">
    <div class="card-body">
      <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <div>
          <h4 class="mb-1">Detail <?= $e($detailHeader['no_pembelian']); ?></h4>
          <p class="text-muted mb-0"><?= $e($detailHeader['tanggal']); ?> &middot; <?= $e($detailHeader['supplier_nama']); ?> &middot; <?= (int) $detailHeader['jnsbeli'] === 1 ? 'Kredit' : 'Tunai'; ?><?php if ((int) $detailHeader['jnsbeli'] === 1) { ?> &middot; Jatuh tempo <?= $e($detailHeader['tgltmpo']); ?><?php } ?></p>
        </div>
        <div class="d-flex flex-wrap gap-2 align-self-start">
          <a href="pages/transactions/pembelian/pembelian_cetak.php?id=<?= (int) $detailId; ?>" target="_blank" rel="noopener" class="btn btn-purchase-primary btn-sm">Cetak faktur</a>
          <a href="dashboard.php?p=pembelian" class="btn btn-outline-secondary btn-sm">Tutup detail</a>
        </div>
      </div>
      <?php if ($detailHeader['keterangan'] !== '') { ?><p><?= $e($detailHeader['keterangan']); ?></p><?php } ?>
      <?php if ((float) $detailHeader['discount'] > 0) { ?><p class="text-muted">Diskon faktur: <?= number_format((float) $detailHeader['discount'], 2, ',', '.'); ?>%</p><?php } ?>
      <div class="table-responsive">
        <table class="table table-bordered mb-0">
          <thead><tr><th>Kode barang</th><th>Nama barang</th><th>Satuan</th><th>Jumlah</th><th>Harga satuan</th><th>Subtotal</th></tr></thead>
          <tbody>
            <?php foreach ($detailRows as $item) { ?>
              <tr>
                <td><?= $e($item['kode_barang']); ?></td>
                <td><?= $e($item['nama_barang']); ?></td>
                <td><?= $e($item['satuan']); ?></td>
                <td><?= number_format((int) $item['jumlah'], 0, ',', '.'); ?></td>
                <td><?= $rupiah($item['harga_satuan']); ?></td>
                <td class="text-end"><?= $rupiah($item['subtotal']); ?></td>
              </tr>
            <?php } ?>
          </tbody>
          <tfoot>
            <tr><th colspan="5" class="text-end">Subtotal barang</th><th class="text-end"><?= $rupiah($detailSubtotal); ?></th></tr>
            <?php if ((float) $detailHeader['discount'] > 0) { ?><tr><th colspan="5" class="text-end">Diskon faktur (<?= number_format((float) $detailHeader['discount'], 2, ',', '.'); ?>%)</th><th class="text-end">- <?= $rupiah($detailSubtotal - (float) $detailHeader['total']); ?></th></tr><?php } ?>
            <tr><th colspan="5" class="text-end">Total pembayaran</th><th class="text-end"><?= $rupiah($detailHeader['total']); ?></th></tr>
          </tfoot>
        </table>
      </div>
    </div>
  </section>
<?php } ?>

<!-- Riwayat sampai 100 faktur terakhir dengan fungsi cari, lihat, dan cetak. -->
<section class="card">
  <div class="card-body">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
      <div class="purchase-section-heading mb-0">
        <span class="purchase-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none"><path d="M4 8h16v12H4zM7 8V5h10v3m-9 4h8m-8 4h8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </span>
        <div>
          <h4>Faktur tersimpan</h4>
          <p>Menampilkan hingga 100 pembelian terakhir.</p>
        </div>
      </div>
      <form method="GET" action="dashboard.php" class="d-flex gap-2">
        <input type="hidden" name="p" value="pembelian">
        <input type="search" name="cari" class="form-control" placeholder="Cari transaksi..." value="<?= $e($cari); ?>" aria-label="Cari transaksi pembelian">
        <button type="submit" class="btn btn-purchase-outline">Cari</button>
      </form>
    </div>

    <?php if (!$transaksi) { ?>
      <div class="alert alert-danger mb-0">Riwayat transaksi tidak dapat dimuat. Silakan coba lagi.</div>
    <?php } else { ?>
      <div class="table-responsive">
        <table class="table purchase-history-table mb-0">
          <thead>
            <tr><th>Nomor faktur</th><th>Tanggal</th><th>Pemasok</th><th>Pembayaran</th><th>Barang</th><th class="text-end">Total</th><th>Aksi</th></tr>
          </thead>
          <tbody>
            <?php if (mysqli_num_rows($transaksi) === 0) { ?>
              <tr><td colspan="7" class="text-center text-muted py-4">Belum ada faktur pembelian.</td></tr>
            <?php } ?>
            <?php while ($row = mysqli_fetch_assoc($transaksi)) { ?>
              <tr>
                <td><span class="purchase-invoice-number"><?= $e($row['no_pembelian']); ?></span></td>
                <td><?= $e($row['tanggal']); ?></td>
                <td><?= $e($row['supplier_nama']); ?></td>
                <td><?= (int) $row['jnsbeli'] === 1 ? 'Kredit' : 'Tunai'; ?></td>
                <td><?= number_format((int) $row['jumlah_baris'], 0, ',', '.'); ?></td>
                <td class="text-end"><?= $rupiah($row['total']); ?></td>
                <td><div class="d-flex gap-1"><a href="dashboard.php?p=pembelian&amp;detail=<?= (int) $row['id']; ?>" class="btn btn-purchase-outline btn-sm">Lihat</a><a href="pages/transactions/pembelian/pembelian_cetak.php?id=<?= (int) $row['id']; ?>" target="_blank" rel="noopener" class="btn btn-purchase-primary btn-sm">Cetak</a></div></td>
              </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    <?php } ?>
  </div>
</section>

<!-- JavaScript menghitung subtotal/diskon, mengelola baris, dan detail supplier. -->
<script>
  (() => {
    const rows = document.getElementById('purchaseRows');
    const form = document.getElementById('purchaseForm');
    const currency = new Intl.NumberFormat('id-ID', {
      style: 'currency',
      currency: 'IDR',
      minimumFractionDigits: 0,
      maximumFractionDigits: 0
    });
    const addButton = document.getElementById('addPurchaseRow');
    const addTopButton = document.getElementById('addPurchaseTop');
    if (!rows || !addButton || !form) return;

    // Isi kartu informasi pemasok berdasarkan pilihan dropdown.
    const updateSupplier = () => {
      const select = document.getElementById('supplier_id');
      const info = document.getElementById('supplierInfo');
      const option = select.options[select.selectedIndex];
      if (!option.value) {
        info.innerHTML = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 20V5h14v15M8 8h2m4 0h2m-8 4h2m4 0h2m-8 4h2m4 0h2M3 20h18" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg><small>Pilih pemasok untuk melihat detailnya.</small>';
        return;
      }
      info.innerHTML = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 20V5h14v15M8 8h2m4 0h2m-8 4h2m4 0h2m-8 4h2m4 0h2M3 20h18" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg><span><strong></strong><small></small></span>';
      info.querySelector('strong').textContent = option.dataset.name;
      info.querySelector('small').textContent = 'Kode pemasok: ' + option.dataset.code;
    };

    // Hitung ulang jumlah baris, subtotal, diskon, dan total pembayaran.
    const updateTotals = () => {
      let total = 0;
      const purchaseRows = rows.querySelectorAll('.purchase-row');
      let selectedItems = 0;
      purchaseRows.forEach((row, index) => {
        const product = row.querySelector('.purchase-product');
        const option = product.options[product.selectedIndex];
        const quantity = Number(row.querySelector('.purchase-quantity').value) || 0;
        const price = Number(row.querySelector('.purchase-price').value) || 0;
        const subtotal = quantity * price;
        total += subtotal;
        if (product.value) selectedItems++;
        row.querySelector('.purchase-row-number').textContent = String(index + 1);
        row.querySelector('.purchase-product-name').textContent = option.value
          ? option.dataset.name + (option.dataset.brand ? ' · ' + option.dataset.brand : '')
          : '—';
        row.querySelector('.purchase-product-unit').textContent = option.value ? option.dataset.unit : '—';
        row.querySelector('.purchase-subtotal').textContent = currency.format(subtotal);
        row.querySelector('.remove-purchase-row').disabled = rows.children.length === 1;
      });
      addButton.disabled = rows.children.length >= 30;
      document.getElementById('purchaseTotal').textContent = currency.format(total);
      const discount = Math.min(100, Math.max(0, Number(document.getElementById('discount').value) || 0));
      document.getElementById('purchaseGrandTotal').textContent = currency.format(Math.round(total * (1 - discount / 100)));
      document.getElementById('purchaseItemCount').textContent = selectedItems + ' item di transaksi';
    };

    // Pasang event input dan tombol hapus pada setiap baris barang.
    const bindRow = (row) => {
      row.addEventListener('input', updateTotals);
      row.addEventListener('change', (event) => {
        if (event.target.classList.contains('purchase-product')) {
          const option = event.target.options[event.target.selectedIndex];
          const priceInput = row.querySelector('.purchase-price');
          const reference = row.querySelector('.purchase-price-reference');
          priceInput.value = option.value && option.dataset.lastBuy ? option.dataset.lastBuy : '';
          reference.textContent = option.value && option.dataset.lastBuy
            ? 'Acuan: ' + currency.format(Number(option.dataset.lastBuy))
            : 'Belum ada riwayat harga beli.';
        }
        updateTotals();
      });
      row.querySelector('.remove-purchase-row').addEventListener('click', () => {
        if (rows.children.length > 1) {
          row.remove();
          updateTotals();
        }
      });
    };

    bindRow(rows.querySelector('.purchase-row'));
    addButton.addEventListener('click', () => {
      if (rows.children.length >= 30) return;
      const row = rows.querySelector('.purchase-row').cloneNode(true);
      row.querySelectorAll('input').forEach((input) => { input.value = ''; });
      row.querySelector('.purchase-price-reference').textContent = '';
      row.querySelector('select').selectedIndex = 0;
      rows.appendChild(row);
      bindRow(row);
      updateTotals();
    });
    document.getElementById('purchaseForm').addEventListener('reset', () => {
      window.setTimeout(() => {
        rows.querySelectorAll('.purchase-row:not(:first-child)').forEach((row) => row.remove());
        rows.querySelector('.purchase-price-reference').textContent = '';
        updateTotals();
      }, 0);
    });
    document.getElementById('supplier_id').addEventListener('change', updateSupplier);
    const jenisBeli = document.getElementById('jenisBeli');
    const tempoField = document.getElementById('tempoField');
    const tanggalTempo = document.getElementById('tanggalTempo');
    const tanggalFaktur = document.getElementById('tanggal');
    // Tanggal jatuh tempo hanya diwajibkan untuk pembayaran kredit.
    const updatePaymentFields = () => {
      const kredit = jenisBeli.value === '1';
      tempoField.classList.toggle('d-none', !kredit);
      tanggalTempo.required = kredit;
      if (kredit) {
        tanggalTempo.min = tanggalFaktur.value;
        if (!tanggalTempo.value || tanggalTempo.value < tanggalFaktur.value) tanggalTempo.value = tanggalFaktur.value;
      }
    };
    jenisBeli.addEventListener('change', updatePaymentFields);
    tanggalFaktur.addEventListener('change', updatePaymentFields);
    document.getElementById('discount').addEventListener('input', updateTotals);
    updatePaymentFields();
    if (addTopButton) {
      addTopButton.addEventListener('click', () => {
        addButton.click();
        document.getElementById('purchaseItems').scrollIntoView({ behavior: 'smooth', block: 'center' });
      });
    }
    form.addEventListener('reset', () => {
      window.setTimeout(() => {
        updateSupplier();
      }, 0);
    });
    updateTotals();
    updateSupplier();
  })();
</script>
</div>
