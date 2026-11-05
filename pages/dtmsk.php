<?php
require_once __DIR__ . "/../koneksi.php";

$alert = "";
$pesanList = [
    'tambah' => 'data barang masuk berhasil ditambahkan',
    'hapus'  => 'data barang masuk berhasil dihapus',
];
if (isset($_GET['pesan']) && isset($pesanList[$_GET['pesan']])) {
    $alert = '<div class="alert alert-success">' . $pesanList[$_GET['pesan']] . '</div>';
}

$cari = trim($_GET['cari'] ?? '');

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

<h3>data barang masuk</h3>
<hr>

<?= $alert; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div class="d-flex gap-2">
    <a href="#" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#modalTambahBarangMasuk">tambah data</a>
    <a href="dashboard.php?p=home" class="btn btn-primary">kembali</a>
  </div>

  <form method="GET" action="dashboard.php" class="input-group" style="width: 320px;">
    <input type="hidden" name="p" value="dtmsk">
    <input type="search" class="form-control" placeholder="pencarian" name="cari"
           value="<?= htmlspecialchars($cari); ?>">
    <button type="submit" class="btn btn-primary">cari</button>
  </form>
</div>

<div class="table-responsive">
  <table class="table table-bordered= 2px">
    <thead class="table-light">
      <tr>
        <th class="border">No_transaksi</th>
        <th class="border">tanggal</th>
        <th class="border">supplier</th>
        <th class="border">keterangan</th>
        <th class="border">user</th>
      </tr>
    </thead>

    <tbody>
<?php
$no = 1;

if (mysqli_num_rows($query) === 0) {
?>
      <tr>
        <td colspan="6" class="text-center">data barang belum ada</td>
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

        <td>
          <div class="d-flex justify-content-center gap-1">
            <a href="pages/dtmsk_edit.php?id=<?= $id; ?>" class="btn btn-primary btn-sm">edit</a>
            <?php if ($data['status'] == 1) { ?>
              <a href="pages/dtmsk_nonaktif.php?id=<?= $id; ?>" class="btn btn-warning btn-sm"></a>
            <?php } else { ?>
              <a href="pages/dtmsk_aktif.php?id=<?= $id; ?>" class="btn btn-secondary btn-sm">nonaktif</a>
            <?php } ?>
            <a href="pages/dtmsk_hapus.php?id=<?= $id; ?>" class="btn btn-danger btn-sm"
               onclick="return confirm('Yakin ingin menghapus data ini?');">hapus</a>
          </div>
        </td>
      </tr>
<?php } ?>
    </tbody>
  </table>
</div>

<!-- modal tambah data barang masuk -->
<div class="modal fade" id="modalTambahBarangMasuk" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="pages/dtmsk_sim.php">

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
            <label class="form-label">supplier</label>
            <input type="text" name="supplier" class="form-control" required>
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
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">tambah barang</button>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">batal</button>
          <button type="submit" class="btn btn-warning">simpan</button>
        </div>

      </form>
    </div>
  </div>
</div>