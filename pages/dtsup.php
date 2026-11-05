<?php
require_once __DIR__ . "/../koneksi.php";

$alert = "";
$pesanList = [
    'tambah' => 'data supplier berhasil ditambahkan',
    'ubah'   => 'data supplier berhasil diubah',
    'aktif'  => 'status supplier berhasil diubah',
    'hapus'  => 'data supplier berhasil dihapus',
];
if (isset($_GET['pesan']) && isset($pesanList[$_GET['pesan']])) {
    $alert = '<div class="alert alert-success">' . $pesanList[$_GET['pesan']] . '</div>';
}

$cari = trim($_GET['cari'] ?? '');

if ($cari !== '') {
    $like = "%" . $cari . "%";
    $stmt = mysqli_prepare($konek, "SELECT * FROM t_sup
                                    WHERE kode_brg LIKE ? OR nama_brg LIKE ? OR kontak LIKE ? OR alamat LIKE ?
                                    ORDER BY id ASC");
    mysqli_stmt_bind_param($stmt, "ssss", $like, $like, $like, $like);
    mysqli_stmt_execute($stmt);
    $query = mysqli_stmt_get_result($stmt);
} else {
    $query = mysqli_query($konek, "SELECT * FROM t_sup ORDER BY id ASC");
}

if (!$query) {
    die("Query error: " . mysqli_error($konek));
}
?>

<h3>data supplier</h3>
<hr>

<?= $alert; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div class="d-flex gap-2">
    <a href="#" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#modalTambahSupplier">tambah data</a>
    <a href="dashboard.php?p=home" class="btn btn-primary">kembali</a>
  </div>

  <form method="GET" action="dashboard.php" class="input-group" style="width: 320px;">
    <input type="hidden" name="p" value="dtsup">
    <input type="search" class="form-control" placeholder="pencarian" name="cari"
           value="<?= htmlspecialchars($cari); ?>">
    <button type="submit" class="btn btn-primary">cari</button>
  </form>
</div>

<div class="table-responsive">
  <table class="table table-bordered">
    <thead>
      <tr>
        <th>No</th>
        <th>kode_brg</th>
        <th>nama_brg</th>
        <th>kontak</th>
        <th>alamat</th>
        <th>opsi</th>
      </tr>
    </thead>

    <tbody>
<?php
$no = 1;

if (mysqli_num_rows($query) === 0) {
?>
      <tr>
        <td colspan="6" class="text-center">data supplier belum ada</td>
      </tr>
<?php
}

while ($data = mysqli_fetch_assoc($query)) {
    $id = (int) $data['id'];
?>
      <tr>
        <td><?= $no++; ?></td>
        <td><?= htmlspecialchars($data['kode_brg']); ?></td>
        <td><?= htmlspecialchars($data['nama_brg']); ?></td>
        <td><?= htmlspecialchars($data['kontak']); ?></td>
        <td><?= htmlspecialchars($data['alamat']); ?></td>
        <td>
          <div class="d-flex justify-content-center gap-1">
            <a href="pages/dtsup_edit.php?id=<?= $id; ?>" class="btn btn-primary btn-sm">edit</a>
            <?php if ($data['status'] == 1) { ?>
              <a href="pages/dtsup_nonaktif.php?id=<?= $id; ?>" class="btn btn-warning btn-sm">aktif</a>
            <?php } else { ?>
              <a href="pages/dtsup_aktif.php?id=<?= $id; ?>" class="btn btn-secondary btn-sm">nonaktif</a>
            <?php } ?>
            <a href="pages/dtsup_hapus.php?id=<?= $id; ?>" class="btn btn-danger btn-sm"
               onclick="return confirm('Yakin ingin menghapus data ini?');">hapus</a>
          </div>
        </td>
      </tr>
<?php } ?>
    </tbody>
  </table>
</div>

<!-- modal tambah data supplier -->
<div class="modal fade" id="modalTambahSupplier" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="pages/dtsup_sim.php">

        <div class="modal-header">
          <h5 class="modal-title">pendataan supplier</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">kode_brg</label>
            <input type="text" name="kode_brg" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">nama_brg</label>
            <input type="text" name="nama_brg" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">kontak</label>
            <input type="text" name="kontak" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">alamat</label>
            <input type="text" name="alamat" class="form-control" required>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">batal</button>
          <button type="submit" class="btn btn-warning">simpan</button>
        </div>

      </form>
    </div>
  </div>

  <div>
    <?php if ($data['status'] == 1) { ?>
      <a href="pages/dtsup_nonaktif.php?id=<?= $id; ?>" class="btn btn-warning btn-sm">aktif</a>
    <?php } else { ?>
      <a href="pages/dtsup_aktif.php?id=<?= $id; ?>" class="btn btn-secondary btn-sm">nonaktif</a>
    <?php } ?>
    
  </div>
</div>