<?php
include_once __DIR__ . '/../koneksi.php';

$cari = isset($_GET['cari']) ? mysqli_real_escape_string($koneksi, $_GET['cari']) : '';
$pesan = isset($_GET['pesan']) ? $_GET['pesan'] : '';

$sql = "SELECT * FROM dtmsk";
if ($cari != '') {
    $sql .= " WHERE nama LIKE '%$cari%' OR no_transaksi LIKE '%$cari%'";
}
$sql .= " ORDER BY id ASC";

$query = mysqli_query($koneksi, $sql);
if (!$query) {
    die("Query error: " . mysqli_error($koneksi));
}
?>

<h4>daftar barang masuk</h4>
<hr>

<?php if ($pesan == 'ubah') { ?>
    <div class="alert alert-success">Perubahan data berhasil disimpan.</div>
<?php } elseif ($pesan == 'gagal') { ?>
    <div class="alert alert-danger">Perubahan data gagal disimpan.</div>
<?php } ?>

<div class="d-flex justify-content-between mb-3">
    <div>
        <a href="dashboard.php?p=dtmsk_tambah" class="btn btn-warning">tambah</a>
        <a href="dashboard.php?p=dtmsk" class="btn btn-primary">kembali</a>
    </div>
    <form method="GET" action="dashboard.php" class="d-flex">
        <input type="hidden" name="p" value="dtmsk">
        <input type="text" name="cari" class="form-control me-2" placeholder="pencarian" value="<?= htmlspecialchars($cari) ?>">
        <button type="submit" class="btn btn-primary">cari</button>
    </form>
</div>

<table class="table table-bordered bg-white">
    <thead>
        <tr>
            <th>No_transaksi</th>
            <th>tanggal</th>
            <th>supplier</th>
            <th>keterangan</th>
            <th>user</th>
            <th>opsi</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $no = 1;
        if (mysqli_num_rows($query) == 0) { ?>
            <tr><td colspan="6">Data tidak ditemukan.</td></tr>
        <?php }
        while ($data = mysqli_fetch_assoc($query)) { ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($data['no_transaksi']) ?></td>
                <td><?= htmlspecialchars($data['tanggal']) ?></td>
                <td><?= htmlspecialchars($data['supplier']) ?></td>
                <td><?= htmlspecialchars($data['keterangan']) ?></td>
                <td><?= htmlspecialchars($data['user']) ?></td>
                <td>
                    <a href="dashboard.php?p=dtmsk_edit&id=<?= $data['id'] ?>" class="btn btn-sm btn-primary">edit</a>
                    <a href="dashboard.php?p=dtmsk_nonaktif&id=<?= $data['id'] ?>" class="btn btn-sm btn-secondary">nonaktif</a>
                    <a href="dashboard.php?p=dtmsk_hapus&id=<?= $data['id'] ?>" class="btn btn-sm btn-danger"
                       onclick="return confirm('Yakin hapus data ini?')">hapus</a>
                </td>
            </tr>
        <?php } ?>
    </tbody>
</table>