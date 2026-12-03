<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('supplier.lihat');
// Halaman supplier: menyiapkan notifikasi, pencarian, ringkasan status, tabel, dan modal.
require_once __DIR__ . "/../../../koneksi.php";
require_once __DIR__ . "/helpers.php";
require_once __DIR__ . "/../kode_mitra.php";

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin', 'user', 'pembeli', 'penjual'], true)) $roleAktif = 'user';

// Penjual tidak boleh akses supplier
if ($roleAktif === 'penjual') {
    http_response_code(403);
    exit('<div class="alert alert-danger">Anda tidak memiliki izin untuk mengakses data supplier.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=home", 2000);</script>');
}

$bolehKelolaSupplier = in_array($roleAktif, ['admin'], true);

// Daftar kode pesan untuk notifikasi setelah tambah/edit/status/hapus supplier.
$pesanList = [
    'tambah' => 'Data supplier berhasil ditambahkan.',
    'ubah'   => 'Data supplier berhasil diubah.',
    'aktif'  => 'Status supplier berhasil diubah.',
    'hapus'  => 'Data supplier berhasil dihapus.',
    'hapus_gagal' => 'Supplier tidak dapat dihapus. Data mungkin sudah dipakai pada transaksi.',
    'tidak_ada' => 'Supplier tidak ditemukan atau sudah dihapus.',
    'duplikat' => 'Kode supplier sudah pernah digunakan, termasuk pada data lama.',
    'kontak_duplikat' => 'Nomor kontak sudah digunakan supplier lain. Nomor supplier yang sudah ada tidak diubah otomatis.',
    'input' => 'Periksa format kode, nama, nomor kontak, dan alamat.',
    'gagal' => 'Supplier belum dapat disimpan. Silakan coba kembali.',
];
$alert = '';
if (isset($_GET['pesan']) && isset($pesanList[$_GET['pesan']])) {
    $pesan = (string) $_GET['pesan'];
    $alertType = in_array($pesan, ['duplikat', 'kontak_duplikat', 'hapus_gagal'], true) ? 'warning' : (in_array($pesan, ['input', 'gagal'], true) ? 'danger' : 'success');
    $alert = '<div class="alert alert-' . $alertType . '" role="status">' . $pesanList[$pesan] . '</div>';
}

// Pencarian supplier mencakup kode, nama, kontak, dan alamat.
// Filter nama/kode/kontak/alamat supplier berdasarkan kata pencarian.
$cari = trim($_GET['cari'] ?? '');
if ($cari !== '') {
    $like = '%' . $cari . '%';
    $stmt = mysqli_prepare($konek, "SELECT * FROM t_sup WHERE hapus = 0 AND (kode_brg LIKE ? OR nama_brg LIKE ? OR kontak LIKE ? OR alamat LIKE ?) ORDER BY id ASC");
    mysqli_stmt_bind_param($stmt, 'ssss', $like, $like, $like, $like);
    mysqli_stmt_execute($stmt);
    $query = mysqli_stmt_get_result($stmt);
} else {
    $query = mysqli_query($konek, "SELECT * FROM t_sup WHERE hapus = 0 ORDER BY id ASC");
}
if (!$query) {
    echo '<div class="alert alert-danger">Data supplier tidak dapat dimuat. Silakan coba lagi.</div>';
    return;
}
// Simpan hasil query agar bisa dipakai tabel dan hitungan status supplier.
$supplier = [];
while ($row = mysqli_fetch_assoc($query)) $supplier[] = $row;
// Hitung status aktif untuk kartu ringkasan pada halaman supplier.
$aktif = count(array_filter($supplier, static fn($row) => (int) $row['status'] === 1));
$kontakCount = [];
$kontakAsli = [];
$kontakNama = [];
$semuaSupplier = mysqli_query($konek, 'SELECT nama_brg, kontak FROM t_sup WHERE hapus = 0');
if (!$semuaSupplier) {
    error_log('Gagal memeriksa kontak supplier duplikat: ' . mysqli_error($konek));
    echo '<div class="alert alert-danger" role="alert">Peringatan duplikasi kontak belum dapat dimuat.</div>';
} else {
    while ($row = mysqli_fetch_assoc($semuaSupplier)) {
        $nomor = normalisasiKontakSupplier((string) $row['kontak']);
        if ($nomor === '') continue;
        $kontakCount[$nomor] = ($kontakCount[$nomor] ?? 0) + 1;
        $kontakAsli[$nomor] = $kontakAsli[$nomor] ?? (string) $row['kontak'];
        $kontakNama[$nomor][] = (string) $row['nama_brg'];
    }
    mysqli_free_result($semuaSupplier);
}
$kontakDuplikat = array_filter($kontakCount, static fn($jumlah) => $jumlah > 1);
$kodeSupplierBaru = '';
try {
    $kodeSupplierBaru = kodeMitraBerikutnya($konek, 't_sup', 'kode_brg', 'SUP');
} catch (Throwable $error) {
    error_log('Gagal membuat pratinjau kode supplier: ' . $error->getMessage());
}
?>
<div class="inventory-module">
  <header class="module-heading">
    <div><span class="module-kicker">Master data / Mitra</span><h2>Data Supplier</h2><p>Kelola pemasok, status, dan informasi kontak dalam satu tempat.</p></div>
  </header>
  <?= $alert; ?>
  <?php if ($kodeSupplierBaru === '') { ?><div class="alert alert-danger" role="alert">Kode supplier otomatis belum dapat dimuat. Anda masih dapat memeriksa data yang sudah tersimpan.</div><?php } ?>
  <?php if ($kontakDuplikat) { ?><div class="alert alert-warning" role="status"><strong><?= count($kontakDuplikat); ?> nomor kontak dipakai lebih dari satu supplier.</strong> Periksa secara manual; nomor tidak diubah otomatis.<ul class="mb-0 mt-2"><?php foreach ($kontakDuplikat as $nomor => $jumlah) { ?><li><?= htmlspecialchars($kontakAsli[$nomor], ENT_QUOTES, 'UTF-8'); ?> — <?= htmlspecialchars(implode(', ', $kontakNama[$nomor]), ENT_QUOTES, 'UTF-8'); ?></li><?php } ?></ul></div><?php } ?>
  <!-- Kartu ini merangkum jumlah supplier sesuai hasil pencarian. -->
  <div class="supplier-stats" aria-label="Ringkasan supplier">
    <article class="metric-card"><span class="metric-icon" aria-hidden="true"><?= pvIkon('truk'); ?></span><div><span>Total supplier</span><strong><?= count($supplier); ?></strong><small>Data sesuai pencarian</small></div></article>
    <article class="metric-card"><span class="metric-icon metric-icon-green" aria-hidden="true"><?= pvIkon('cek'); ?></span><div><span>Supplier aktif</span><strong><?= $aktif; ?></strong><small>Siap digunakan</small></div></article>
    <article class="metric-card"><span class="metric-icon metric-icon-red" aria-hidden="true"><?= pvIkon('silang'); ?></span><div><span>Nonaktif</span><strong><?= count($supplier) - $aktif; ?></strong><small>Perlu ditinjau</small></div></article>
  </div>
  <!-- Aksi tambah dan pencarian untuk mempersempit daftar supplier. -->
  <div class="module-toolbar">
    <div class="module-actions">
<?php if ($bolehKelolaSupplier) { ?>
      <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#modalTambahSupplier">Tambah supplier</button>
<?php } ?>
      <a href="dashboard.php?p=home" class="btn btn-outline-secondary">Kembali</a>
    </div>
    <form method="GET" action="dashboard.php" class="module-search">
      <input type="hidden" name="p" value="dtsup">
      <div class="input-group"><input type="search" name="cari" class="form-control" placeholder="Cari supplier..." value="<?= htmlspecialchars($cari, ENT_QUOTES, 'UTF-8'); ?>" aria-label="Cari supplier"><button class="btn btn-primary" type="submit">Cari</button></div>
    </form>
  </div>
  <!-- Tabel data supplier dengan status aktif dan tindakan per baris. -->
  <div class="module-table-wrap"><div class="table-responsive">
    <table class="table table-hover module-table align-middle">
      <thead><tr><th>No</th><th>Kode</th><th>Nama supplier</th><th>Kontak</th><th>Alamat</th><th>Status</th><th>Opsi</th></tr></thead>
      <tbody>
      <?php if (!$supplier) { ?><tr><td colspan="7" class="text-center text-muted py-4">Supplier belum tersedia. Tambahkan supplier pertama Anda.</td></tr><?php } ?>
      <?php foreach ($supplier as $i => $data) { $id = (int) $data['id']; $isAktif = (int) $data['status'] === 1; ?>
        <?php $nomorSupplier = preg_replace('/\D+/', '', (string) $data['kontak']); ?>
        <tr><td><?= $i + 1; ?></td><td><span class="supplier-code"><?= htmlspecialchars($data['kode_brg'], ENT_QUOTES, 'UTF-8'); ?></span></td><td class="fw-semibold"><?= htmlspecialchars($data['nama_brg'], ENT_QUOTES, 'UTF-8'); ?></td><td><?= htmlspecialchars($data['kontak'], ENT_QUOTES, 'UTF-8'); ?><?= $nomorSupplier !== '' && ($kontakCount[$nomorSupplier] ?? 0) > 1 ? '<small class="d-block text-warning-emphasis">Periksa: duplikat</small>' : ''; ?></td><td class="text-start"><?= htmlspecialchars(normalisasiAlamatSupplier((string) $data['alamat']), ENT_QUOTES, 'UTF-8'); ?></td><td><span class="supplier-status <?= $isAktif ? 'is-active' : 'is-inactive'; ?>"><?= $isAktif ? 'Aktif' : 'Nonaktif'; ?></span></td><td><div class="d-flex justify-content-center flex-wrap gap-1">
<?php if ($bolehKelolaSupplier) { ?>
<a href="pages/master/supplier/dtsup_edit.php?id=<?= $id; ?>" class="btn btn-primary btn-sm">Edit</a><?php if ($isAktif) { ?><a href="pages/master/supplier/dtsup_nonaktif.php?id=<?= $id; ?>" class="btn btn-outline-secondary btn-sm">Nonaktifkan</a><?php } else { ?><a href="pages/master/supplier/dtsup_aktif.php?id=<?= $id; ?>" class="btn btn-success btn-sm">Aktifkan</a><?php } ?><a href="pages/master/supplier/dtsup_hapus.php?id=<?= $id; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus supplier ini?');">Hapus</a>
<?php } ?>
</div></td></tr>
      <?php } ?>
      </tbody>
    </table>
  </div></div>
</div>

<?php if ($bolehKelolaSupplier) { ?>
<!-- Modal input supplier baru; datanya dikirim ke dtsup_sim.php. -->
<div class="modal fade" id="modalTambahSupplier" tabindex="-1" aria-labelledby="modalTambahSupplierLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <form method="POST" action="pages/master/supplier/dtsup_sim.php">
      <div class="modal-header"><div><span class="module-kicker">Master data</span><h5 class="modal-title" id="modalTambahSupplierLabel">Tambah supplier</h5></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
      <div class="modal-body"><div class="mb-3"><label class="form-label" for="supplierKode">Kode supplier otomatis</label><input id="supplierKode" type="text" class="form-control" value="<?= htmlspecialchars($kodeSupplierBaru, ENT_QUOTES, 'UTF-8'); ?>" readonly><div class="form-text">Kode ditetapkan saat supplier disimpan.</div></div><div class="mb-3"><label class="form-label" for="supplierNama">Nama supplier</label><input id="supplierNama" type="text" name="nama_brg" class="form-control" maxlength="100" required></div><div class="mb-3"><label class="form-label" for="supplierKontak">Kontak</label><input id="supplierKontak" type="text" name="kontak" class="form-control" maxlength="20" required></div><div class="mb-0"><label class="form-label" for="supplierAlamat">Alamat</label><textarea id="supplierAlamat" name="alamat" class="form-control" rows="3" required></textarea></div></div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-warning">Simpan supplier</button></div>
    </form>
  </div></div>
</div>
<?php } ?>
