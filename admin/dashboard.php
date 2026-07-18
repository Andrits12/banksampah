<?php
// admin/dashboard.php - LENGKAP DENGAN SEMUA GRAFIK
require_once '../config/database.php';
checkAccess(['admin', 'petugas', 'kepala_desa']);

// ============================================================
// STATISTIK BULANAN
// ============================================================
$bulan_ini = date('m');
$tahun_ini = date('Y');
$bulan_lalu = date('m', strtotime('-1 month'));

// Total Saldo Kas Bulanan
$stmt = $pdo->prepare("SELECT saldo FROM buku_kas ORDER BY id_kas DESC LIMIT 1");
$stmt->execute();
$saldo_kas = $stmt->fetch();
$total_saldo_kas = $saldo_kas ? $saldo_kas['saldo'] : 0;

// Total Pendapatan Bulanan
$stmt = $pdo->prepare("SELECT COALESCE(SUM(jumlah), 0) as total FROM buku_kas 
                       WHERE MONTH(tanggal) = ? AND YEAR(tanggal) = ? AND jenis = 'masuk'");
$stmt->execute([$bulan_ini, $tahun_ini]);
$pendapatan_bulanan = $stmt->fetch()['total'];

// Total Pengeluaran Bulanan
$stmt = $pdo->prepare("SELECT COALESCE(SUM(jumlah), 0) as total FROM buku_kas 
                       WHERE MONTH(tanggal) = ? AND YEAR(tanggal) = ? AND jenis = 'keluar'");
$stmt->execute([$bulan_ini, $tahun_ini]);
$pengeluaran_bulanan = $stmt->fetch()['total'];

// Total Penjualan Bulanan
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_harga), 0) as total FROM penjualan_sampah 
                       WHERE MONTH(tanggal_penjualan) = ? AND YEAR(tanggal_penjualan) = ?");
$stmt->execute([$bulan_ini, $tahun_ini]);
$penjualan_bulanan = $stmt->fetch()['total'];

// ============================================================
// DATA UNTUK GRAFIK
// ============================================================
$label_bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

// Data Pendapatan per Bulan
$data_pendapatan = [];
for ($i = 1; $i <= 12; $i++) {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(jumlah), 0) as total FROM buku_kas 
                           WHERE MONTH(tanggal) = ? AND YEAR(tanggal) = ? AND jenis = 'masuk'");
    $stmt->execute([$i, $tahun_ini]);
    $data_pendapatan[] = $stmt->fetch()['total'];
}

// Data Pengeluaran per Bulan
$data_pengeluaran = [];
for ($i = 1; $i <= 12; $i++) {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(jumlah), 0) as total FROM buku_kas 
                           WHERE MONTH(tanggal) = ? AND YEAR(tanggal) = ? AND jenis = 'keluar'");
    $stmt->execute([$i, $tahun_ini]);
    $data_pengeluaran[] = $stmt->fetch()['total'];
}

// Data Penjualan per Bulan
$data_penjualan = [];
for ($i = 1; $i <= 12; $i++) {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_harga), 0) as total FROM penjualan_sampah 
                           WHERE MONTH(tanggal_penjualan) = ? AND YEAR(tanggal_penjualan) = ?");
    $stmt->execute([$i, $tahun_ini]);
    $data_penjualan[] = $stmt->fetch()['total'];
}

// Data Sampah per Bulan
$data_sampah = [];
for ($i = 1; $i <= 12; $i++) {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_berat), 0) as total FROM transaksi_setor 
                           WHERE MONTH(tanggal_transaksi) = ? AND YEAR(tanggal_transaksi) = ?");
    $stmt->execute([$i, $tahun_ini]);
    $data_sampah[] = $stmt->fetch()['total'];
}

// Data Jenis Sampah Terbanyak
$queryJenis = "SELECT s.nama_sampah, COALESCE(SUM(ds.berat), 0) as total 
               FROM detail_setor ds 
               JOIN sampah s ON ds.id_sampah = s.id_sampah 
               GROUP BY s.id_sampah 
               ORDER BY total DESC 
               LIMIT 5";
$jenisTerbanyak = $pdo->query($queryJenis)->fetchAll();

// Top Nasabah
$topNasabah = $pdo->query("
    SELECT n.nama, COALESCE(SUM(ts.total_harga), 0) as total 
    FROM transaksi_setor ts 
    JOIN nasabah n ON ts.id_nasabah = n.id_nasabah 
    GROUP BY n.id_nasabah 
    ORDER BY total DESC 
    LIMIT 5
")->fetchAll();

// Transaksi Terbaru
$transaksiTerbaru = $pdo->query("
    SELECT ts.*, n.nama as nasabah, p.nama as petugas 
    FROM transaksi_setor ts 
    JOIN nasabah n ON ts.id_nasabah = n.id_nasabah 
    JOIN petugas p ON ts.id_petugas = p.id_petugas 
    ORDER BY ts.tanggal_transaksi DESC 
    LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Bank Sampah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .sidebar {
            min-height: 100vh;
            background: #2d3436;
        }
        .sidebar .nav-link {
            color: #dfe6e9;
            padding: 10px 20px;
            border-radius: 5px;
            margin: 2px 0;
        }
        .sidebar .nav-link:hover {
            background: #34495e;
            color: white;
        }
        .sidebar .nav-link.active {
            background: #00b894;
            color: white;
        }
        .sidebar .nav-link i {
            margin-right: 10px;
        }
        .sidebar .nav .nav .nav-link {
            padding-left: 40px;
            font-size: 14px;
        }
        .stat-card {
            border-radius: 10px;
            padding: 20px;
            color: white;
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-card .number {
            font-size: 28px;
            font-weight: bold;
        }
        .stat-card .label {
            font-size: 14px;
            opacity: 0.9;
        }
        .stat-card i {
            font-size: 36px;
            opacity: 0.5;
        }
        .chart-card {
            border-radius: 10px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            border: none;
        }
        .chart-card .card-header {
            background: #f8f9fa;
            border-bottom: 2px solid #e9ecef;
            padding: 15px 20px;
            border-radius: 10px 10px 0 0;
        }
        .chart-card .card-header h5 {
            margin: 0;
            font-weight: 600;
        }
        .chart-card .card-body {
            padding: 20px;
        }
        .chart-container {
            position: relative;
            height: 300px;
        }
        .bg-pendapatan { background: linear-gradient(135deg, #00b894 0%, #00cec9 100%); }
        .bg-pengeluaran { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .bg-penjualan { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .bg-saldo { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .bg-nasabah { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
        .bg-transaksi { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Dashboard</h1>
                    <div>
                        <span class="badge bg-success"><?= $_SESSION['role'] ?></span>
                        <span class="badge bg-primary"><?= $_SESSION['nama'] ?></span>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <div class="stat-card bg-saldo">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="label">Saldo Kas Bulanan</div>
                                    <div class="number">Rp <?= number_format($total_saldo_kas, 0, ',', '.') ?></div>
                                    <small><?= date('F Y') ?></small>
                                </div>
                                <i class="bi bi-wallet2"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card bg-pendapatan">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="label">Pendapatan Bulanan</div>
                                    <div class="number">Rp <?= number_format($pendapatan_bulanan, 0, ',', '.') ?></div>
                                    <small><?= date('F Y') ?></small>
                                </div>
                                <i class="bi bi-arrow-up-circle"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card bg-pengeluaran">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="label">Pengeluaran Bulanan</div>
                                    <div class="number">Rp <?= number_format($pengeluaran_bulanan, 0, ',', '.') ?></div>
                                    <small><?= date('F Y') ?></small>
                                </div>
                                <i class="bi bi-arrow-down-circle"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card bg-penjualan">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="label">Penjualan Bulanan</div>
                                    <div class="number">Rp <?= number_format($penjualan_bulanan, 0, ',', '.') ?></div>
                                    <small><?= date('F Y') ?></small>
                                </div>
                                <i class="bi bi-box-arrow-right"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 1: Grafik Pendapatan & Pengeluaran -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card chart-card">
                            <div class="card-header">
                                <h5><i class="bi bi-graph-up-arrow text-success"></i> Grafik Pendapatan <?= date('Y') ?></h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="pendapatanChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card chart-card">
                            <div class="card-header">
                                <h5><i class="bi bi-graph-down-arrow text-danger"></i> Grafik Pengeluaran <?= date('Y') ?></h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="pengeluaranChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 2: Grafik Penjualan & Sampah per Bulan -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card chart-card">
                            <div class="card-header">
                                <h5><i class="bi bi-box-arrow-right text-primary"></i> Grafik Penjualan <?= date('Y') ?></h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="penjualanChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card chart-card">
                            <div class="card-header">
                                <h5><i class="bi bi-bar-chart text-warning"></i> Grafik Sampah per Bulan</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="sampahChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 3: Jenis Sampah & Top Nasabah -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card chart-card">
                            <div class="card-header">
                                <h5><i class="bi bi-pie-chart text-info"></i> Jenis Sampah Terbanyak</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="jenisSampahChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card chart-card">
                            <div class="card-header">
                                <h5><i class="bi bi-award text-warning"></i> Top 5 Nasabah</h5>
                            </div>
                            <div class="card-body">
                                <?php if (count($topNasabah) > 0): ?>
                                <div class="list-group">
                                    <?php foreach ($topNasabah as $index => $tn): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <span class="badge bg-primary me-2">#<?= $index + 1 ?></span>
                                            <?= $tn['nama'] ?>
                                        </div>
                                        <span class="badge bg-success">Rp <?= number_format($tn['total'], 0, ',', '.') ?></span>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php else: ?>
                                <p class="text-muted text-center">Belum ada data</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Transaksi Terbaru -->
                <div class="card chart-card">
                    <div class="card-header">
                        <h5><i class="bi bi-clock-history"></i> Transaksi Terbaru</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>No. Transaksi</th>
                                        <th>Tanggal</th>
                                        <th>Nasabah</th>
                                        <th>Berat</th>
                                        <th>Total</th>
                                        <th>Petugas</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($transaksiTerbaru as $t): ?>
                                    <tr>
                                        <td><span class="badge bg-secondary"><?= $t['no_transaksi'] ?></span></td>
                                        <td><?= date('d/m/Y H:i', strtotime($t['tanggal_transaksi'])) ?></td>
                                        <td><?= $t['nasabah'] ?></td>
                                        <td><?= number_format($t['total_berat'], 2) ?> kg</td>
                                        <td class="text-success">Rp <?= number_format($t['total_harga'], 0, ',', '.') ?></td>
                                        <td><?= $t['petugas'] ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // ============================================
        // 1. GRAFIK PENDAPATAN
        // ============================================
        new Chart(document.getElementById('pendapatanChart'), {
            type: 'line',
            data: {
                labels: <?= json_encode($label_bulan) ?>,
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: <?= json_encode($data_pendapatan) ?>,
                    backgroundColor: 'rgba(0, 184, 148, 0.2)',
                    borderColor: 'rgba(0, 184, 148, 1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: 'rgba(0, 184, 148, 1)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { callback: function(v) { return 'Rp ' + v.toLocaleString('id-ID'); } }
                    }
                }
            }
        });

        // ============================================
        // 2. GRAFIK PENGELUARAN
        // ============================================
        new Chart(document.getElementById('pengeluaranChart'), {
            type: 'line',
            data: {
                labels: <?= json_encode($label_bulan) ?>,
                datasets: [{
                    label: 'Pengeluaran (Rp)',
                    data: <?= json_encode($data_pengeluaran) ?>,
                    backgroundColor: 'rgba(245, 87, 108, 0.2)',
                    borderColor: 'rgba(245, 87, 108, 1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: 'rgba(245, 87, 108, 1)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { callback: function(v) { return 'Rp ' + v.toLocaleString('id-ID'); } }
                    }
                }
            }
        });

        // ============================================
        // 3. GRAFIK PENJUALAN
        // ============================================
        new Chart(document.getElementById('penjualanChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode($label_bulan) ?>,
                datasets: [{
                    label: 'Penjualan (Rp)',
                    data: <?= json_encode($data_penjualan) ?>,
                    backgroundColor: 'rgba(79, 172, 254, 0.7)',
                    borderColor: 'rgba(79, 172, 254, 1)',
                    borderWidth: 2,
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { callback: function(v) { return 'Rp ' + v.toLocaleString('id-ID'); } }
                    }
                }
            }
        });

        // ============================================
        // 4. GRAFIK SAMPAH PER BULAN
        // ============================================
        new Chart(document.getElementById('sampahChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode($label_bulan) ?>,
                datasets: [{
                    label: 'Berat Sampah (kg)',
                    data: <?= json_encode($data_sampah) ?>,
                    backgroundColor: 'rgba(54, 162, 235, 0.5)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 2,
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { callback: function(v) { return v + ' kg'; } }
                    }
                }
            }
        });

        // ============================================
        // 5. GRAFIK JENIS SAMPAH TERBANYAK
        // ============================================
        const jenisData = <?= json_encode($jenisTerbanyak) ?>;
        new Chart(document.getElementById('jenisSampahChart'), {
            type: 'pie',
            data: {
                labels: jenisData.map(j => j.nama_sampah),
                datasets: [{
                    data: jenisData.map(j => j.total),
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.8)',
                        'rgba(54, 162, 235, 0.8)',
                        'rgba(255, 206, 86, 0.8)',
                        'rgba(75, 192, 192, 0.8)',
                        'rgba(153, 102, 255, 0.8)'
                    ],
                    borderColor: '#fff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { usePointStyle: true, padding: 15 }
                    }
                }
            }
        });
    </script>
</body>
</html>