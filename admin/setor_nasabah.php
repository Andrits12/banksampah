<?php
// admin/setor_nasabah.php - Setor Sampah dari Nasabah ke Bank
require_once '../config/database.php';
checkAccess(['admin', 'petugas']);

$nasabah = $pdo->query("SELECT * FROM nasabah WHERE status='aktif' ORDER BY nama")->fetchAll();
$sampah = $pdo->query("SELECT * FROM sampah ORDER BY nama_sampah")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setor Sampah (Nasabah → Bank)</title>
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
                <h5 class="page-title">Setor Nasabah</h5>
                <div class="topbar-right">
                    <span class="badge-role"><?= ucfirst($_SESSION['role']) ?></span>
                </div>
            </div>
            <div class="page-content">
                

                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> Halaman ini untuk mencatat setor sampah dari nasabah ke bank sampah.
                </div>

                <div class="card">
                    <div class="header-title">
                        <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Form Setor Sampah dari Nasabah</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Pilih Nasabah</label>
                                        <select class="form-select" name="id_nasabah" required>
                                            <option value="">-- Pilih Nasabah --</option>
                                            <?php foreach ($nasabah as $n): ?>
                                                <option value="<?= $n['id_nasabah'] ?>">
                                                    <?= $n['no_rekening'] ?> - <?= $n['nama'] ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Tanggal</label>
                                        <input type="date" class="form-control" value="<?= date('Y-m-d') ?>" readonly>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Jenis Sampah</label>
                                        <select class="form-select" name="id_sampah" required>
                                            <option value="">-- Pilih Sampah --</option>
                                            <?php foreach ($sampah as $s): ?>
                                                <option value="<?= $s['id_sampah'] ?>">
                                                    <?= $s['nama_sampah'] ?> - Rp <?= number_format($s['harga_beli'], 0, ',', '.') ?>/kg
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
                            </div>
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-check-circle"></i> Proses Setor
                            </button>
                            <a href="dashboard.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </a>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>