<?php
// admin/riwayat.php
require_once '../config/database.php';
checkRole('admin');

// Filter
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');
$jenis = isset($_GET['jenis']) ? $_GET['jenis'] : 'semua';

// Query riwayat transaksi
$query = "SELECT 
            'setor' as jenis,
            ts.no_transaksi as no_transaksi,
            ts.tanggal_transaksi as tanggal,
            n.nama as nasabah,
            p.nama as petugas,
            ts.total_berat as berat,
            ts.total_harga as nominal,
            '-' as keterangan
          FROM transaksi_setor ts
          JOIN nasabah n ON ts.id_nasabah = n.id_nasabah
          JOIN petugas p ON ts.id_petugas = p.id_petugas
          WHERE DATE(ts.tanggal_transaksi) BETWEEN ? AND ?
          
          UNION ALL
          
          SELECT 
            'penarikan' as jenis,
            pn.no_penarikan as no_transaksi,
            pn.tanggal_penarikan as tanggal,
            n.nama as nasabah,
            pg.nama as petugas,
            '0' as berat,
            pn.jumlah as nominal,
            pn.keterangan
          FROM penarikan pn
          JOIN nasabah n ON pn.id_nasabah = n.id_nasabah
          JOIN petugas pg ON pn.id_petugas = pg.id_petugas
          WHERE DATE(pn.tanggal_penarikan) BETWEEN ? AND ?
          
          ORDER BY tanggal DESC";

$params = [$tanggal_awal, $tanggal_akhir, $tanggal_awal, $tanggal_akhir];
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$riwayat = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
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
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'sidebar.php'; ?>

            <!-- Main Content -->
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Riwayat Transaksi</h1>
                </div>

                <!-- Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Tanggal Awal</label>
                                <input type="date" class="form-control" name="tanggal_awal" value="<?= $tanggal_awal ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Tanggal Akhir</label>
                                <input type="date" class="form-control" name="tanggal_akhir" value="<?= $tanggal_akhir ?>">
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-funnel"></i> Filter
                                </button>
                                <a href="riwayat.php" class="btn btn-secondary ms-2">
                                    <i class="bi bi-arrow-counterclockwise"></i> Reset
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Table -->
                <div class="card">
                    <div class="card-body">
                        <table id="riwayatTable" class="table table-striped">
                            <thead>
                                <tr>
                                    <th>No. Transaksi</th>
                                    <th>Tanggal</th>
                                    <th>Nasabah</th>
                                    <th>Petugas</th>
                                    <th>Jenis</th>
                                    <th>Berat (kg)</th>
                                    <th>Nominal</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($riwayat as $r): ?>
                                    <tr>
                                        <td><?= $r['no_transaksi'] ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($r['tanggal'])) ?></td>
                                        <td><?= $r['nasabah'] ?></td>
                                        <td><?= $r['petugas'] ?></td>
                                        <td>
                                            <span class="badge bg-<?= $r['jenis'] == 'setor' ? 'success' : 'warning' ?>">
                                                <?= ucfirst($r['jenis']) ?>
                                            </span>
                                        </td>
                                        <td><?= $r['jenis'] == 'setor' ? number_format($r['berat'], 2) : '-' ?></td>
                                        <td>Rp <?= number_format($r['nominal'], 0, ',', '.') ?></td>
                                        <td><?= $r['keterangan'] ?: '-' ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#riwayatTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json'
                },
                order: [[1, 'desc']]
            });
        });
    </script>
</body>
</html>