<?php
// admin/sidebar.php - VERSI RESPONSIF DENGAN HAMBURGER MENU
$current_page = basename($_SERVER['PHP_SELF']);
$current_query = $_SERVER['QUERY_STRING'];
$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
?>
<!-- Sidebar Overlay (untuk mobile/tablet) -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<nav class="sidebar" id="mainSidebar">
    <!-- Tombol Close di dalam Sidebar (mobile) -->
    <button class="sidebar-close-btn" id="sidebarCloseBtn" onclick="closeSidebar()" title="Tutup Menu">
        <i class="bi bi-x-lg"></i>
    </button>

    <!-- Brand / Logo -->
    <div class="sidebar-brand">
        <div class="brand-icon">
            <i class="bi bi-recycle"></i>
        </div>
        <div class="brand-text">
            <h5>Bank Sampah</h5>
            <small><?php echo ucfirst($role); ?></small>
        </div>
    </div>

    <!-- User Info -->
    <div class="sidebar-user">
        <div class="user-avatar">
            <i class="bi bi-person-fill"></i>
        </div>
        <div class="user-info">
            <div class="user-name"><?php echo isset($_SESSION['nama']) ? htmlspecialchars($_SESSION['nama']) : 'Pengguna'; ?></div>
            <div class="user-role"><?php echo ucfirst($role); ?></div>
        </div>
    </div>

    <!-- Navigation -->
    <ul class="nav flex-column mt-1">
        <!-- Dashboard -->
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php" onclick="closeSidebarOnMobile()">
                <i class="bi bi-house"></i> Dashboard
            </a>
        </li>

        <!-- MASTER DATA - Admin Only -->
        <?php if ($role == 'admin'): ?>
        <div class="sidebar-section-label">Master Data</div>
        <li class="nav-item">
            <a class="nav-link <?php echo in_array($current_page, ['nasabah.php','sampah.php','harga.php','petugas.php']) ? '' : ''; ?>"
               href="#masterSubmenu" data-bs-toggle="collapse"
               aria-expanded="<?php echo in_array($current_page, ['nasabah.php','sampah.php','harga.php','petugas.php']) ? 'true' : 'true'; ?>">
                <i class="bi bi-database"></i> Master Data
                <i class="bi bi-chevron-down chevron"></i>
            </a>
            <ul class="nav flex-column collapse show submenu" id="masterSubmenu">
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'nasabah.php' ? 'active' : ''; ?>" href="nasabah.php" onclick="closeSidebarOnMobile()">
                        <i class="bi bi-people"></i> Data Nasabah
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'sampah.php' ? 'active' : ''; ?>" href="sampah.php" onclick="closeSidebarOnMobile()">
                        <i class="bi bi-recycle"></i> Data Sampah
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'harga.php' ? 'active' : ''; ?>" href="harga.php" onclick="closeSidebarOnMobile()">
                        <i class="bi bi-currency-dollar"></i> Data Harga
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'petugas.php' ? 'active' : ''; ?>" href="petugas.php" onclick="closeSidebarOnMobile()">
                        <i class="bi bi-person-badge"></i> Data Petugas
                    </a>
                </li>
            </ul>
        </li>
        <?php endif; ?>

        <!-- SETOR SAMPAH - Admin & Petugas -->
        <?php if ($role == 'admin' || $role == 'petugas'): ?>
        <div class="sidebar-section-label">Setor Sampah</div>
        <li class="nav-item">
            <a class="nav-link" href="#setorSubmenu" data-bs-toggle="collapse"
               aria-expanded="<?php echo in_array($current_page, ['setor.php', 'penjualan_sampah.php']) ? 'true' : 'true'; ?>">
                <i class="bi bi-arrow-left-right"></i> Setor Sampah
                <i class="bi bi-chevron-down chevron"></i>
            </a>
            <ul class="nav flex-column collapse show submenu" id="setorSubmenu">
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'setor.php' ? 'active' : ''; ?>" href="setor.php" onclick="closeSidebarOnMobile()">
                        <i class="bi bi-box-arrow-in-right text-success"></i> Nasabah → Bank
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'penjualan_sampah.php' ? 'active' : ''; ?>" href="penjualan_sampah.php" onclick="closeSidebarOnMobile()">
                        <i class="bi bi-box-arrow-right text-warning"></i> Bank → Pengepul
                    </a>
                </li>
            </ul>
        </li>
        <?php endif; ?>

        <!-- TRANSAKSI - Admin & Petugas -->
        <?php if ($role == 'admin' || $role == 'petugas'): ?>
        <div class="sidebar-section-label">Transaksi</div>
        <li class="nav-item">
            <a class="nav-link" href="#transaksiSubmenu" data-bs-toggle="collapse"
               aria-expanded="<?php echo in_array($current_page, ['penarikan.php', 'riwayat.php']) ? 'true' : 'true'; ?>">
                <i class="bi bi-cash"></i> Transaksi
                <i class="bi bi-chevron-down chevron"></i>
            </a>
            <ul class="nav flex-column collapse show submenu" id="transaksiSubmenu">
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'penarikan.php' ? 'active' : ''; ?>" href="penarikan.php" onclick="closeSidebarOnMobile()">
                        <i class="bi bi-cash"></i> Penarikan
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'riwayat.php' ? 'active' : ''; ?>" href="riwayat.php" onclick="closeSidebarOnMobile()">
                        <i class="bi bi-clock-history"></i> Riwayat
                    </a>
                </li>
            </ul>
        </li>
        <?php endif; ?>

        <!-- KEUANGAN - Admin Only -->
        <?php if ($role == 'admin'): ?>
        <div class="sidebar-section-label">Keuangan</div>
        <li class="nav-item">
            <a class="nav-link" href="#keuanganSubmenu" data-bs-toggle="collapse"
               aria-expanded="<?php echo in_array($current_page, ['buku_kas.php', 'pengeluaran.php', 'saldo_nasabah.php', 'pendapatan.php']) ? 'true' : 'true'; ?>">
                <i class="bi bi-wallet2"></i> Keuangan
                <i class="bi bi-chevron-down chevron"></i>
            </a>
            <ul class="nav flex-column collapse show submenu" id="keuanganSubmenu">
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'buku_kas.php' ? 'active' : ''; ?>" href="buku_kas.php" onclick="closeSidebarOnMobile()">
                        <i class="bi bi-book"></i> Buku Kas
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'pengeluaran.php' ? 'active' : ''; ?>" href="pengeluaran.php" onclick="closeSidebarOnMobile()">
                        <i class="bi bi-arrow-down-circle text-danger"></i> Pengeluaran
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'saldo_nasabah.php' ? 'active' : ''; ?>" href="saldo_nasabah.php" onclick="closeSidebarOnMobile()">
                        <i class="bi bi-wallet text-success"></i> Saldo Kas Nasabah
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'pendapatan.php' ? 'active' : ''; ?>" href="pendapatan.php" onclick="closeSidebarOnMobile()">
                        <i class="bi bi-arrow-up-circle text-success"></i> Pendapatan
                    </a>
                </li>
            </ul>
        </li>
        <?php endif; ?>

        <!-- LAPORAN - Semua Role -->
        <div class="sidebar-section-label">Pelaporan</div>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_page == 'laporan.php' ? 'active' : ''; ?>" href="#laporanSubmenu" data-bs-toggle="collapse"
               aria-expanded="<?php echo $current_page == 'laporan.php' ? 'true' : 'true'; ?>">
                <i class="bi bi-file-earmark-pdf"></i> Laporan
                <i class="bi bi-chevron-down chevron"></i>
            </a>
            <ul class="nav flex-column collapse show submenu" id="laporanSubmenu">
                <li class="nav-item">
                    <a class="nav-link <?php echo (strpos($current_query, 'jenis=setoran') !== false || $current_query == '') ? 'active' : ''; ?>" href="laporan.php?jenis=setoran" onclick="closeSidebarOnMobile()">
                        <i class="bi bi-box-arrow-in-right text-success"></i> Setoran Sampah
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo strpos($current_query, 'jenis=penjualan') !== false ? 'active' : ''; ?>" href="laporan.php?jenis=penjualan" onclick="closeSidebarOnMobile()">
                        <i class="bi bi-box-arrow-right text-warning"></i> Penjualan Sampah
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo strpos($current_query, 'jenis=kas') !== false ? 'active' : ''; ?>" href="laporan.php?jenis=kas" onclick="closeSidebarOnMobile()">
                        <i class="bi bi-book text-info"></i> Buku Kas
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo strpos($current_query, 'jenis=keuangan') !== false ? 'active' : ''; ?>" href="laporan.php?jenis=keuangan" onclick="closeSidebarOnMobile()">
                        <i class="bi bi-graph-up text-primary"></i> Keuangan Bulanan
                    </a>
                </li>
            </ul>
        </li>
    </ul>

    <!-- Logout -->
    <div class="sidebar-logout">
        <a class="nav-link" href="../logout.php">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </div>
</nav>

<!-- JavaScript Hamburger / Sidebar Toggle -->
<script>
function openSidebar() {
    const sidebar = document.getElementById('mainSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    sidebar.classList.add('open');
    overlay.classList.add('show');
    document.body.classList.add('sidebar-open');
}

function closeSidebar() {
    const sidebar = document.getElementById('mainSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    sidebar.classList.remove('open');
    overlay.classList.remove('show');
    document.body.classList.remove('sidebar-open');
}

function closeSidebarOnMobile() {
    if (window.innerWidth < 992) {
        closeSidebar();
    }
}

// Tutup sidebar jika resize ke desktop
window.addEventListener('resize', function() {
    if (window.innerWidth >= 992) {
        const sidebar = document.getElementById('mainSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
        document.body.classList.remove('sidebar-open');
    }
});

// Tutup sidebar dengan tombol ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeSidebar();
    }
});
</script>