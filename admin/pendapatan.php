<?php
// admin/pendapatan.php
require_once '../config/database.php';
checkRole('admin');

// Ambil data pendapatan per bulan
$pendapatan_bulanan = [];
$label_bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

for ($i = 1; $i <= 12; $i++) {
    // Pendapatan dari setoran
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_harga), 0) as total FROM transaksi_setor 
                          WHERE MONTH(tanggal_transaksi) = ? AND YEAR(tanggal_transaksi) = YEAR(CURDATE())");
    $stmt->execute([$i]);
    $setoran = $stmt->fetch()['total'];
    
    // Pendapatan dari penjualan
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_harga), 0) as total FROM penjualan_sampah 
                          WHERE MONTH(tanggal_penjualan) = ? AND YEAR(tanggal_penjualan) = YEAR(CURDATE())");
    $stmt->execute([$i]);
    $penjualan = $stmt->fetch()['total'];
    
    $pendapatan_bulanan[$i] = [
        'setoran' => $setoran,
        'penjualan' => $penjualan,
        'total' => $setoran + $penjualan
    ];
}

// Total pendapatan tahun ini
$total_setoran_tahun = array_sum(array_column($pendapatan_bulanan, 'setoran'));
$total_penjualan_tahun = array_sum(array_column($pendapatan_bulanan, 'penjualan'));
$total_pendapatan_tahun = $total_setoran_tahun + $total_penjualan_tahun;

// Data grafik
$data_setoran = array_column($pendapatan_bulanan, 'setoran');
$data_penjualan = array_column($pendapatan_bulanan, 'penjualan');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendapatan - Bank Sampah</title>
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
        }
        .stat-card .number {
            font-size: 28px;
            font-weight: bold;
        }
        .chart-card {
            border-radius: 10px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        .chart-card .card-header {
            background: #f8f9fa;
            border-bottom: 2px solid #e9ecef;
        }
        .chart-container {
            position: relative;
            height: 350px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2"><i class="bi bi-arrow-up-circle text-success"></i> Pendapatan</h1>
                </div>

                <!-- Statistik -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="stat-card" style="background: linear-gradient(135deg, #00b894 0%, #00cec9 100%);">
                            <small>Total Pendapatan</small>
                            <div class="number">Rp <?= number_format($total_pendapatan_tahun, 0, ',', '.') ?></div>
                            <small>Tahun <?= date('Y') ?></small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                            <small>Pendapatan Setoran</small>
                            <div class="number">Rp <?= number_format($total_setoran_tahun, 0, ',', '.') ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                            <small>Pendapatan Penjualan</small>
                            <div class="number">Rp <?= number_format($total_penjualan_tahun, 0, ',', '.') ?></div>
                        </div>
                    </div>
                </div>

                <!-- Grafik -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="card chart-card">
                            <div class="card-header">
                                <h5><i class="bi bi-graph-up-arrow text-success"></i> Grafik Pendapatan Tahun <?= date('Y') ?></h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="pendapatanChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card chart-card">
                            <div class="card-header">
                                <h5><i class="bi bi-pie-chart text-info"></i> Komposisi Pendapatan</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="komposisiChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Detail Bulanan -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-table"></i> Detail Pendapatan Bulanan</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Bulan</th>
                                        <th>Pendapatan Setoran</th>
                                        <th>Pendapatan Penjualan</th>
                                        <th>Total Pendapatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pendapatan_bulanan as $bulan => $data): ?>
                                    <tr>
                                        <td><strong><?= $label_bulan[$bulan-1] ?></strong></td>
                                        <td>Rp <?= number_format($data['setoran'], 0, ',', '.') ?></td>
                                        <td>Rp <?= number_format($data['penjualan'], 0, ',', '.') ?></td>
                                        <td class="text-success">
                                            <strong>Rp <?= number_format($data['total'], 0, ',', '.') ?></strong>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-success">
                                        <th><strong>TOTAL</strong></th>
                                        <th><strong>Rp <?= number_format($total_setoran_tahun, 0, ',', '.') ?></strong></th>
                                        <th><strong>Rp <?= number_format($total_penjualan_tahun, 0, ',', '.') ?></strong></th>
                                        <th><strong>Rp <?= number_format($total_pendapatan_tahun, 0, ',', '.') ?></strong></th>
                                    </tr>
                                </tfoot>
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
        // Grafik Pendapatan
        const ctx1 = document.getElementById('pendapatanChart').getContext('2d');
        new Chart(ctx1, {
            type: 'bar',
            data: {
                labels: <?= json_encode($label_bulan) ?>,
                datasets: [
                    {
                        label: 'Setoran Sampah',
                        data: <?= json_encode($data_setoran) ?>,
                        backgroundColor: 'rgba(0, 184, 148, 0.7)',
                        borderColor: 'rgba(0, 184, 148, 1)',
                        borderWidth: 1
                    },
                    {
                        label: 'Penjualan Sampah',
                        data: <?= json_encode($data_penjualan) ?>,
                        backgroundColor: 'rgba(79, 172, 254, 0.7)',
                        borderColor: 'rgba(79, 172, 254, 1)',
                        borderWidth: 1
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 20
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + value.toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });

        // Komposisi Pendapatan
        const ctx2 = document.getElementById('komposisiChart').getContext('2d');
        new Chart(ctx2, {
            type: 'pie',
            data: {
                labels: ['Setoran Sampah', 'Penjualan Sampah'],
                datasets: [{
                    data: [
                        <?= $total_setoran_tahun ?>,
                        <?= $total_penjualan_tahun ?>
                    ],
                    backgroundColor: [
                        'rgba(0, 184, 148, 0.8)',
                        'rgba(79, 172, 254, 0.8)'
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
                        labels: {
                            usePointStyle: true,
                            padding: 15,
                            font: {
                                size: 12
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>