<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('pengguna');
// Mengelola akun t_user berdasarkan peran yang dipilih admin.
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$aksesAdminPengguna = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? '')));
$aksesAdminPengguna = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'][$aksesAdminPengguna] ?? $aksesAdminPengguna;
$dipanggilDariDashboard = basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) === 'dashboard.php';
if (empty($_SESSION['username'])) {
    header('Location: ' . ($dipanggilDariDashboard ? 'index.php' : '../../../index.php'));
    exit;
}
if ($aksesAdminPengguna !== 'admin') {
    header('Location: ' . ($dipanggilDariDashboard ? 'dashboard.php?p=home' : '../../../dashboard.php?p=home'));
    exit;
}
if (!$dipanggilDariDashboard) {
    header('Location: ../../../dashboard.php?p=pengguna');
    exit;
}
require_once __DIR__ . '/../../../koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$akunPeran = [
    'pengguna_user' => ['User', 'user', 'user 1'],
    'pengguna_admin' => ['Admin', 'admin', 'admin'],
    'pengguna_pembeli' => ['Pembeli', 'pembeli', 'user 2'],
    'pengguna_penjual' => ['Penjual', 'penjual', 'user 3'],
];
$routeAkun = is_string($halamanAktif ?? null) ? $halamanAktif : 'pengguna';
$semuaAkun = $routeAkun === 'pengguna';
[$namaPeranAkun, $kodePeranAkun, $aliasPeranAkun] = $akunPeran[$routeAkun] ?? ['Semua pengguna', '', ''];
if (empty($_SESSION['csrf_pengguna'])) $_SESSION['csrf_pengguna'] = bin2hex(random_bytes(32));

$akunRows = [];
$errorAkun = '';
$eAkun = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$pesanAkun = [
    'simpan' => ['success', 'Akun berhasil ditambahkan.'],
    'status' => ['success', 'Status akun berhasil diperbarui.'],
    'input' => ['danger', 'Periksa kembali nama pengguna, kata sandi, atau status akun.'],
    'duplikat' => ['warning', 'Nama pengguna tersebut sudah digunakan.'],
    'diri' => ['warning', 'Akun yang sedang digunakan tidak dapat dinonaktifkan.'],
    'admin_terakhir' => ['warning', 'Akun admin aktif terakhir tidak dapat dinonaktifkan.'],
    'gagal' => ['danger', 'Perubahan akun gagal disimpan. Silakan coba lagi.'],
];
$kodePesanAkun = $_GET['pesan'] ?? '';
$pesanAktifAkun = is_string($kodePesanAkun) ? ($pesanAkun[$kodePesanAkun] ?? null) : null;

try {
    if ($semuaAkun) {
        $result = mysqli_query($konek, 'SELECT id, username, level, aktif FROM t_user WHERE hapus = 0 ORDER BY level, username');
    } else {
        $stmt = mysqli_prepare($konek, 'SELECT id, username, level, aktif FROM t_user WHERE level IN (?, ?) AND hapus = 0 ORDER BY username');
        mysqli_stmt_bind_param($stmt, 'ss', $kodePeranAkun, $aliasPeranAkun);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        mysqli_stmt_close($stmt);
    }
    while ($row = mysqli_fetch_assoc($result)) $akunRows[] = $row;
    mysqli_free_result($result);
} catch (Throwable $error) {
    $errorAkun = 'Daftar pengguna belum dapat dimuat.';
    error_log('Gagal memuat master pengguna: ' . $error->getMessage());
}
$akunAktif = count(array_filter($akunRows, static fn($row) => (int) $row['aktif'] === 1));
?>
<div class="inventory-module">
  <header class="module-heading"><div><span class="module-kicker">Data master / Pengguna</span><h2><?= $semuaAkun ? 'Data pengguna' : 'Pengguna / ' . $eAkun($namaPeranAkun); ?></h2><p><?= $semuaAkun ? 'Kelola akun dan hak akses pengguna aplikasi.' : 'Kelola akun ' . $eAkun(strtolower($namaPeranAkun)) . ' untuk akses aplikasi.'; ?></p></div></header>
  <?php if ($pesanAktifAkun) { ?><div class="alert alert-<?= $eAkun($pesanAktifAkun[0]); ?>" role="status"><?= $eAkun($pesanAktifAkun[1]); ?></div><?php } ?>
  <?php if ($errorAkun !== '') { ?><div class="alert alert-danger" role="alert"><?= $eAkun($errorAkun); ?></div><?php } ?>
  <div class="supplier-stats">
    <article class="metric-card"><span class="metric-icon" aria-hidden="true"><?= pvIkon('pengguna'); ?></span><div><span>Total akun<?= $semuaAkun ? '' : ' ' . $eAkun(strtolower($namaPeranAkun)); ?></span><strong><?= number_format(count($akunRows)); ?></strong><small>Akun yang belum dihapus</small></div></article>
    <article class="metric-card"><span class="metric-icon metric-icon-green" aria-hidden="true"><?= pvIkon('cek'); ?></span><div><span>Akun aktif</span><strong><?= number_format($akunAktif); ?></strong><small>Dapat digunakan untuk masuk</small></div></article>
    <article class="metric-card"><span class="metric-icon metric-icon-red" aria-hidden="true"><?= pvIkon('silang'); ?></span><div><span>Akun nonaktif</span><strong><?= number_format(count($akunRows) - $akunAktif); ?></strong><small>Tetap tersimpan, tetapi tidak dapat masuk</small></div></article>
  </div>
  <section class="edit-form-card mb-4">
    <form method="post" action="pages/master/user/pengguna_simpan.php" class="row g-3">
      <input type="hidden" name="csrf_token" value="<?= $eAkun($_SESSION['csrf_pengguna']); ?>">
      <input type="hidden" name="route" value="<?= $eAkun($routeAkun); ?>">
      <?php if ($semuaAkun) { ?><div class="col-md-3"><label class="form-label" for="akunLevel">Peran</label><select class="form-select" id="akunLevel" name="level" required><option value="">Pilih peran</option><option value="user">User</option><option value="admin">Admin</option><option value="pembeli">Pembeli</option><option value="penjual">Penjual</option></select></div><?php } ?>
      <div class="col-md-<?= $semuaAkun ? '3' : '4'; ?>"><label class="form-label" for="akunUsername">Nama pengguna</label><input class="form-control" id="akunUsername" name="username" maxlength="100" pattern="[A-Za-z0-9._-]{3,100}" autocomplete="off" required></div>
      <div class="col-md-<?= $semuaAkun ? '3' : '4'; ?>"><label class="form-label" for="akunPassword">Kata sandi</label><input class="form-control" type="password" id="akunPassword" name="password" minlength="8" maxlength="72" autocomplete="new-password" required></div>
      <div class="col-md-<?= $semuaAkun ? '3' : '4'; ?> d-flex align-items-end"><button class="btn btn-primary" type="submit" <?= $errorAkun !== '' ? 'disabled' : ''; ?>>Tambah <?= $semuaAkun ? 'pengguna' : 'akun ' . $eAkun(strtolower($namaPeranAkun)); ?></button></div>
    </form>
  </section>
  <section class="home-panel">
    <div class="panel-heading"><div><h3>Daftar <?= $semuaAkun ? 'pengguna' : 'akun ' . $eAkun(strtolower($namaPeranAkun)); ?></h3><p>Password tidak ditampilkan.</p></div></div>
    <div class="table-responsive"><table class="table module-table align-middle mb-0">
      <thead><tr><th>Nama pengguna</th><th>Peran</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (!$akunRows) { ?><tr><td colspan="4" class="empty-row">Belum ada <?= $semuaAkun ? 'pengguna' : 'akun ' . $eAkun(strtolower($namaPeranAkun)); ?>.</td></tr><?php } ?>
        <?php foreach ($akunRows as $akun) { ?>
          <tr><td><strong><?= $eAkun($akun['username']); ?></strong></td><td><?= $eAkun($akun['level']); ?></td><td><?= (int) $akun['aktif'] === 1 ? 'Aktif' : 'Nonaktif'; ?></td><td>
            <form method="post" action="pages/master/user/pengguna_simpan.php">
              <input type="hidden" name="csrf_token" value="<?= $eAkun($_SESSION['csrf_pengguna']); ?>">
              <input type="hidden" name="route" value="<?= $eAkun($routeAkun); ?>">
              <input type="hidden" name="aksi" value="status">
              <input type="hidden" name="id" value="<?= (int) $akun['id']; ?>">
              <input type="hidden" name="aktif" value="<?= (int) $akun['aktif'] === 1 ? 0 : 1; ?>">
              <button class="btn btn-sm btn-outline-secondary" type="submit" <?= $akun['username'] === ($_SESSION['username'] ?? '') || $errorAkun !== '' ? 'disabled' : ''; ?>><?= (int) $akun['aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan'; ?></button>
            </form>
          </td></tr>
        <?php } ?>
      </tbody>
    </table></div>
  </section>
</div>
