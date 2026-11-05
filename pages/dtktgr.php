<?php
require_once __DIR__ . "/../koneksi.php";

// pesan dari file aksi, misalnya ?pesan=tambah
$alert = "";
$pesanList = [
    'tambah'   => 'data kategori berhasil ditambahkan',
    'ubah'     => 'data kategori berhasil diubah',
    'aktif'    => 'data kategori berhasil diaktifkan',
    'nonaktif' => 'data kategori berhasil dinonaktifkan',
    'hapus'    => 'data kategori berhasil dihapus',
];
if (isset($_GET['pesan']) && isset($pesanList[$_GET['pesan']])) {
    $alert = '<div class="alert alert-success">' . $pesanList[$_GET['pesan']] . '</div>';
}

// pencarian
$cari = trim($_GET['cari'] ?? '');

if ($cari !== '') {
    $like = "%" . $cari . "%";
    $stmt = mysqli_prepare($konek, "SELECT * FROM t_kategori
                                    WHERE hapus = 0 AND (kdkat LIKE ? OR nama LIKE ? OR desk LIKE ?)
                                    ORDER BY id ASC");
    mysqli_stmt_bind_param($stmt, "sss", $like, $like, $like);
    mysqli_stmt_execute($stmt);
    $query = mysqli_stmt_get_result($stmt);
} else {
    $query = mysqli_query($konek, "SELECT * FROM t_kategori WHERE hapus = 0 ORDER BY id ASC");
}

if (!$query) {
    die("Query error: " . mysqli_error($konek));
}
?>

<h3>daftar kategori barang</h3>
<hr>

<?= $alert; ?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <div class="d-flex gap-2">
    <a href="#" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#modalTambahKategori">tambah data</a>
    <a href="dashboard.php?p=home" class="btn btn-primary">kembali</a>
  </div>

  <form method="GET" action="dashboard.php" class="input-group" style="width: 320px;">
    <input type="hidden" name="p" value="dtktgr">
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
        <th>kode</th>
        <th>nama</th>
        <th>deskripsi</th>
        <th>opsi</th>
      </tr>
    </thead>

    <tbody>
<?php
$no = 1;

if (mysqli_num_rows($query) === 0) {
?>
      <tr>
        <td colspan="5" class="text-center">data kategori belum ada</td>
      </tr>
<?php
}

while ($data = mysqli_fetch_assoc($query)) {
    $id = (int) $data['id'];
?>
      <tr>
        <td><?= $no++; ?></td>
        <td><?= htmlspecialchars($data['kdkat']); ?></td>
        <td><?= htmlspecialchars($data['nama']); ?></td>
        <td><?= htmlspecialchars($data['desk']); ?></td>
        <td>
          <div class="d-flex justify-content-center gap-1">
            <a href="pages/dtktgr_edit.php?id=<?= $id; ?>" class="btn btn-primary btn-sm">edit</a>

            <?php if ($data['aktif'] == 1) { ?>
              <a href="pages/dtktgr_nonaktif.php?id=<?= $id; ?>" class="btn btn-warning btn-sm">aktif</a>
            <?php } else { ?>
              <a href="pages/dtktgr_aktif.php?id=<?= $id; ?>" class="btn btn-secondary btn-sm">nonaktif</a>
            <?php } ?>

            <a href="pages/dtktgr_hapus.php?id=<?= $id; ?>" class="btn btn-danger btn-sm"
               onclick="return confirm('yakin mau hapus kategori <?= htmlspecialchars($data['nama'], ENT_QUOTES); ?>?');">hapus</a>
          </div>
        </td>
      </tr>
<?php } ?>
    </tbody>
  </table>
</div>

<!-- modal tambah kategori -->
<div class="modal fade" id="modalTambahKategori" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="pages/dtktgr_sim.php">

        <div class="modal-header">
          <h5 class="modal-title">tambah kategori barang</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">kode</label>
            <input type="text" name="kode_kategori" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">nama kategori</label>
            <input type="text" name="nama_kategori" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">deskripsi</label>
            <textarea name="deskripsi" class="form-control" rows="3"></textarea>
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