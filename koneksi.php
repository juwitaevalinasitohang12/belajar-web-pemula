<?php
// File ini menjadi satu-satunya tempat pengaturan koneksi database MySQL.
    // Nama host server database yang digunakan pada instalasi lokal.
    $hostname = "localhost";
    // Username database; XAMPP biasanya menggunakan root.
    $username = "root";
    // Password database, kosong bila server lokal tidak mengaturnya.
    $password = "";
    // Database inventori yang dipakai semua halaman aplikasi.
    $database = "dbsinven3b";

    // Membuka koneksi yang dipakai oleh halaman dan proses database lainnya.
    $konek = mysqli_connect($hostname, $username, $password, $database);
    // Hentikan proses dengan status server error jika koneksi gagal.
    if (!$konek) {
        http_response_code(500);
        exit('Koneksi database gagal. Pastikan MySQL aktif dan database dbsinven3b tersedia.');
    }
    // Menjaga teks Indonesia dan karakter khusus tersimpan dengan benar.
    mysqli_set_charset($konek, 'utf8mb4');
    // Alias kompatibilitas untuk beberapa file CRUD lama.
    $koneksi = $konek;
?>
