<?php
require_once '../config/database.php';
checkRole('kepala_desa');

// Statistik
$totalNasabah = $pdo->query("SELECT COUNT(*) FROM nasabah")->fetchColumn();
$totalSampah = $pdo->query("SELECT SUM(total_berat) FROM transaksi_setor")->fetchColumn();
$totalNilai = $pdo->query("SELECT SUM(total_harga) FROM transaksi_setor")->fetchColumn();
$nasabahAktif = $pdo->query("SELECT COUNT(*) FROM nasabah WHERE status='aktif'")->fetchColumn();

// Jenis sampah terbanyak
$queryJenis = "SELECT s.nama_sampah, SUM(ds.berat) as total 
               FROM detail_setor ds 
               JOIN sampah s ON ds.id_sampah = s.id_sampah 
               GROUP BY s.id_sampah 
               ORDER BY total DESC 
               LIMIT 5";
$jenisTerbanyak = $pdo->query($queryJenis)->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kepala Desa - Bank Sampah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-info">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">Bank Sampah - Kepala Desa</a>
            <div class="ms-auto">
                <span class="text-white me-3"><?= $_SESSION['nama'] ?></span>
                <a href="../logout.php" class="btn btn-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2>Dashboard Monitoring</h2>
        <hr>

        <!-- Statistics -->
        <div class="row">
            <div class="col-md-3">
                <div class="card text-white bg-primary">
                    <div class="card-body">
                        <h6>Total Nasabah</h6>
                        <h3><?= $totalNasabah ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-success">
                    <div class="card-body">
                        <h6>Nasabah Aktif</h6>
                        <h3><?= $nasabahAktif ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-warning">
                    <div class="card-body">
                        <h6>Total Sampah</h6>
                        <h3><?= number_format($totalSampah, 2) ?> kg</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-danger">
                    <div class="card-body">
                        <h6>Total Pendapatan</h6>
                        <h3>Rp <?= number_format($totalNilai, 0, ',', '.') ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Grafik Sampah per Bulan</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="sampahBulanChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Jenis Sampah Terbanyak</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="jenisTerbanyakChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Pendapatan per Bulan</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="pendapatanChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Nasabah Aktif Teratas</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $topNasabah = $pdo->query("
                            SELECT n.nama, SUM(ts.total_harga) as total 
                            FROM transaksi_setor ts 
                            JOIN nasabah n ON ts.id_nasabah = n.id_nasabah 
                            GROUP BY n.id_nasabah 
                            ORDER BY total DESC 
                            LIMIT 5
                        ")->fetchAll();
                        ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nasabah</th>
                                    <th>Total Setor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topNasabah as $tn): ?>
                                    <tr>
                                        <td><?= $tn['nama'] ?></td>
                                        <td>Rp <?= number_format($tn['total'], 0, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tombol Laporan -->
        <div class="card mt-4">
            <div class="card-body text-center">
                <h5>Laporan Bank Sampah</h5>
                <a href="laporan.php" class="btn btn-primary">
                    <i class="bi bi-file-earmark-pdf"></i> Lihat Laporan
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Data dari PHP untuk chart
        const dataSampahBulan = <?php
            $bulan = [];
            for ($i = 1; $i <= 12; $i++) {
                $stmt = $pdo->prepare("SELECT SUM(total_berat) as total FROM transaksi_setor WHERE MONTH(tanggal_transaksi) = ? AND YEAR(tanggal_transaksi) = YEAR(CURDATE())");
                $stmt->execute([$i]);
                $res = $stmt->fetch();
                $bulan[] = ($res && $res['total']) ? $res['total'] : 0;
            }
            echo json_encode($bulan);
        ?>;

        // Chart Sampah per Bulan
        const ctx1 = document.getElementById('sampahBulanChart').getContext('2d');
        new Chart(ctx1, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                datasets: [{
                    label: 'Berat Sampah (kg)',
                    data: dataSampahBulan,
                    backgroundColor: 'rgba(54, 162, 235, 0.5)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Chart Jenis Sampah Terbanyak
        const jenisData = <?php
            $data = [];
            foreach ($jenisTerbanyak as $j) {
                $data[] = [
                    'nama' => $j['nama_sampah'],
                    'total' => $j['total']
                ];
            }
            echo json_encode($data);
        ?>;

        const ctx2 = document.getElementById('jenisTerbanyakChart').getContext('2d');
        new Chart(ctx2, {
            type: 'pie',
            data: {
                labels: jenisData.map(j => j.nama),
                datasets: [{
                    data: jenisData.map(j => j.total),
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.8)',
                        'rgba(54, 162, 235, 0.8)',
                        'rgba(255, 206, 86, 0.8)',
                        'rgba(75, 192, 192, 0.8)',
                        'rgba(153, 102, 255, 0.8)'
                    ]
                }]
            }
        });

        // Chart Pendapatan
        const dataPendapatan = <?php
            $pendapatan = [];
            for ($i = 1; $i <= 12; $i++) {
                $stmt = $pdo->prepare("SELECT SUM(total_harga) as total FROM transaksi_setor WHERE MONTH(tanggal_transaksi) = ? AND YEAR(tanggal_transaksi) = YEAR(CURDATE())");
                $stmt->execute([$i]);
                $res = $stmt->fetch();
                $pendapatan[] = ($res && $res['total']) ? $res['total'] : 0;
            }
            echo json_encode($pendapatan);
        ?>;

        const ctx3 = document.getElementById('pendapatanChart').getContext('2d');
        new Chart(ctx3, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: dataPendapatan,
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 2,
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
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
    </script>
</body>
</html>