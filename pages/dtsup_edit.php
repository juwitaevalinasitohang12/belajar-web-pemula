<?php
require_once __DIR__ . "/../koneksi.php";

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    die("ID tidak valid.");
}

$stmt = mysqli_prepare($konek, "SELECT * FROM t_sup WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data) {
    die("Data supplier tidak ditemukan.");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Supplier</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-4" style="max-width: 500px;">
  <h3>edit data supplier</h3>
  <hr>

  <form method="POST" action="dtsup_update.php">
    <input type="hidden" name="id" value="<?= $id; ?>">

    <div class="mb-3">
      <label class="form-label">kode_brg</label>
      <input type="text" name="kode_brg" class="form-control"
             value="<?= htmlspecialchars($data['kode_brg']); ?>" required>
    </div>

    <div class="mb-3">
      <label class="form-label">nama_brg</label>
      <input type="text" name="nama_brg" class="form-control"
             value="<?= htmlspecialchars($data['nama_brg']); ?>" required>
    </div>

    <div class="mb-3">
      <label class="form-label">kontak</label>
      <input type="text" name="kontak" class="form-control"
             value="<?= htmlspecialchars($data['kontak']); ?>" required>
    </div>

    <div class="mb-3">
      <label class="form-label">alamat</label>
      <input type="text" name="alamat" class="form-control"
             value="<?= htmlspecialchars($data['alamat']); ?>" required>
    </div>

    <a href="../dashboard.php?p=dtsup" class="btn btn-secondary">batal</a>
    <button type="submit" class="btn btn-warning">simpan perubahan</button>
  </form>
</div>

</body>
</html>