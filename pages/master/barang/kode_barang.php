<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvTolakAksesLangsung(__FILE__);

function kodeBarangBerikutnya(mysqli $db, string $kodeKategori): string
{
    if (!preg_match('/^\d{3}$/', $kodeKategori)) {
        throw new InvalidArgumentException('Kode kategori tidak valid untuk pembuatan kode barang.');
    }

    $stmt = mysqli_prepare($db, 'SELECT kdbar FROM t_barang WHERE kdbar LIKE ?');
    if (!$stmt) throw new RuntimeException('Kode barang belum dapat dibaca: ' . mysqli_error($db));
    $prefix = $kodeKategori . '-%';
    mysqli_stmt_bind_param($stmt, 's', $prefix);
    mysqli_stmt_execute($stmt);
    $rows = mysqli_stmt_get_result($stmt);
    $nomorTerakhir = 0;
    while ($row = mysqli_fetch_assoc($rows)) {
        if (preg_match('/^' . preg_quote($kodeKategori, '/') . '-(\d{3})$/', (string) $row['kdbar'], $cocok)) {
            $nomorTerakhir = max($nomorTerakhir, (int) $cocok[1]);
        }
    }
    mysqli_free_result($rows);
    mysqli_stmt_close($stmt);

    if ($nomorTerakhir >= 999) throw new DomainException('Nomor kode untuk kategori ini sudah mencapai batas 999.');
    return $kodeKategori . '-' . str_pad((string) ($nomorTerakhir + 1), 3, '0', STR_PAD_LEFT);
}
