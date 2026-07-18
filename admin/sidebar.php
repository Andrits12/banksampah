<?php
// admin/sidebar.php - VERSI SEDERHANA
$current_page = basename($_SERVER['PHP_SELF']);
$current_query = $_SERVER['QUERY_STRING'];
$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
echo "<!-- DEBUG: Role = " . ($_SESSION['role'] ?? 'TIDAK ADA SESSION') . " -->";
echo "<!-- DEBUG: File = " . basename($_SERVER['PHP_SELF']) . " -->";

// Debug - untuk cek apakah role terbaca
// echo "<!-- Role: " . $role . " -->";
?>
<nav class="col-md-2 d-md-block sidebar p-0">
    <div class="position-sticky">
        <div class="p-3 text-white">
            <h5><i class="bi bi-recycle"></i> Bank Sampah</h5>
            <small><?php echo ucfirst($role); ?></small>
        </div>
        <ul class="nav flex-column">
            <!-- Dashboard -->
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                    <i class="bi bi-house"></i> Dashboard
                </a>
            </li>
            
            <!-- MASTER DATA - Admin Only -->
            <?php if ($role == 'admin'): ?>
            <li class="nav-item">
                <a class="nav-link" href="#masterSubmenu" data-bs-toggle="collapse" aria-expanded="true">
                    <i class="bi bi-database"></i> Master Data <i class="bi bi-chevron-down float-end"></i>
                </a>
                <ul class="nav flex-column collapse show" id="masterSubmenu" style="padding-left: 20px;">
                    <li class="nav-item"><a class="nav-link <?php echo $current_page == 'nasabah.php' ? 'active' : ''; ?>" href="nasabah.php"><i class="bi bi-people"></i> Data Nasabah</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo $current_page == 'sampah.php' ? 'active' : ''; ?>" href="sampah.php"><i class="bi bi-recycle"></i> Data Sampah</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo $current_page == 'harga.php' ? 'active' : ''; ?>" href="harga.php"><i class="bi bi-currency-dollar"></i> Data Harga</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo $current_page == 'petugas.php' ? 'active' : ''; ?>" href="petugas.php"><i class="bi bi-person-badge"></i> Data Petugas</a></li>
                </ul>
            </li>
            <?php endif; ?>
            
            <!-- SETOR SAMPAH - Admin & Petugas -->
            <?php if ($role == 'admin' || $role == 'petugas'): ?>
            <li class="nav-item">
                <a class="nav-link <?php echo in_array($current_page, ['setor_nasabah.php', 'setor_pengepul.php']) ? 'active' : ''; ?>" href="#setorSubmenu" data-bs-toggle="collapse" aria-expanded="true">
                    <i class="bi bi-arrow-left-right"></i> Setor Sampah <i class="bi bi-chevron-down float-end"></i>
                </a>
                <ul class="nav flex-column collapse show" id="setorSubmenu" style="padding-left: 20px;">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page == 'setor_nasabah.php' ? 'active' : ''; ?>" href="setor_nasabah.php">
                            <i class="bi bi-box-arrow-in-right text-success"></i> Nasabah → Bank
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page == 'setor_pengepul.php' ? 'active' : ''; ?>" href="setor_pengepul.php">
                            <i class="bi bi-box-arrow-right text-warning"></i> Bank → Pengepul
                        </a>
                    </li>
                </ul>
            </li>
            <?php endif; ?>
            
            <!-- TRANSAKSI - Admin & Petugas -->
            <?php if ($role == 'admin' || $role == 'petugas'): ?>
            <li class="nav-item">
                <a class="nav-link" href="#transaksiSubmenu" data-bs-toggle="collapse" aria-expanded="true">
                    <i class="bi bi-cash"></i> Transaksi <i class="bi bi-chevron-down float-end"></i>
                </a>
                <ul class="nav flex-column collapse show" id="transaksiSubmenu" style="padding-left: 20px;">
                    <li class="nav-item"><a class="nav-link <?php echo $current_page == 'penarikan.php' ? 'active' : ''; ?>" href="penarikan.php"><i class="bi bi-cash"></i> Penarikan</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo $current_page == 'riwayat.php' ? 'active' : ''; ?>" href="riwayat.php"><i class="bi bi-clock-history"></i> Riwayat</a></li>
                </ul>
            </li>
            <?php endif; ?>
            
            <!-- KEUANGAN - Admin Only -->
            <?php if ($role == 'admin'): ?>
            <li class="nav-item">
                <a class="nav-link" href="#keuanganSubmenu" data-bs-toggle="collapse" aria-expanded="true">
                    <i class="bi bi-wallet2"></i> Keuangan <i class="bi bi-chevron-down float-end"></i>
                </a>
                <ul class="nav flex-column collapse show" id="keuanganSubmenu" style="padding-left: 20px;">
                    <li class="nav-item"><a class="nav-link <?php echo $current_page == 'buku_kas.php' ? 'active' : ''; ?>" href="buku_kas.php"><i class="bi bi-book"></i> Buku Kas</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo $current_page == 'pengeluaran.php' ? 'active' : ''; ?>" href="pengeluaran.php"><i class="bi bi-arrow-down-circle text-danger"></i> Pengeluaran</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo $current_page == 'saldo_nasabah.php' ? 'active' : ''; ?>" href="saldo_nasabah.php"><i class="bi bi-wallet text-success"></i> Saldo Kas Nasabah</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo $current_page == 'pendapatan.php' ? 'active' : ''; ?>" href="pendapatan.php"><i class="bi bi-arrow-up-circle text-success"></i> Pendapatan</a></li>
                </ul>
            </li>
            <?php endif; ?>
            
            <!-- LAPORAN - Semua Role -->
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'laporan.php' ? 'active' : ''; ?>" href="#laporanSubmenu" data-bs-toggle="collapse" aria-expanded="<?php echo $current_page == 'laporan.php' ? 'true' : 'false'; ?>">
                    <i class="bi bi-file-earmark-pdf"></i> Laporan <i class="bi bi-chevron-down float-end"></i>
                </a>
                <ul class="nav flex-column collapse <?php echo $current_page == 'laporan.php' ? 'show' : ''; ?>" id="laporanSubmenu" style="padding-left: 20px;">
                    <li class="nav-item">
                        <a class="nav-link <?php echo (strpos($current_query, 'jenis=setoran') !== false || $current_query == '') ? 'active' : ''; ?>" href="laporan.php?jenis=setoran">
                            <i class="bi bi-box-arrow-in-right text-success"></i> Setoran Sampah
                            <small class="d-block" style="font-size: 9px; color: #999;">Nasabah → Bank</small>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo strpos($current_query, 'jenis=penjualan') !== false ? 'active' : ''; ?>" href="laporan.php?jenis=penjualan">
                            <i class="bi bi-box-arrow-right text-warning"></i> Penjualan Sampah
                            <small class="d-block" style="font-size: 9px; color: #999;">Bank → Pengepul</small>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo strpos($current_query, 'jenis=kas') !== false ? 'active' : ''; ?>" href="laporan.php?jenis=kas">
                            <i class="bi bi-book text-info"></i> Buku Kas
                            <small class="d-block" style="font-size: 9px; color: #999;">Transaksi Keuangan</small>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo strpos($current_query, 'jenis=keuangan') !== false ? 'active' : ''; ?>" href="laporan.php?jenis=keuangan">
                            <i class="bi bi-graph-up text-primary"></i> Keuangan Bulanan
                            <small class="d-block" style="font-size: 9px; color: #999;">Pendapatan & Pengeluaran</small>
                        </a>
                    </li>
                </ul>
            </li>
            
            <!-- Logout -->
            <li class="nav-item mt-3">
                <a class="nav-link text-danger" href="../logout.php">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </li>
        </ul>
    </div>
</nav>