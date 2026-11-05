<?php
require_once __DIR__ . "/../koneksi.php";

$alert     = "";
$redirect  = "";
$bukaModal = false;

$pesanList = [
    'tambah'   => 'data barang berhasil ditambahkan',
    'ubah'     => 'data barang berhasil diubah',
    'aktif'    => 'data barang berhasil diaktifkan',
    'nonaktif' => 'data barang berhasil dinonaktifkan',
    'hapus'    => 'data barang berhasil dihapus',
];

$form = [
    'kdkat'       => '',
    'kode_barang' => '',
    'nama_barang' => '',
    'satuan'      => '',
    'keterangan'  => '',
];

// ===== PROSES SIMPAN DATA BARU =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_barang'])) {
    $form['kdkat']       = trim($_POST['kdkat'] ?? '');
    $form['kode_barang'] = trim($_POST['kode_barang'] ?? '');
    $form['nama_barang'] = trim($_POST['nama_barang'] ?? '');
    $form['satuan']      = trim($_POST['satuan'] ?? '');
    $form['keterangan']  = trim($_POST['keterangan'] ?? '');

    if ($form['kdkat'] === '' || $form['kode_barang'] === '' || $form['nama_barang'] === '' || $form['satuan'] === '') {
        $alert     = '<div class="alert alert-danger">kode kategori, kode barang, nama, dan satuan wajib diisi</div>';
        $bukaModal = true;
    } else {
        $kdbar = $form['kdkat'] . "-" . $form['kode_barang'];

        $cek = mysqli_prepare($konek, "SELECT id FROM t_barang WHERE kdbar = ? AND hapus = 0");
        mysqli_stmt_bind_param($cek, "s", $kdbar);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);
        $sudahAda = mysqli_stmt_num_rows($cek) > 0;
        mysqli_stmt_close($cek);

        if ($sudahAda) {
            $alert     = '<div class="alert alert-danger">kode barang ' . htmlspecialchars($kdbar) . ' sudah ada</div>';
            $bukaModal = true;
        } else {
            $stmt = mysqli_prepare($konek, "INSERT INTO t_barang (kdbar, nama, satuan, ket, aktif, hapus) VALUES (?, ?, ?, ?, 1, 0)");
            if (!$stmt) {
                $alert     = '<div class="alert alert-danger">query error: ' . htmlspecialchars(mysqli_error($konek)) . '</div>';
                $bukaModal = true;
            } else {
                mysqli_stmt_bind_param($stmt, "ssss", $kdbar, $form['nama_barang'], $form['satuan'], $form['keterangan']);
                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    $redirect = "/webkelas3b/dashboard.php?p=dtbrg&pesan=tambah";
                } else {
                    $alert     = '<div class="alert alert-danger">gagal menyimpan: ' . htmlspecialchars(mysqli_stmt_error($stmt)) . '</div>';
                    $bukaModal = true;
                    mysqli_stmt_close($stmt);
                }
            }
        }
    }
}

// pesan dari proses lain (edit, aktif, nonaktif, hapus) lewat ?pesan=...
if ($alert === "" && isset($_GET['pesan']) && isset($pesanList[$_GET['pesan']])) {
    $alert = '<div class="alert alert-success">' . $pesanList[$_GET['pesan']] . '</div>';
}

// ===== DAFTAR KATEGORI =====
$kategori = [];
$qKat = mysqli_query($konek, "SELECT kdkat, nama FROM t_kategori WHERE hapus = 0 AND aktif = 1 ORDER BY kdkat ASC");
if (!$qKat) {
    die("Query kategori error: " . mysqli_error($konek));
}
while ($k = mysqli_fetch_assoc($qKat)) {
    $kategori[] = $k;
}

// ===== FILTER DAN PENCARIAN =====
$filterKat = trim($_GET['kat'] ?? '');
$cari      = trim($_GET['cari'] ?? '');

$sql    = "SELECT * FROM t_barang WHERE hapus = 0";
$params = [];
$types  = "";

if ($filterKat !== '') {
    $sql     .= " AND kdbar LIKE ?";
    $params[] = $filterKat . "-%";
    $types   .= "s";
}

if ($cari !== '') {
    $like    = "%" . $cari . "%";
    $sql    .= " AND (kdbar LIKE ? OR nama LIKE ? OR satuan LIKE ? OR ket LIKE ?)";
    array_push($params, $like, $like, $like, $like);
    $types  .= "ssss";
}

$sql .= " ORDER BY id ASC";

$stmt = mysqli_prepare($konek, $sql);
if (!$stmt) {
    die("Query error: " . mysqli_error($konek));
}
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$query = mysqli_stmt_get_result($stmt);
?>

<?= $alert; ?>

<h3>daftar barang</h3>
<hr>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <div class="d-flex gap-2">
    <a href="#" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#modalBarang">tambah</a>
    <a href="dashboard.php?p=home" class="btn btn-primary">kembali</a>
  </div>

  <form method="GET" action="dashboard.php" class="d-flex gap-2">
    <input type="hidden" name="p" value="dtbrg">

    <select name="kat" class="form-select" style="width: 220px;">
      <option value="">filter kategori</option>
      <?php foreach ($kategori as $k) { ?>
        <option value="<?= htmlspecialchars($k['kdkat']); ?>" <?= $filterKat === $k['kdkat'] ? 'selected' : ''; ?>>
          <?= htmlspecialchars($k['kdkat']); ?> - <?= htmlspecialchars($k['nama']); ?>
        </option>
      <?php } ?>
    </select>

    <div class="input-group" style="width: 300px;">
      <input type="search" class="form-control" placeholder="pencarian" name="cari"
             value="<?= htmlspecialchars($cari); ?>">
      <button type="submit" class="btn btn-primary">cari</button>
    </div>
  </form>
</div>

<div class="table-responsive">
  <table class="table table-bordered">
    <thead>
      <tr>
        <th>No</th>
        <th>kode barang</th>
        <th>nama</th>
        <th>satuan</th>
        <th>keterangan</th>
        <th>opsi</th>
      </tr>
    </thead>
    <tbody>
<?php
$no = 1;
if (mysqli_num_rows($query) === 0) {
?>
      <tr><td colspan="6" class="text-center">data barang belum ada</td></tr>
<?php
}
while ($data = mysqli_fetch_assoc($query)) {
    $id = (int) $data['id'];
?>
      <tr>
        <td><?= $no++; ?></td>
        <td><?= htmlspecialchars($data['kdbar']); ?></td>
        <td><?= htmlspecialchars($data['nama']); ?></td>
        <td><?= htmlspecialchars($data['satuan']); ?></td>
        <td><?= htmlspecialchars($data['ket']); ?></td>
        <td>
          <div class="d-flex justify-content-center gap-1">
            <a href="dashboard.php?p=dtbar_edit&id=<?= $id; ?>" class="btn btn-primary btn-sm">edit</a>

            <?php if ($data['aktif'] == 1) { ?>
              <a href="dashboard.php?p=dtbar_nonaktif&id=<?= $id; ?>" class="btn btn-secondary btn-sm">nonaktif</a>
            <?php } else { ?>
              <a href="dashboard.php?p=dtbar_aktif&id=<?= $id; ?>" class="btn btn-warning btn-sm">aktif</a>
            <?php } ?>

            <a href="dashboard.php?p=dtbar_hapus&id=<?= $id; ?>" class="btn btn-danger btn-sm"
               onclick="return confirm('yakin mau hapus barang <?= htmlspecialchars($data['nama'], ENT_QUOTES); ?>?');">hapus</a>
          </div>
        </td>
      </tr>
<?php } ?>
    </tbody>
  </table>
</div>

<!-- ===== MODAL FORM PENDATAAN BARANG ===== -->
<div class="modal fade" id="modalBarang" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="POST" action="dashboard.php?p=dtbrg">

        <div class="modal-header">
          <h5 class="modal-title">form pendataan barang</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">kode kategori</label>
            <select name="kdkat" id="kdkat" class="form-select" required>
              <option value="">-- pilih kode kategori --</option>
              <?php foreach ($kategori as $k) { ?>
                <option value="<?= htmlspecialchars($k['kdkat']); ?>" <?= $form['kdkat'] === $k['kdkat'] ? 'selected' : ''; ?>>
                  <?= htmlspecialchars($k['kdkat']); ?> - <?= htmlspecialchars($k['nama']); ?>
                </option>
              <?php } ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label">kode barang</label>
            <input type="text" name="kode_barang" id="kode_barang" class="form-control"
                   maxlength="4" placeholder="4 karakter"
                   value="<?= htmlspecialchars($form['kode_barang']); ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label">kode barang (gabungan)</label>
            <input type="text" id="kdbar_gabung" class="form-control"
                   value="<?= htmlspecialchars($gabung ?? ''); ?>" readonly>
            <div class="form-text">terisi otomatis: kode kategori - kode barang</div>
          </div>

          <div class="mb-3">
            <label class="form-label">nama</label>
            <input type="text" name="nama_barang" class="form-control"
                   value="<?= htmlspecialchars($form['nama_barang']); ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label">satuan</label>
            <input type="text" name="satuan" class="form-control"
                   value="<?= htmlspecialchars($form['satuan']); ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label">keterangan</label>
            <textarea name="keterangan" class="form-control" rows="4"><?= htmlspecialchars($form['keterangan']); ?></textarea>
          </div>
        </div>

        <div class="modal-footer">
          <button type="submit" name="simpan_barang" class="btn btn-warning">simpan</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">kembali</button>
        </div>

      </form>
    </div>
  </div>
</div>

<script>
const selKat    = document.getElementById('kdkat');
const inKode    = document.getElementById('kode_barang');
const outGabung = document.getElementById('kdbar_gabung');

function updateGabung() {
    const kat  = selKat.value;
    const kode = inKode.value.trim();
    outGabung.value = (kat && kode) ? kat + '-' + kode : '';
}

selKat.addEventListener('change', updateGabung);
inKode.addEventListener('input', updateGabung);

window.addEventListener('load', function () {
    <?php if ($bukaModal) { ?>
    new bootstrap.Modal(document.getElementById('modalBarang')).show();
    <?php } ?>
});
</script>

<?php if ($redirect !== "") { ?>
<script>window.location.href = "<?= $redirect; ?>";</script>
<?php } ?>