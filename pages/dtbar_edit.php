<?php
require_once __DIR__ . '/../koneksi.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = mysqli_prepare($konek, "SELECT * FROM t_barang WHERE id = ? AND hapus = 0");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data) {
    echo "<div class='alert alert-danger'>data barang tidak ditemukan</div>";
    echo "<a href='dashboard.php?p=dtbrg' class='btn btn-primary'>kembali</a>";
    return;
}
?>

<h3>edit barang</h3>
<hr>

<form method="POST" action="dashboard.php?p=dtbar_update">
  <input type="hidden" name="id" value="<?= (int) $data['id']; ?>">

  <div class="mb-3">
    <label class="form-label">kode barang</label>
    <input type="text" class="form-control" value="<?= htmlspecialchars($data['kdbar']); ?>" readonly>
  </div>

  <div class="mb-3">
    <label class="form-label">nama</label>
    <input type="text" name="nama_barang" class="form-control"
           value="<?= htmlspecialchars($data['nama']); ?>" required>
  </div>

  <div class="mb-3">
    <label class="form-label">satuan</label>
    <input type="text" name="satuan" class="form-control"
           value="<?= htmlspecialchars($data['satuan']); ?>" required>
  </div>

  <div class="mb-3">
    <label class="form-label">keterangan</label>
    <textarea name="keterangan" class="form-control" rows="4"><?= htmlspecialchars($data['ket']); ?></textarea>
  </div>

  <button type="submit" name="simpan_ubah" class="btn btn-warning">simpan </button>
  <a href="dashboard.php?p=dtbrg" class="btn btn-primary">kembali</a>
</form>