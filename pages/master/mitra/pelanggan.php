<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('pelanggan.lihat');
require_once __DIR__ . '/../../../koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../../transactions/sales/penjualan_schema.php';
require_once __DIR__ . '/../kode_mitra.php';
if (empty($_SESSION['csrf_mitra'])) $_SESSION['csrf_mitra'] = bin2hex(random_bytes(32));

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin', 'user', 'pembeli', 'penjual'], true)) $roleAktif = 'user';

// Pembeli tidak boleh akses pelanggan
if ($roleAktif === 'pembeli') {
    http_response_code(403);
    exit('<div class="alert alert-danger">Anda tidak memiliki izin untuk mengakses data pelanggan.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=home", 2000);</script>');
}

$bolehKelolaPelanggan = in_array($roleAktif, ['admin', 'penjual'], true);

$pelangganRows = [];
$editPelanggan = null;
$errorMitra = '';
$editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT);
$pesanMaster = [
    'simpan' => ['success', 'Pelanggan berhasil ditambahkan.'],
    'ubah' => ['success', 'Data pelanggan berhasil diperbarui.'],
    'status' => ['success', 'Status pelanggan berhasil diperbarui.'],
    'input' => ['danger', 'Periksa nama, kontak, dan alamat yang dimasukkan.'],
    'not_found' => ['warning', 'Pelanggan tidak ditemukan atau sudah dihapus.'],
    'gagal' => ['danger', 'Data gagal disimpan. Silakan coba kembali.'],
];
$statusPesan = is_string($_GET['pesan'] ?? null) ? ($pesanMaster[$_GET['pesan']] ?? null) : null;
$eMitra = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$formatAlamat = static function ($value): string {
    $alamat = mb_convert_case(mb_strtolower(trim((string) $value), 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    $alamat = preg_replace('/^Jl\.\s*/u', 'Jl. ', $alamat);
    return preg_replace('/\bRt\b/u', 'RT', preg_replace('/\bRw\b/u', 'RW', $alamat));
};
try {
    if ($editId) {
        $stmt = mysqli_prepare($konek, 'SELECT id, kode, nama, kontak, alamat FROM t_pelanggan WHERE id = ? AND hapus = 0');
        mysqli_stmt_bind_param($stmt, 'i', $editId);
        mysqli_stmt_execute($stmt);
        $editPelanggan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
        mysqli_stmt_close($stmt);
        if (!$editPelanggan) $statusPesan = $pesanMaster['not_found'];
    }
    $result = mysqli_query($konek, 'SELECT id, kode, nama, kontak, alamat, aktif FROM t_pelanggan WHERE hapus = 0 ORDER BY nama');
    while ($row = mysqli_fetch_assoc($result)) $pelangganRows[] = $row;
    mysqli_free_result($result);
} catch (Throwable $error) {
    $errorMitra = 'Data pelanggan belum dapat dimuat.';
    error_log('Gagal memuat pelanggan: ' . $error->getMessage());
}
try {
    $kodePelangganBaru = kodeMitraBerikutnya($konek, 't_pelanggan', 'kode', 'PLG');
} catch (Throwable $error) {
    $kodePelangganBaru = '';
    $errorMitra = 'Pratinjau kode pelanggan otomatis belum dapat dimuat.';
    error_log('Gagal membuat pratinjau kode pelanggan: ' . $error->getMessage());
}
$editMode = $editPelanggan !== null;
?>
<div class="inventory-module"><header class="module-heading"><div><span class="module-kicker">Data mitra / Penjualan</span><h2>Data pelanggan</h2><p>Daftar pembeli yang bisa dipilih pada transaksi penjualan.</p></div></header>
<?php if ($statusPesan) { ?><div class="alert alert-<?= $eMitra($statusPesan[0]); ?>" role="status"><?= $eMitra($statusPesan[1]); ?></div><?php } ?>
<?php if ($errorMitra !== '') { ?><div class="alert alert-danger" role="alert"><?= $eMitra($errorMitra); ?></div><?php } ?>
<?php if ($bolehKelolaPelanggan) { ?>
<section class="edit-form-card mb-4"><form method="post" action="pages/master/mitra/mitra_simpan.php" class="row g-3">
  <input type="hidden" name="csrf_token" value="<?= $eMitra($_SESSION['csrf_mitra']); ?>">
  <input type="hidden" name="jenis" value="pelanggan">
  <?php if ($editMode) { ?><input type="hidden" name="aksi" value="ubah"><input type="hidden" name="id" value="<?= (int) $editPelanggan['id']; ?>"><?php } ?>
  <div class="col-md-3"><label class="form-label" for="kodePelanggan">Kode pelanggan otomatis</label><input class="form-control" id="kodePelanggan" maxlength="20" value="<?= $editMode ? $eMitra($editPelanggan['kode']) : $eMitra($kodePelangganBaru); ?>" readonly><div class="form-text">Kode ditetapkan saat data disimpan.</div></div>
  <div class="col-md-4"><label class="form-label" for="namaPelanggan">Nama pelanggan</label><input class="form-control" id="namaPelanggan" name="nama" maxlength="150" value="<?= $editMode ? $eMitra($editPelanggan['nama']) : ''; ?>" required></div>
  <div class="col-md-5"><label class="form-label" for="kontakPelanggan">Kontak</label><input class="form-control" id="kontakPelanggan" name="kontak" maxlength="50" value="<?= $editMode ? $eMitra($editPelanggan['kontak']) : ''; ?>"></div>
  <div class="col-12"><label class="form-label" for="alamatPelanggan">Alamat</label><input class="form-control" id="alamatPelanggan" name="alamat" maxlength="255" value="<?= $editMode ? $eMitra($editPelanggan['alamat']) : ''; ?>"></div>
  <div class="col-12 d-flex gap-2"><button class="btn btn-primary" type="submit"><?= $editMode ? 'Simpan perubahan' : 'Tambah pelanggan'; ?></button><?php if ($editMode) { ?><a class="btn btn-outline-secondary" href="dashboard.php?p=pelanggan">Batal</a><?php } ?></div>
</form></section>
<?php } ?>
<section class="home-panel"><div class="panel-heading"><div><h3>Daftar pelanggan</h3><p><?= count($pelangganRows); ?> data pelanggan.</p></div></div><div class="table-responsive"><table class="table module-table align-middle mb-0"><thead><tr><th>Kode</th><th>Nama</th><th>Kontak</th><th>Alamat</th><th>Status</th><th>Aksi</th></tr></thead><tbody><?php if (!$pelangganRows) { ?><tr><td colspan="6" class="empty-row">Belum ada pelanggan. Tambahkan data pelanggan di atas.</td></tr><?php } ?><?php foreach ($pelangganRows as $item) { $isActive = (int) $item['aktif'] === 1; ?><tr><td><?= $eMitra($item['kode']); ?></td><td><strong><?= $eMitra($item['nama']); ?></strong></td><td><?= $eMitra($item['kontak']); ?></td><td><?= $eMitra($formatAlamat($item['alamat'])); ?></td><td><span class="badge <?= $isActive ? 'bg-success' : 'bg-secondary'; ?>"><?= $isActive ? 'Aktif' : 'Nonaktif'; ?></span></td><td><div class="d-flex flex-wrap gap-1">
<?php if ($bolehKelolaPelanggan) { ?>
<a class="btn btn-sm btn-outline-primary" href="dashboard.php?p=pelanggan&amp;edit=<?= (int) $item['id']; ?>">Edit</a><form method="post" action="pages/master/mitra/mitra_simpan.php"><input type="hidden" name="csrf_token" value="<?= $eMitra($_SESSION['csrf_mitra']); ?>"><input type="hidden" name="jenis" value="pelanggan"><input type="hidden" name="aksi" value="status"><input type="hidden" name="id" value="<?= (int) $item['id']; ?>"><input type="hidden" name="aktif" value="<?= $isActive ? 0 : 1; ?>"><button class="btn btn-sm btn-outline-secondary" type="submit"><?= $isActive ? 'Nonaktifkan' : 'Aktifkan'; ?></button></form>
<?php } ?>
</div></td></tr><?php } ?></tbody></table></div></section></div>
