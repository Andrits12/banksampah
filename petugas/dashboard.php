<?php
require_once '../config/database.php';
checkRole('petugas');

// Data untuk dropdown
$nasabah = $pdo->query("SELECT * FROM nasabah WHERE status='aktif' ORDER BY nama")->fetchAll();
$sampah = $pdo->query("SELECT * FROM sampah ORDER BY nama_sampah")->fetchAll();

// Proses transaksi setor (sama seperti admin)
// ... kode proses setor ...

// Proses penarikan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'tarik') {
    $id_nasabah = $_POST['id_nasabah'];
    $jumlah = $_POST['jumlah'];
    $id_petugas = $_SESSION['user_id'];
    
    try {
        $pdo->beginTransaction();
        
        // Cek saldo nasabah
        $cekSaldo = $pdo->prepare("SELECT saldo FROM nasabah WHERE id_nasabah = ?");
        $cekSaldo->execute([$id_nasabah]);
        $saldo = $cekSaldo->fetch()['saldo'];
        
        if ($saldo < $jumlah) {
            throw new Exception("Saldo tidak mencukupi!");
        }
        
        // Insert penarikan
        $no_penarikan = generateNoTransaksi('PNR');
        $stmt = $pdo->prepare("INSERT INTO penarikan (no_penarikan, id_nasabah, id_petugas, jumlah) VALUES (?, ?, ?, ?)");
        $stmt->execute([$no_penarikan, $id_nasabah, $id_petugas, $jumlah]);
        
        // Update saldo nasabah
        $stmt = $pdo->prepare("UPDATE nasabah SET saldo = saldo - ? WHERE id_nasabah = ?");
        $stmt->execute([$jumlah, $id_nasabah]);
        
        $pdo->commit();
        $_SESSION['success'] = "Penarikan berhasil!";
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = $e->getMessage();
    }
    header('Location: dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Petugas Bank Sampah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">Bank Sampah - Petugas</a>
            <div class="ms-auto">
                <span class="text-white me-3"><?= $_SESSION['nama'] ?></span>
                <a href="../logout.php" class="btn btn-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <!-- Form Setor Sampah -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Setor Sampah</h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['success'])): ?>
                            <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
                            <?php unset($_SESSION['success']); ?>
                        <?php endif; ?>
                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
                            <?php unset($_SESSION['error']); ?>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <input type="hidden" name="action" value="setor">
                            <div class="mb-3">
                                <label class="form-label">Nama Nasabah</label>
                                <select class="form-select" name="id_nasabah" required>
                                    <option value="">-- Pilih Nasabah --</option>
                                    <?php foreach ($nasabah as $n): ?>
                                        <option value="<?= $n['id_nasabah'] ?>">
                                            <?= $n['nama'] ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Jenis Sampah</label>
                                <select class="form-select" name="id_sampah" required>
                                    <option value="">-- Pilih Sampah --</option>
                                    <?php foreach ($sampah as $s): ?>
                                        <option value="<?= $s['id_sampah'] ?>" data-harga="<?= $s['harga_beli'] ?>">
                                            <?= $s['nama_sampah'] ?> - Rp <?= number_format($s['harga_beli'], 0, ',', '.') ?>/kg
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Jumlah (kg)</label>
                                <input type="number" class="form-control" name="berat" step="0.01" required>
                            </div>
                            <button type="submit" class="btn btn-primary">Setor</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Form Penarikan -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-warning">
                        <h5 class="mb-0"><i class="bi bi-cash"></i> Penarikan</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="tarik">
                            <div class="mb-3">
                                <label class="form-label">Nama Nasabah</label>
                                <select class="form-select" name="id_nasabah" required>
                                    <option value="">-- Pilih Nasabah --</option>
                                    <?php foreach ($nasabah as $n): ?>
                                        <option value="<?= $n['id_nasabah'] ?>" data-saldo="<?= $n['saldo'] ?>">
                                            <?= $n['nama'] ?> (Saldo: Rp <?= number_format($n['saldo'], 0, ',', '.') ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Jumlah Penarikan</label>
                                <input type="number" class="form-control" name="jumlah" required>
                            </div>
                            <button type="submit" class="btn btn-warning">Tarik</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Riwayat Transaksi -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Riwayat Transaksi Hari Ini</h5>
            </div>
            <div class="card-body">
                <?php
                $query = "SELECT ts.*, n.nama as nama_nasabah 
                          FROM transaksi_setor ts 
                          JOIN nasabah n ON ts.id_nasabah = n.id_nasabah 
                          WHERE DATE(ts.tanggal_transaksi) = CURDATE() 
                          ORDER BY ts.tanggal_transaksi DESC 
                          LIMIT 10";
                $riwayat = $pdo->query($query)->fetchAll();
                ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>No. Transaksi</th>
                            <th>Nasabah</th>
                            <th>Berat (kg)</th>
                            <th>Total (Rp)</th>
                            <th>Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($riwayat as $r): ?>
                            <tr>
                                <td><?= $r['no_transaksi'] ?></td>
                                <td><?= $r['nama_nasabah'] ?></td>
                                <td><?= number_format($r['total_berat'], 2) ?></td>
                                <td><?= number_format($r['total_harga'], 0, ',', '.') ?></td>
                                <td><?= date('H:i', strtotime($r['tanggal_transaksi'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>