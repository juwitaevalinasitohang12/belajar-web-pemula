<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('sales.lihat');
// Master sales yang ditautkan ke setiap faktur penjualan.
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

// Pembeli tidak boleh akses sales
if ($roleAktif === 'pembeli') {
    http_response_code(403);
    exit('<div class="alert alert-danger">Anda tidak memiliki izin untuk mengakses data sales.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=home", 2000);</script>');
}

$bolehKelolaSales = in_array($roleAktif, ['admin', 'penjual'], true);

$salesRows = [];
$editSales = null;
$errorSales = '';
$editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT);
$pesanMaster = ['simpan' => ['success', 'Data sales berhasil ditambahkan.'], 'ubah' => ['success', 'Data sales berhasil diperbarui.'], 'status' => ['success', 'Status sales berhasil diperbarui.'], 'input' => ['danger', 'Periksa nama dan kontak yang dimasukkan.'], 'not_found' => ['warning', 'Data sales tidak ditemukan atau sudah dihapus.'], 'gagal' => ['danger', 'Data gagal disimpan. Silakan coba kembali.']];
$statusPesan = is_string($_GET['pesan'] ?? null) ? ($pesanMaster[$_GET['pesan']] ?? null) : null;
$eMitra = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
try {
    if ($editId) {
        $stmt = mysqli_prepare($konek, 'SELECT id, kode, nama, kontak FROM t_sales WHERE id = ? AND hapus = 0');
        mysqli_stmt_bind_param($stmt, 'i', $editId);
        mysqli_stmt_execute($stmt);
        $editSales = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
        mysqli_stmt_close($stmt);
        if (!$editSales) $statusPesan = $pesanMaster['not_found'];
    }
    $result = mysqli_query($konek, 'SELECT id, kode, nama, kontak, aktif FROM t_sales WHERE hapus = 0 ORDER BY nama');
    while ($row = mysqli_fetch_assoc($result)) $salesRows[] = $row;
    mysqli_free_result($result);
}
catch (Throwable $error) { $errorSales = 'Data sales belum dapat dimuat.'; error_log('Gagal memuat data sales: ' . $error->getMessage()); }
try {
    $kodeSalesBaru = kodeMitraBerikutnya($konek, 't_sales', 'kode', 'SLS');
} catch (Throwable $error) {
    $kodeSalesBaru = '';
    $errorSales = 'Pratinjau kode sales otomatis belum dapat dimuat.';
    error_log('Gagal membuat pratinjau kode sales: ' . $error->getMessage());
}
$editMode = $editSales !== null;
?>
<div class="inventory-module sales-screen">
  <header class="module-heading">
    <div>
      <span class="module-kicker">Master data / Penjualan</span>
      <h2>Data sales</h2>
      <p>Kelola petugas sales yang digunakan pada transaksi penjualan.</p>
    </div>
  </header>

  <?php if ($statusPesan) { ?>
    <div class="alert alert-<?= $eMitra($statusPesan[0]); ?>" role="status"><?= $eMitra($statusPesan[1]); ?></div>
  <?php } ?>
  <?php if ($errorSales !== '') { ?><div class="alert alert-danger" role="alert"><?= $eMitra($errorSales); ?></div><?php } ?>
  <?php if ($bolehKelolaSales) { ?>
  <section class="edit-form-card sales-form-card" aria-labelledby="sales-form-title">
    <div class="sales-section-heading">
      <span class="sales-section-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none">
          <path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20m6-9a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm8-2v6m-3-3h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
      </span>
      <div>
        <h3 id="sales-form-title"><?= $editMode ? 'Edit sales' : 'Tambah sales'; ?></h3>
        <p><?= $editMode ? 'Perbarui nama atau kontak. Kode sales dijaga tetap agar riwayat transaksi tidak berubah.' : 'Lengkapi identitas petugas untuk menyimpannya ke daftar sales.'; ?></p>
      </div>
    </div>

    <form method="post" action="pages/master/mitra/mitra_simpan.php" class="row g-3 sales-form">
      <input type="hidden" name="csrf_token" value="<?= $eMitra($_SESSION['csrf_mitra']); ?>">
      <input type="hidden" name="jenis" value="sales">
      <?php if ($editMode) { ?><input type="hidden" name="aksi" value="ubah"><input type="hidden" name="id" value="<?= (int) $editSales['id']; ?>"><?php } ?>
      <div class="col-12 col-lg-2">
        <label class="form-label" for="kodeSales">Kode sales otomatis</label>
        <input class="form-control" id="kodeSales" maxlength="20" value="<?= $editMode ? $eMitra($editSales['kode']) : $eMitra($kodeSalesBaru); ?>" readonly>
        <?php if (!$editMode) { ?><div class="form-text">Kode ditetapkan saat data disimpan.</div><?php } ?>
      </div>
      <div class="col-12 col-lg-4">
        <label class="form-label" for="namaSales">Nama sales <span class="sales-required" aria-hidden="true">*</span></label>
        <input class="form-control" id="namaSales" name="nama" maxlength="150" value="<?= $editMode ? $eMitra($editSales['nama']) : ''; ?>" required>
      </div>
      <div class="col-12 col-lg-3">
        <label class="form-label" for="kontakSales">Kontak</label>
        <input class="form-control" id="kontakSales" name="kontak" maxlength="50" value="<?= $editMode ? $eMitra($editSales['kontak']) : ''; ?>">
      </div>
      <div class="col-12 col-lg-3 sales-submit-column">
        <button class="btn btn-primary sales-submit" type="submit">
          <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M10 4v12m-6-6h12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
          <?= $editMode ? 'Simpan perubahan' : 'Tambah sales'; ?>
        </button>
        <?php if ($editMode) { ?><a class="btn btn-outline-secondary" href="dashboard.php?p=sales">Batal</a><?php } ?>
      </div>
    </form>
  </section>
  <?php } ?>

  <section class="home-panel sales-table-panel" aria-labelledby="sales-table-title">
    <header class="panel-heading sales-table-heading">
      <div>
        <h3 id="sales-table-title">Daftar sales</h3>
        <p>Petugas sales yang terdaftar pada sistem.</p>
      </div>
      <span class="sales-record-count"><?= number_format(count($salesRows)); ?> data</span>
    </header>
    <div class="table-responsive sales-table-scroll">
      <table class="table module-table align-middle mb-0 sales-table<?= !$salesRows ? ' is-empty' : ''; ?>">
        <thead>
          <tr><th scope="col">Kode</th><th scope="col">Nama</th><th scope="col">Kontak</th><th scope="col">Status</th><th scope="col">Aksi</th></tr>
        </thead>
        <tbody>
          <?php if (!$salesRows) { ?>
            <tr>
              <td colspan="5">
                <div class="sales-empty-state">
                  <span class="sales-empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20m6-9a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm8-2v6m-3-3h6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                  </span>
                  <strong>Belum ada data sales</strong>
                  <span>Tambahkan sales menggunakan formulir di atas.</span>
                </div>
              </td>
            </tr>
          <?php } ?>
          <?php foreach ($salesRows as $item) { $salesAktif = (int) $item['aktif'] === 1; ?>
            <tr>
              <td><span class="sales-code"><?= $eMitra($item['kode']); ?></span></td>
              <td><strong class="sales-person-name"><?= $eMitra($item['nama']); ?></strong></td>
              <td><?= trim((string) $item['kontak']) !== '' ? $eMitra($item['kontak']) : '<span class="sales-no-contact">—</span>'; ?></td>
              <td><span class="sales-status <?= $salesAktif ? 'is-active' : 'is-inactive'; ?>"><?= $salesAktif ? 'Aktif' : 'Nonaktif'; ?></span></td>
              <td>
                <div class="d-flex flex-wrap gap-1">
<?php if ($bolehKelolaSales) { ?>
                <a class="btn btn-sm btn-outline-primary" href="dashboard.php?p=sales&amp;edit=<?= (int) $item['id']; ?>">Edit</a>
                <form method="post" action="pages/master/mitra/mitra_simpan.php">
                  <input type="hidden" name="csrf_token" value="<?= $eMitra($_SESSION['csrf_mitra']); ?>">
                  <input type="hidden" name="jenis" value="sales">
                  <input type="hidden" name="aksi" value="status">
                  <input type="hidden" name="id" value="<?= (int) $item['id']; ?>">
                  <input type="hidden" name="aktif" value="<?= $salesAktif ? 0 : 1; ?>">
                  <button class="btn btn-sm btn-outline-secondary sales-status-action <?= $salesAktif ? 'is-deactivate' : 'is-activate'; ?>" type="submit"><?= $salesAktif ? 'Nonaktifkan' : 'Aktifkan'; ?></button>
                </form>
<?php } ?>
                </div>
              </td>
            </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
