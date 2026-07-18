<?php
// admin/buku_kas.php
require_once '../config/database.php';
checkAccess(['admin']);

// Filter data
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');

// Ambil data buku kas
$query = "SELECT * FROM buku_kas 
          WHERE tanggal BETWEEN ? AND ?
          ORDER BY tanggal ASC, id_kas ASC";
$stmt = $pdo->prepare($query);
$stmt->execute([$tanggal_awal, $tanggal_akhir]);
$data_kas = $stmt->fetchAll();

// Ambil saldo sebelum periode untuk saldo awal
$query_awal = "SELECT saldo FROM buku_kas 
               WHERE tanggal < ? 
               ORDER BY tanggal DESC, id_kas DESC LIMIT 1";
$stmt = $pdo->prepare($query_awal);
$stmt->execute([$tanggal_awal]);
$saldo_awal_kas = $stmt->fetch();
$saldo_running = $saldo_awal_kas ? $saldo_awal_kas['saldo'] : 0;
$saldo_awal_tampil = $saldo_running;

// Hitung saldo running per baris
foreach ($data_kas as &$d) {
    if ($d['jenis'] == 'masuk') {
        $saldo_running += $d['jumlah'];
    } else {
        $saldo_running -= $d['jumlah'];
    }
    $d['saldo_running'] = $saldo_running;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Kas - Bank Sampah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
    <style>
        .sidebar { min-height: 100vh; background: #2d3436; }
        .sidebar .nav-link { color: #dfe6e9; padding: 10px 20px; border-radius: 5px; margin: 2px 0; }
        .sidebar .nav-link:hover { background: #34495e; color: white; }
        .sidebar .nav-link.active { background: #00b894; color: white; }
        .sidebar .nav-link i { margin-right: 10px; }
        .sidebar .nav .nav .nav-link { padding-left: 40px; font-size: 14px; }
        
        .header-title { background: linear-gradient(135deg, #0984e3 0%, #74b9ff 100%); color: white; padding: 15px 20px; border-radius: 10px 10px 0 0; }
        .total-row { background: #f8f9fa; font-weight: bold; }
        .saldo-awal-row { background: #fff3e0; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2"><i class="bi bi-book text-primary"></i> Buku Kas</h1>
                    <div>
                        <span class="badge bg-success"><?= $_SESSION['role'] ?></span>
                        <span class="badge bg-primary"><?= $_SESSION['nama'] ?></span>
                    </div>
                </div>

                <!-- Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Tanggal Awal</label>
                                <input type="date" class="form-control" name="tanggal_awal" value="<?= $tanggal_awal ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tanggal Akhir</label>
                                <input type="date" class="form-control" name="tanggal_akhir" value="<?= $tanggal_akhir ?>">
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Filter</button>
                                <a href="buku_kas.php" class="btn btn-secondary ms-2"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Tabel Buku Kas -->
                <div class="card shadow-sm">
                    <div class="header-title">
                        <h5 class="mb-0">Daftar Transaksi Kas</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" id="bukuKasTable">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Keterangan</th>
                                        <th>Kas Masuk</th>
                                        <th>Kas Keluar</th>
                                        <th>Saldo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Saldo Awal -->
                                    <tr class="saldo-awal-row">
                                        <td><?= date('d/m/Y', strtotime($tanggal_awal)) ?></td>
                                        <td>Saldo Awal Periode</td>
                                        <td>-</td>
                                        <td>-</td>
                                        <td class="text-primary">Rp <?= number_format($saldo_awal_tampil, 0, ',', '.') ?></td>
                                    </tr>
                                    
                                    <!-- Data Transaksi -->
                                    <?php foreach ($data_kas as $d): ?>
                                    <tr>
                                        <td><?= date('d/m/Y', strtotime($d['tanggal'])) ?></td>
                                        <td>
                                            <?= $d['keterangan'] ?><br>
                                            <small class="text-muted"><i class="bi bi-tag"></i> <?= $d['kategori'] ?> | No: <?= $d['no_transaksi'] ?></small>
                                        </td>
                                        <td class="text-success">
                                            <?= $d['jenis'] == 'masuk' ? '+ Rp ' . number_format($d['jumlah'], 0, ',', '.') : '-' ?>
                                        </td>
                                        <td class="text-danger">
                                            <?= $d['jenis'] == 'keluar' ? '- Rp ' . number_format($d['jumlah'], 0, ',', '.') : '-' ?>
                                        </td>
                                        <td class="fw-bold">
                                            Rp <?= number_format($d['saldo_running'], 0, ',', '.') ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="total-row table-dark">
                                        <td colspan="4" class="text-end">SALDO AKHIR</td>
                                        <td class="text-warning">Rp <?= number_format($saldo_running, 0, ',', '.') ?></td>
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
            $('#bukuKasTable').DataTable({
                language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
                ordering: false, // Matikan ordering agar urutan berdasar saldo running tidak berubah
                pageLength: 25
            });
        });
    </script>
</body>
</html>
