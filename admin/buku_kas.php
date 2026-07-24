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
foreach ($data_kas as $key => $d) {
    if ($d['jenis'] == 'masuk') {
        $saldo_running += $d['jumlah'];
    } else {
        $saldo_running -= $d['jumlah'];
    }
    $data_kas[$key]['saldo_running'] = $saldo_running;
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
    
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="wrapper">
        <?php include 'sidebar.php'; ?>
        <main class="main-content">
            <div class="topbar">
                <button class="hamburger-btn" onclick="openSidebar()" id="hamburgerBtn" title="Menu">
                    <i class="bi bi-list"></i>
                </button>
                <h5 class="page-title">Buku Kas</h5>
                <div class="topbar-right">
                    <span class="badge-role"><?= ucfirst($_SESSION['role']) ?></span>
                </div>
            </div>
            <div class="page-content">
                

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
