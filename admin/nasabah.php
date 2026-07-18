<?php
// admin/nasabah.php - REVISI dengan detail riwayat setor per nasabah
require_once '../config/database.php';
checkRole('admin');

// Proses CRUD Nasabah
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($action == 'tambah') {
        $no_rekening = generateNoTransaksi('NSB');
        $nama = $_POST['nama'];
        $alamat = $_POST['alamat'];
        $no_telp = $_POST['no_telp'];
        
        $stmt = $pdo->prepare("INSERT INTO nasabah (no_rekening, nama, alamat, no_telp) VALUES (?, ?, ?, ?)");
        $stmt->execute([$no_rekening, $nama, $alamat, $no_telp]);
        $_SESSION['success'] = "Nasabah berhasil ditambahkan!";
    } elseif ($action == 'update') {
        $id = $_POST['id_nasabah'];
        $nama = $_POST['nama'];
        $alamat = $_POST['alamat'];
        $no_telp = $_POST['no_telp'];
        $status = $_POST['status'];
        
        $stmt = $pdo->prepare("UPDATE nasabah SET nama=?, alamat=?, no_telp=?, status=? WHERE id_nasabah=?");
        $stmt->execute([$nama, $alamat, $no_telp, $status, $id]);
        $_SESSION['success'] = "Nasabah berhasil diupdate!";
    } elseif ($action == 'delete') {
        $id = $_POST['id_nasabah'];
        // Cek apakah nasabah memiliki transaksi
        $cek = $pdo->prepare("SELECT COUNT(*) FROM transaksi_setor WHERE id_nasabah = ?");
        $cek->execute([$id]);
        if ($cek->fetchColumn() > 0) {
            $_SESSION['error'] = "Nasabah tidak bisa dihapus karena sudah memiliki transaksi!";
        } else {
            $stmt = $pdo->prepare("DELETE FROM nasabah WHERE id_nasabah=?");
            $stmt->execute([$id]);
            $_SESSION['success'] = "Nasabah berhasil dihapus!";
        }
    }
    header('Location: nasabah.php');
    exit();
}

$nasabah = $pdo->query("SELECT * FROM nasabah ORDER BY tanggal_daftar DESC")->fetchAll();

// Ambil riwayat transaksi untuk nasabah tertentu (jika ada parameter id)
$riwayatNasabah = [];
$nasabahTerpilih = null;
$totalSetor = 0;
$totalBerat = 0;
$totalPenarikan = 0;

if (isset($_GET['lihat_riwayat'])) {
    $id_nasabah = $_GET['lihat_riwayat'];
    $stmt = $pdo->prepare("SELECT * FROM nasabah WHERE id_nasabah = ?");
    $stmt->execute([$id_nasabah]);
    $nasabahTerpilih = $stmt->fetch();
    
    if ($nasabahTerpilih) {
        // Ambil transaksi setor dengan detail
        $query = "SELECT 
                    ts.id_transaksi,
                    ts.no_transaksi,
                    ts.tanggal_transaksi as tanggal,
                    ts.total_berat as berat,
                    ts.total_harga as nominal,
                    GROUP_CONCAT(CONCAT(s.nama_sampah, ' (', ds.berat, ' kg, Rp ', FORMAT(ds.subtotal, 0), ')') SEPARATOR '<br>') as detail_sampah,
                    p.nama as petugas
                  FROM transaksi_setor ts
                  JOIN detail_setor ds ON ts.id_transaksi = ds.id_transaksi
                  JOIN sampah s ON ds.id_sampah = s.id_sampah
                  JOIN petugas p ON ts.id_petugas = p.id_petugas
                  WHERE ts.id_nasabah = ?
                  GROUP BY ts.id_transaksi
                  ORDER BY ts.tanggal_transaksi DESC";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$id_nasabah]);
        $setor = $stmt->fetchAll();
        
        // Ambil penarikan
        $stmt = $pdo->prepare("SELECT 
                                no_penarikan as no_transaksi,
                                tanggal_penarikan as tanggal,
                                jumlah as nominal,
                                keterangan,
                                pg.nama as petugas
                              FROM penarikan pn
                              JOIN petugas pg ON pn.id_petugas = pg.id_petugas
                              WHERE id_nasabah = ?
                              ORDER BY tanggal_penarikan DESC");
        $stmt->execute([$id_nasabah]);
        $penarikan = $stmt->fetchAll();
        
        // Gabungkan dan urutkan
        $riwayatNasabah = array_merge($setor, $penarikan);
        usort($riwayatNasabah, function($a, $b) {
            return strtotime($b['tanggal']) - strtotime($a['tanggal']);
        });
        
        // Hitung total
        $totalSetor = array_sum(array_column($setor, 'nominal'));
        $totalBerat = array_sum(array_column($setor, 'berat'));
        $totalPenarikan = array_sum(array_column($penarikan, 'nominal'));
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Nasabah</title>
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
        .riwayat-card {
            border-left: 4px solid #00b894;
        }
        .detail-sampah {
            font-size: 13px;
            background: #f8f9fa;
            padding: 8px;
            border-radius: 5px;
        }
        .badge-jenis {
            font-size: 12px;
            padding: 5px 10px;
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
                    <h1 class="h2">Data Nasabah</h1>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahModal">
                        <i class="bi bi-plus-circle"></i> Tambah Nasabah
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

                <!-- Tabel Nasabah -->
                <div class="card">
                    <div class="card-body">
                        <table id="nasabahTable" class="table table-striped">
                            <thead>
                                <tr>
                                    <th>No. Rekening</th>
                                    <th>Nama</th>
                                    <th>Alamat</th>
                                    <th>No. Telp</th>
                                    <th>Tanggal Daftar</th>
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
                                        <td><?= date('d/m/Y', strtotime($n['tanggal_daftar'])) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $n['status'] == 'aktif' ? 'success' : 'danger' ?>">
                                                <?= $n['status'] ?>
                                            </span>
                                        </td>
                                        <td>Rp <?= number_format($n['saldo'], 0, ',', '.') ?></td>
                                        <td>
                                            <a href="?lihat_riwayat=<?= $n['id_nasabah'] ?>" class="btn btn-sm btn-info" title="Lihat Riwayat">
                                                <i class="bi bi-clock-history"></i>
                                            </a>
                                            <button class="btn btn-sm btn-warning" onclick="editNasabah(<?= $n['id_nasabah'] ?>)">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="hapusNasabah(<?= $n['id_nasabah'] ?>)">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Riwayat Transaksi Nasabah -->
                <?php if ($nasabahTerpilih): ?>
                <div class="card mt-4 riwayat-card">
                    <div class="card-header bg-info text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="bi bi-clock-history"></i> Riwayat Transaksi - <?= $nasabahTerpilih['nama'] ?>
                            </h5>
                            <a href="nasabah.php" class="btn btn-light btn-sm">
                                <i class="bi bi-x"></i> Tutup
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Informasi Nasabah -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="p-3 bg-light rounded">
                                    <small class="text-muted">No. Rekening</small>
                                    <h6><?= $nasabahTerpilih['no_rekening'] ?></h6>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="p-3 bg-light rounded">
                                    <small class="text-muted">Saldo Saat Ini</small>
                                    <h6 class="text-success">Rp <?= number_format($nasabahTerpilih['saldo'], 0, ',', '.') ?></h6>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="p-3 bg-light rounded">
                                    <small class="text-muted">Total Setor</small>
                                    <h6 class="text-primary">Rp <?= number_format($totalSetor, 0, ',', '.') ?></h6>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="p-3 bg-light rounded">
                                    <small class="text-muted">Total Penarikan</small>
                                    <h6 class="text-danger">Rp <?= number_format($totalPenarikan, 0, ',', '.') ?></h6>
                                </div>
                            </div>
                        </div>

                        <?php if (count($riwayatNasabah) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="riwayatTable">
                                <thead>
                                    <tr>
                                        <th>No. Transaksi</th>
                                        <th>Tanggal</th>
                                        <th>Jenis</th>
                                        <th>Detail</th>
                                        <th>Petugas</th>
                                        <th>Nominal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($riwayatNasabah as $r): ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-secondary"><?= $r['no_transaksi'] ?></span>
                                            </td>
                                            <td><?= date('d/m/Y H:i', strtotime($r['tanggal'])) ?></td>
                                            <td>
                                                <?php if (isset($r['id_transaksi'])): ?>
                                                    <span class="badge bg-success badge-jenis">
                                                        <i class="bi bi-box-arrow-in-right"></i> SETOR
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning badge-jenis">
                                                        <i class="bi bi-box-arrow-right"></i> TARIK
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (isset($r['id_transaksi'])): ?>
                                                    <div class="detail-sampah">
                                                        <strong>Berat:</strong> <?= number_format($r['berat'], 2) ?> kg<br>
                                                        <strong>Detail:</strong><br>
                                                        <?= $r['detail_sampah'] ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted">Penarikan Tunai</span>
                                                    <?php if ($r['keterangan']): ?>
                                                        <br><small class="text-muted">Keterangan: <?= $r['keterangan'] ?></small>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= isset($r['petugas']) && $r['petugas'] ? $r['petugas'] : '-' ?></td>
                                            <td>
                                                <strong class="<?= isset($r['id_transaksi']) ? 'text-success' : 'text-danger' ?>">
                                                    Rp <?= number_format($r['nominal'], 0, ',', '.') ?>
                                                </strong>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-info">
                                        <th colspan="5" class="text-end">TOTAL SETOR:</th>
                                        <th><strong>Rp <?= number_format($totalSetor, 0, ',', '.') ?></strong></th>
                                    </tr>
                                    <tr class="table-warning">
                                        <th colspan="5" class="text-end">TOTAL PENARIKAN:</th>
                                        <th><strong>Rp <?= number_format($totalPenarikan, 0, ',', '.') ?></strong></th>
                                    </tr>
                                    <tr class="table-success">
                                        <th colspan="5" class="text-end">SALDO AKHIR:</th>
                                        <th><strong>Rp <?= number_format($nasabahTerpilih['saldo'], 0, ',', '.') ?></strong></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-5">
                            <i class="bi bi-inbox" style="font-size: 64px; color: #ccc;"></i>
                            <h5 class="mt-3">Belum ada transaksi untuk nasabah ini</h5>
                            <p class="text-muted">Nasabah belum melakukan setor sampah atau penarikan</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- Modal Tambah -->
    <div class="modal fade" id="tambahModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Tambah Nasabah</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="tambah">
                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" name="nama" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Alamat</label>
                            <textarea class="form-control" name="alamat" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">No. Telepon</label>
                            <input type="text" class="form-control" name="no_telp">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="editForm">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Nasabah</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id_nasabah" id="edit_id">
                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" name="nama" id="edit_nama" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Alamat</label>
                            <textarea class="form-control" name="alamat" id="edit_alamat" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">No. Telepon</label>
                            <input type="text" class="form-control" name="no_telp" id="edit_no_telp">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="edit_status">
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Form Delete -->
    <form id="deleteForm" method="POST">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id_nasabah" id="delete_id">
    </form>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#nasabahTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json'
                }
            });
            
            <?php if ($nasabahTerpilih && count($riwayatNasabah) > 0): ?>
            $('#riwayatTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json'
                },
                order: [[1, 'desc']],
                pageLength: 10,
                searching: true,
                responsive: true
            });
            <?php endif; ?>
        });

        function editNasabah(id) {
            $.ajax({
                url: 'get_nasabah.php',
                type: 'GET',
                data: {id: id},
                dataType: 'json',
                success: function(data) {
                    $('#edit_id').val(data.id_nasabah);
                    $('#edit_nama').val(data.nama);
                    $('#edit_alamat').val(data.alamat);
                    $('#edit_no_telp').val(data.no_telp);
                    $('#edit_status').val(data.status);
                    $('#editModal').modal('show');
                }
            });
        }

        function hapusNasabah(id) {
            if (confirm('Yakin ingin menghapus data ini?')) {
                $('#delete_id').val(id);
                $('#deleteForm').submit();
            }
        }
    </script>
</body>
</html>