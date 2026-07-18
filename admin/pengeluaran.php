<?php
// admin/pengeluaran.php
require_once '../config/database.php';
checkRole('admin');

// Proses tambah pengeluaran
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'tambah') {
    $kategori = $_POST['kategori'];
    $keterangan = $_POST['keterangan'];
    $jumlah = $_POST['jumlah'];
    $tanggal = $_POST['tanggal'];
    
    $no_pengeluaran = generateNoTransaksi('KLR');
    
    try {
        $pdo->beginTransaction();
        
        // Insert pengeluaran
        $stmt = $pdo->prepare("INSERT INTO pengeluaran (no_pengeluaran, tanggal, kategori, keterangan, jumlah, id_petugas) 
                              VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$no_pengeluaran, $tanggal, $kategori, $keterangan, $jumlah, $_SESSION['user_id']]);
        
        // Tambah ke buku kas
        $no_kas = generateNoTransaksi('KS');
        $saldo = $pdo->query("SELECT saldo FROM buku_kas ORDER BY id_kas DESC LIMIT 1")->fetch();
        $saldo_baru = ($saldo ? $saldo['saldo'] : 0) - $jumlah;
        
        $stmt = $pdo->prepare("INSERT INTO buku_kas (no_transaksi, tanggal, jenis, kategori, keterangan, jumlah, saldo, id_petugas) 
                              VALUES (?, ?, 'keluar', ?, ?, ?, ?, ?)");
        $stmt->execute([$no_kas, $tanggal, $kategori, $keterangan, $jumlah, $saldo_baru, $_SESSION['user_id']]);
        
        $pdo->commit();
        $_SESSION['success'] = "Pengeluaran berhasil dicatat! No: $no_pengeluaran";
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Terjadi kesalahan: " . $e->getMessage();
    }
    header('Location: pengeluaran.php');
    exit();
}

// Hapus pengeluaran
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $stmt = $pdo->prepare("DELETE FROM pengeluaran WHERE id_pengeluaran = ?");
    $stmt->execute([$id]);
    $_SESSION['success'] = "Pengeluaran berhasil dihapus!";
    header('Location: pengeluaran.php');
    exit();
}

// Ambil data pengeluaran
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');

$query = "SELECT * FROM pengeluaran 
          WHERE tanggal BETWEEN ? AND ? 
          ORDER BY tanggal DESC";
$stmt = $pdo->prepare($query);
$stmt->execute([$tanggal_awal, $tanggal_akhir]);
$pengeluaran = $stmt->fetchAll();

$total_pengeluaran = array_sum(array_column($pengeluaran, 'jumlah'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengeluaran - Bank Sampah</title>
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
                    <h1 class="h2"><i class="bi bi-arrow-down-circle text-danger"></i> Pengeluaran</h1>
                    <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#tambahModal">
                        <i class="bi bi-plus-circle"></i> Tambah Pengeluaran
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
                            <small>Total Pengeluaran</small>
                            <div class="number">Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                            <small>Jumlah Transaksi</small>
                            <div class="number"><?= count($pengeluaran) ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                            <small>Rata-rata Pengeluaran</small>
                            <div class="number">Rp <?= count($pengeluaran) > 0 ? number_format($total_pengeluaran / count($pengeluaran), 0, ',', '.') : 0 ?></div>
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
                                <a href="pengeluaran.php" class="btn btn-secondary ms-2">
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
                            <table class="table table-striped" id="pengeluaranTable">
                                <thead>
                                    <tr>
                                        <th>No. Pengeluaran</th>
                                        <th>Tanggal</th>
                                        <th>Kategori</th>
                                        <th>Keterangan</th>
                                        <th>Jumlah</th>
                                        <th>Petugas</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pengeluaran as $p): ?>
                                    <tr>
                                        <td><span class="badge bg-secondary"><?= $p['no_pengeluaran'] ?></span></td>
                                        <td><?= date('d/m/Y', strtotime($p['tanggal'])) ?></td>
                                        <td><?= $p['kategori'] ?></td>
                                        <td><?= $p['keterangan'] ?></td>
                                        <td class="text-danger"><strong>Rp <?= number_format($p['jumlah'], 0, ',', '.') ?></strong></td>
                                        <td><?= $p['id_petugas'] ?></td>
                                        <td>
                                            <a href="?hapus=<?= $p['id_pengeluaran'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus?')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-danger">
                                        <th colspan="4" class="text-end"><strong>TOTAL</strong></th>
                                        <th><strong>Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?></strong></th>
                                        <th colspan="2"></th>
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
                        <h5 class="modal-title">Tambah Pengeluaran</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="tambah">
                        <div class="mb-3">
                            <label class="form-label">Tanggal</label>
                            <input type="date" class="form-control" name="tanggal" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kategori</label>
                            <select class="form-select" name="kategori" required>
                                <option value="">-- Pilih Kategori --</option>
                                <option value="Operasional">Operasional</option>
                                <option value="Gaji Karyawan">Gaji Karyawan</option>
                                <option value="Transportasi">Transportasi</option>
                                <option value="Peralatan">Peralatan</option>
                                <option value="Perawatan">Perawatan</option>
                                <option value="Listrik & Air">Listrik & Air</option>
                                <option value="Sewa">Sewa</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Jumlah</label>
                            <input type="number" class="form-control" name="jumlah" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Keterangan</label>
                            <textarea class="form-control" name="keterangan" rows="3" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Simpan</button>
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
            $('#pengeluaranTable').DataTable({
                language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
                order: [[1, 'desc']],
                pageLength: 10
            });
        });
    </script>
</body>
</html>