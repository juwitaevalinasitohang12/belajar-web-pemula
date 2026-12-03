<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvTolakAksesLangsung(__FILE__);
// Struktur master dan transaksi penjualan PhoneVault.
mysqli_query($konek, "CREATE TABLE IF NOT EXISTS t_pelanggan (
    id INT NOT NULL AUTO_INCREMENT,
    kode VARCHAR(20) NOT NULL,
    nama VARCHAR(150) NOT NULL,
    kontak VARCHAR(50) NOT NULL DEFAULT '',
    alamat VARCHAR(255) NOT NULL DEFAULT '',
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    hapus TINYINT(1) NOT NULL DEFAULT 0,
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_t_pelanggan_kode (kode), KEY idx_t_pelanggan_nama (nama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

mysqli_query($konek, "CREATE TABLE IF NOT EXISTS t_sales (
    id INT NOT NULL AUTO_INCREMENT,
    kode VARCHAR(20) NOT NULL,
    nama VARCHAR(150) NOT NULL,
    kontak VARCHAR(50) NOT NULL DEFAULT '',
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    hapus TINYINT(1) NOT NULL DEFAULT 0,
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_t_sales_kode (kode), KEY idx_t_sales_nama (nama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

mysqli_query($konek, "CREATE TABLE IF NOT EXISTS t_harga_jual (
    id INT NOT NULL AUTO_INCREMENT,
    kdbrg VARCHAR(20) NOT NULL,
    harga BIGINT NOT NULL DEFAULT 0,
    diubah_oleh VARCHAR(100) NOT NULL DEFAULT '',
    diubah_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_t_harga_jual_kdbrg (kdbrg)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

mysqli_query($konek, "CREATE TABLE IF NOT EXISTS t_hargahistori (
    id INT NOT NULL AUTO_INCREMENT,
    barang_id INT(10) NOT NULL,
    kdbrg VARCHAR(20) NOT NULL,
    jenis_harga ENUM('beli', 'jual') NOT NULL DEFAULT 'jual',
    harga_lama BIGINT NULL,
    harga_baru BIGINT NOT NULL,
    diubah_oleh VARCHAR(100) NOT NULL DEFAULT '',
    diubah_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_t_hargahistori_barang_tanggal (barang_id, diubah_pada),
    CONSTRAINT fk_t_hargahistori_barang
        FOREIGN KEY (barang_id) REFERENCES t_barang (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

$kolomSumberHarga = mysqli_query($konek, "SHOW COLUMNS FROM t_hargahistori LIKE 'jenis_harga'");
if (!$kolomSumberHarga) {
    throw new RuntimeException('Kolom jenis harga tidak dapat diperiksa: ' . mysqli_error($konek));
}
if (mysqli_num_rows($kolomSumberHarga) === 0
    && !mysqli_query($konek, "ALTER TABLE t_hargahistori ADD COLUMN jenis_harga ENUM('beli', 'jual') NOT NULL DEFAULT 'jual' AFTER kdbrg")) {
    throw new RuntimeException('Kolom jenis harga tidak dapat disiapkan: ' . mysqli_error($konek));
}
mysqli_free_result($kolomSumberHarga);

mysqli_query($konek, "CREATE TABLE IF NOT EXISTS t_mstjual (
    id INT NOT NULL AUTO_INCREMENT,
    nofaktur VARCHAR(25) NOT NULL,
    kdplg VARCHAR(20) NOT NULL,
    kdsales VARCHAR(20) NOT NULL DEFAULT '',
    tglfak DATE NOT NULL,
    jnsjual TINYINT(1) NOT NULL DEFAULT 0,
    tgltmpo DATE NOT NULL,
    ket VARCHAR(255) NOT NULL DEFAULT '',
    discount FLOAT NOT NULL DEFAULT 0,
    totaljual BIGINT NOT NULL DEFAULT 0,
    flag TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id), UNIQUE KEY uq_t_mstjual_nofaktur (nofaktur),
    KEY idx_t_mstjual_tglfak (tglfak), KEY idx_t_mstjual_kdplg (kdplg)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

mysqli_query($konek, "CREATE TABLE IF NOT EXISTS t_detjual (
    id INT NOT NULL AUTO_INCREMENT,
    nofaktur VARCHAR(25) NOT NULL,
    tanggal DATE NOT NULL,
    kdbrg VARCHAR(20) NOT NULL,
    nama VARCHAR(255) NOT NULL,
    satuan VARCHAR(100) NOT NULL,
    jumlah INT NOT NULL,
    hrgstn BIGINT NOT NULL,
    discbrg FLOAT NOT NULL DEFAULT 0,
    total BIGINT NOT NULL,
    flag TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id), KEY idx_t_detjual_nofaktur (nofaktur), KEY idx_t_detjual_kdbrg (kdbrg)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
