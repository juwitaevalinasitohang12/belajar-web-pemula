<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600;700&family=Fira+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <title>PhoneVault | Masuk</title>
    <link rel="icon" type="image/svg+xml" href="images/phonevault-mark.svg">

    <!-- Gaya halaman login, kartu foto/form, dialog registrasi, dan aturan responsif. -->
    <style>
        /* Warna dasar brand yang dipakai di latar, form, dan tombol. */
        :root {
            --navy: #24465b;
            --teal: #397fa3;
            --amber: #a8ddf4;
            --amber-dark: #79c5e8;
            --red: #579cc1;
            --bg: #f2fafe;
            --border: #d7edf8;
            --text: #24465b;
            --muted: #718d9e;
        }

        * { box-sizing: border-box; }

        /* Latar login memakai gradasi lembut agar kartu utama lebih menonjol. */
        body {
            font-family: 'Fira Sans', 'Segoe UI', sans-serif;
            background:
                radial-gradient(ellipse at 8% 12%, rgba(120, 198, 232, .17), transparent 33%),
                radial-gradient(ellipse at 92% 88%, rgba(168, 221, 244, .2), transparent 31%),
                linear-gradient(140deg, #eaf7fd 0%, #f8fcfe 52%, #e5f4fb 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: clamp(18px, 4vw, 48px);
            isolation: isolate;
            overflow-x: hidden;
            width: 100%;
            box-sizing: border-box;
        }

        body::before,
        body::after {
            position: fixed;
            z-index: -1;
            pointer-events: none;
            content: "";
        }
        body::before {
            top: -150px;
            right: -100px;
            width: 390px;
            height: 390px;
            border: 1px solid rgba(120, 198, 232, .2);
            border-radius: 50%;
            box-shadow: 0 0 0 28px rgba(120, 198, 232, .07), 0 0 0 62px rgba(120, 198, 232, .04);
        }
        body::after {
            bottom: -210px;
            left: -150px;
            width: 460px;
            height: 460px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(168,221,244,.22), rgba(168,221,244,0) 68%);
        }

        /* Kartu utama menampung dua panel dan mengikuti lebar layar. */
        .boxlogin {
            width: min(100%, 1040px);
            max-width: 1040px;
            min-width: 0;
            flex: 0 1 1040px;
            border: 1px solid rgba(255,255,255,.92);
            border-radius: 26px;
            overflow: hidden;
            background: rgba(255,255,255,.72);
            box-shadow: 0 32px 90px rgba(28, 54, 68, .18), 0 5px 18px rgba(28, 54, 68, .06);
            animation: login-card-in .7s cubic-bezier(.2,.75,.25,1) both;
            transition: box-shadow .25s ease, transform .25s ease;
        }
        .boxlogin:hover {
            transform: translateY(-2px);
            box-shadow: 0 38px 100px rgba(28, 54, 68, .2), 0 8px 24px rgba(28, 54, 68, .07);
        }

        .boxlogin > .row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            min-width: 0;
            margin: 0;
        }
        .boxlogin > .row > .login-photo,
        .boxlogin > .row > .login-panel-wrap {
            width: auto;
            max-width: none;
            min-width: 0;
        }

        /* Panel foto kantor dengan teks promosi di bagian bawah. */
        .login-photo {
            position: relative;
            background-size: cover;
            background-position: center;
            min-height: 540px;
            display: flex;
            align-items: flex-end;
            padding: clamp(28px, 4vw, 48px);
            isolation: isolate;
        }

        .login-photo::before {
            position: absolute;
            z-index: 0;
            inset: 0;
            background:
                linear-gradient(180deg, rgba(14, 43, 58, .02) 20%, rgba(14, 43, 58, .16) 48%, rgba(14, 43, 58, .82) 100%),
                linear-gradient(115deg, rgba(23,54,75,.18), transparent 58%);
            content: "";
        }

        .photo-copy { position: relative; z-index: 1; color: #fff; max-width: 360px; animation: login-copy-in .8s .12s both; }
        .photo-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 14px;
            padding: 7px 12px;
            border: 1px solid rgba(255,255,255,.3);
            border-radius: 999px;
            background: rgba(255,255,255,.14);
            backdrop-filter: blur(10px);
            color: rgba(255,255,255,.96);
            font-size: .73rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }
        .photo-eyebrow::before {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #a8ddf4;
            content: "";
        }
        .photo-copy h1 { margin: 0 0 9px; font-size: clamp(1.8rem, 3vw, 2.45rem); font-weight: 700; letter-spacing: -.04em; }
        .photo-copy p { margin: 0; color: rgba(255,255,255,.84); font-size: .96rem; line-height: 1.65; }

        /* Panel putih semi-transparan menjadi alas form autentikasi. */
        .login-panel-wrap {
            display: flex;
            min-height: 540px;
            align-items: center;
            background: rgba(255,255,255,.88);
            -webkit-backdrop-filter: blur(18px);
            backdrop-filter: blur(18px);
        }

        .login-panel {
            width: 100%;
            padding: clamp(32px, 5vw, 58px) clamp(28px, 4.5vw, 54px);
            color: var(--text);
            animation: login-panel-in .65s .08s both;
        }

        .login-panel h2 {
            font-weight: 700;
            letter-spacing: -.04em;
            margin-bottom: 8px;
            color: var(--navy);
            font-size: clamp(1.8rem, 3vw, 2.25rem);
        }

        .login-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 24px;
        }
        .login-brand img {
            display: block;
            width: 48px;
            height: 48px;
            flex: 0 0 48px;
            object-fit: contain;
            filter: drop-shadow(0 4px 8px rgba(32, 60, 72, .16));
        }
        .login-brand-copy { display: grid; gap: 3px; }
        .login-brand-copy strong { color: var(--navy); font-size: .98rem; font-weight: 750; letter-spacing: -.02em; }
        .login-brand-copy small { color: var(--muted); font-size: .66rem; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; }
        .login-intro { margin: 0; color: var(--muted); font-size: .94rem; line-height: 1.6; }
        .login-divider { margin: 25px 0 20px; border-color: var(--border); opacity: 1; }
        .login-panel .alert { margin: 13px 0 0; border-radius: 10px; font-size: .84rem; line-height: 1.5; }
        .login-panel .alert-danger, .login-panel .alert-success { border-color: #b9ddec; background: #eaf7fd; color: #315f79; }

        /* Label dan input dirapikan agar mudah dipindai pengguna. */
        .login-panel label {
            display: block;
            margin: 16px 0 7px;
            color: #52758a;
            font-size: .83rem;
            font-weight: 600;
        }

        .login-panel .form-control,
        .login-panel .form-select {
            min-height: 48px;
            padding: .7rem .9rem;
            border: 1px solid var(--border);
            border-radius: 11px;
            background-color: rgba(234,247,253,.88);
            color: var(--text);
            font-size: .92rem;
            transition: border-color .2s ease, box-shadow .2s ease, background-color .2s ease, transform .2s ease;
        }

        .login-panel .form-control:hover,
        .login-panel .form-select:hover { border-color: #a8ddf4; }

        .login-panel .form-control::placeholder { color: #a0acb2; }
        .login-panel .form-control:focus,
        .login-panel .form-select:focus {
            border-color: #78c6e8;
            background-color: #fff;
            box-shadow: 0 0 0 4px rgba(120,198,232,.2), 0 6px 18px rgba(61,131,168,.08);
            transform: translateY(-1px);
        }

        /* Satu-satunya jalur pembuatan akun adalah pengelolaan oleh admin. */
        .login-actions { display: grid; grid-template-columns: 1fr; gap: 12px; margin-top: 26px; }
        .login-actions .btn { min-height: 48px; }
        .login-note { margin: 22px 0 0; color: #96a2a8; font-size: .76rem; text-align: center; }

        @keyframes login-card-in {
            from { opacity: 0; transform: translateY(18px) scale(.99); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes login-copy-in {
            from { opacity: 0; transform: translateY(14px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes login-panel-in {
            from { opacity: 0; transform: translateX(12px); }
            to { opacity: 1; transform: translateX(0); }
        }

        .btn {
            border-radius: 11px;
            font-size: .9rem;
            font-weight: 600;
            transition: transform .18s ease, background-color .18s ease, box-shadow .18s ease;
        }
        .btn:hover { transform: translateY(-1px); }
        .btn:focus-visible, .close:focus-visible, .simpanbtn:focus-visible {
            outline: 3px solid rgba(120,198,232,.5);
            outline-offset: 3px;
        }

        .btn-login {
            background: var(--amber);
            border-color: var(--amber);
            color: #24465b;
            box-shadow: 0 8px 18px rgba(120,198,232,.22);
        }
        .btn-login:hover { background: var(--amber-dark); border-color: var(--amber-dark); color: #24465b; box-shadow: 0 10px 22px rgba(120,198,232,.28); }

        .btn-registrasi {
            background: #fff;
            border: 1px solid #d7edf8;
            color: var(--teal);
        }
        .btn-registrasi:hover { background: #eaf7fd; border-color: #a8ddf4; color: var(--navy); }

        /* Dialog registrasi yang muncul di atas halaman login. */
        .modal {
            display: none;
            position: fixed;
            z-index: 1055;
            left: 0; top: 0;
            width: 100%; height: 100%;
            background-color: rgba(17, 37, 49, .62);
            padding: 24px 16px;
            overflow-y: auto;
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background: #fff;
            margin: 0 auto;
            width: 100%;
            max-width: 480px;
            padding: 30px;
            border: 1px solid rgba(255,255,255,.7);
            border-radius: 20px;
            box-shadow: 0 24px 70px rgba(9,25,35,.24);
            font-family: 'Fira Sans', 'Segoe UI', sans-serif;
            color: var(--text);
        }

        .modal-content h3 { margin: 4px 0 0; font-weight: 700; color: var(--navy); letter-spacing: -.03em; }
        .modal-content hr { margin: 16px 0; border-color: var(--border); opacity: 1; }

        .modal-content label {
            font-size: 0.85rem;
            color: #53636e;
            font-weight: 500;
            margin-top: 12px;
            display: block;
        }

        .modal-content input[type=text],
        .modal-content input[type=password],
        .modal-content textarea {
            width: 100%;
            padding: 10px 12px;
            margin: 5px 0 2px;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-family: inherit;
            font-size: .9rem;
            transition: border-color .18s ease, box-shadow .18s ease;
        }

        .modal-content input[type=text]:focus,
        .modal-content input[type=password]:focus,
        .modal-content textarea:focus {
            outline: none;
            border-color: #78c6e8;
            box-shadow: 0 0 0 4px rgba(120,198,232,.2);
        }

        .close {
            float: right;
            width: 34px;
            height: 34px;
            border: 0;
            border-radius: 50%;
            background: #eaf7fd;
            color: var(--muted);
            cursor: pointer;
            font-size: 24px;
            line-height: 1;
        }
        .close:hover { background: #ddf3fc; color: var(--navy-dark); }

        /* Gaya pilihan hobi dan gender di dalam formulir registrasi. */
        .hobby, .gender { margin: 6px 0 10px; font-size: 0.88rem; }
        .hobby label, .gender label { display: inline-flex; align-items: center; gap: 6px; margin: 5px 12px 4px 0; }
        .hobby input, .gender input { accent-color: var(--teal); }

        .simpanbtn {
            width: 100%;
            min-height: 46px;
            padding: 11px;
            background: var(--amber);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            margin-top: 14px;
        }
        .simpanbtn:hover { background: var(--amber-dark); }

        /* Pada tablet/ponsel, panel foto pindah di atas form agar tidak terjepit. */
        @media (max-width: 767.98px) {
            body { align-items: flex-start; }
            .boxlogin { max-width: 520px; border-radius: 22px; }
            .boxlogin > .row { grid-template-columns: minmax(0, 1fr); }
            .login-photo { min-height: 250px; padding: 26px; background-position: center 56%; }
            .photo-copy h1 { font-size: 1.75rem; }
            .photo-copy p { max-width: 320px; font-size: .88rem; }
            .login-panel-wrap { min-height: auto; }
            .login-panel { padding: 30px clamp(24px, 7vw, 38px) 34px; }
            .login-brand { margin-bottom: 18px; }
            .login-brand img { width: 42px; height: 42px; flex-basis: 42px; }
            .login-divider { margin: 20px 0 16px; }
            .login-panel label { margin-top: 13px; }
        }

        @media (max-width: 380px) {
            .login-actions { grid-template-columns: 1fr; gap: 9px; margin-top: 20px; }
            .login-actions .btn { min-height: 45px; }
            .modal-content { padding: 22px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; }
            .boxlogin, .photo-copy, .login-panel { animation: none !important; }
            .boxlogin:hover { transform: none; }
        }
    </style>
</head>
<body>

    <!-- Kartu login utama dibagi menjadi panel foto kantor dan panel autentikasi. -->
    <div class="boxlogin">
        <div class="row g-0">
            <div class="col-md-6 login-photo" style="background-image: url('images/kantor.jpeg');">
                <div class="photo-copy">
                    <span class="photo-eyebrow">Gadget store management</span>
                    <h1>Semua stok, satu tempat.</h1>
                    <p>Pantau dan kelola inventori bisnis Anda dengan lebih mudah dan teratur.</p>
                </div>
            </div>

            <div class="col-md-6 login-panel-wrap">
              <div class="login-panel">
                <div class="login-brand">
                  <img src="images/phonevault-mark.svg" alt="">
                  <span class="login-brand-copy"><strong>PhoneVault</strong><small>Gadget store management</small></span>
                </div>
                <h2>Selamat datang</h2>
                <p class="login-intro">Masuk menggunakan akun yang dibuat oleh admin.</p>
                <?php if (($_GET['login'] ?? '') === 'gagal') { ?><div class="alert alert-danger py-2" role="alert">Username/password salah atau akun tidak aktif.</div><?php } ?>
                <hr class="login-divider">

                <!-- Peran diambil dari akun yang cocok, bukan dari pilihan pengguna. -->
                <form action="cek_login.php" method="POST">

                    <label for="login-username">Username</label>
                    <input type="text" class="form-control" id="login-username" name="usr" placeholder="Masukkan username Anda" autocomplete="username" required>

                    <label for="login-password">Password</label>
                    <input type="password" class="form-control" id="login-password" name="psw" placeholder="Masukkan password Anda" autocomplete="current-password" required>

                    <div class="login-actions">
                        <button type="submit" class="btn btn-login">Masuk</button>
                    </div>

                </form>
                <p class="login-note">Akses aman untuk pengelolaan inventori Anda</p>
              </div>
            </div>
        </div>
    </div>

</body>
</html>
