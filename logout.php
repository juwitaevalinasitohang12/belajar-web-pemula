<?php
// Mengosongkan data sesi, menghapus cookie sesi, lalu kembali ke halaman login.
session_start();
// Kosongkan semua nilai pengguna yang tersimpan dalam sesi.
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    // Ambil konfigurasi cookie sesi agar cookie yang sama dapat dihapus.
    $params = session_get_cookie_params();
    // Kedaluwarsakan cookie sesi di browser.
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
// Hapus sesi di server dan arahkan browser kembali ke halaman login.
session_destroy();
header('Location: index.php');
exit;
