<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('barang.kelola');
// Mengambil barang berdasarkan ID, lalu menampilkan form untuk mengubah detailnya.
require_once __DIR__ . '/../../../koneksi.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin'], true)) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Anda tidak memiliki izin untuk mengedit barang.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=dtbrg", 2000);</script>');
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$stmt = mysqli_prepare($konek, 'SELECT * FROM t_barang WHERE id = ? AND hapus = 0');
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

$e = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$backUrl = '../../../dashboard.php?p=dtbrg';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit barang | PhoneVault</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root{--ink:#24465b;--muted:#718d9e;--teal:#78c6e8;--amber:#a8ddf4;--line:#d7edf8}
    *{box-sizing:border-box}
    body{min-height:100vh;margin:0;padding:clamp(20px,5vw,56px);display:grid;place-items:center;background:radial-gradient(ellipse at 8% 12%,rgba(120,198,232,.18),transparent 34%),radial-gradient(ellipse at 92% 88%,rgba(168,221,244,.22),transparent 30%),#f2fafe;color:var(--ink);font-family:'Plus Jakarta Sans',system-ui,sans-serif}
    .edit-card{width:min(100%,650px);padding:clamp(24px,5vw,42px);border:1px solid #fff;border-radius:22px;background:#fff;box-shadow:0 24px 70px rgba(28,54,68,.12)}
    .edit-kicker{color:var(--teal);font-size:.72rem;font-weight:700;letter-spacing:.13em;text-transform:uppercase}
    .edit-card h1{margin:7px 0 5px;color:#24465b;font-size:clamp(1.65rem,4vw,2.15rem);font-weight:700;letter-spacing:-.04em}
    .edit-card>p{margin:0 0 24px;color:var(--muted);font-size:.92rem}
    .edit-card .form-label{color:#435460;font-size:.84rem;font-weight:600}
    .edit-card .form-control{min-height:47px;border:1px solid var(--line);border-radius:10px;background:#f2fafe}
    .edit-card textarea.form-control{min-height:auto}
    .edit-card .form-control:focus{border-color:#78c6e8;box-shadow:0 0 0 4px rgba(120,198,232,.2)}
    .edit-card .form-text{color:var(--muted);font-size:.78rem}
    .edit-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:24px}
    .edit-actions .btn{min-height:43px;border-radius:10px;font-weight:600}
    .edit-actions .btn-warning{border-color:var(--amber);background:var(--amber);color:#24465b}
    .edit-actions .btn-warning:hover{border-color:#79c5e8;background:#79c5e8;color:#24465b}
    .edit-actions .btn-outline-secondary{border-color:var(--line);color:#53636e}
    .edit-error{margin:18px 0;color:#a33b45}
    @media(max-width:480px){body{padding:16px}.edit-card{padding:24px 20px}.edit-actions .btn{flex:1 1 100%}}
  </style>
</head>
<body>
<main class="edit-card">
  <span class="edit-kicker">Master data / Inventaris</span>
  <h1>Edit barang</h1>
  <p>Perbarui informasi barang di katalog persediaan.</p>

  <?php if (!$data) { ?>
    <div class="edit-error" role="alert">Data barang tidak ditemukan atau sudah dihapus.</div>
    <a href="<?= $e($backUrl); ?>" class="btn btn-outline-secondary">Kembali</a>
  <?php } else { ?>
    <form method="POST" action="dtbar_update.php">
      <input type="hidden" name="id" value="<?= (int) $data['id']; ?>">

      <div class="mb-3">
        <label class="form-label" for="kodeBarang">Kode barang</label>
        <input id="kodeBarang" type="text" class="form-control" value="<?= $e($data['kdbar']); ?>" readonly>
        <div class="form-text">Kode barang dijaga tetap agar stok dan riwayat transaksi tetap terhubung.</div>
      </div>

      <div class="mb-3">
        <label class="form-label" for="namaBarang">Nama barang</label>
        <input id="namaBarang" type="text" name="nama_barang" class="form-control" maxlength="50"
               value="<?= $e($data['nama']); ?>" required>
      </div>

      <div class="mb-3">
        <label class="form-label" for="merekBarang">Merek <span class="text-muted">(opsional)</span></label>
        <input id="merekBarang" type="text" name="merek" class="form-control" maxlength="100"
               value="<?= $e($data['merek']); ?>">
      </div>

      <div class="mb-3">
        <label class="form-label" for="satuanBarang">Satuan</label>
        <input id="satuanBarang" type="text" name="satuan" class="form-control" maxlength="200"
               value="<?= $e($data['satuan']); ?>" required>
      </div>

      <div class="mb-3">
        <label class="form-label" for="keteranganBarang">Keterangan <span class="text-muted">(opsional)</span></label>
        <textarea id="keteranganBarang" name="keterangan" class="form-control" rows="3" maxlength="100"><?= $e($data['ket']); ?></textarea>
      </div>

      <div class="edit-actions">
        <a href="<?= $e($backUrl); ?>" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" name="simpan_ubah" class="btn btn-warning px-4">Simpan perubahan</button>
      </div>
    </form>
  <?php } ?>
</main>
</body>
</html>
