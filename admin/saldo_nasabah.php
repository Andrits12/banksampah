<?php
// admin/saldo_nasabah.php
require_once '../config/database.php';
checkRole('admin');

// Ambil data nasabah
$nasabah = $pdo->query("SELECT * FROM nasabah ORDER BY saldo DESC")->fetchAll();

// Total saldo
$total_saldo = array_sum(array_column($nasabah, 'saldo'));
$total_nasabah_aktif = $pdo->query("SELECT COUNT(*) FROM nasabah WHERE status = 'aktif'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Saldo Kas Nasabah - Bank Sampah</title>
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
        .saldo-positive {
            color: #28a745;
            font-weight: bold;
        }
        .saldo-zero {
            color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2"><i class="bi bi-wallet text-success"></i> Saldo Kas Nasabah</h1>
                </div>

                <!-- Statistik -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="stat-card" style="background: linear-gradient(135deg, #00b894 0%, #00cec9 100%);">
                            <small>Total Saldo Kas Nasabah</small>
                            <div class="number">Rp <?= number_format($total_saldo, 0, ',', '.') ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                            <small>Total Nasabah Aktif</small>
                            <div class="number"><?= $total_nasabah_aktif ?> Orang</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                            <small>Total Nasabah</small>
                            <div class="number"><?= count($nasabah) ?> Orang</div>
                        </div>
                    </div>
                </div>

                <!-- Tabel -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped" id="saldoTable">
                                <thead>
                                    <tr>
                                        <th>No. Rekening</th>
                                        <th>Nama Nasabah</th>
                                        <th>Alamat</th>
                                        <th>No. Telepon</th>
                                        <th>Status</th>
                                        <th>Saldo</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($nasabah as $n): ?>
                                    <tr>
                                        <td><?= $n['no_rekening'] ?></td>
                                        <td><?= $n['nama'] ?></td>
                                        <td><?= $n['alamat'] ?></td>
                                        <td><?= $n['no_telp'] ?></td>
                                        <td>
                                            <span class="badge bg-<?= $n['status'] == 'aktif' ? 'success' : 'danger' ?>">
                                                <?= ucfirst($n['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($n['saldo'] > 0): ?>
                                                <span class="saldo-positive">Rp <?= number_format($n['saldo'], 0, ',', '.') ?></span>
                                            <?php else: ?>
                                                <span class="saldo-zero">Rp 0</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="riwayat_nasabah.php?id=<?= $n['id_nasabah'] ?>" class="btn btn-sm btn-info">
                                                <i class="bi bi-clock-history"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-success">
                                        <th colspan="5" class="text-end"><strong>TOTAL SALDO</strong></th>
                                        <th><strong>Rp <?= number_format($total_saldo, 0, ',', '.') ?></strong></th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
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
            $('#saldoTable').DataTable({
                language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
                order: [[5, 'desc']],
                pageLength: 10
            });
        });
    </script>
</body>
</html>