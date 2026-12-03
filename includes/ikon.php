<?php
// Kumpulan ikon garis (24x24) untuk kartu statistik dan menu.
// Semua ikon memakai gaya yang sama: garis tipis, sudut membulat, dan warna mengikuti teks.

function pvIkon(string $nama): string
{
    $jalur = [
        // Barang dan stok
        'box'       => '<path d="M21 8.5 12 3.5 3 8.5v7L12 20.5l9-5v-7Z"/><path d="M3 8.5l9 5 9-5M12 13.5v7"/>',
        'gudang'    => '<path d="M3 10 12 3l9 7v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V10Z"/><path d="M7 21v-6h10v6M7 15h10"/>',
        'tag'       => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8Z"/><circle cx="7" cy="7" r="1.5"/>',
        // Transaksi
        'keranjang' => '<circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2.5 3.5h2.7l2.4 11.2a2 2 0 0 0 2 1.6h8.6a2 2 0 0 0 2-1.5l1.6-7.3H6.1"/>',
        'struk'     => '<path d="M5 2.5v19l2.3-1.5 2.2 1.5 2.2-1.5 2.2 1.5 2.2-1.5 2.3 1.5v-19Z"/><path d="M9 8h6M9 12h6M9 16h4"/>',
        'putar'     => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/>',
        'dokumen'   => '<path d="M14 2.5H6a2 2 0 0 0-2 2v15a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8.5Z"/><path d="M14 2.5v6h6M8 13h8M8 17h5"/>',
        // Uang dan tagihan
        'koin'      => '<circle cx="12" cy="12" r="9"/><path d="M14.8 9.4c-.5-.9-1.5-1.4-2.8-1.4-1.6 0-2.8.8-2.8 2s1.2 1.7 2.8 2 2.8.8 2.8 2-1.2 2-2.8 2c-1.3 0-2.3-.5-2.8-1.4M12 6.5v1.6m0 8.4v1.6"/>',
        'dompet'    => '<path d="M3 7.5A2.5 2.5 0 0 1 5.5 5H19a2 2 0 0 1 2 2v2"/><path d="M3 7.5v10A2.5 2.5 0 0 0 5.5 20H19a2 2 0 0 0 2-2v-7a2 2 0 0 0-2-2H5.5A2.5 2.5 0 0 1 3 7.5Z"/><circle cx="16.5" cy="13.5" r="1"/>',
        'kartu'     => '<rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19M6.5 15h4"/>',
        // Orang dan pihak
        'pengguna'  => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M21.5 20a6.5 6.5 0 0 0-4.2-6"/>',
        'truk'      => '<path d="M1.5 4.5h13v11h-13ZM14.5 9h4l3 3.2v3.3h-7"/><circle cx="5.5" cy="18" r="2"/><circle cx="17.5" cy="18" r="2"/>',
        // Status
        'cek'       => '<circle cx="12" cy="12" r="9"/><path d="m8 12.3 2.7 2.7L16 9.6"/>',
        'silang'    => '<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/>',
        'jam'       => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.2 2"/>',
        'kalender'  => '<rect x="3" y="4.5" width="18" height="17" rx="2.5"/><path d="M3 10h18M8 2.5v4M16 2.5v4"/>',
        'peringatan' => '<path d="M12 3.5 2.5 20h19L12 3.5Z"/><path d="M12 10v4.5M12 17.2v.1"/>',
        'grafik'    => '<path d="M3 20.5h18"/><path d="M6 17v-5M11 17V7M16 17v-8"/>',
    ];
    $isi = $jalur[$nama] ?? $jalur['box'];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $isi . '</svg>';
}
