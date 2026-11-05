<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <title>Web Aplikasi Inventory</title>

    <style>
        :root {
            --navy: #1F3B57;
            --teal: #2C6975;
            --amber: #D98E22;
            --amber-dark: #B87418;
            --red: #C1443B;
            --bg: #F5F6F8;
            --border: #E3E6EA;
            --text: #24303D;
            --muted: #6B7684;
        }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: var(--bg);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 24px;
        }

        .boxlogin {
            width: 100%;
            max-width: 860px;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(31,59,87,.15);
        }

        .login-photo {
            background-size: cover;
            background-position: center;
            min-height: 420px;
        }

        .login-panel {
            background: linear-gradient(160deg, var(--navy) 0%, var(--teal) 100%);
            color: #fff;
            padding: 40px 36px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-panel h2 {
            font-weight: 700;
            letter-spacing: -0.01em;
            margin-bottom: 4px;
        }

        .login-panel label {
            font-size: 0.85rem;
            color: rgba(255,255,255,.8);
            margin-top: 12px;
            margin-bottom: 4px;
            display: block;
        }

        .login-panel .form-control,
        .login-panel .form-select {
            border-radius: 8px;
            border: none;
        }

        .btn-login {
            background: var(--amber);
            border-color: var(--amber);
            color: #fff;
            border-radius: 8px;
            font-weight: 600;
        }
        .btn-login:hover { background: var(--amber-dark); color: #fff; }

        .btn-registrasi {
            background: rgba(255,255,255,.12);
            border: 1px solid rgba(255,255,255,.4);
            color: #fff;
            border-radius: 8px;
            font-weight: 500;
        }
        .btn-registrasi:hover { background: rgba(255,255,255,.22); color: #fff; }

        /* modal registrasi */
        .modal {
            display: none;
            position: fixed;
            z-index: 1;
            left: 0; top: 0;
            width: 100%; height: 100%;
            background-color: rgba(15,25,35,.55);
            padding: 40px 16px;
            overflow-y: auto;
        }

        .modal-content {
            background: #fff;
            margin: 0 auto;
            width: 100%;
            max-width: 480px;
            padding: 28px;
            border-radius: 14px;
            font-family: 'Inter', sans-serif;
            color: var(--text);
        }

        .modal-content h3 { font-weight: 700; color: var(--navy); }

        .modal-content label {
            font-size: 0.85rem;
            color: var(--muted);
            margin-top: 10px;
            display: block;
        }

        .modal-content input[type=text],
        .modal-content input[type=password],
        .modal-content textarea {
            width: 100%;
            padding: 9px 10px;
            margin: 4px 0 4px;
            border: 1px solid var(--border);
            border-radius: 8px;
            box-sizing: border-box;
            font-family: inherit;
        }

        .close {
            float: right;
            font-size: 26px;
            color: var(--muted);
            cursor: pointer;
        }
        .close:hover { color: var(--red); }

        .hobby, .gender { margin: 6px 0 10px; font-size: 0.9rem; }

        .simpanbtn {
            width: 100%;
            padding: 11px;
            background: var(--amber);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            margin-top: 8px;
        }
        .simpanbtn:hover { background: var(--amber-dark); }
    </style>
</head>
<body>

    <div class="boxlogin">
        <div class="row g-0">
            <div class="col-md-6 login-photo" style="background-image: url('images/pantai.jpg');"></div>

            <div class="col-md-6 login-panel">
                <h2>User Authorize</h2>
                <p style="color: rgba(255,255,255,.7); font-size: 0.9rem;">masuk untuk mengakses sistem inventori</p>
                <hr style="border-color: rgba(255,255,255,.2);">

                <form action="cek_login.php" method="POST">

                    <label>Level</label>
                    <select class="form-select" name="lvl">
                        <option>user 1</option>
                        <option>User 2</option>
                        <option>User 3</option>
                        <option>Tamu</option>
                        <option>admin</option>
                    </select>

                    <label>Username</label>
                    <input type="text" class="form-control" name="usr" placeholder="Masukkan Username Anda?" required>

                    <label>Password</label>
                    <input type="password" class="form-control" name="psw" placeholder="Masukkan Password Anda?" required>

                    <div class="row mt-4">
                        <div class="col-sm-6">
                            <button type="submit" class="btn btn-login w-100">Login</button>
                        </div>

                        <div class="col-sm-6">
                            <button type="button" class="btn btn-registrasi w-100" onclick="openRegistrasi()">Registrasi</button>
                        </div>
                    </div>

                </form>
            </div>
        </div>
    </div>

    <div id="registrasiModal" class="modal">

        <form class="modal-content" action="cek_login.php" method="POST">

            <span class="close" onclick="closeRegistrasi()">&times;</span>

            <h3 class="text-center">Registrasi</h3>
            <hr>

            <label>Nim</label>
            <input type="text" name="nim" placeholder="Masukkan NIM Anda?" required>

            <label>Nama</label>
            <input type="text" name="nama" placeholder="Masukkan Nama Anda?" required>

            <label>Gender</label>
            <div class="gender">
                <label><input type="radio" name="gender" value="Pria" required> Pria</label>
                <label><input type="radio" name="gender" value="Wanita"> Wanita</label>
            </div>

            <label>Alamat</label>
            <textarea name="alamat" placeholder="Masukkan Alamat Anda?"></textarea>

            <label>Hobby</label>
            <div class="hobby">
                <input type="checkbox" name="hoby[]" value="Olahraga"> Olahraga
                <input type="checkbox" name="hoby[]" value="Hiking"> Hiking
                <input type="checkbox" name="hoby[]" value="Membaca"> Membaca
                <input type="checkbox" name="hoby[]" value="Traveling"> Traveling
            </div>

            <label>Username</label>
            <input type="text" name="username" placeholder="Masukkan Username Anda?" required>

            <label>Password</label>
            <input type="password" name="password" placeholder="Masukkan Password Anda?" required>

            <button type="submit" class="simpanbtn">Simpan</button>
        </form>

    </div>

    <script>
        function openRegistrasi() {
            document.getElementById("registrasiModal").style.display = "block";
        }
        function closeRegistrasi() {
            document.getElementById("registrasiModal").style.display = "none";
        }

        <?php if (isset($_GET['status'])): ?>
            <?php if ($_GET['status'] === 'sukses'): ?>
                alert("Registrasi berhasil! Silakan login.");
            <?php elseif ($_GET['status'] === 'gagal'): ?>
                alert("Registrasi gagal, username mungkin sudah dipakai.");
                openRegistrasi();
            <?php endif; ?>
        <?php endif; ?>
    </script>
</body>
</html>