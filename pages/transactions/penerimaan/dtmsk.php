<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('penerimaan');
// Menampilkan daftar penerimaan barang dan menyediakan form transaksi masuk.
require_once __DIR__ . "/../../../koneksi.php";

// Pesan halaman disusun dari kode hasil tambah/validasi transaksi.
$alert = "";
$pesanList = [
    'tambah' => 'data barang masuk berhasil ditambahkan',
    'input'  => 'Lengkapi semua informasi transaksi dengan benar.',
    'gagal'  => 'Transaksi gagal disimpan. Pastikan nomor transaksi belum digunakan.',
];
if (isset($_GET['pesan']) && isset($pesanList[$_GET['pesan']])) {
    $alert = '<div class="alert alert-success">' . $pesanList[$_GET['pesan']] . '</div>';
}

// Membaca kata pencarian dan memuat supplier aktif untuk pilihan form penerimaan.
$cari = trim($_GET['cari'] ?? '');
// Supplier aktif saja yang boleh dipilih pada form barang masuk.
$supplierAktif = [];
$qSupplier = mysqli_query($konek, "SELECT id, kode_brg, nama_brg FROM t_sup WHERE hapus = 0 AND status = 1 ORDER BY nama_brg");
if ($qSupplier) {
    while ($supplierRow = mysqli_fetch_assoc($qSupplier)) $supplierAktif[] = $supplierRow;
    mysqli_free_result($qSupplier);
}

// Cari penerimaan berdasarkan nomor, tanggal, pemasok, atau keterangan.
if ($cari !== '') {
    $like = "%" . $cari . "%";
    $stmt = mysqli_prepare($konek, "SELECT * FROM t_masuk
                                    WHERE no_transaksi LIKE ? OR tanggal LIKE ? OR supplier LIKE ? OR keterangan LIKE ? 
                                    ORDER BY id ASC");
    mysqli_stmt_bind_param($stmt, "ssss", $like, $like, $like, $like);
    mysqli_stmt_execute($stmt);
    $query = mysqli_stmt_get_result($stmt);
} else {
    $query = mysqli_query($konek, "SELECT * FROM t_masuk   ORDER BY id ASC");
}

if (!$query) {
    die("Query error: " . mysqli_error($konek));
}
?>

<div class="inventory-module">
  <header class="module-heading">
    <div>
      <span class="module-kicker">Transaksi / Inventaris</span>
      <h2>Barang Masuk</h2>
      <p>Lihat dan catat penerimaan barang ke dalam inventaris.</p>
    </div>
  </header>

  <?= $alert; ?>

  <div class="module-toolbar">
    <div class="module-actions">
      <a href="#" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#modalTambahBarangMasuk">Tambah barang masuk</a>
      <a href="dashboard.php?p=home" class="btn btn-outline-secondary">Kembali</a>
    </div>

    <form method="GET" action="dashboard.php" class="module-search">
      <input type="hidden" name="p" value="dtmsk">
      <div class="input-group">
        <input type="search" class="form-control" placeholder="Cari transaksi..." name="cari"
               value="<?= htmlspecialchars($cari); ?>">
        <button type="submit" class="btn btn-primary">Cari</button>
      </div>
    </form>
  </div>

  <!-- Daftar transaksi penerimaan; menampilkan pencatat dan status record. -->
  <div class="module-table-wrap">
    <div class="table-responsive">
      <table class="table table-hover module-table">
    <thead>
      <tr>
        <th>No</th>
        <th>No. Transaksi</th>
        <th>Tanggal</th>
        <th>Supplier</th>
        <th>Keterangan</th>
        <th>User</th>
        <th>Status</th>
      </tr>
    </thead>

    <tbody>
<?php
$no = 1;

if (mysqli_num_rows($query) === 0) {
?>
      <tr>
        <td colspan="7" class="text-center">Data barang masuk belum ada.</td>
      </tr>
<?php
}

while ($data = mysqli_fetch_assoc($query)) {
    $id = (int) $data['id'];
?>
      <tr>
        <td><?= $no++; ?></td>
        <td><?= htmlspecialchars($data['no_transaksi']); ?></td>
        <td><?= htmlspecialchars($data['tanggal']); ?></td>
        <td><?= htmlspecialchars($data['supplier']); ?></td>
        <td><?= htmlspecialchars($data['keterangan']); ?></td>
        <td><?= htmlspecialchars($data['user']); ?></td>

        <td><span class="supplier-status <?= (int) ($data['status'] ?? 1) === 1 ? 'is-active' : 'is-inactive'; ?>"><?= (int) ($data['status'] ?? 1) === 1 ? 'Tercatat' : 'Nonaktif'; ?></span></td>
      </tr>
<?php } ?>
    </tbody>
      </table>
    </div>
  </div>
</div>

<!-- modal tambah data barang masuk -->
<!-- Form modal untuk mencatat penerimaan barang dari supplier. -->
<div class="modal fade" id="modalTambahBarangMasuk" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="pages/transactions/penerimaan/dtmsk_sim.php">

        <div class="modal-header">
          <h5 class="modal-title">pendataan barang masuk</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">no_transaksi</label>
            <input type="text" name="no_transaksi" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">tanggal</label>
            <input type="date" name="tanggal" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label" for="barangMasukSupplier">Supplier</label>
            <select id="barangMasukSupplier" name="supplier_id" class="form-select" required <?= !$supplierAktif ? 'disabled' : ''; ?>>
              <option value="">Pilih nama supplier</option>
              <?php foreach ($supplierAktif as $item) { ?>
                <option value="<?= (int) $item['id']; ?>"><?= htmlspecialchars($item['nama_brg'], ENT_QUOTES, 'UTF-8'); ?></option>
              <?php } ?>
            </select>
            <small class="text-muted d-block mt-2"><?php if ($supplierAktif) { ?>Nama supplier dikelola dari <a href="dashboard.php?p=dtsup">menu Mitra</a>.<?php } else { ?>Belum ada supplier aktif. <a href="dashboard.php?p=dtsup">Tambah supplier terlebih dahulu</a>.<?php } ?></small>
          </div>
          
          <div class="mb-3">
            <label class="form-label">user</label>
            <input type="text" name="user" class="form-control" required>
          </div>
        <div class="mb-3">
            <label class="form-label">keterangan</label>
            <textarea name="keterangan" class="form-control" required></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">batal</button>
          <button type="submit" class="btn btn-warning">simpan</button>
        </div>

      </form>
    </div>
  </div>
</div>
