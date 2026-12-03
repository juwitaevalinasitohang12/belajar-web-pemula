<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('kategori.lihat');
// Menampilkan daftar kategori, pesan aksi, pencarian, dan form tambah kategori.
require_once __DIR__ . "/../../../koneksi.php";

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin', 'user', 'pembeli', 'penjual'], true)) $roleAktif = 'user';
$bolehKelolaKategori = in_array($roleAktif, ['admin'], true);

// pesan dari file aksi, misalnya ?pesan=tambah
$alert = "";
$pesanList = [
    'tambah'   => 'data kategori berhasil ditambahkan',
    'ubah'     => 'data kategori berhasil diubah',
    'aktif'    => 'data kategori berhasil diaktifkan',
    'nonaktif' => 'data kategori berhasil dinonaktifkan',
    'hapus'    => 'data kategori berhasil dihapus',
    'duplikat' => 'kode kategori sudah digunakan.',
    'input'    => 'Periksa kode, nama, dan deskripsi kategori.',
];
if (isset($_GET['pesan']) && isset($pesanList[$_GET['pesan']])) {
    $alertType = $_GET['pesan'] === 'duplikat' ? 'warning' : ($_GET['pesan'] === 'input' ? 'danger' : 'success');
    $alert = '<div class="alert alert-' . $alertType . '">' . $pesanList[$_GET['pesan']] . '</div>';
}

// Baca kata kunci; query di bawah mencari kode, nama, atau deskripsi kategori.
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

<div class="inventory-module">
  <header class="module-heading">
    <div>
      <span class="module-kicker">Master data / Inventaris</span>
      <h2>Kategori Barang</h2>
      <p>Atur kategori agar data barang tersusun dengan konsisten.</p>
    </div>
  </header>

  <?= $alert; ?>

  <div class="module-toolbar">
    <div class="module-actions">
<?php if ($bolehKelolaKategori) { ?>
      <a href="#" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahKategori">+ Tambah kategori</a>
<?php } ?>
      <a href="dashboard.php?p=home" class="btn btn-outline-secondary">Kembali</a>
    </div>

    <form method="GET" action="dashboard.php" class="module-search">
      <input type="hidden" name="p" value="dtktgr">
      <div class="input-group">
        <input type="search" class="form-control" placeholder="Cari kategori..." name="cari"
               value="<?= htmlspecialchars($cari); ?>">
        <button type="submit" class="btn btn-primary">Cari</button>
      </div>
    </form>
  </div>

  <!-- Tabel kategori menampilkan aksi edit, aktif/nonaktif, dan hapus. -->
  <div class="module-table-wrap">
    <div class="table-responsive">
      <table class="table table-hover module-table">
    <thead>
      <tr>
        <th>No</th>
        <th>Kode</th>
        <th>Nama</th>
        <th>Deskripsi</th>
        <th>Status</th>
        <th class="text-center">Opsi</th>
      </tr>
    </thead>

    <tbody>
<?php
$no = 1;

if (mysqli_num_rows($query) === 0) {
?>
      <tr>
        <td colspan="6" class="empty-row">Data kategori belum ada.</td>
      </tr>
<?php
}

while ($data = mysqli_fetch_assoc($query)) {
    $id = (int) $data['id'];
?>
      <tr>
        <td><?= $no++; ?></td>
        <td><span class="supplier-code"><?= htmlspecialchars($data['kdkat']); ?></span></td>
        <td class="fw-semibold"><?= htmlspecialchars($data['nama']); ?></td>
        <td><?= htmlspecialchars($data['desk']); ?></td>
        <td><span class="badge <?= (int) $data['aktif'] === 1 ? 'bg-success' : 'bg-secondary'; ?>"><?= (int) $data['aktif'] === 1 ? 'Aktif' : 'Nonaktif'; ?></span></td>
        <td>
          <div class="d-flex justify-content-center flex-wrap gap-1">
<?php if ($bolehKelolaKategori) { ?>
            <a href="pages/master/barang/dtktgr_edit.php?id=<?= $id; ?>" class="btn btn-outline-primary btn-sm">Edit</a>

            <?php if ($data['aktif'] == 1) { ?>
              <a href="pages/master/barang/dtktgr_nonaktif.php?id=<?= $id; ?>" class="btn btn-outline-secondary btn-sm">Nonaktifkan</a>
            <?php } else { ?>
              <a href="pages/master/barang/dtktgr_aktif.php?id=<?= $id; ?>" class="btn btn-success btn-sm">Aktifkan</a>
            <?php } ?>

            <a href="pages/master/barang/dtktgr_hapus.php?id=<?= $id; ?>" class="btn btn-danger btn-sm"
               onclick="return confirm('Yakin ingin menghapus kategori <?= htmlspecialchars($data['nama'], ENT_QUOTES); ?>?');">Hapus</a>
<?php } ?>
          </div>
        </td>
      </tr>
<?php } ?>
    </tbody>
      </table>
    </div>
  </div>
</div>

<?php if ($bolehKelolaKategori) { ?>
<!-- modal tambah kategori -->
<div class="modal fade" id="modalTambahKategori" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="pages/master/barang/dtktgr_sim.php">

        <div class="modal-header">
          <h5 class="modal-title">Tambah Kategori Barang</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Kode kategori</label>
            <input type="text" name="kode_kategori" class="form-control" maxlength="3" pattern="[0-9]{3}" placeholder="002" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Nama kategori</label>
            <input type="text" name="nama_kategori" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Deskripsi</label>
            <textarea name="deskripsi" class="form-control" rows="3"></textarea>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan kategori</button>
        </div>

      </form>
    </div>
  </div>
</div>
<?php } ?>
