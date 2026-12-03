<?php
require_once __DIR__ . '/../includes/akses.php';
pvWajib('masuk');
// Tampilan sementara untuk menu baru yang belum memiliki modul dan tabel database.
// Nama menu menjadi kunci, sedangkan nilainya berisi judul dan keterangan halaman.
$modulBaru = [
    'pengguna_user' => ['Pengguna / User', 'Daftar dan pengelolaan akun dengan hak akses user.'],
    'pengguna_admin' => ['Pengguna / Admin', 'Daftar dan pengelolaan akun dengan hak akses admin.'],
    'pengguna_pembeli' => ['Pengguna / Pembeli', 'Daftar akun dengan hak akses pembeli.'],
    'pengguna_penjual' => ['Pengguna / Penjual', 'Daftar akun dengan hak akses penjual.'],
    'pelanggan' => ['Pelanggan', 'Kelola data pelanggan dan alamat penagihan.'],
    'kota' => ['Kota', 'Kelola daftar kota untuk data pelanggan dan sales.'],
    'sales' => ['Sales', 'Kelola data sales dan wilayah pemasaran.'],
    'pemasukan_sales' => ['Pemasukan sales', 'Catat dan pantau pemasukan yang dikelola sales.'],
    'penjualan' => ['Penjualan', 'Buat transaksi penjualan dan pantau status pembayarannya.'],
    'retur' => ['Return', 'Catat pengembalian barang dari transaksi.'],
    'inventori' => ['Data inventori', 'Pantau jumlah stok barang yang tersedia.'],
];
// Gunakan judul umum jika halaman aktif belum tercantum di daftar menu.
[$namaModul, $deskripsiModul] = $modulBaru[$halamanAktif] ?? ['Modul', ''];
?>
<div class="inventory-module">
  <header class="module-heading">
    <div><span class="module-kicker">Workspace / Modul baru</span><h2><?= htmlspecialchars($namaModul, ENT_QUOTES, 'UTF-8'); ?></h2><p><?= htmlspecialchars($deskripsiModul, ENT_QUOTES, 'UTF-8'); ?></p></div>
  </header>
  <section class="home-panel">
    <h3 class="mb-2">Menu <?= htmlspecialchars($namaModul, ENT_QUOTES, 'UTF-8'); ?> sudah tersedia</h3>
    <p class="text-muted mb-3">Halaman pengelolaan belum aktif karena struktur tabel dan proses penyimpanan untuk modul ini belum tersedia di database aplikasi.</p>
    <a class="btn btn-outline-secondary" href="dashboard.php?p=home">Kembali ke beranda</a>
  </section>
</div>
