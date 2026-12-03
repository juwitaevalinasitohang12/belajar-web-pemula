<?php
// Aturan hak akses terpusat PhoneVault.
// Dipanggil di baris pertama setiap halaman dan proses (simpan, hapus, ubah, cetak),
// sehingga pembatasan tetap berlaku walaupun pengguna membuka link langsung lewat URL.

const PV_BASE_URL = '/webkelas3b/';

// Daftar peran yang diakui sistem. Alias lama dipetakan ke peran baru.
function pvPeranAktif(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    if (empty($_SESSION['username'])) return '';
    $peran = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? '')));
    $peran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'][$peran] ?? $peran;
    return in_array($peran, ['admin', 'user', 'pembeli', 'penjual'], true) ? $peran : '';
}

// Matriks hak akses. Ubah di sini saja, lalu semua halaman ikut berubah.
function pvAturanAkses(): array
{
    $semua = ['admin', 'user', 'pembeli', 'penjual'];
    return [
        'masuk'            => $semua,                       // cukup sudah login
        'laporan'          => $semua,                       // isi laporan menyesuaikan peran
        'stok.lihat'       => $semua,
        'stok.mutasi'      => ['admin'],                    // barang masuk/keluar manual
        'penerimaan'       => ['admin'],
        'barang.lihat'     => $semua,
        'barang.kelola'    => ['admin'],
        'kategori.lihat'   => $semua,
        'kategori.kelola'  => ['admin'],
        'supplier.lihat'   => ['admin', 'user', 'pembeli'],
        'supplier.kelola'  => ['admin'],
        'harga.lihat'      => ['admin', 'pembeli', 'penjual'],
        'harga.kelola'     => ['admin'],
        'pelanggan.lihat'  => ['admin', 'penjual'],
        'pelanggan.kelola' => ['admin', 'penjual'],
        'sales.lihat'      => ['admin', 'penjual'],
        'sales.kelola'     => ['admin', 'penjual'],
        'pengguna'         => ['admin'],
        'pembelian'        => ['admin', 'pembeli'],
        'retur'            => ['admin', 'pembeli'],
        'penjualan'        => ['admin', 'penjual'],
        'tagihan'          => ['admin', 'pembeli', 'penjual'], // dibatasi lagi per jenis di halamannya
        'riwayat'          => ['admin', 'pembeli', 'penjual'],
        'cetak.pembelian'  => ['admin', 'pembeli'],
        'cetak.penjualan'  => ['admin', 'penjual'],
    ];
}

function pvBoleh(string $aksi): bool
{
    return in_array(pvPeranAktif(), pvAturanAkses()[$aksi] ?? [], true);
}

// Gerbang utama: belum login dikirim ke halaman masuk, peran tanpa izin ditolak.
function pvWajib(string $aksi): void
{
    if (pvPeranAktif() === '') {
        header('Location: ' . PV_BASE_URL . 'index.php');
        exit;
    }
    if (!pvBoleh($aksi)) {
        pvTolakAkses();
    }
}

function pvTolakAkses(): void
{
    http_response_code(403);
    $url = PV_BASE_URL . 'dashboard.php?p=home';
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Akses ditolak</title></head>'
        . '<body style="font-family:sans-serif;padding:32px">'
        . '<div style="max-width:520px;padding:18px 20px;border:1px solid #f0c4c0;background:#fdeceb;color:#8a2b25;border-radius:12px">'
        . '<strong>Akses ditolak.</strong><br>Akun Anda tidak memiliki izin untuk halaman atau tindakan ini.<br>'
        . '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">Kembali ke dashboard</a></div>'
        . '<script>setTimeout(function(){window.location.href=' . json_encode($url) . ';},2500);</script>'
        . '</body></html>';
    exit;
}

// Untuk file pendukung (skema tabel, fungsi bantu) yang tidak boleh dijalankan langsung dari URL.
function pvTolakAksesLangsung(string $berkas): void
{
    $dijalankan = realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    if ($dijalankan !== false && $dijalankan === realpath($berkas)) {
        http_response_code(403);
        exit('Berkas ini tidak dapat dibuka langsung.');
    }
}

require_once __DIR__ . '/ikon.php';
