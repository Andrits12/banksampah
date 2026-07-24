<?php
// admin/petugas.php
require_once '../config/database.php';
checkRole('admin');

// Proses CRUD Petugas
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($action == 'tambah') {
        $username = $_POST['username'];
        $password = md5($_POST['password']);
        $nama = $_POST['nama'];
        $role = $_POST['role'];
        $no_telp = $_POST['no_telp'];
        
        // Cek username sudah ada atau belum
        $cek = $pdo->prepare("SELECT COUNT(*) FROM petugas WHERE username = ?");
        $cek->execute([$username]);
        if ($cek->fetchColumn() > 0) {
            $_SESSION['error'] = "Username sudah digunakan!";
        } else {
            $stmt = $pdo->prepare("INSERT INTO petugas (username, password, nama, role, no_telp) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$username, $password, $nama, $role, $no_telp]);
            $_SESSION['success'] = "Petugas berhasil ditambahkan!";
        }
    } elseif ($action == 'update') {
        $id = $_POST['id_petugas'];
        $username = $_POST['username'];
        $nama = $_POST['nama'];
        $role = $_POST['role'];
        $no_telp = $_POST['no_telp'];
        $password = $_POST['password'];
        
        if (!empty($password)) {
            $password = md5($password);
            $stmt = $pdo->prepare("UPDATE petugas SET username=?, password=?, nama=?, role=?, no_telp=? WHERE id_petugas=?");
            $stmt->execute([$username, $password, $nama, $role, $no_telp, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE petugas SET username=?, nama=?, role=?, no_telp=? WHERE id_petugas=?");
            $stmt->execute([$username, $nama, $role, $no_telp, $id]);
        }
        $_SESSION['success'] = "Petugas berhasil diupdate!";
    } elseif ($action == 'delete') {
        $id = $_POST['id_petugas'];
        // Cek apakah petugas sedang digunakan
        $cek = $pdo->prepare("SELECT COUNT(*) FROM transaksi_setor WHERE id_petugas = ?");
        $cek->execute([$id]);
        if ($cek->fetchColumn() > 0) {
            $_SESSION['error'] = "Petugas tidak bisa dihapus karena sudah memiliki transaksi!";
        } else {
            $stmt = $pdo->prepare("DELETE FROM petugas WHERE id_petugas=?");
            $stmt->execute([$id]);
            $_SESSION['success'] = "Petugas berhasil dihapus!";
        }
    }
    header('Location: petugas.php');
    exit();
}

$petugas = $pdo->query("SELECT * FROM petugas ORDER BY id_petugas")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Petugas</title>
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
                <h5 class="page-title">Petugas</h5>
                <div class="topbar-right">
                    <span class="badge-role"><?= ucfirst($_SESSION['role']) ?></span>
                </div>
            </div>
            <div class="page-content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Data Petugas</h1>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahModal">
                        <i class="bi bi-plus-circle"></i> Tambah Petugas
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
                        <table id="petugasTable" class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Nama</th>
                                    <th>Role</th>
                                    <th>No. Telp</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($petugas as $p): ?>
                                    <tr>
                                        <td><?= $p['id_petugas'] ?></td>
                                        <td><?= $p['username'] ?></td>
                                        <td><?= $p['nama'] ?></td>
                                        <td>
                                            <span class="badge bg-<?= $p['role'] == 'admin' ? 'danger' : ($p['role'] == 'petugas' ? 'primary' : 'info') ?>">
                                                <?= $p['role'] ?>
                                            </span>
                                        </td>
                                        <td><?= $p['no_telp'] ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-warning" onclick="editPetugas(<?= $p['id_petugas'] ?>)">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="hapusPetugas(<?= $p['id_petugas'] ?>)">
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
                        <h5 class="modal-title">Tambah Petugas</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="tambah">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" name="nama" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select class="form-select" name="role" required>
                                <option value="admin">Admin</option>
                                <option value="petugas">Petugas</option>
                                <option value="kepala_desa">Kepala Desa</option>
                            </select>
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
                        <h5 class="modal-title">Edit Petugas</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id_petugas" id="edit_id">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" id="edit_username" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password (Kosongkan jika tidak diubah)</label>
                            <input type="password" class="form-control" name="password">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" name="nama" id="edit_nama" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select class="form-select" name="role" id="edit_role" required>
                                <option value="admin">Admin</option>
                                <option value="petugas">Petugas</option>
                                <option value="kepala_desa">Kepala Desa</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">No. Telepon</label>
                            <input type="text" class="form-control" name="no_telp" id="edit_no_telp">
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
        <input type="hidden" name="id_petugas" id="delete_id">
    </form>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#petugasTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json'
                }
            });
        });

        function editPetugas(id) {
            $.ajax({
                url: 'get_petugas.php',
                type: 'GET',
                data: {id: id},
                dataType: 'json',
                success: function(data) {
                    $('#edit_id').val(data.id_petugas);
                    $('#edit_username').val(data.username);
                    $('#edit_nama').val(data.nama);
                    $('#edit_role').val(data.role);
                    $('#edit_no_telp').val(data.no_telp);
                    $('#editModal').modal('show');
                }
            });
        }

        function hapusPetugas(id) {
            if (confirm('Yakin ingin menghapus data ini?')) {
                $('#delete_id').val(id);
                $('#deleteForm').submit();
            }
        }
    </script>
</body>
</html>