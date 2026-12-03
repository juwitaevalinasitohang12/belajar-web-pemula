<?php
require_once __DIR__ . '/../../includes/akses.php';
pvTolakAksesLangsung(__FILE__);

function buatNomorFaktur(mysqli $konek, string $prefix): string
{
    $config = [
        'PB' => ['table' => 't_mstbeli', 'lock' => 'phonevault_nomor_faktur_pb'],
        'PJ' => ['table' => 't_mstjual', 'lock' => 'phonevault_nomor_faktur_pj'],
    ];
    if (!isset($config[$prefix])) throw new InvalidArgumentException('Prefix faktur tidak valid.');

    $lock = $config[$prefix]['lock'];
    $stmt = mysqli_prepare($konek, 'SELECT GET_LOCK(?, 10) AS diperoleh');
    mysqli_stmt_bind_param($stmt, 's', $lock);
    mysqli_stmt_execute($stmt);
    $result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$result || (int) $result['diperoleh'] !== 1) {
        throw new RuntimeException('Nomor faktur sedang digunakan. Silakan coba lagi.');
    }

    $tabel = $config[$prefix]['table'];
    $pola = $prefix . '-%';
    $stmt = mysqli_prepare($konek, "SELECT nofaktur FROM {$tabel} WHERE nofaktur LIKE ?");
    mysqli_stmt_bind_param($stmt, 's', $pola);
    mysqli_stmt_execute($stmt);
    $rows = mysqli_stmt_get_result($stmt);

    $terakhir = 0;
    $regex = '/^' . preg_quote($prefix, '/') . '-(\d+)$/';
    while ($row = mysqli_fetch_assoc($rows)) {
        if (preg_match($regex, (string) $row['nofaktur'], $matches)) {
            $terakhir = max($terakhir, (int) $matches[1]);
        }
    }
    mysqli_stmt_close($stmt);

    return $prefix . '-' . str_pad((string) ($terakhir + 1), 3, '0', STR_PAD_LEFT);
}

function lepasNomorFaktur(mysqli $konek, string $prefix): void
{
    $lock = $prefix === 'PB'
        ? 'phonevault_nomor_faktur_pb'
        : 'phonevault_nomor_faktur_pj';
    $stmt = mysqli_prepare($konek, 'SELECT RELEASE_LOCK(?)');
    mysqli_stmt_bind_param($stmt, 's', $lock);
    try {
        mysqli_stmt_execute($stmt);
    } catch (Throwable $error) {
        error_log('Gagal melepas kunci nomor faktur: ' . $error->getMessage());
    }
    mysqli_stmt_close($stmt);
}

function migrasiNomorFakturLama(mysqli $konek): void
{
    migrasiNomorFakturTabel($konek, 'PB', 't_mstbeli', 't_detbeli', 't_mstreturbeli');
    migrasiNomorFakturTabel($konek, 'PJ', 't_mstjual', 't_detjual', null);
}

function migrasiNomorFakturTabel(
    mysqli $konek,
    string $prefix,
    string $headerTable,
    string $detailTable,
    ?string $returnTable
): void {
    $rows = mysqli_query($konek, "SELECT id, nofaktur FROM {$headerTable} WHERE flag = 1 ORDER BY id ASC");
    $records = [];
    while ($row = mysqli_fetch_assoc($rows)) $records[] = $row;
    mysqli_free_result($rows);
    if (!$records) return;

    mysqli_begin_transaction($konek);
    try {
        $index = 0;
        foreach ($records as $record) {
            $index++;
            $old = (string) $record['nofaktur'];
            $new = $prefix . '-' . str_pad((string) $index, 3, '0', STR_PAD_LEFT);
            $temp = '__MIGRASI_' . $prefix . '_' . (int) $record['id'] . '__';

            $stmt = mysqli_prepare($konek, "UPDATE {$headerTable} SET nofaktur = ? WHERE id = ?");
            $id = (int) $record['id'];
            mysqli_stmt_bind_param($stmt, 'si', $temp, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($konek, "UPDATE {$detailTable} SET nofaktur = ? WHERE nofaktur = ?");
            mysqli_stmt_bind_param($stmt, 'ss', $temp, $old);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if ($returnTable !== null) {
                $stmt = mysqli_prepare($konek, "UPDATE {$returnTable} SET nofaktur = ? WHERE nofaktur = ?");
                mysqli_stmt_bind_param($stmt, 'ss', $temp, $old);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }

        $index = 0;
        foreach ($records as $record) {
            $index++;
            $old = (string) $record['nofaktur'];
            $new = $prefix . '-' . str_pad((string) $index, 3, '0', STR_PAD_LEFT);
            $temp = '__MIGRASI_' . $prefix . '_' . (int) $record['id'] . '__';

            $stmt = mysqli_prepare($konek, "UPDATE {$headerTable} SET nofaktur = ? WHERE nofaktur = ?");
            mysqli_stmt_bind_param($stmt, 'ss', $new, $temp);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($konek, "UPDATE {$detailTable} SET nofaktur = ? WHERE nofaktur = ?");
            mysqli_stmt_bind_param($stmt, 'ss', $new, $temp);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if ($returnTable !== null) {
                $stmt = mysqli_prepare($konek, "UPDATE {$returnTable} SET nofaktur = ? WHERE nofaktur = ?");
                mysqli_stmt_bind_param($stmt, 'ss', $new, $temp);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
        mysqli_commit($konek);
    } catch (Throwable $error) {
        mysqli_rollback($konek);
        error_log('Gagal memigrasikan nomor faktur: ' . $error->getMessage());
    }
}
