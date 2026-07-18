<?php
// nasabah/dashboard.php
require_once '../config/database.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'nasabah') {
    header('Location: ../login.php');
    exit();
}

$id_nasabah = $_SESSION['user_id'];

// Ambil data profil nasabah
$stmt = $pdo->prepare("SELECT * FROM nasabah WHERE id_nasabah = ?");
$stmt->execute([$id_nasabah]);
$profil = $stmt->fetch();

// Ambil riwayat setoran (hanya milik nasabah ini)
$query_setoran = "SELECT 
                    ts.no_transaksi,
                    ts.tanggal_transaksi,
                    ts.total_berat,
                    ts.total_harga,
                    GROUP_CONCAT(CONCAT(s.nama_sampah, ' (', ds.berat, ' kg)') SEPARATOR '<br>') as detail_sampah
                  FROM transaksi_setor ts
                  JOIN detail_setor ds ON ts.id_transaksi = ds.id_transaksi
                  JOIN sampah s ON ds.id_sampah = s.id_sampah
                  WHERE ts.id_nasabah = ?
                  GROUP BY ts.id_transaksi
                  ORDER BY ts.tanggal_transaksi DESC";
$stmt = $pdo->prepare($query_setoran);
$stmt->execute([$id_nasabah]);
$riwayat_setoran = $stmt->fetchAll();

// Ambil riwayat penarikan
$query_penarikan = "SELECT * FROM penarikan WHERE id_nasabah = ? ORDER BY tanggal_penarikan DESC";
$stmt = $pdo->prepare($query_penarikan);
$stmt->execute([$id_nasabah]);
$riwayat_penarikan = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Warga - Bank Sampah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #00b894 0%, #00cec9 100%); }
        .stat-card {
            border-radius: 15px;
            padding: 25px;
            color: white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .stat-card .label { font-size: 16px; opacity: 0.9; }
        .stat-card .number { font-size: 36px; font-weight: bold; margin-top: 10px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="bi bi-recycle"></i> Bank Sampah - Area Warga</a>
            <div class="d-flex align-items-center">
                <span class="text-white me-3"><i class="bi bi-person-circle"></i> <?= htmlspecialchars($profil['nama']) ?></span>
                <a href="../logout.php" class="btn btn-light btn-sm"><i class="bi bi-box-arrow-right"></i> Keluar</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <!-- Saldo Card -->
        <div class="row justify-content-center mb-4">
            <div class="col-md-6">
                <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="label">Saldo Tabungan Saat Ini</div>
                            <div class="number">Rp <?= number_format($profil['saldo'], 0, ',', '.') ?></div>
                            <div class="mt-2"><small>No. Rekening: <?= htmlspecialchars($profil['no_rekening']) ?></small></div>
                        </div>
                        <i class="bi bi-wallet2" style="font-size: 64px; opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Riwayat Setoran -->
            <div class="col-md-7 mb-4">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-box-arrow-in-right"></i> Riwayat Setoran Sampah</h5>
                    </div>
                    <div class="card-body">
                        <?php if(count($riwayat_setoran) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Detail Sampah</th>
                                        <th>Total Berat</th>
                                        <th>Pendapatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($riwayat_setoran as $r): ?>
                                    <tr>
                                        <td><?= date('d/m/Y H:i', strtotime($r['tanggal_transaksi'])) ?></td>
                                        <td><small><?= $r['detail_sampah'] ?></small></td>
                                        <td><?= number_format($r['total_berat'], 2) ?> kg</td>
                                        <td class="text-success fw-bold">+Rp <?= number_format($r['total_harga'], 0, ',', '.') ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-inbox fs-1"></i>
                            <p class="mt-2">Belum ada transaksi setoran sampah.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Riwayat Penarikan -->
            <div class="col-md-5 mb-4">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="bi bi-cash-stack"></i> Riwayat Penarikan Saldo</h5>
                    </div>
                    <div class="card-body">
                        <?php if(count($riwayat_penarikan) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Jumlah Tarik</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($riwayat_penarikan as $p): ?>
                                    <tr>
                                        <td><?= date('d/m/Y H:i', strtotime($p['tanggal_penarikan'])) ?></td>
                                        <td class="text-danger fw-bold">-Rp <?= number_format($p['jumlah'], 0, ',', '.') ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-wallet fs-1"></i>
                            <p class="mt-2">Belum ada riwayat penarikan saldo.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
