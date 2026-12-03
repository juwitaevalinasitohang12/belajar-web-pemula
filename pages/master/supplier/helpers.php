<?php
require_once __DIR__ . '/../../../includes/akses.php';
pvTolakAksesLangsung(__FILE__);

function normalisasiAlamatSupplier(string $alamat): string
{
    $alamat = mb_convert_case(mb_strtolower(trim($alamat), 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    $alamat = preg_replace('/^Jl\.\s*/u', 'Jl. ', $alamat);
    return preg_replace('/\bRt\b/u', 'RT', preg_replace('/\bRw\b/u', 'RW', $alamat));
}

function normalisasiKontakSupplier(string $kontak): string
{
    return preg_replace('/\D+/', '', trim($kontak));
}

function kontakSupplierDipakai(mysqli $db, string $kontak, ?int $kecualiId = null): bool
{
    $nomorDicari = normalisasiKontakSupplier($kontak);
    if ($nomorDicari === '') return false;

    $result = mysqli_query($db, 'SELECT id, kontak FROM t_sup WHERE hapus = 0');
    while ($row = mysqli_fetch_assoc($result)) {
        if ($kecualiId !== null && (int) $row['id'] === $kecualiId) continue;
        if (normalisasiKontakSupplier((string) $row['kontak']) === $nomorDicari) {
            mysqli_free_result($result);
            return true;
        }
    }
    mysqli_free_result($result);
    return false;
}

function kunciKontakSupplier(mysqli $db): void
{
    $result = mysqli_query($db, "SELECT GET_LOCK('phonevault_supplier_kontak', 5) AS terkunci");
    if (!$result) throw new RuntimeException('Kunci kontak supplier tidak dapat disiapkan: ' . mysqli_error($db));
    $lock = mysqli_fetch_assoc($result);
    mysqli_free_result($result);
    if ((int) ($lock['terkunci'] ?? 0) !== 1) {
        throw new RuntimeException('Validasi kontak sedang diproses. Silakan coba kembali.');
    }
}

function lepasKunciKontakSupplier(mysqli $db): void
{
    if (!mysqli_query($db, "SELECT RELEASE_LOCK('phonevault_supplier_kontak')")) {
        throw new RuntimeException('Kunci kontak supplier tidak dapat dilepas: ' . mysqli_error($db));
    }
}
