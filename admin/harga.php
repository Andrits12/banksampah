<?php
// admin/harga.php
require_once '../config/database.php';
checkRole('admin');

// Proses update harga
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_sampah = $_POST['id_sampah'];
    $harga_beli = $_POST['harga_beli'];
    $harga_jual = $_POST['harga_jual'];
    
    $stmt = $pdo->prepare("UPDATE sampah SET harga_beli = ?, harga_jual = ? WHERE id_sampah = ?");
    $stmt->execute([$harga_beli, $harga_jual, $id_sampah]);
    $_SESSION['success'] = "Harga berhasil diupdate!";
    header('Location: harga.php');
    exit();
}

$sampah = $pdo->query("SELECT * FROM sampah ORDER BY nama_sampah")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Harga</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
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
        .harga-card {
            transition: transform 0.3s;
        }
        .harga-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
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
                    <h1 class="h2">Data Harga Sampah</h1>
                </div>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?= $_SESSION['success'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <div class="row">
                    <?php foreach ($sampah as $s): ?>
                        <div class="col-md-4 mb-4">
                            <div class="card harga-card">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0"><i class="bi bi-recycle"></i> <?= $s['nama_sampah'] ?></h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <input type="hidden" name="id_sampah" value="<?= $s['id_sampah'] ?>">
                                        <div class="mb-3">
                                            <label class="form-label">Harga Beli (per kg)</label>
                                            <div class="input-group">
                                                <span class="input-group-text">Rp</span>
                                                <input type="number" class="form-control" name="harga_beli" value="<?= $s['harga_beli'] ?>" required>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Harga Jual (per kg)</label>
                                            <div class="input-group">
                                                <span class="input-group-text">Rp</span>
                                                <input type="number" class="form-control" name="harga_jual" value="<?= $s['harga_jual'] ?>" required>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-warning w-100">
                                            <i class="bi bi-pencil"></i> Update Harga
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>