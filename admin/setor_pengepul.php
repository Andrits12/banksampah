<?php
// admin/setor_pengepul.php - Setor Sampah dari Bank ke Pengepul
require_once '../config/database.php';
checkAccess(['admin', 'petugas']);

$sampah = $pdo->query("SELECT * FROM sampah ORDER BY nama_sampah")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setor Sampah (Bank → Pengepul)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    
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
                <h5 class="page-title">Setor Pengepul</h5>
                <div class="topbar-right">
                    <span class="badge-role"><?= ucfirst($_SESSION['role']) ?></span>
                </div>
            </div>
            <div class="page-content">
                

                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> Halaman ini untuk mencatat penjualan sampah dari bank ke pengepul.
                </div>

                <div class="card">
                    <div class="header-title">
                        <h5 class="mb-0"><i class="bi bi-box-arrow-right"></i> Form Penjualan Sampah ke Pengepul</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Jenis Sampah</label>
                                        <select class="form-select" name="id_sampah" required>
                                            <option value="">-- Pilih Sampah --</option>
                                            <?php foreach ($sampah as $s): ?>
                                                <option value="<?= $s['id_sampah'] ?>">
                                                    <?= $s['nama_sampah'] ?> - Stok: <?= number_format($s['stok'], 2) ?> kg
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Berat (kg)</label>
                                        <input type="number" class="form-control" name="berat" step="0.01" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Harga Jual (per kg)</label>
                                        <input type="number" class="form-control" name="harga_jual" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Nama Pengepul</label>
                                        <input type="text" class="form-control" name="nama_pengepul" required>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="mb-3">
                                        <label class="form-label">Keterangan</label>
                                        <textarea class="form-control" name="keterangan" rows="2"></textarea>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-warning">
                                <i class="bi bi-check-circle"></i> Proses Penjualan
                            </button>
                            <a href="dashboard.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </a>
                        </form>
                    </div>
                </div>

                <!-- Stok Sampah -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-boxes"></i> Stok Sampah Saat Ini</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Nama Sampah</th>
                                        <th>Stok</th>
                                        <th>Harga Jual</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sampah as $s): ?>
                                    <tr>
                                        <td><?= $s['nama_sampah'] ?></td>
                                        <td>
                                            <span class="badge <?= $s['stok'] > 10 ? 'bg-success' : ($s['stok'] > 0 ? 'bg-warning' : 'bg-danger') ?>">
                                                <?= number_format($s['stok'], 2) ?> kg
                                            </span>
                                        </td>
                                        <td>Rp <?= number_format($s['harga_jual'], 0, ',', '.') ?></td>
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
</body>
</html>