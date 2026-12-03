<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('supplier.kelola');
// Mengambil data supplier berdasarkan ID untuk ditampilkan pada form edit.
require_once __DIR__ . "/../../../koneksi.php";
require_once __DIR__ . "/helpers.php";

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin'], true)) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Anda tidak memiliki izin untuk mengedit supplier.</div><script>setTimeout(() => window.location.href="/webkelas3b/dashboard.php?p=dtsup", 2000);</script>');
}

// Ambil dan validasi ID supplier yang diminta.
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    die("ID tidak valid.");
}

// Ambil informasi supplier untuk dijadikan nilai awal pada form edit.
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
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <!-- Tampilan mandiri untuk kartu edit supplier dan kolom formulir. -->
  <style>
    :root{--ink:#24465b;--muted:#718d9e;--teal:#78c6e8;--amber:#a8ddf4;--line:#d7edf8}*{box-sizing:border-box}body{min-height:100vh;margin:0;padding:clamp(20px,5vw,56px);display:grid;place-items:center;background:radial-gradient(ellipse at 8% 12%,rgba(120,198,232,.18),transparent 34%),radial-gradient(ellipse at 92% 88%,rgba(168,221,244,.22),transparent 30%),#f2fafe;color:var(--ink);font-family:'Plus Jakarta Sans',system-ui,sans-serif}.edit-card{width:min(100%,650px);padding:clamp(24px,5vw,42px);border:1px solid #fff;border-radius:22px;background:#fff;box-shadow:0 24px 70px rgba(28,54,68,.12)}.edit-kicker{color:var(--teal);font-size:.72rem;font-weight:700;letter-spacing:.13em;text-transform:uppercase}.edit-card h1{margin:7px 0 5px;color:#24465b;font-size:clamp(1.65rem,4vw,2.15rem);font-weight:700;letter-spacing:-.04em}.edit-card p{margin:0 0 24px;color:var(--muted);font-size:.92rem}.edit-card .form-label{color:#435460;font-size:.84rem;font-weight:600}.edit-card .form-control{min-height:47px;border:1px solid var(--line);border-radius:10px;background:#f2fafe}.edit-card textarea.form-control{min-height:auto}.edit-card .form-control:focus{border-color:#78c6e8;box-shadow:0 0 0 4px rgba(120,198,232,.2)}.edit-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:24px}.btn{min-height:43px;border-radius:10px;font-weight:600}.btn-warning{border-color:var(--amber);background:var(--amber);color:#24465b}.btn-warning:hover{border-color:#79c5e8;background:#79c5e8;color:#24465b}.btn-outline-secondary{border-color:var(--line);color:#53636e}
  </style>
</head>
<body>

<!-- Form ini mengirim perubahan supplier ke dtsup_update.php. -->
<main class="edit-card">
  <span class="edit-kicker">Master data / Mitra</span>
  <h1>Edit supplier</h1>
  <p>Perbarui informasi kontak pemasok Anda.</p>

  <!-- Form POST mengirim nilai supplier terbaru ke dtsup_update.php. -->
  <form method="POST" action="dtsup_update.php">
    <input type="hidden" name="id" value="<?= $id; ?>">

    <div class="mb-3">
      <label class="form-label" for="kodeSupplier">Kode supplier</label>
      <input id="kodeSupplier" type="text" name="kode_brg" class="form-control"
             value="<?= htmlspecialchars($data['kode_brg'], ENT_QUOTES, 'UTF-8'); ?>" readonly>
      <div class="form-text">Kode dijaga tetap agar faktur pembelian lama tetap terhubung.</div>
    </div>

    <div class="mb-3">
      <label class="form-label" for="namaSupplier">Nama supplier</label>
      <input id="namaSupplier" type="text" name="nama_brg" class="form-control"
             value="<?= htmlspecialchars($data['nama_brg']); ?>" required>
    </div>

    <div class="mb-3">
      <label class="form-label" for="kontakSupplier">Kontak</label>
      <input id="kontakSupplier" type="text" name="kontak" class="form-control"
             value="<?= htmlspecialchars($data['kontak']); ?>" required>
    </div>

    <div class="mb-3">
      <label class="form-label" for="alamatSupplier">Alamat</label>
      <textarea id="alamatSupplier" name="alamat" class="form-control" rows="3" required><?= htmlspecialchars(normalisasiAlamatSupplier((string) $data['alamat']), ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>

    <div class="edit-actions"><a href="../../../dashboard.php?p=dtsup" class="btn btn-outline-secondary">Batal</a>
    <button type="submit" class="btn btn-warning px-4">Simpan perubahan</button></div>
  </form>
</main>

</body>
</html>
