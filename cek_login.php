<?php
    include "koneksi.php";

    if (isset($_POST["usr"]) && isset($_POST["psw"]) && isset($_POST["lvl"])) {
        // ===== PROSES LOGIN =====
        $level = $_POST["lvl"];
        $username = $_POST["usr"];
        $password = $_POST["psw"];

        $sql = "SELECT * FROM t_user WHERE level='$level' AND username='$username' AND password='$password'";
        $hasil = mysqli_query($konek, $sql);

        if (mysqli_num_rows($hasil) > 0) {
            echo "<meta http-equiv='refresh' content='0; url=dashboard.php'>";
        } else {
            echo "<script>alert('Anda Gagal Log In');</script>";
            echo "<meta http-equiv='refresh' content='0; url=index.php'>";
        }

    } elseif (isset($_POST["nim"]) && isset($_POST["nama"])) {
        // ===== PROSES REGISTRASI =====
        $nama     = $_POST["nama"];
        $nim      = $_POST["nim"];
        $gender   = $_POST["gender"];
        $alamat   = $_POST["alamat"];
        $hoby     = isset($_POST["hoby"]) ? implode(", ", $_POST["hoby"]) : "";
        $username = $_POST["username"];
        $password = $_POST["password"];

        $sql = "INSERT INTO t_register (nama, nim, gender, alamat, hoby, username, password, aktif, hapus)
                VALUES ('$nama', '$nim', '$gender', '$alamat', '$hoby', '$username', '$password', 1, 0)";

        $hasil = mysqli_query($konek, $sql);

        if ($hasil) {
            echo "<script>alert('Registrasi Berhasil!');</script>";
            echo "<meta http-equiv='refresh' content='0; url=dashboard.php'>";
        } else {
            echo "<script>alert('Registrasi Gagal!');</script>";
            echo "<meta http-equiv='refresh' content='0; url=index.php'>";
        }
    }

    mysqli_close($konek);
?>