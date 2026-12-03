<?php
require_once __DIR__ . '/../../includes/akses.php';
pvTolakAksesLangsung(__FILE__);

function kunciKodeMitra(mysqli $db, string $prefix): void
{
    if (!in_array($prefix, ['SUP', 'PLG', 'SLS'], true)) {
        throw new InvalidArgumentException('Jenis kode mitra tidak dikenal.');
    }
    $lockName = 'phonevault_kode_' . strtolower($prefix);
    $stmt = mysqli_prepare($db, 'SELECT GET_LOCK(?, 5) AS terkunci');
    if (!$stmt) throw new RuntimeException('Kunci kode mitra tidak dapat disiapkan: ' . mysqli_error($db));
    mysqli_stmt_bind_param($stmt, 's', $lockName);
    mysqli_stmt_execute($stmt);
    $result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ((int) ($result['terkunci'] ?? 0) !== 1) {
        throw new RuntimeException('Kode mitra sedang diproses. Silakan coba kembali.');
    }
}

function lepasKunciKodeMitra(mysqli $db, string $prefix): void
{
    $lockName = 'phonevault_kode_' . strtolower($prefix);
    $stmt = mysqli_prepare($db, 'SELECT RELEASE_LOCK(?)');
    if (!$stmt) throw new RuntimeException('Kunci kode mitra tidak dapat dilepas: ' . mysqli_error($db));
    mysqli_stmt_bind_param($stmt, 's', $lockName);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function kodeMitraBerikutnya(mysqli $db, string $table, string $column, string $prefix): string
{
    $allowed = [
        't_sup' => 'kode_brg',
        't_pelanggan' => 'kode',
        't_sales' => 'kode',
    ];
    if (!isset($allowed[$table]) || $allowed[$table] !== $column
        || !in_array($prefix, ['SUP', 'PLG', 'SLS'], true)) {
        throw new InvalidArgumentException('Sumber kode mitra tidak valid.');
    }

    $result = mysqli_query($db, "SELECT `{$column}` AS kode FROM `{$table}`");
    if (!$result) throw new RuntimeException('Kode mitra belum dapat dibaca: ' . mysqli_error($db));
    $nomorTerakhir = 0;
    while ($row = mysqli_fetch_assoc($result)) {
        if (preg_match('/^' . preg_quote($prefix, '/') . '-(\d{3})$/', (string) $row['kode'], $cocok)) {
            $nomorTerakhir = max($nomorTerakhir, (int) $cocok[1]);
        }
    }
    mysqli_free_result($result);
    if ($nomorTerakhir >= 999) throw new DomainException('Nomor kode ' . $prefix . ' sudah mencapai batas 999.');
    return $prefix . '-' . str_pad((string) ($nomorTerakhir + 1), 3, '0', STR_PAD_LEFT);
}
