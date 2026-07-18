<?php
// admin/penjualan_sampah.php
require_once '../config/database.php';
checkAccess(['admin', 'petugas']);

// Proses tambah penjualan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'tambah') {
    $id_sampah = $_POST['id_sampah'];
    $berat = $_POST['berat'];
    $harga_jual = $_POST['harga_jual'];
    $nama_pengepul = $_POST['nama_pengepul'];
    $no_telp_pengepul = $_POST['no_telp_pengepul'];
    $keterangan = $_POST['keterangan'];
    $tanggal = $_POST['tanggal'];
    
    // Ambil data sampah
    $stmt = $pdo->prepare("SELECT * FROM sampah WHERE id_sampah = ?");
    $stmt->execute([$id_sampah]);
    $s = $stmt->fetch();
    
    // Cek stok
    if ($s['stok'] < $berat) {
        $_SESSION['error'] = "Stok tidak mencukupi! Stok tersedia: " . number_format($s['stok'], 2) . " kg";
        header('Location: penjualan_sampah.php');
        exit();
    }
    
    $total_harga = $berat * $harga_jual;
    $no_penjualan = generateNoTransaksi('PJ');
    
    try {
        $pdo->beginTransaction();
        
        // Insert penjualan
        $stmt = $pdo->prepare("INSERT INTO penjualan_sampah 
                              (no_penjualan, id_sampah, id_petugas, tanggal_penjualan, berat, harga_jual, total_harga, nama_pengepul, no_telp_pengepul, keterangan) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$no_penjualan, $id_sampah, $_SESSION['user_id'], $tanggal, $berat, $harga_jual, $total_harga, $nama_pengepul, $no_telp_pengepul, $keterangan]);
        
        // Update stok
        $stmt = $pdo->prepare("UPDATE sampah SET stok = stok - ? WHERE id_sampah = ?");
        $stmt->execute([$berat, $id_sampah]);
        
        // Tambah ke buku kas
        $no_kas = generateNoTransaksi('KS');
        $saldo = $pdo->query("SELECT saldo FROM buku_kas ORDER BY id_kas DESC LIMIT 1")->fetch();
        $saldo_baru = ($saldo ? $saldo['saldo'] : 0) + $total_harga;
        
        $stmt = $pdo->prepare("INSERT INTO buku_kas (no_transaksi, tanggal, jenis, kategori, keterangan, jumlah, saldo, id_petugas) 
                              VALUES (?, ?, 'masuk', 'Penjualan Sampah', ?, ?, ?, ?)");
        $stmt->execute([$no_kas, $tanggal, "Penjualan {$s['nama_sampah']} kepada {$nama_pengepul}", $total_harga, $saldo_baru, $_SESSION['user_id']]);
        
        $pdo->commit();
        $_SESSION['success'] = "Penjualan berhasil! No: $no_penjualan";
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Terjadi kesalahan: " . $e->getMessage();
    }
    header('Location: penjualan_sampah.php');
    exit();
}

// Hapus penjualan
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $stmt = $pdo->prepare("DELETE FROM penjualan_sampah WHERE id_penjualan = ?");
    $stmt->execute([$id]);
    $_SESSION['success'] = "Penjualan berhasil dihapus!";
    header('Location: penjualan_sampah.php');
    exit();
}

// Ambil data
$sampah = $pdo->query("SELECT * FROM sampah ORDER BY nama_sampah")->fetchAll();

$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');

$query = "SELECT ps.*, s.nama_sampah, p.nama as petugas 
          FROM penjualan_sampah ps
          JOIN sampah s ON ps.id_sampah = s.id_sampah
          JOIN petugas p ON ps.id_petugas = p.id_petugas
          WHERE DATE(ps.tanggal_penjualan) BETWEEN ? AND ?
          ORDER BY ps.tanggal_penjualan DESC";
$stmt = $pdo->prepare($query);
$stmt->execute([$tanggal_awal, $tanggal_akhir]);
$penjualan = $stmt->fetchAll();

$total_penjualan = array_sum(array_column($penjualan, 'total_harga'));
$total_berat = array_sum(array_column($penjualan, 'berat'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penjualan Sampah - Bank Sampah</title>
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
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2"><i class="bi bi-box-arrow-right text-warning"></i> Penjualan Sampah</h1>
                    <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#tambahModal">
                        <i class="bi bi-plus-circle"></i> Tambah Penjualan
                    </button>
                </div>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?= $_SESSION['success'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?= $_SESSION['error'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <!-- Statistik -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                            <small>Total Penjualan</small>
                            <div class="number">Rp <?= number_format($total_penjualan, 0, ',', '.') ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                            <small>Total Berat Terjual</small>
                            <div class="number"><?= number_format($total_berat, 2) ?> kg</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                            <small>Jumlah Transaksi</small>
                            <div class="number"><?= count($penjualan) ?></div>
                        </div>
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
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-funnel"></i> Filter
                                </button>
                                <a href="penjualan_sampah.php" class="btn btn-secondary ms-2">
                                    <i class="bi bi-arrow-counterclockwise"></i> Reset
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Tabel -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped" id="penjualanTable">
                                <thead>
                                    <tr>
                                        <th>No. Penjualan</th>
                                        <th>Tanggal</th>
                                        <th>Jenis Sampah</th>
                                        <th>Berat</th>
                                        <th>Harga/kg</th>
                                        <th>Total</th>
                                        <th>Pengepul</th>
                                        <th>Petugas</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($penjualan as $p): ?>
                                    <tr>
                                        <td><span class="badge bg-secondary"><?= $p['no_penjualan'] ?></span></td>
                                        <td><?= date('d/m/Y', strtotime($p['tanggal_penjualan'])) ?></td>
                                        <td><?= $p['nama_sampah'] ?></td>
                                        <td><?= number_format($p['berat'], 2) ?> kg</td>
                                        <td>Rp <?= number_format($p['harga_jual'], 0, ',', '.') ?></td>
                                        <td class="text-warning"><strong>Rp <?= number_format($p['total_harga'], 0, ',', '.') ?></strong></td>
                                        <td><?= $p['nama_pengepul'] ?></td>
                                        <td><?= $p['petugas'] ?></td>
                                        <td>
                                            <a href="?hapus=<?= $p['id_penjualan'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus?')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-warning">
                                        <th colspan="3" class="text-end"><strong>TOTAL</strong></th>
                                        <th><strong><?= number_format($total_berat, 2) ?> kg</strong></th>
                                        <th></th>
                                        <th><strong>Rp <?= number_format($total_penjualan, 0, ',', '.') ?></strong></th>
                                        <th colspan="3"></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal Tambah -->
    <div class="modal fade" id="tambahModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Tambah Penjualan Sampah</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="tambah">
                        <div class="mb-3">
                            <label class="form-label">Tanggal</label>
                            <input type="date" class="form-control" name="tanggal" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Jenis Sampah</label>
                            <select class="form-select" name="id_sampah" id="pilihSampah" required>
                                <option value="">-- Pilih Sampah --</option>
                                <?php foreach ($sampah as $s): ?>
                                    <option value="<?= $s['id_sampah'] ?>" data-stok="<?= $s['stok'] ?>">
                                        <?= $s['nama_sampah'] ?> - Stok: <?= number_format($s['stok'], 2) ?> kg
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Stok Tersedia</label>
                            <input type="text" class="form-control" id="stokTersedia" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Berat (kg)</label>
                            <input type="number" class="form-control" name="berat" step="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Harga Jual (per kg)</label>
                            <input type="number" class="form-control" name="harga_jual" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nama Pengepul</label>
                            <input type="text" class="form-control" name="nama_pengepul" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">No. Telepon Pengepul</label>
                            <input type="text" class="form-control" name="no_telp_pengepul">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Keterangan</label>
                            <textarea class="form-control" name="keterangan" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#penjualanTable').DataTable({
                language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
                order: [[1, 'desc']],
                pageLength: 10
            });
        });

        $('#pilihSampah').change(function() {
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