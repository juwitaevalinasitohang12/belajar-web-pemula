<?php
// Kerangka aplikasi setelah login: navigasi, tema visual, dan pemuat modul halaman.
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['username'])) {
    header('Location: index.php');
    exit;
}

// Hanya halaman yang terdaftar diizinkan dimuat lewat parameter ?p=.
$halamanAktif = isset($_GET['p']) && is_string($_GET['p']) ? $_GET['p'] : 'home';
$halamanDiizinkan = ['home', 'pengguna', 'pengguna_user', 'pengguna_admin', 'pengguna_pembeli', 'pengguna_penjual', 'dtbrg', 'dtktgr', 'dtsup', 'harga', 'pembelian', 'dtmsk', 'pelanggan', 'sales', 'penjualan', 'retur', 'inventori', 'inventori_masuk', 'inventori_keluar', 'laporan', 'utang', 'piutang', 'riwayat', 'utang_piutang'];
if (!in_array($halamanAktif, $halamanDiizinkan, true)) $halamanAktif = 'home';

$roleAktif = strtolower(trim((string) ($_SESSION['role'] ?? $_SESSION['level'] ?? 'user')));
$aliasPeran = ['user 1' => 'user', 'user 2' => 'pembeli', 'user 3' => 'penjual'];
$roleAktif = $aliasPeran[$roleAktif] ?? $roleAktif;
if (!in_array($roleAktif, ['admin', 'user', 'pembeli', 'penjual'], true)) $roleAktif = 'user';

$aksesPeran = [
    'admin' => $halamanDiizinkan,
    'user' => ['home', 'dtbrg', 'dtktgr', 'dtsup', 'inventori', 'laporan'],
    'pembeli' => ['home', 'dtbrg', 'dtktgr', 'dtsup', 'harga', 'pembelian', 'retur', 'inventori', 'laporan', 'utang', 'riwayat', 'utang_piutang'],
    'penjual' => ['home', 'dtbrg', 'dtktgr', 'harga', 'pelanggan', 'sales', 'penjualan', 'piutang', 'inventori', 'laporan', 'riwayat', 'utang_piutang'],
];
if (!in_array($halamanAktif, $aksesPeran[$roleAktif], true)) $halamanAktif = 'home';
$namaPeran = ['admin' => 'Admin', 'user' => 'User', 'pembeli' => 'Pembeli', 'penjual' => 'Penjual'][$roleAktif];

$metaHalaman = [
    'home' => ['Ringkasan', 'Dashboard'],
    'dtbrg' => ['Data Master', 'Data Barang'],
    'dtktgr' => ['Data Master', 'Data Kategori'],
    'dtsup' => ['Data Master', 'Data Supplier'],
    'pelanggan' => ['Data Master', 'Data Pelanggan'],
    'sales' => ['Data Master', 'Data Sales'],
    'harga' => ['Data Master', 'Data Harga'],
    'pengguna' => ['Data Master', 'Data User'],
    'pengguna_user' => ['Data Master', 'Data User'],
    'pengguna_admin' => ['Data Master', 'Data User'],
    'pengguna_pembeli' => ['Data Master', 'Data User'],
    'pengguna_penjual' => ['Data Master', 'Data User'],
    'inventori' => ['Stock & Tagihan', 'Data Stock'],
    'inventori_masuk' => ['Stock & Tagihan', 'Barang Masuk'],
    'inventori_keluar' => ['Stock & Tagihan', 'Barang Keluar'],
    'utang' => ['Stock & Tagihan', 'Data Utang'],
    'piutang' => ['Stock & Tagihan', 'Data Piutang'],
    'utang_piutang' => ['Stock & Tagihan', 'Utang & Piutang'],
    'pembelian' => ['Transaksi', 'Pembelian'],
    'penjualan' => ['Transaksi', 'Penjualan'],
    'riwayat' => ['Transaksi', 'Riwayat Transaksi'],
    'retur' => ['Transaksi', 'Return Pembelian'],
    'laporan' => ['Transaksi', 'Laporan'],
    'dtmsk' => ['Transaksi', 'Penerimaan Barang'],
];
[$kickerHalaman, $judulHalaman] = $metaHalaman[$halamanAktif] ?? ['Workspace', 'PhoneVault'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <title>PhoneVault | <?= htmlspecialchars($judulHalaman, ENT_QUOTES, 'UTF-8'); ?></title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" type="image/svg+xml" href="images/phonevault-mark.svg">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600&family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/app.css?v=20261208">
  <style>
    /* Perbaikan overlap teks pada kartu metrik dashboard */
    .metric-card div {
      display: flex !important;
      flex-direction: column !important;
      gap: 3px !important;
      min-width: 0 !important;
    }
    .metric-card div span {
      white-space: nowrap !important;
      overflow: hidden !important;
      text-overflow: ellipsis !important;
      display: block !important;
    }
    .metric-card div strong {
      overflow: hidden !important;
      text-overflow: ellipsis !important;
      white-space: nowrap !important;
      display: block !important;
    }
    .metric-card div small {
      overflow: hidden !important;
      text-overflow: ellipsis !important;
      white-space: nowrap !important;
      display: block !important;
    }
    /* Perbaikan jarak sidebar dengan konten utama - jarak nyaman */
    body {
      margin: 0 !important;
    }
    .dashboard-layout {
      grid-template-columns: 240px minmax(0, 1fr) !important;
      gap: 0 !important;
    }
    .app-sidebar {
      padding-right: 8px !important;
      width: 240px !important;
      max-width: 240px !important;
      margin-right: 0 !important;
    }
    .app-main-content {
      padding-left: clamp(16px, 2vw, 24px) !important;
      padding-right: clamp(12px, 2vw, 24px) !important;
      margin-left: 0 !important;
    }
    .workspace-main {
      margin-left: 0 !important;
      padding-left: 0 !important;
    }
    }
  </style>
  <script>
    try {
      const savedTheme = localStorage.getItem('dashboard-theme');
      document.documentElement.dataset.theme = savedTheme === 'dark' ? 'dark' : 'light';
    } catch (error) {
      console.error('Preferensi tema tidak dapat dibaca:', error);
    }
  </script>
</head>
<body>
<main class="app-layout">
  <div class="dashboard-layout">
    <aside class="app-sidebar">
      <a class="app-brand" href="dashboard.php?p=home">
        <img class="app-brand-mark" src="images/phonevault-mark.svg" alt="">
        <span><strong>PhoneVault</strong><small>Gadget store management</small></span>
      </a>

      <nav class="sidebar-nav" aria-label="Navigasi utama">
        <span class="sidebar-label">Ringkasan</span>
        <a class="sidebar-link <?= $halamanAktif === 'home' ? 'active' : ''; ?>" href="dashboard.php?p=home">
          <span class="sidebar-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5.5v-6h-5v6H4a1 1 0 0 1-1-1v-9.5Z"/></svg></span>
          Dashboard
        </a>

        <span class="sidebar-label">Data Master</span>
        <a class="sidebar-link <?= $halamanAktif === 'dtbrg' ? 'active' : ''; ?>" href="dashboard.php?p=dtbrg">
          <span class="sidebar-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3 4 7.5v9L12 21l8-4.5v-9L12 3Zm0 0v9m8-4.5L12 12 4 7.5"/></svg></span>
          Data barang
        </a>
        <a class="sidebar-link <?= $halamanAktif === 'dtktgr' ? 'active' : ''; ?>" href="dashboard.php?p=dtktgr">
          <span class="sidebar-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7.5" height="7.5" rx="1.5"/><rect x="13.5" y="3" width="7.5" height="7.5" rx="1.5"/><rect x="3" y="13.5" width="7.5" height="7.5" rx="1.5"/><rect x="13.5" y="13.5" width="7.5" height="7.5" rx="1.5"/></svg></span>
          Data kategori
        </a>
        <?php if (in_array($roleAktif, ['admin', 'user', 'pembeli'], true)) { ?>
          <a class="sidebar-link <?= $halamanAktif === 'dtsup' ? 'active' : ''; ?>" href="dashboard.php?p=dtsup">
            <span class="sidebar-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 7h11v10H3zM14 10h4l3 3v4h-7v-7Zm-7 9a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm10 0a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z"/></svg></span>
            Data supplier
          </a>
        <?php } ?>
        <?php if (in_array($roleAktif, ['admin', 'penjual'], true)) { ?>
          <a class="sidebar-link <?= $halamanAktif === 'pelanggan' ? 'active' : ''; ?>" href="dashboard.php?p=pelanggan">
            <span class="sidebar-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/></svg></span>
            Data pelanggan
          </a>
          <a class="sidebar-link <?= $halamanAktif === 'sales' ? 'active' : ''; ?>" href="dashboard.php?p=sales">
            <span class="sidebar-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M3.5 19a5.5 5.5 0 0 1 11 0M16 11l2 2 3.5-3.5"/></svg></span>
            Data sales
          </a>
        <?php } ?>
        <?php if (in_array($roleAktif, ['admin', 'pembeli', 'penjual'], true)) { ?>
          <a class="sidebar-link <?= $halamanAktif === 'harga' ? 'active' : ''; ?>" href="dashboard.php?p=harga">
            <span class="sidebar-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82ZM7 7h.01"/></svg></span>
            Data harga
          </a>
        <?php } ?>
        <?php if ($roleAktif === 'admin') { ?>
          <a class="sidebar-link <?= strpos($halamanAktif, 'pengguna') === 0 ? 'active' : ''; ?>" href="dashboard.php?p=pengguna">
            <span class="sidebar-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="3.5"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
            Data user
          </a>
        <?php } ?>

        <span class="sidebar-label">Stock &amp; Tagihan</span>
        <a class="sidebar-link <?= in_array($halamanAktif, ['inventori', 'inventori_masuk', 'inventori_keluar'], true) ? 'active' : ''; ?>" href="dashboard.php?p=inventori">
          <span class="sidebar-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 20V9l8-5 8 5v11H4Zm5-5h6m-6 3h6"/></svg></span>
          Stock
        </a>
        <?php if (in_array($roleAktif, ['admin', 'pembeli'], true)) { ?>
          <a class="sidebar-link <?= $halamanAktif === 'utang' ? 'active' : ''; ?>" href="dashboard.php?p=utang">
            <span class="sidebar-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/></svg></span>
            Data utang
          </a>
        <?php } ?>
        <?php if (in_array($roleAktif, ['admin', 'penjual'], true)) { ?>
          <a class="sidebar-link <?= $halamanAktif === 'piutang' ? 'active' : ''; ?>" href="dashboard.php?p=piutang">
            <span class="sidebar-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 2v20M17 6H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H7"/></svg></span>
            Data piutang
          </a>
        <?php } ?>

        <span class="sidebar-label">Transaksi</span>
        <?php if (in_array($roleAktif, ['admin', 'pembeli'], true)) { ?>
          <a class="sidebar-link <?= $halamanAktif === 'pembelian' ? 'active' : ''; ?>" href="dashboard.php?p=pembelian">
            <span class="sidebar-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M6 6h15l-1.5 9h-12L6 6Zm0 0L4.5 3H2M9 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm9 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z"/></svg></span>
            Pembelian
          </a>
        <?php } ?>
        <?php if (in_array($roleAktif, ['admin', 'penjual'], true)) { ?>
          <a class="sidebar-link <?= $halamanAktif === 'penjualan' ? 'active' : ''; ?>" href="dashboard.php?p=penjualan">
            <span class="sidebar-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 17 17 7M17 7H9M17 7v8"/><rect x="3" y="3" width="18" height="18" rx="3"/></svg></span>
            Penjualan
          </a>
        <?php } ?>
        <?php if (in_array($roleAktif, ['admin', 'pembeli', 'penjual'], true)) { ?>
          <a class="sidebar-link <?= $halamanAktif === 'riwayat' ? 'active' : ''; ?>" href="dashboard.php?p=riwayat">
            <span class="sidebar-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 8v4l3 2"/><circle cx="12" cy="12" r="9"/></svg></span>
            Riwayat transaksi
          </a>
        <?php if (in_array($roleAktif, ['admin', 'pembeli'], true)) { ?>
          <a class="sidebar-link <?= $halamanAktif === 'retur' ? 'active' : ''; ?>" href="dashboard.php?p=retur">
            <span class="sidebar-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 14 4 9l5-5M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/></svg></span>
            Return
          </a>
        <?php } ?>
        <?php } ?>
        <a class="sidebar-link <?= $halamanAktif === 'laporan' ? 'active' : ''; ?>" href="dashboard.php?p=laporan">
          <span class="sidebar-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6Zm0 0v6h6M8 13h8M8 17h5"/></svg></span>
          Laporan
        </a>
      </nav>

      <div class="sidebar-divider"></div>
      <a class="sidebar-link sidebar-logout" href="logout.php">
        <span class="sidebar-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg></span>
        Keluar dari akun
      </a>
    </aside>

    <div class="workspace-main">
      <header class="workspace-header">
        <div>
          <div class="workspace-kicker">PhoneVault / <?= htmlspecialchars($kickerHalaman, ENT_QUOTES, 'UTF-8'); ?></div>
          <h1 class="workspace-title"><?= htmlspecialchars($judulHalaman, ENT_QUOTES, 'UTF-8'); ?></h1>
          <?php if ($halamanAktif === 'home') { ?><p class="workspace-description">Sistem inventori dan transaksi PhoneVault</p><?php } ?>
        </div>
        <div class="workspace-tools">
          <div class="workspace-account">
            <span><strong><?= htmlspecialchars($_SESSION['username'] ?? 'admin', ENT_QUOTES, 'UTF-8'); ?></strong><small><?= htmlspecialchars($namaPeran, ENT_QUOTES, 'UTF-8'); ?></small></span>
            <span class="workspace-account-avatar" aria-hidden="true"><img src="images/user-avatar.svg" alt="Avatar" onerror="this.src='images/user.webp'"></span>
          </div>
          <label class="theme-switch" aria-label="Toggle tema">
            <input type="checkbox" id="themeToggle" role="switch" aria-checked="false">
            <span class="theme-slider">
              <svg class="theme-icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg>
              <svg class="theme-icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
            </span>
          </label>
        </div>
      </header>

      <section class="app-main-content">
        <?php
          $pages_dir = __DIR__ . '/pages';
          if ($halamanAktif !== 'home') {
              if (in_array($halamanAktif, ['inventori_masuk', 'inventori_keluar'], true)) {
                  include $pages_dir . '/inventory/inventori_mutasi_form.php';
              } else {
                  $modulPages = [
                      'pengguna' => 'master/user/pengguna.php',
                      'pengguna_user' => 'master/user/pengguna.php',
                      'pengguna_admin' => 'master/user/pengguna.php',
                      'pengguna_pembeli' => 'master/user/pengguna.php',
                      'pengguna_penjual' => 'master/user/pengguna.php',
                      'dtbrg' => 'master/barang/dtbrg.php',
                      'dtktgr' => 'master/barang/dtktgr.php',
                      'dtsup' => 'master/supplier/dtsup.php',
                      'harga' => 'master/harga/harga.php',
                      'dtmsk' => 'transactions/penerimaan/dtmsk.php',
                      'pembelian' => 'transactions/pembelian/pembelian.php',
                      'penjualan' => 'transactions/sales/penjualan.php',
                      'retur' => 'transactions/return/retur.php',
                      'inventori' => 'inventory/inventori.php',
                      'laporan' => 'reports/laporan.php',
                      'utang' => 'reports/utang_piutang.php',
                      'piutang' => 'reports/utang_piutang.php',
                      'riwayat' => 'reports/transaksi.php',
                      'utang_piutang' => 'reports/utang_piutang.php',
                      'pelanggan' => 'master/mitra/pelanggan.php',
                      'sales' => 'master/mitra/sales.php',
                  ];
                  $fileModul = isset($modulPages[$halamanAktif]) ? $pages_dir . '/' . $modulPages[$halamanAktif] : '';
                  if ($fileModul !== '' && is_file($fileModul)) include $fileModul;
                  else include $pages_dir . '/modul_baru.php';
              }
          } else {
              include $pages_dir . '/home.php';
          }
        ?>
      </section>
    </div>
  </div>
</main>

<footer class="app-footer">PhoneVault <span aria-hidden="true">&middot;</span> Inventory Management System</footer>

<script>
  const themeToggle = document.getElementById('themeToggle');
  const updateThemeToggle = () => {
    const isDark = document.documentElement.dataset.theme === 'dark';
    themeToggle.checked = isDark;
    themeToggle.setAttribute('aria-label', isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
    themeToggle.setAttribute('title', isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
    themeToggle.setAttribute('aria-checked', String(isDark));
  };

  updateThemeToggle();
  themeToggle.addEventListener('change', () => {
    const nextTheme = themeToggle.checked ? 'dark' : 'light';
    document.documentElement.dataset.theme = nextTheme;
    updateThemeToggle();

    try {
      localStorage.setItem('dashboard-theme', nextTheme);
    } catch (error) {
      console.error('Preferensi tema tidak dapat disimpan:', error);
    }
  });

  const sidebarNav = document.querySelector('.sidebar-nav');
  const activeSidebarLink = sidebarNav && sidebarNav.querySelector('.sidebar-link.active');
  if (sidebarNav && activeSidebarLink && window.matchMedia('(max-width: 767.98px)').matches) {
    const navBounds = sidebarNav.getBoundingClientRect();
    const activeBounds = activeSidebarLink.getBoundingClientRect();
    const activeScroll = sidebarNav.scrollLeft + activeBounds.left - navBounds.left - 8;
    sidebarNav.scrollLeft = Math.max(0, Math.min(activeScroll, sidebarNav.scrollWidth - sidebarNav.clientWidth));
  }

  const trendChart = document.querySelector('[data-trend-chart]');
  if (trendChart) {
    const trendColumns = Array.from(trendChart.querySelectorAll('[data-trend-column]'));
    const rangeButtons = Array.from(document.querySelectorAll('[data-trend-range]'));
    rangeButtons.forEach((button) => {
      button.addEventListener('click', () => {
        const range = Number(button.dataset.trendRange);
        const visibleColumns = range === 3 ? trendColumns.slice(-3) : trendColumns;
        trendColumns.forEach((column) => { column.hidden = !visibleColumns.includes(column); });
        rangeButtons.forEach((item) => item.setAttribute('aria-pressed', String(item === button)));
      });
    });
  }

  const recentSearch = document.querySelector('[data-recent-search]');
  const recentStatus = document.querySelector('[data-recent-status]');
  if (recentSearch) {
    const recentRows = Array.from(document.querySelectorAll('.recent-table tbody tr'))
      .filter((row) => !row.classList.contains('recent-no-match') && !row.querySelector('.empty-row'));
    const noMatchRow = document.querySelector('.recent-no-match');
    recentSearch.addEventListener('input', () => {
      const query = recentSearch.value.trim().toLocaleLowerCase('id');
      let visibleCount = 0;
      recentRows.forEach((row) => {
        const matches = row.textContent.toLocaleLowerCase('id').includes(query);
        row.hidden = !matches;
        if (matches) visibleCount += 1;
      });
      if (noMatchRow) noMatchRow.hidden = query === '' || visibleCount > 0;
      if (recentStatus) recentStatus.textContent = query === ''
        ? `${visibleCount} transaksi terbaru ditampilkan.`
        : visibleCount > 0
          ? `${visibleCount} transaksi cocok.`
          : 'Tidak ada transaksi yang cocok dengan pencarian.';
    });
  }
</script>
</body>
</html>
