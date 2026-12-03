# PhoneVault

Aplikasi inventori dan transaksi toko gadget berbasis PHP dan MySQL.
Dibuat untuk tugas Pemrograman Web, D3 Teknik Informatika, Kelas 3B.

## 1. Kebutuhan

- XAMPP (Apache dan MySQL/MariaDB), PHP 8.0 atau lebih baru
- Browser modern
- Koneksi internet (Bootstrap, font, dan ikon dimuat dari CDN)

## 2. Cara Instalasi

1. Ekstrak `webkelas3b.zip` ke `C:\xampp\htdocs\`, sehingga menjadi `C:\xampp\htdocs\webkelas3b\`.

2. Buka **XAMPP Control Panel**, lalu jalankan **Apache** dan **MySQL**.

3. Buka `http://localhost/phpmyadmin`, lalu buat database baru bernama **`dbsinven3b`**.

4. Pilih database `dbsinven3b`, klik tab **Impor**, pilih file **`dbsinven3b.sql`** (file terpisah, ada di folder yang dikumpulkan), lalu klik **Kirim**.

5. Jika MySQL di komputer Anda memakai password, ubah `$password` di `koneksi.php`. Jika tidak memakai password, tidak perlu diubah.

6. Buka `http://localhost/webkelas3b/` di browser.

> **Perhatian:** impor `dbsinven3b.sql` ke database yang kosong. Mengimpor ke database yang sudah berisi data akan menimpa tabel yang sama.

## 3. Akun Demo
 - login admin 
Username : owner
Password : 12345

- login pembeli 
Username : juwita
Password: 09876

- login penjual
Username : evalina
Password : 56789

- jika ingin menambah akun, klik menu data user ,pilih peran (admin,penjual,dan pembeli), buat username dan password ,keluar dari akun dan login dengan username dan password yang dibuat tadi 

## 4. Hak Akses per Peran

| Fitur | Admin | Pembeli | Penjual |
|---|:-:|:-:|:-:|
| Lihat barang, kategori, dan harga | Ya | Ya | Ya |
| Tambah, ubah, nonaktifkan, dan hapus barang atau kategori | Ya | Tidak | Tidak |
| Lihat supplier | Ya | Ya | Tidak |
| Tambah, ubah, dan hapus supplier | Ya | Tidak | Tidak |
| Ubah harga jual | Ya | Tidak | Tidak |
| Kelola pelanggan dan sales | Ya | Tidak | Ya |
| Hapus pelanggan atau sales | Ya | Tidak | Tidak |
| Pembelian dan retur | Ya | Ya | Tidak |
| Penjualan | Ya | Tidak | Ya |
| Utang | Ya | Ya | Tidak |
| Piutang | Ya | Tidak | Ya |
| Barang masuk dan keluar manual | Ya | Tidak | Tidak |
| Laporan | Pembelian dan penjualan | Pembelian dan utang | Penjualan dan piutang |
| Riwayat transaksi | Ya | Pembelian | Penjualan |
| Data pengguna | Ya | Tidak | Tidak |

Pembatasan ini berlaku di menu dan juga di server. Jadi, halaman yang dibuka langsung lewat alamat browser tetap ditolak jika peran tidak sesuai.

Peran `user` (alias `user 1`) hanya bisa melihat data master, stok, dan laporan stok.

## 5. Alur Pengujian Singkat

1. Masuk sebagai pembeli, lalu buat pembelian kredit. Stok bertambah dan utang tercatat.
2. Masuk sebagai admin, buka **Data harga**, lalu isi harga jual untuk barang tersebut.
3. Masuk sebagai penjual, lalu buat penjualan kredit. Stok berkurang dan piutang tercatat.
4. Catat satu pembayaran cicilan di menu **Utang & piutang**. Sisa tagihan berkurang.
5. Buka **Laporan** dan **Dashboard**, lalu pastikan angkanya sama.

## 6. Struktur Folder

```
webkelas3b/
├── assets/css/app.css         gaya tampilan aplikasi
├── images/                    gambar aplikasi
├── includes/
│   ├── akses.php              aturan hak akses per peran
│   └── ikon.php               ikon SVG untuk kartu dan menu
├── pages/
│   ├── home.php               beranda dashboard
│   ├── master/                barang, kategori, harga, supplier, pelanggan, sales, dan pengguna
│   ├── transactions/          pembelian, penjualan, retur, dan penerimaan barang
│   ├── inventory/             stok, barang masuk, dan barang keluar
│   └── reports/               laporan, riwayat transaksi, utang, dan piutang
├── cek_login.php              proses masuk
├── dashboard.php              pemeriksaan sesi, menu, dan pemuat halaman
├── index.php                  halaman masuk
├── koneksi.php                koneksi ke database
└── logout.php                 proses keluar
```

## 7. Catatan Pengembangan

- Halaman baru ditambahkan melalui pemetaan di `dashboard.php`.
- Aturan hak akses ada di satu tempat, yaitu fungsi `pvAturanAkses()` di `includes/akses.php`.
- Proses yang bisa dibuka langsung dari browser (simpan, ubah, hapus, dan cetak) memanggil `pvWajib()` dari `includes/akses.php`.
- Nomor faktur dibuat otomatis: `PB-001` untuk pembelian dan `PJ-001` untuk penjualan.
- Jangan memindahkan `index.php`, `dashboard.php`, `koneksi.php`, atau `cek_login.php` tanpa memperbarui tautannya.

## 8. Pemecahan Masalah

| Masalah | Solusi |
|---|---|
| `Unknown database 'dbsinven3b'` | Database belum dibuat atau belum diimpor. Ulangi langkah 3 dan 4. |
| Koneksi gagal | MySQL belum dijalankan di XAMPP Control Panel. |
| `Access denied for user 'root'` | MySQL memakai password. Ubah `$password` di `koneksi.php`. |
| `Unknown column` atau tabel tidak ditemukan | File SQL tidak cocok dengan kode. Impor ulang `dbsinven3b.sql` ke database yang kosong. |
| Halaman tampil tanpa gaya | Tidak ada internet, sehingga CDN Bootstrap tidak dimuat. |
| Muncul "Akses ditolak" | Akun tidak punya izin untuk halaman tersebut. Masuk dengan akun yang sesuai peran. |
| Port 80 bentrok | Ubah port Apache di XAMPP, lalu buka `http://localhost:PORT/webkelas3b/`. |

