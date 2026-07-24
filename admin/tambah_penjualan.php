<?php
// admin/tambah_penjualan.php
require_once '../config/database.php';
checkRole('admin');

$sampah = $pdo->query("SELECT * FROM sampah ORDER BY nama_sampah")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_sampah = $_POST['id_sampah'];
    $berat = $_POST['berat'];
    $harga_jual = $_POST['harga_jual'];
    $nama_pengepul = $_POST['nama_pengepul'];
    $no_telp_pengepul = $_POST['no_telp_pengepul'];
    $keterangan = $_POST['keterangan'];
    
    // Ambil data sampah
    $stmt = $pdo->prepare("SELECT * FROM sampah WHERE id_sampah = ?");
    $stmt->execute([$id_sampah]);
    $s = $stmt->fetch();
    
    // Cek stok
    if ($s['stok'] < $berat) {
        $_SESSION['error'] = "Stok tidak mencukupi! Stok tersedia: " . number_format($s['stok'], 2) . " kg";
        header('Location: tambah_penjualan.php');
        exit();
    }
    
    $total_harga = $berat * $harga_jual;
    $no_penjualan = generateNoTransaksi('PJ');
    
    try {
        $pdo->beginTransaction();
        
        // Insert penjualan
        $stmt = $pdo->prepare("INSERT INTO penjualan_sampah 
                              (no_penjualan, id_sampah, id_petugas, berat, harga_jual, total_harga, nama_pengepul, no_telp_pengepul, keterangan) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$no_penjualan, $id_sampah, $_SESSION['user_id'], $berat, $harga_jual, $total_harga, $nama_pengepul, $no_telp_pengepul, $keterangan]);
        
        // Update stok
        $stmt = $pdo->prepare("UPDATE sampah SET stok = stok - ? WHERE id_sampah = ?");
        $stmt->execute([$berat, $id_sampah]);
        
        // Tambah ke buku kas (pemasukan)
        $no_kas = generateNoTransaksi('KS');
        $saldo = $pdo->query("SELECT saldo FROM buku_kas ORDER BY id_kas DESC LIMIT 1")->fetch();
        $saldo_baru = ($saldo ? $saldo['saldo'] : 0) + $total_harga;
        
        $stmt = $pdo->prepare("INSERT INTO buku_kas (no_transaksi, tanggal, jenis, kategori, keterangan, jumlah, saldo, id_petugas) 
                              VALUES (?, CURDATE(), 'masuk', 'Penjualan Sampah', ?, ?, ?, ?)");
        $stmt->execute([$no_kas, "Penjualan {$s['nama_sampah']} kepada {$nama_pengepul}", $total_harga, $saldo_baru, $_SESSION['user_id']]);
        
        $pdo->commit();
        $_SESSION['success'] = "Penjualan berhasil! No: $no_penjualan";
        header('Location: laporan.php?jenis=penjualan');
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Terjadi kesalahan: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Penjualan Sampah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container-fluid-removed">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-2 d-md-block sidebar p-0">
                <div class="position-sticky">
                    <div class="p-3 text-white">
                        <h5><i class="bi bi-recycle"></i> Bank Sampah</h5>
                        <small>Administrator</small>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="bi bi-house"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="nasabah.php">
                                <i class="bi bi-people"></i> Data Nasabah
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="sampah.php">
                                <i class="bi bi-recycle"></i> Data Sampah
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="harga.php">
                                <i class="bi bi-currency-dollar"></i> Data Harga
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="petugas.php">
                                <i class="bi bi-person-badge"></i> Data Petugas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="setor.php">
                                <i class="bi bi-plus-circle"></i> Setor Sampah
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="penarikan.php">
                                <i class="bi bi-cash"></i> Penarikan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="riwayat.php">
                                <i class="bi bi-clock-history"></i> Riwayat
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="laporan.php">
                                <i class="bi bi-file-earmark-pdf"></i> Laporan
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link text-danger" href="../logout.php">
                                <i class="bi bi-box-arrow-right"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <div class="wrapper">
        <?php include 'sidebar.php'; ?>
        <main class="main-content">
            <div class="topbar">
                <button class="hamburger-btn" onclick="openSidebar()" id="hamburgerBtn" title="Menu">
                    <i class="bi bi-list"></i>
                </button>
                <h5 class="page-title">Tambah Penjualan</h5>
                <div class="topbar-right">
                    <span class="badge-role"><?= ucfirst($_SESSION['role']) ?></span>
                </div>
            </div>
            <div class="page-content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2"><i class="bi bi-box-arrow-right text-warning"></i> Tambah Penjualan Sampah</h1>
                    <a href="laporan.php?jenis=penjualan" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Kembali
                    </a>
                </div>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <div class="card">
                    <div class="card-body">
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Jenis Sampah</label>
                                        <select class="form-select" name="id_sampah" required>
                                            <option value="">-- Pilih Sampah --</option>
                                            <?php foreach ($sampah as $s): ?>
                                                <option value="<?= $s['id_sampah'] ?>" data-stok="<?= $s['stok'] ?>">
                                                    <?= $s['nama_sampah'] ?> - Stok: <?= number_format($s['stok'], 2) ?> kg
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Stok Tersedia</label>
                                        <input type="text" class="form-control" id="stokTersedia" readonly>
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
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">No. Telepon Pengepul</label>
                                        <input type="text" class="form-control" name="no_telp_pengepul">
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
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $('select[name="id_sampah"]').change(function() {
            var stok = $(this).find(':selected').data('stok');
            if (stok !== undefined) {
                $('#stokTersedia').val(stok.toFixed(2) + ' kg');
            } else {
                $('#stokTersedia').val('');
            }
        });
    </script>
</body>
</html>