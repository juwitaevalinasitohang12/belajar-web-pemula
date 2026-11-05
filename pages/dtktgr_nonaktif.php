<?php
require_once __DIR__ . "/../koneksi.php";

$id = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare($konek, "UPDATE t_kategori SET aktif = 0 WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header("Location: ../dashboard.php?p=dtktgr&pesan=nonaktif");
exit;