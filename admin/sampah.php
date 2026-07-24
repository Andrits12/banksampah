<?php
// admin/sampah.php
require_once '../config/database.php';
checkRole('admin');

// Proses CRUD Sampah
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($action == 'tambah') {
        $nama_sampah = $_POST['nama_sampah'];
        $kategori = $_POST['kategori'];
        $satuan = $_POST['satuan'];
        $harga_beli = $_POST['harga_beli'];
        $harga_jual = $_POST['harga_jual'];
        
        $stmt = $pdo->prepare("INSERT INTO sampah (nama_sampah, kategori, satuan, harga_beli, harga_jual) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$nama_sampah, $kategori, $satuan, $harga_beli, $harga_jual]);
        $_SESSION['success'] = "Data sampah berhasil ditambahkan!";
    } elseif ($action == 'update') {
        $id = $_POST['id_sampah'];
        $nama_sampah = $_POST['nama_sampah'];
        $kategori = $_POST['kategori'];
        $satuan = $_POST['satuan'];
        $harga_beli = $_POST['harga_beli'];
        $harga_jual = $_POST['harga_jual'];
        
        $stmt = $pdo->prepare("UPDATE sampah SET nama_sampah=?, kategori=?, satuan=?, harga_beli=?, harga_jual=? WHERE id_sampah=?");
        $stmt->execute([$nama_sampah, $kategori, $satuan, $harga_beli, $harga_jual, $id]);
        $_SESSION['success'] = "Data sampah berhasil diupdate!";
    } elseif ($action == 'delete') {
        $id = $_POST['id_sampah'];
        // Cek apakah sampah sedang digunakan
        $cek = $pdo->prepare("SELECT COUNT(*) FROM detail_setor WHERE id_sampah = ?");
        $cek->execute([$id]);
        if ($cek->fetchColumn() > 0) {
            $_SESSION['error'] = "Sampah tidak bisa dihapus karena sudah digunakan dalam transaksi!";
        } else {
            $stmt = $pdo->prepare("DELETE FROM sampah WHERE id_sampah=?");
            $stmt->execute([$id]);
            $_SESSION['success'] = "Data sampah berhasil dihapus!";
        }
    }
    header('Location: sampah.php');
    exit();
}

$sampah = $pdo->query("SELECT * FROM sampah ORDER BY nama_sampah")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Sampah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
    
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container-fluid-removed">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'sidebar.php'; ?>

            <!-- Main Content -->
            <div class="wrapper">
        <?php include 'sidebar.php'; ?>
        <main class="main-content">
            <div class="topbar">
                <button class="hamburger-btn" onclick="openSidebar()" id="hamburgerBtn" title="Menu">
                    <i class="bi bi-list"></i>
                </button>
                <h5 class="page-title">Sampah</h5>
                <div class="topbar-right">
                    <span class="badge-role"><?= ucfirst($_SESSION['role']) ?></span>
                </div>
            </div>
            <div class="page-content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Data Sampah</h1>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahModal">
                        <i class="bi bi-plus-circle"></i> Tambah Sampah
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

                <div class="card">
                    <div class="card-body">
                        <table id="sampahTable" class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama Sampah</th>
                                    <th>Kategori</th>
                                    <th>Satuan</th>
                                    <th>Harga Beli</th>
                                    <th>Harga Jual</th>
                                    <th>Stok</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($sampah as $s): ?>
                                    <tr>
                                        <td><?= $s['id_sampah'] ?></td>
                                        <td><?= $s['nama_sampah'] ?></td>
                                        <td><?= $s['kategori'] ?></td>
                                        <td><?= $s['satuan'] ?></td>
                                        <td>Rp <?= number_format($s['harga_beli'], 0, ',', '.') ?></td>
                                        <td>Rp <?= number_format($s['harga_jual'], 0, ',', '.') ?></td>
                                        <td><?= number_format($s['stok'], 2) ?> <?= $s['satuan'] ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-warning" onclick="editSampah(<?= $s['id_sampah'] ?>)">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="hapusSampah(<?= $s['id_sampah'] ?>)">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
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
                        <h5 class="modal-title">Tambah Sampah</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="tambah">
                        <div class="mb-3">
                            <label class="form-label">Nama Sampah</label>
                            <input type="text" class="form-control" name="nama_sampah" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kategori</label>
                            <input type="text" class="form-control" name="kategori" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Satuan</label>
                            <input type="text" class="form-control" name="satuan" value="kg" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Harga Beli (per kg)</label>
                            <input type="number" class="form-control" name="harga_beli" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Harga Jual (per kg)</label>
                            <input type="number" class="form-control" name="harga_jual" required>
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
                        <h5 class="modal-title">Edit Sampah</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id_sampah" id="edit_id">
                        <div class="mb-3">
                            <label class="form-label">Nama Sampah</label>
                            <input type="text" class="form-control" name="nama_sampah" id="edit_nama" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kategori</label>
                            <input type="text" class="form-control" name="kategori" id="edit_kategori" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Satuan</label>
                            <input type="text" class="form-control" name="satuan" id="edit_satuan" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Harga Beli (per kg)</label>
                            <input type="number" class="form-control" name="harga_beli" id="edit_harga_beli" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Harga Jual (per kg)</label>
                            <input type="number" class="form-control" name="harga_jual" id="edit_harga_jual" required>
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
        <input type="hidden" name="id_sampah" id="delete_id">
    </form>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#sampahTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json'
                }
            });
        });

        function editSampah(id) {
            $.ajax({
                url: 'get_sampah.php',
                type: 'GET',
                data: {id: id},
                dataType: 'json',
                success: function(data) {
                    $('#edit_id').val(data.id_sampah);
                    $('#edit_nama').val(data.nama_sampah);
                    $('#edit_kategori').val(data.kategori);
                    $('#edit_satuan').val(data.satuan);
                    $('#edit_harga_beli').val(data.harga_beli);
                    $('#edit_harga_jual').val(data.harga_jual);
                    $('#editModal').modal('show');
                }
            });
        }

        function hapusSampah(id) {
            if (confirm('Yakin ingin menghapus data ini?')) {
                $('#delete_id').val(id);
                $('#deleteForm').submit();
            }
        }
    </script>
</body>
</html>