<?php
require_once __DIR__ . '/../../includes/akses.php';
pvWajib('stok.mutasi');
// Form mutasi stok dipakai bersama untuk barang masuk dan barang keluar.
require_once __DIR__ . '/../../koneksi.php';
require __DIR__ . '/inventori_schema.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin', 'user', 'pembeli', 'penjual'], true)) $roleAktif = 'user';
$bolehMutasiStok = $roleAktif === 'admin';

// Blokir akses untuk pembeli dan penjual
if (!$bolehMutasiStok) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Anda tidak memiliki izin untuk mencatat barang masuk/keluar manual.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=inventori", 2000);</script>');
}

// Form yang sama dipakai untuk barang masuk dan barang keluar.
$jenisMutasi = $halamanAktif === 'inventori_keluar' ? 'keluar' : 'masuk';
$judulMutasi = $jenisMutasi === 'masuk' ? 'Barang masuk' : 'Barang keluar';
$ikonMutasi = $jenisMutasi === 'masuk' ? '+' : '−';
$kodePesan = (string) ($_GET['pesan'] ?? '');
$pesanForm = [
    'input' => 'Data belum lengkap atau tidak valid. Periksa kembali formulir.',
    'stok_kurang' => 'Jumlah stok tidak cukup untuk barang keluar sebanyak itu.',
    'gagal' => 'Mutasi stok gagal disimpan. Silakan coba lagi.',
];
$barangAktif = [];
$errorForm = $inventorySchemaError;
// Pilihan barang hanya memuat barang yang masih aktif di katalog.
if ($errorForm === '') {
    try {
        $barangResult = mysqli_query($konek, 'SELECT id, kdbar, nama, satuan FROM t_barang WHERE hapus = 0 AND aktif = 1 ORDER BY nama');
        while ($item = mysqli_fetch_assoc($barangResult)) $barangAktif[] = $item;
        mysqli_free_result($barangResult);
    } catch (Throwable $error) {
        $errorForm = 'Daftar barang tidak dapat dimuat.';
        error_log('Gagal memuat pilihan barang untuk mutasi: ' . $error->getMessage());
    }
}
?>
<div class="inventory-module">
  <header class="module-heading">
    <div><span class="module-kicker">Data inventori / Pergerakan stok</span><h2><?= htmlspecialchars($judulMutasi, ENT_QUOTES, 'UTF-8'); ?></h2><p><?= $jenisMutasi === 'masuk' ? 'Tambahkan barang ke stok dan catat sumber pergerakannya.' : 'Kurangi stok barang dan catat alasan pengeluarannya.'; ?></p></div>
  </header>
  <?php if ($errorForm !== '') { ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($errorForm, ENT_QUOTES, 'UTF-8'); ?></div><?php } ?>
  <?php if (isset($pesanForm[$kodePesan])) { ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($pesanForm[$kodePesan], ENT_QUOTES, 'UTF-8'); ?></div><?php } ?>
  <section class="edit-form-card">
    <form method="POST" action="pages/inventory/inventori_simpan.php">
      <input type="hidden" name="jenis" value="<?= htmlspecialchars($jenisMutasi, ENT_QUOTES, 'UTF-8'); ?>">
      <div class="mb-3"><label class="form-label" for="mutasiTanggal">Tanggal</label><input class="form-control" type="date" id="mutasiTanggal" name="tanggal" value="<?= date('Y-m-d'); ?>" required></div>
      <div class="mb-3"><label class="form-label" for="mutasiBarang">Barang</label><select class="form-select" id="mutasiBarang" name="barang_id" required <?= (!$barangAktif || $errorForm !== '') ? 'disabled' : ''; ?>><option value="">Pilih barang</option><?php foreach ($barangAktif as $item) { ?><option value="<?= (int) $item['id']; ?>"><?= htmlspecialchars($item['kdbar'] . ' · ' . $item['nama'] . ' (' . $item['satuan'] . ')', ENT_QUOTES, 'UTF-8'); ?></option><?php } ?></select><?php if (!$barangAktif && $errorForm === '') { ?><small class="text-muted d-block mt-2">Belum ada barang aktif. Tambahkan barang terlebih dahulu.</small><?php } ?></div>
      <div class="mb-3"><label class="form-label" for="mutasiJumlah">Jumlah</label><input class="form-control" type="number" id="mutasiJumlah" name="jumlah" min="1" step="1" inputmode="numeric" required></div>
      <div class="mb-3"><label class="form-label" for="mutasiKeterangan">Keterangan</label><textarea class="form-control" id="mutasiKeterangan" name="keterangan" rows="3" maxlength="255" placeholder="Contoh: pembelian, pemakaian, atau penyesuaian stok" required></textarea></div>
      <div class="d-flex flex-wrap gap-2"><button class="btn btn-primary" type="submit" <?= (!$barangAktif || $errorForm !== '') ? 'disabled' : ''; ?>><?= $ikonMutasi; ?> Simpan barang <?= $jenisMutasi; ?></button><a class="btn btn-outline-secondary" href="dashboard.php?p=inventori">Kembali ke data stock</a></div>
    </form>
  </section>
</div>
