<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('barang.lihat');
// Halaman utama barang: proses tambah, filter/pencarian, tabel, dan modal form.
require_once __DIR__ . "/../../../koneksi.php";
require_once __DIR__ . '/kode_barang.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin', 'user', 'pembeli', 'penjual'], true)) $roleAktif = 'user';
$bolehKelolaBarang = in_array($roleAktif, ['admin'], true);

// Variabel tampilan: pesan validasi, alamat redirect, dan status buka modal.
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

// Nilai awal form; saat validasi gagal, nilai ini dipakai untuk mengisi ulang input.
$form = [
    'kdkat' => '',
    'nama_barang' => '',
    'merek' => '',
    'satuan' => '',
    'keterangan' => '',
];

// ===== PROSES SIMPAN DATA BARU: buat SKU dan stok awal dalam satu transaksi =====
if ($bolehKelolaBarang && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_barang'])) {
    $form['kdkat']       = trim($_POST['kdkat'] ?? '');
    $form['nama_barang'] = trim($_POST['nama_barang'] ?? '');
    $form['merek']       = trim($_POST['merek'] ?? '');
    $form['satuan']      = trim($_POST['satuan'] ?? '');
    $form['keterangan']  = trim($_POST['keterangan'] ?? '');

    if (!preg_match('/^\d{3}$/', $form['kdkat'])
        || $form['nama_barang'] === '' || mb_strlen($form['nama_barang']) > 50
        || mb_strlen($form['merek']) > 100 || $form['satuan'] === '' || mb_strlen($form['satuan']) > 200
        || mb_strlen($form['keterangan']) > 100) {
        $alert     = '<div class="alert alert-danger">Pilih kategori dan isi nama serta satuan barang dengan benar.</div>';
        $bukaModal = true;
    } else {
        $transaksiDimulai = false;
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            mysqli_begin_transaction($konek);
            $transaksiDimulai = true;

            $kategoriStmt = mysqli_prepare($konek, 'SELECT kdkat FROM t_kategori WHERE kdkat = ? AND hapus = 0 AND aktif = 1 FOR UPDATE');
            mysqli_stmt_bind_param($kategoriStmt, 's', $form['kdkat']);
            mysqli_stmt_execute($kategoriStmt);
            $kategoriAktif = mysqli_fetch_assoc(mysqli_stmt_get_result($kategoriStmt));
            mysqli_stmt_close($kategoriStmt);
            if (!$kategoriAktif) throw new DomainException('Kategori tidak aktif; pilih kategori yang tersedia.');

            $kdbar = kodeBarangBerikutnya($konek, $form['kdkat']);

            $barangStmt = mysqli_prepare($konek, 'INSERT INTO t_barang (kdbar, nama, merek, satuan, ket, aktif, hapus) VALUES (?, ?, ?, ?, ?, 1, 0)');
            mysqli_stmt_bind_param($barangStmt, 'sssss', $kdbar, $form['nama_barang'], $form['merek'], $form['satuan'], $form['keterangan']);
            mysqli_stmt_execute($barangStmt);
            mysqli_stmt_close($barangStmt);

            $stokStmt = mysqli_prepare($konek, "INSERT INTO t_stock (kdbar, nama, satuan, jumlah, ket, aktif, hapus) VALUES (?, ?, ?, 0, 'Stok awal otomatis', 1, 0)");
            mysqli_stmt_bind_param($stokStmt, 'sss', $kdbar, $form['nama_barang'], $form['satuan']);
            mysqli_stmt_execute($stokStmt);
            mysqli_stmt_close($stokStmt);

            mysqli_commit($konek);
            $transaksiDimulai = false;
            $redirect = 'dashboard.php?p=dtbrg&pesan=tambah';
        } catch (Throwable $error) {
            if ($transaksiDimulai) mysqli_rollback($konek);
            if ($error instanceof DomainException) {
                $alert = '<div class="alert alert-danger">' . htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8') . '</div>';
            } else {
                error_log('Gagal menambahkan barang: ' . $error->getMessage());
                $alert = '<div class="alert alert-danger">Barang belum dapat disimpan. Periksa kembali data atau coba lagi.</div>';
            }
            $bukaModal = true;
        }
    }
}

// Menampilkan notifikasi hasil aksi CRUD yang kembali lewat parameter ?pesan=...
if ($alert === "" && isset($_GET['pesan']) && isset($pesanList[$_GET['pesan']])) {
    $alert = '<div class="alert alert-success">' . $pesanList[$_GET['pesan']] . '</div>';
}

// Daftar kategori aktif dipakai pada filter dan pilihan kategori di form tambah.
// Ambil kategori aktif untuk dropdown filter dan form tambah barang.
$kategori = [];
$qKat = mysqli_query($konek, "SELECT kdkat, nama FROM t_kategori WHERE hapus = 0 AND aktif = 1 ORDER BY kdkat ASC");
if (!$qKat) {
    die("Query kategori error: " . mysqli_error($konek));
}
while ($k = mysqli_fetch_assoc($qKat)) {
    $kategori[] = $k;
}

$kodeBerikutnya = [];
foreach ($kategori as $itemKategori) {
    try {
        $kodeBerikutnya[$itemKategori['kdkat']] = kodeBarangBerikutnya($konek, (string) $itemKategori['kdkat']);
    } catch (DomainException $error) {
        $kodeBerikutnya[$itemKategori['kdkat']] = 'Batas kode tercapai';
    }
}

// Susun filter kategori dan pencarian barang berdasarkan input URL.
// Ambil filter dari URL; semua kondisi disusun dengan prepared statement.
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
    $sql    .= " AND (kdbar LIKE ? OR nama LIKE ? OR merek LIKE ? OR satuan LIKE ? OR ket LIKE ?)";
    array_push($params, $like, $like, $like, $like, $like);
    $types  .= "sssss";
}

$sql .= " ORDER BY id ASC";

// Jalankan query daftar barang dengan filter kategori/pencarian bila diberikan.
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

<div class="inventory-module">
  <header class="module-heading">
    <div>
      <span class="module-kicker">Master data / Inventaris</span>
      <h2>Daftar Barang</h2>
      <p>Kelola informasi barang dan pantau persediaan inventaris.</p>
    </div>
  </header>

  <?= $alert; ?>

  <!-- Tombol tambah/kembali serta filter kategori dan kotak pencarian. -->
  <div class="module-toolbar">
    <div class="module-actions">
<?php if ($bolehKelolaBarang) { ?>
      <a href="#" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalBarang">+ Tambah barang</a>
<?php } ?>
      <a href="dashboard.php?p=home" class="btn btn-outline-secondary">Kembali</a>
    </div>

    <form method="GET" action="dashboard.php" class="module-search">
      <input type="hidden" name="p" value="dtbrg">

      <select name="kat" class="form-select" aria-label="Filter kategori">
        <option value="">Semua kategori</option>
        <?php foreach ($kategori as $k) { ?>
          <option value="<?= htmlspecialchars($k['kdkat']); ?>" <?= $filterKat === $k['kdkat'] ? 'selected' : ''; ?>>
            <?= htmlspecialchars($k['kdkat']); ?> - <?= htmlspecialchars($k['nama']); ?>
          </option>
        <?php } ?>
      </select>

      <div class="input-group">
        <input type="search" class="form-control" placeholder="Cari barang..." name="cari"
               value="<?= htmlspecialchars($cari); ?>">
        <button type="submit" class="btn btn-primary">Cari</button>
      </div>
    </form>
  </div>

  <!-- Tabel menampilkan hasil pencarian beserta tautan edit/status/hapus. -->
  <div class="module-table-wrap">
    <div class="table-responsive">
      <!-- Baris data dibuat dari hasil query dan setiap operasi memakai ID barang. -->
      <table class="table table-hover module-table">
    <thead>
      <tr>
        <th>No</th>
        <th>Kode barang</th>
        <th>Nama</th>
        <th>Merek</th>
        <th>Satuan</th>
        <th>Keterangan</th>
        <th class="text-center">Opsi</th>
      </tr>
    </thead>
    <tbody>
<?php
$no = 1;
if (mysqli_num_rows($query) === 0) {
?>
      <tr><td colspan="7" class="empty-row">Data barang belum ada.</td></tr>
<?php
}
while ($data = mysqli_fetch_assoc($query)) {
    $id = (int) $data['id'];
?>
      <tr>
        <td><?= $no++; ?></td>
        <td><span class="supplier-code"><?= htmlspecialchars($data['kdbar']); ?></span></td>
        <td class="fw-semibold"><?= htmlspecialchars($data['nama']); ?></td>
        <td><?= htmlspecialchars($data['merek']); ?></td>
        <td><?= htmlspecialchars($data['satuan']); ?></td>
        <td><?= htmlspecialchars($data['ket']); ?></td>
        <td>
          <div class="d-flex justify-content-center flex-wrap gap-1">
<?php if ($bolehKelolaBarang) { ?>
            <a href="pages/master/barang/dtbar_edit.php?id=<?= $id; ?>" class="btn btn-outline-primary btn-sm">Edit</a>

            <?php if ($data['aktif'] == 1) { ?>
              <a href="pages/master/barang/dtbar_nonaktif.php?id=<?= $id; ?>" class="btn btn-outline-secondary btn-sm">Nonaktifkan</a>
            <?php } else { ?>
              <a href="pages/master/barang/dtbar_aktif.php?id=<?= $id; ?>" class="btn btn-success btn-sm">Aktifkan</a>
            <?php } ?>

            <a href="pages/master/barang/dtbar_hapus.php?id=<?= $id; ?>" class="btn btn-danger btn-sm"
               onclick="return confirm('Yakin ingin menghapus barang <?= htmlspecialchars($data['nama'], ENT_QUOTES); ?>?');">Hapus</a>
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

<?php if ($bolehKelolaBarang) { ?>
<!-- Modal untuk memasukkan barang baru beserta kategori, satuan, dan keterangannya. -->
<div class="modal fade" id="modalBarang" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="POST" action="dashboard.php?p=dtbrg">

        <div class="modal-header">
          <h5 class="modal-title">Form Pendataan Barang</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
          <!-- Kode berikutnya dipratinjau di sini dan ditetapkan ulang oleh server saat disimpan. -->
          <div class="mb-3">
            <label class="form-label">Kode kategori</label>
            <select name="kdkat" id="kdkat" class="form-select" required>
              <option value="">-- Pilih kode kategori --</option>
              <?php foreach ($kategori as $k) { ?>
                <option value="<?= htmlspecialchars($k['kdkat']); ?>" <?= $form['kdkat'] === $k['kdkat'] ? 'selected' : ''; ?>>
                  <?= htmlspecialchars($k['kdkat']); ?> - <?= htmlspecialchars($k['nama']); ?>
                </option>
              <?php } ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label" for="kodeBarangOtomatis">Kode barang otomatis</label>
            <input type="text" id="kodeBarangOtomatis" class="form-control" readonly>
            <div class="form-text">Kode dibuat dari kategori dan nomor urut berikutnya.</div>
          </div>

          <div class="mb-3">
            <label class="form-label">Nama barang</label>
            <input type="text" name="nama_barang" class="form-control" maxlength="50"
                   value="<?= htmlspecialchars($form['nama_barang']); ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Merek <span class="text-muted">(opsional)</span></label>
            <input type="text" name="merek" class="form-control" maxlength="100"
                   value="<?= htmlspecialchars($form['merek']); ?>" placeholder="Contoh: Apple, UGREEN, JBL">
          </div>

          <div class="mb-3">
            <label class="form-label">Satuan</label>
            <input type="text" name="satuan" class="form-control" maxlength="200"
                   value="<?= htmlspecialchars($form['satuan']); ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Keterangan</label>
            <textarea name="keterangan" class="form-control" rows="4" maxlength="100"><?= htmlspecialchars($form['keterangan']); ?></textarea>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" name="simpan_barang" class="btn btn-primary">Simpan barang</button>
        </div>

      </form>
    </div>
  </div>
</div>
<?php } ?>

<!-- Pratinjau kode mengikuti kategori yang dipilih; server menetapkan kode final saat simpan. -->
<script>
const selKat = document.getElementById('kdkat');
const outKode = document.getElementById('kodeBarangOtomatis');
const kodeBerikutnya = <?= json_encode($kodeBerikutnya, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

function updateKodeBarang() {
    outKode.value = kodeBerikutnya[selKat.value] || '';
}

selKat.addEventListener('change', updateKodeBarang);
updateKodeBarang();

window.addEventListener('load', function () {
    <?php if ($bukaModal) { ?>
    new bootstrap.Modal(document.getElementById('modalBarang')).show();
    <?php } ?>
});
</script>

<?php if ($redirect !== "") { ?>
<script>window.location.href = "<?= $redirect; ?>";</script>
<?php } ?>
