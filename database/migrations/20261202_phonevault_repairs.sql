-- Apply only after a fresh SQL backup of dbsinven3b.
-- Keeps payment history in t_pembayaran_tagihan and separates outstanding accounts.
CREATE TABLE IF NOT EXISTS t_utang (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS t_piutang (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET @ada_jenis_harga = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 't_hargahistori'
      AND COLUMN_NAME = 'jenis_harga'
);
SET @sql_jenis_harga = IF(
    @ada_jenis_harga = 0,
    'ALTER TABLE t_hargahistori ADD COLUMN jenis_harga ENUM(''beli'', ''jual'') NOT NULL DEFAULT ''jual'' AFTER kdbrg',
    'SELECT 1'
);
PREPARE stmt_jenis_harga FROM @sql_jenis_harga;
EXECUTE stmt_jenis_harga;
DEALLOCATE PREPARE stmt_jenis_harga;

START TRANSACTION;

-- Rebuild outstanding balances from credit invoices and legacy payment history.
INSERT IGNORE INTO t_utang (transaksi_id, nofaktur, tanggal, jatuh_tempo, jumlah, sisa)
SELECT m.id, m.nofaktur, m.tglfak, m.tgltmpo, GREATEST(m.totalbeli, 0),
    GREATEST(m.totalbeli - COALESCE(bayar.terbayar, 0), 0)
FROM t_mstbeli m
LEFT JOIN (
    SELECT transaksi_id, SUM(jumlah) AS terbayar
    FROM t_pembayaran_tagihan WHERE jenis = 'utang' GROUP BY transaksi_id
) bayar ON bayar.transaksi_id = m.id
WHERE m.flag = 1 AND m.jnsbeli = 1;

INSERT IGNORE INTO t_piutang (transaksi_id, nofaktur, tanggal, jatuh_tempo, jumlah, sisa)
SELECT m.id, m.nofaktur, m.tglfak, m.tgltmpo, GREATEST(m.totaljual, 0),
    GREATEST(m.totaljual - COALESCE(bayar.terbayar, 0), 0)
FROM t_mstjual m
LEFT JOIN (
    SELECT transaksi_id, SUM(jumlah) AS terbayar
    FROM t_pembayaran_tagihan WHERE jenis = 'piutang' GROUP BY transaksi_id
) bayar ON bayar.transaksi_id = m.id
WHERE m.flag = 1 AND m.jnsjual = 1;

-- Normalize active product codes while preserving their three-digit category.
UPDATE t_barang SET kdbar = '002-001' WHERE id = 4 AND kdbar = '002-01';
UPDATE t_barang SET kdbar = '002-002' WHERE id = 5 AND kdbar = '003-02';
UPDATE t_barang SET kdbar = '002-003' WHERE id = 6 AND kdbar = '002-03';
UPDATE t_barang SET kdbar = '002-004' WHERE id = 8 AND kdbar = '002-05';
UPDATE t_barang SET kdbar = '003-002' WHERE id = 7 AND kdbar = '003-04';
UPDATE t_barang SET kdbar = '004-001' WHERE id = 9 AND kdbar = '004-06';

UPDATE t_detbeli SET kdbrg = '002-001' WHERE kdbrg = '002-01';
UPDATE t_detbeli SET kdbrg = '002-002' WHERE kdbrg = '003-02';
UPDATE t_detbeli SET kdbrg = '003-002' WHERE kdbrg = '003-04';
UPDATE t_detbeli SET kdbrg = '004-001' WHERE kdbrg = '004-06';
UPDATE t_detbeli SET kdbrg = '002-002' WHERE kdbrg = '002-02' AND nama = 'iPhone 14 128GB';
UPDATE t_detbeli SET kdbrg = '003-002' WHERE kdbrg = '002-04' AND nama = 'Lenovo IdeaPad Slim 3';
UPDATE t_detbeli SET kdbrg = '004-001' WHERE kdbrg = '002-06' AND nama = 'JBL Tune 510BT Headset';
UPDATE t_detbeli SET kdbrg = '002-003' WHERE kdbrg = '002-03';
UPDATE t_detbeli SET kdbrg = '002-004' WHERE kdbrg = '002-05';

UPDATE t_detjual SET kdbrg = '002-001' WHERE kdbrg = '002-01';
UPDATE t_detjual SET kdbrg = '002-002' WHERE kdbrg = '003-02';
UPDATE t_detjual SET kdbrg = '003-002' WHERE kdbrg = '003-04';
UPDATE t_detjual SET kdbrg = '004-001' WHERE kdbrg = '004-06';
UPDATE t_detjual SET kdbrg = '002-003' WHERE kdbrg = '002-03';
UPDATE t_detjual SET kdbrg = '002-004' WHERE kdbrg = '002-05';

UPDATE t_detreturbeli SET kdbrg = '002-001' WHERE kdbrg = '002-01';
UPDATE t_detreturbeli SET kdbrg = '002-002' WHERE kdbrg = '003-02';
UPDATE t_detreturbeli SET kdbrg = '003-002' WHERE kdbrg = '003-04';
UPDATE t_detreturbeli SET kdbrg = '004-001' WHERE kdbrg = '004-06';
UPDATE t_detreturbeli SET kdbrg = '002-003' WHERE kdbrg = '002-03';
UPDATE t_detreturbeli SET kdbrg = '002-004' WHERE kdbrg = '002-05';

UPDATE t_mutasistok SET kdbar = '002-001' WHERE kdbar = '002-01';
UPDATE t_mutasistok SET kdbar = '002-002' WHERE kdbar = '003-02';
UPDATE t_mutasistok SET kdbar = '003-002' WHERE kdbar = '003-04';
UPDATE t_mutasistok SET kdbar = '004-001' WHERE kdbar = '004-06';
UPDATE t_mutasistok SET kdbar = '002-002' WHERE kdbar = '002-02' AND nama = 'iPhone 14 128GB';
UPDATE t_mutasistok SET kdbar = '002-003' WHERE kdbar = '002-03';
UPDATE t_mutasistok SET kdbar = '002-004' WHERE kdbar = '002-05';

UPDATE t_stock SET kdbar = '002-001' WHERE kdbar = '002-01';
UPDATE t_stock SET kdbar = '002-002' WHERE kdbar = '003-02';
UPDATE t_stock SET kdbar = '003-002' WHERE kdbar = '003-04';
UPDATE t_stock SET kdbar = '004-001' WHERE kdbar = '004-06';
UPDATE t_stock SET kdbar = '002-003' WHERE kdbar = '002-03';
UPDATE t_stock SET kdbar = '002-004' WHERE kdbar = '002-05';

UPDATE t_harga_jual SET kdbrg = '002-001' WHERE kdbrg = '002-01';
UPDATE t_harga_jual SET kdbrg = '002-002' WHERE kdbrg = '003-02';
UPDATE t_harga_jual SET kdbrg = '003-002' WHERE kdbrg = '003-04';
UPDATE t_harga_jual SET kdbrg = '004-001' WHERE kdbrg = '004-06';
UPDATE t_harga_jual SET kdbrg = '002-003' WHERE kdbrg = '002-03';
UPDATE t_harga_jual SET kdbrg = '002-004' WHERE kdbrg = '002-05';

UPDATE t_hargahistori SET kdbrg = '002-001' WHERE kdbrg = '002-01';
UPDATE t_hargahistori SET kdbrg = '002-002' WHERE kdbrg = '003-02';
UPDATE t_hargahistori SET kdbrg = '003-002' WHERE kdbrg = '003-04';
UPDATE t_hargahistori SET kdbrg = '004-001' WHERE kdbrg = '004-06';
UPDATE t_hargahistori SET kdbrg = '002-003' WHERE kdbrg = '002-03';
UPDATE t_hargahistori SET kdbrg = '002-004' WHERE kdbrg = '002-05';

-- Keep the existing category names and codes unchanged.
UPDATE t_kategori
SET desk = 'Smartphone dan tablet'
WHERE kdkat = '002' AND nama = 'Gadget';

-- Create a zero-quantity stock row for any existing non-deleted product missing one.
INSERT INTO t_stock (kdbar, nama, satuan, jumlah, ket, aktif, hapus)
SELECT b.kdbar, b.nama, b.satuan, 0, 'Stok awal otomatis', b.aktif, 0
FROM t_barang b
LEFT JOIN t_stock s ON s.kdbar = b.kdbar AND s.hapus = 0
WHERE b.hapus = 0 AND s.id IS NULL;

COMMIT;
