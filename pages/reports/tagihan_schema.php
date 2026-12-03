<?php
require_once __DIR__ . '/../../includes/akses.php';
pvTolakAksesLangsung(__FILE__);
if (!mysqli_query($konek, "CREATE TABLE IF NOT EXISTS t_pembayaran_tagihan (
    id INT NOT NULL AUTO_INCREMENT,
    jenis ENUM('utang', 'piutang') NOT NULL,
    transaksi_id INT NOT NULL,
    tanggal DATE NOT NULL,
    jumlah BIGINT UNSIGNED NOT NULL,
    keterangan VARCHAR(255) NOT NULL DEFAULT '',
    dicatat_oleh VARCHAR(100) NOT NULL DEFAULT '',
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_pembayaran_tagihan_transaksi (jenis, transaksi_id),
    KEY idx_pembayaran_tagihan_tanggal (tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci")) {
    throw new RuntimeException('Tabel pembayaran tagihan tidak dapat disiapkan: ' . mysqli_error($konek));
}

if (!mysqli_query($konek, "CREATE TABLE IF NOT EXISTS t_utang (
        id INT NOT NULL AUTO_INCREMENT,
        transaksi_id INT NOT NULL,
        nofaktur VARCHAR(25) NOT NULL,
        tanggal DATE NOT NULL,
        jatuh_tempo DATE NOT NULL,
        jumlah BIGINT UNSIGNED NOT NULL,
        sisa BIGINT UNSIGNED NOT NULL,
        dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_t_utang_transaksi (transaksi_id),
        KEY idx_t_utang_jatuh_tempo (jatuh_tempo)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci")) {
    throw new RuntimeException('Tabel utang tidak dapat disiapkan: ' . mysqli_error($konek));
}

if (!mysqli_query($konek, "CREATE TABLE IF NOT EXISTS t_piutang (
        id INT NOT NULL AUTO_INCREMENT,
        transaksi_id INT NOT NULL,
        nofaktur VARCHAR(25) NOT NULL,
        tanggal DATE NOT NULL,
        jatuh_tempo DATE NOT NULL,
        jumlah BIGINT UNSIGNED NOT NULL,
        sisa BIGINT UNSIGNED NOT NULL,
        dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_t_piutang_transaksi (transaksi_id),
        KEY idx_t_piutang_jatuh_tempo (jatuh_tempo)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci")) {
    throw new RuntimeException('Tabel piutang tidak dapat disiapkan: ' . mysqli_error($konek));
}

$migrasiUtang = mysqli_query($konek, "INSERT IGNORE INTO t_utang
    (transaksi_id, nofaktur, tanggal, jatuh_tempo, jumlah, sisa)
    SELECT m.id, m.nofaktur, m.tglfak, m.tgltmpo, GREATEST(m.totalbeli, 0),
        GREATEST(m.totalbeli - COALESCE(bayar.terbayar, 0), 0)
    FROM t_mstbeli m
    LEFT JOIN (
        SELECT transaksi_id, SUM(jumlah) AS terbayar
        FROM t_pembayaran_tagihan WHERE jenis = 'utang' GROUP BY transaksi_id
    ) bayar ON bayar.transaksi_id = m.id
    WHERE m.flag = 1 AND m.jnsbeli = 1");
if (!$migrasiUtang) throw new RuntimeException('Data utang lama tidak dapat dimuat: ' . mysqli_error($konek));

$migrasiPiutang = mysqli_query($konek, "INSERT IGNORE INTO t_piutang
    (transaksi_id, nofaktur, tanggal, jatuh_tempo, jumlah, sisa)
    SELECT m.id, m.nofaktur, m.tglfak, m.tgltmpo, GREATEST(m.totaljual, 0),
        GREATEST(m.totaljual - COALESCE(bayar.terbayar, 0), 0)
    FROM t_mstjual m
    LEFT JOIN (
        SELECT transaksi_id, SUM(jumlah) AS terbayar
        FROM t_pembayaran_tagihan WHERE jenis = 'piutang' GROUP BY transaksi_id
    ) bayar ON bayar.transaksi_id = m.id
    WHERE m.flag = 1 AND m.jnsjual = 1");
if (!$migrasiPiutang) throw new RuntimeException('Data piutang lama tidak dapat dimuat: ' . mysqli_error($konek));
