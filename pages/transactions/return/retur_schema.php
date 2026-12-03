<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvTolakAksesLangsung(__FILE__);
mysqli_query($konek, "CREATE TABLE IF NOT EXISTS t_mstreturbeli (
    id INT(11) NOT NULL AUTO_INCREMENT,
    no_retur VARCHAR(32) NOT NULL,
    nofaktur VARCHAR(25) NOT NULL,
    tglretur DATE NOT NULL,
    kdpem VARCHAR(20) NOT NULL,
    total BIGINT(20) NOT NULL DEFAULT 0,
    ket VARCHAR(255) NOT NULL DEFAULT '',
    user VARCHAR(100) NOT NULL,
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_t_mstreturbeli_nomor (no_retur),
    KEY idx_t_mstreturbeli_faktur (nofaktur),
    KEY idx_t_mstreturbeli_tanggal (tglretur),
    CONSTRAINT fk_t_mstreturbeli_faktur
        FOREIGN KEY (nofaktur) REFERENCES t_mstbeli (nofaktur)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

mysqli_query($konek, "CREATE TABLE IF NOT EXISTS t_detreturbeli (
    id INT(11) NOT NULL AUTO_INCREMENT,
    retur_id INT(11) NOT NULL,
    detail_beli_id INT(11) NOT NULL,
    kdbrg VARCHAR(20) NOT NULL,
    nama VARCHAR(255) NOT NULL,
    satuan VARCHAR(100) NOT NULL,
    jumlah INT(11) NOT NULL,
    hrgstn BIGINT(20) NOT NULL,
    total BIGINT(20) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_t_detreturbeli_header_detail (retur_id, detail_beli_id),
    KEY idx_t_detreturbeli_detailbeli (detail_beli_id),
    CONSTRAINT fk_t_detreturbeli_header
        FOREIGN KEY (retur_id) REFERENCES t_mstreturbeli (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_t_detreturbeli_detailbeli
        FOREIGN KEY (detail_beli_id) REFERENCES t_detbeli (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
