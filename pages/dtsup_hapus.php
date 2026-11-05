<?php
require_once __DIR__ . "/../koneksi.php";

$id = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare($konek, "DELETE FROM t_sup WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header("Location: ../dashboard.php?p=dtsup&pesan=hapus");
exit;