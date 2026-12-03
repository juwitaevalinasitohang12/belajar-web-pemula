<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvWajib('harga.lihat');
// Master harga jual yang digunakan otomatis pada transaksi penjualan.
require_once __DIR__ . '/../../../koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../../transactions/sales/penjualan_schema.php';
if (empty($_SESSION['csrf_harga'])) $_SESSION['csrf_harga'] = bin2hex(random_bytes(32));
$barangHarga = [];
$hargaPesan = ['simpan' => ['success', 'Harga jual berhasil disimpan.'], 'input' => ['danger', 'Pilih barang dan masukkan harga yang valid.'], 'gagal' => ['danger', 'Harga gagal disimpan. Silakan coba lagi.']];
$statusHarga = is_string($_GET['pesan'] ?? null) ? ($hargaPesan[$_GET['pesan']] ?? null) : null;
$eHarga = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$roleHarga = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$roleHarga = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'][$roleHarga] ?? $roleHarga;
try {
    $result = mysqli_query($konek, "SELECT b.id, b.kdbar, b.nama, b.merek, b.satuan, b.aktif, h.harga, h.diubah_pada,
        (SELECT d.hrgstn
         FROM t_detbeli d
         INNER JOIN t_mstbeli m ON m.nofaktur = d.nofaktur
         WHERE d.kdbrg = b.kdbar AND d.flag = 1 AND m.flag = 1
         ORDER BY m.tglfak DESC, m.id DESC, d.id DESC
         LIMIT 1) AS harga_beli_terakhir
        FROM t_barang b
        LEFT JOIN t_harga_jual h ON h.kdbrg = b.kdbar
        WHERE b.hapus = 0
        ORDER BY b.nama");
    while ($row = mysqli_fetch_assoc($result)) $barangHarga[] = $row;
    mysqli_free_result($result);
} catch (Throwable $error) { error_log('Gagal memuat harga PhoneVault: ' . $error->getMessage()); }
?>
<div class="inventory-module"><header class="module-heading"><div><span class="module-kicker">Data master / Penjualan</span><h2>Data harga</h2><p>Bandingkan harga beli terakhir dengan harga jual yang digunakan pada transaksi.</p></div></header>
<?php if ($statusHarga) { ?><div class="alert alert-<?= $eHarga($statusHarga[0]); ?>" role="status"><?= $eHarga($statusHarga[1]); ?></div><?php } ?>
<?php if ($roleHarga === 'admin') { ?><section class="edit-form-card mb-4"><form method="post" action="pages/master/harga/harga_simpan.php" class="row g-3"><input type="hidden" name="csrf_token" value="<?= $eHarga($_SESSION['csrf_harga']); ?>"><div class="col-md-7"><label class="form-label" for="hargaBarang">Barang</label><select class="form-select" id="hargaBarang" name="barang_id" required><option value="">Pilih barang</option><?php foreach ($barangHarga as $item) { ?><option value="<?= (int) $item['id']; ?>"><?= $eHarga($item['kdbar'] . ' · ' . $item['nama'] . ' (' . $item['satuan'] . ')'); ?></option><?php } ?></select></div><div class="col-md-3"><label class="form-label" for="hargaJual">Harga jual (Rp)</label><input class="form-control" type="number" id="hargaJual" name="harga" min="1" max="9000000000000000" step="1" inputmode="numeric" required></div><div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100" type="submit" <?= !$barangHarga ? 'disabled' : ''; ?>>Simpan harga</button></div></form></section><?php } else { ?><div class="alert alert-info" role="status">Harga hanya dapat diubah oleh admin. Harga aktif akan digunakan otomatis pada transaksi penjualan.</div><?php } ?>
<section class="home-panel"><div class="panel-heading"><div><h3>Daftar harga barang</h3><p>Harga beli terakhir berasal dari faktur pembelian; transaksi lama tetap menyimpan harga masing-masing.</p></div></div><div class="table-responsive"><table class="table module-table align-middle mb-0"><thead><tr><th>Kode barang</th><th>Nama barang</th><th>Merek</th><th>Satuan</th><th class="text-end">Beli terakhir</th><th class="text-end">Harga jual</th><th>Catatan</th><th>Diperbarui</th></tr></thead><tbody><?php if (!$barangHarga) { ?><tr><td colspan="8" class="empty-row">Belum ada barang aktif. Tambahkan barang pada menu Data Master.</td></tr><?php } ?><?php foreach ($barangHarga as $item) { $hargaBeli = $item['harga_beli_terakhir'] === null ? null : (float) $item['harga_beli_terakhir']; $hargaJual = $item['harga'] === null ? null : (float) $item['harga']; ?><tr><td><?= $eHarga($item['kdbar']); ?></td><td><strong><?= $eHarga($item['nama']); ?></strong></td><td><?= $eHarga($item['merek']); ?></td><td><?= $eHarga($item['satuan']); ?></td><td class="text-end"><?= $hargaBeli === null ? '<span class="text-muted">Belum ada</span>' : 'Rp ' . number_format($hargaBeli, 0, ',', '.'); ?></td><td class="text-end"><?= $hargaJual === null ? '<span class="text-muted">Belum diatur</span>' : 'Rp ' . number_format($hargaJual, 0, ',', '.'); ?></td><td><?php if ($hargaBeli !== null && $hargaJual !== null && $hargaJual < $hargaBeli) { ?><span class="badge bg-warning text-dark">Jual di bawah beli</span><?php } elseif ($hargaJual === null) { ?><span class="badge bg-secondary">Harga jual belum diatur</span><?php } else { ?>—<?php } ?></td><td><?= $item['diubah_pada'] ? $eHarga(date('d M Y', strtotime($item['diubah_pada']))) : '—'; ?></td></tr><?php } ?></tbody></table></div></section></div>
