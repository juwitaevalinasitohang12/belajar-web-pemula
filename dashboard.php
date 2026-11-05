<!DOCTYPE html>
<html lang="en">
<head>
  <title>Bootstrap 5 Website Example</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <style>
    :root {
      --navy: #1F3B57;
      --navy-dark: #16293D;
      --teal: #2C6975;
      --amber: #D98E22;
      --amber-dark: #B87418;
      --red: #C1443B;
      --red-dark: #A3372F;
      --green: #2F9160;
      --bg: #F5F6F8;
      --surface: #FFFFFF;
      --border: #E3E6EA;
      --text: #24303D;
      --muted: #6B7684;
    }

    body {
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      background: var(--bg);
      color: var(--text);
    }

    h2, h3, h4, h5 {
      font-weight: 700;
      letter-spacing: -0.01em;
      color: var(--text);
    }

    hr { border-top: 1px solid var(--border); opacity: 1; }

    /* ---- banner atas ---- */
    .app-banner {
      background: linear-gradient(120deg, var(--navy) 0%, var(--teal) 100%);
      color: #fff;
      padding: 24px 32px;
    }
    .app-banner h2 { color: #fff; margin-bottom: 8px; }
    .app-banner p { color: rgba(255,255,255,.85); margin: 0; font-size: 0.92rem; line-height: 1.6; }

    /* ---- navbar ---- */
    .navbar.bg-primary { background: var(--navy) !important; padding: 0.6rem 1rem; }
    .navbar .nav-link { font-weight: 500; opacity: .9; }
    .navbar .nav-link:hover { opacity: 1; color: var(--amber) !important; }

    /* ---- sidebar profil ---- */
    .app-sidebar {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 20px;
    }
    .app-sidebar h3 { font-size: 1.15rem; text-align: center; margin-bottom: 4px; }
    .app-avatar {
      width: 80px; height: 80px; border-radius: 50%;
      background: var(--bg); border: 1px solid var(--border);
      display: flex; align-items: center; justify-content: center;
      margin: 12px auto; color: var(--muted); font-size: 0.75rem;
    }
    .app-sidebar .field-row {
      display: flex; justify-content: space-between;
      padding: 6px 0; font-size: 0.9rem; border-bottom: 1px dashed var(--border);
    }
    .app-sidebar .field-row span:first-child { color: var(--muted); }
    .app-sidebar .field-row span:last-child { font-weight: 500; }

    /* ---- tombol ---- */
    .btn { border-radius: 8px; font-weight: 500; }
    .btn-warning { background: var(--amber); border-color: var(--amber); color: #fff; }
    .btn-warning:hover { background: var(--amber-dark); border-color: var(--amber-dark); color: #fff; }
    .btn-info { background: var(--teal); border-color: var(--teal); color: #fff; }
    .btn-info:hover { background: var(--navy); border-color: var(--navy); color: #fff; }
    .btn-danger { background: var(--red); border-color: var(--red); }
    .btn-danger:hover { background: var(--red-dark); border-color: var(--red-dark); }

    /* ---- tabel ---- */
    .table-bordered {
      background: var(--surface);
      border-collapse: separate;
      border-spacing: 0;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: 0 1px 3px rgba(0,0,0,.06);
      border: 1px solid var(--border) !important;
    }
    .table-bordered th, .table-bordered td { border-color: var(--border) !important; }
    .table-primary, .table-primary > th, .table-primary > td {
      background: var(--navy) !important; color: #fff !important; border-color: var(--navy) !important;
    }
    thead th { font-weight: 600; font-size: 0.85rem; }
    .table-striped > tbody > tr:nth-of-type(odd) > * { background-color: #FAFBFC; }
    .table-hover > tbody > tr:hover > * { background-color: #F0F4F7; }

    /* ---- badge & alert ---- */
    .badge.bg-secondary { background: #0e79ec !important; }
    .badge.bg-success   { background: var(--green) !important; }
    .badge.bg-warning   { background: var(--amber) !important; color: #fff !important; }
    .badge.bg-danger    { background: var(--red) !important; }

    .alert-success { background: #EAF6EF; border: 1px solid #BFE3CC; color: #1F6F45; }
    .alert-danger  { background: #FBEAE9; border: 1px solid #F2C6C2; color: #8C2E27; }

    .modal-header.bg-warning { background: var(--amber) !important; color: #fff; }
    .modal-content { border-radius: 12px; border: none; }
    .card { border-radius: 12px; border: 1px solid var(--border); }
  </style>
</head>
<body>

<!--- banner --->
<div class="app-banner">
  <div class="row align-items-center">
    <div class="col-sm-2">
      <img src="images/logo perusahaan.png" alt="logo" class="img-fluid rounded">
    </div>

    <div class="col-sm-8">
      <h2>perusahaan XYZ</h2>
      <p>jalan cipto mangunkusumo gunung lipan, samarinda - kalimantan timur<br>
      telp: (0543) 123456 - fax: (0543) 12345<br>
      website: www.perusahaanxyz.com - email: admin@perusahaanxyz.com</p>
    </div>

    <div class="col-sm-2 text-end">
      <img src="images/maskot1.jpeg" alt="logo" height="250px" class="rounded">
    </div>
  </div>
</div>

<!--- navigasi --->
<nav class="navbar navbar-expand-sm bg-primary navbar-dark">
  <div class="container-fluid">
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link active" href="dashboard.php?p=home">Home</a>
      </li>
      <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#" >Master Data</a>
        <ul class="dropdown-menu">
          <li><a class="dropdown-item" href="dashboard.php?p=dtsup">data supplier</a></li>
          <li><a class="dropdown-item" href="dashboard.php?p=dtbrg">data barang</a></li>
          <li><a class="dropdown-item" href="dashboard.php?p=dtktgr">kategori barang</a></li>
        </ul>
      </li>

      <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#">Transaksi</a>
        <ul class="dropdown-menu">
          <li><a class="dropdown-item" href="dashboard.php?p=dtmsk">barang masuk</a></li>
          <li><a class="dropdown-item" href="dashboard.php?p=dtmkl">barang keluar</a></li>
        </ul>
      </li>

      <li class="nav-item">
        <a class="nav-link active" href="dashboard.php?p=reporting">Reporting</a>
      </li>

      <li class="nav-item">
        <a class="nav-link active" href="dashboard.php?p=manajemen_user">Manajemen User</a>
      </li>
    </ul>
  </div>
</nav>

<!--- content ---->
<div class="container mt-10">
  <div class="row">

    <!--- side bar - left  --->
    <div class="col-sm-2 container-fluid mt-4">
      <div class="app-sidebar">
        <h3>profile user</h3>
       <img src="images/user.webp" alt="User Image" class="img-fluid rounded-circle mb-3 app-avatar">
       </div>
        <div class="app-sidebar">

        <div class="field-row"><span>Nim</span><span>....</span></div>
        <div class="field-row"><span>Nama</span><span>....</span></div>
        <div class="field-row"><span>User</span><span>....</span></div>
        <div class="field-row"><span>Level</span><span>....</span></div>

        <div class="text-center mt-3">
          <a href="#" class="btn btn-danger w-100">logout</a>
        </div>
      </div>
    </div>

    <!--- main content --->
    <div class="col-sm-10">
         <?php
          $alert = '';
            $pages_dir='pages';
            if(!empty($_GET['p'])) {
              $pages=scandir($pages_dir,0);
              unset($pages[0],$pages[1]);
              $p=$_GET['p'];
              if(in_array($p.'.php',$pages)) {
                include($pages_dir.'/'.$p.'.php');
              }else {
                echo'halaman tidak ditemukan';
              }
            }else {
              include($pages_dir.'/home.php');
            }
          ?>
    </div>

  </div>
</div>

<!--- footer ---->
<div class="mt-5 p-4 bg-dark text-white text-center">
  <p class="mb-0">Footer</p>
</div>

</body>
</html>