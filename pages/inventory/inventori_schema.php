<?php
require_once __DIR__ . '/../../includes/akses.php';
pvTolakAksesLangsung(__FILE__);
// Membuat tabel riwayat pergerakan stok saat modul inventori pertama kali dipakai.
$inventorySchemaError = '';
try {
    // Simpan riwayat setiap mutasi agar perubahan stok bisa ditelusuri.
    mysqli_query($konek, "CREATE TABLE IF NOT EXISTS t_mutasistok (
        id INT NOT NULL AUTO_INCREMENT,
        no_transaksi VARCHAR(30) NOT NULL,
        tanggal DATE NOT NULL,
        jenis ENUM('masuk', 'keluar') NOT NULL,
        kdbar VARCHAR(20) NOT NULL,
        nama VARCHAR(255) NOT NULL,
        jumlah INT NOT NULL,
        keterangan VARCHAR(255) NOT NULL DEFAULT '',
        user VARCHAR(100) NOT NULL,
        dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_t_mutasistok_no_transaksi (no_transaksi),
        KEY idx_t_mutasistok_tanggal (tanggal),
        KEY idx_t_mutasistok_kdbar (kdbar),
        KEY idx_t_mutasistok_jenis (jenis)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
} catch (Throwable $error) {
    // Halaman lain memakai pesan ini untuk memberi tahu jika tabel gagal disiapkan.
    $inventorySchemaError = 'Riwayat inventori tidak dapat disiapkan. Periksa izin database.';
    error_log('Gagal menyiapkan tabel mutasi stok: ' . $error->getMessage());
}
