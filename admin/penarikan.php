<?php
// admin/penarikan.php
require_once '../config/database.php';
checkRole('admin');

// Proses penarikan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'tarik') {
    try {
        $pdo->beginTransaction();
        
        $id_nasabah = $_POST['id_nasabah'];
        $jumlah = $_POST['jumlah'];
        $keterangan = $_POST['keterangan'];
        $id_petugas = $_SESSION['user_id'];
        
        // Cek saldo
        $cekSaldo = $pdo->prepare("SELECT saldo FROM nasabah WHERE id_nasabah = ?");
        $cekSaldo->execute([$id_nasabah]);
        $saldo = $cekSaldo->fetch()['saldo'];
        
        if ($saldo < $jumlah) {
            throw new Exception("Saldo tidak mencukupi! Saldo saat ini: Rp " . number_format($saldo, 0, ',', '.'));
        }
        
        // Insert penarikan
        $no_penarikan = generateNoTransaksi('PNR');
        $stmt = $pdo->prepare("INSERT INTO penarikan (no_penarikan, id_nasabah, id_petugas, jumlah, keterangan) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$no_penarikan, $id_nasabah, $id_petugas, $jumlah, $keterangan]);
        
        // Update saldo nasabah
        $stmt = $pdo->prepare("UPDATE nasabah SET saldo = saldo - ? WHERE id_nasabah = ?");
        $stmt->execute([$jumlah, $id_nasabah]);
        
        // Catat di buku kas bank (pengeluaran kas)
        $no_kas = generateNoTransaksi('KS');
        $saldo_kas_terakhir = $pdo->query("SELECT saldo FROM buku_kas ORDER BY id_kas DESC LIMIT 1")->fetch();
        $saldo_kas_baru = ($saldo_kas_terakhir ? $saldo_kas_terakhir['saldo'] : 0) - $jumlah;
        
        $stmt_kas = $pdo->prepare("INSERT INTO buku_kas (no_transaksi, tanggal, jenis, kategori, keterangan, jumlah, saldo, id_petugas) VALUES (?, CURDATE(), 'keluar', 'Penarikan Nasabah', ?, ?, ?, ?)");
        $keterangan_kas = "Penarikan saldo oleh nasabah ID $id_nasabah - " . $keterangan;
        $stmt_kas->execute([$no_kas, $keterangan_kas, $jumlah, $saldo_kas_baru, $id_petugas]);
        
        $pdo->commit();
        $_SESSION['success'] = "Penarikan berhasil! No. Penarikan: $no_penarikan";
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = $e->getMessage();
    }
    header('Location: penarikan.php');
    exit();
}

$nasabah = $pdo->query("SELECT * FROM nasabah WHERE status='aktif' ORDER BY nama")->fetchAll();
$penarikan = $pdo->query("SELECT p.*, n.nama as nama_nasabah, pg.nama as nama_petugas 
                          FROM penarikan p 
                          JOIN nasabah n ON p.id_nasabah = n.id_nasabah 
                          JOIN petugas pg ON p.id_petugas = pg.id_petugas 
                          ORDER BY p.tanggal_penarikan DESC 
                          LIMIT 20")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penarikan</title>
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
                <h5 class="page-title">Penarikan</h5>
                <div class="topbar-right">
                    <span class="badge-role"><?= ucfirst($_SESSION['role']) ?></span>
                </div>
            </div>
            <div class="page-content">
                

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

                <div class="row">
                    <!-- Form Penarikan -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header bg-warning">
                                <h5 class="mb-0"><i class="bi bi-cash"></i> Form Penarikan</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="tarik">
                                    <div class="mb-3">
                                        <label class="form-label">Pilih Nasabah</label>
                                        <select class="form-select" name="id_nasabah" id="pilihNasabah" required>
                                            <option value="">-- Pilih Nasabah --</option>
                                            <?php foreach ($nasabah as $n): ?>
                                                <option value="<?= $n['id_nasabah'] ?>" data-saldo="<?= $n['saldo'] ?>">
                                                    <?= $n['nama'] ?> (Saldo: Rp <?= number_format($n['saldo'], 0, ',', '.') ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Saldo Saat Ini</label>
                                        <input type="text" class="form-control" id="saldoSaatIni" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Jumlah Penarikan</label>
                                        <div class="input-group">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" class="form-control" name="jumlah" id="jumlahPenarikan" min="0" step="1000" required>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Keterangan</label>
                                        <textarea class="form-control" name="keterangan" rows="2" placeholder="Alasan penarikan (opsional)"></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-warning w-100" id="btnTarik">
                                        <i class="bi bi-cash"></i> Proses Penarikan
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Riwayat Penarikan -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Riwayat Penarikan</h5>
                            </div>
                            <div class="card-body">
                                <table id="penarikanTable" class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>No. Penarikan</th>
                                            <th>Nasabah</th>
                                            <th>Jumlah</th>
                                            <th>Petugas</th>
                                            <th>Tanggal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($penarikan as $p): ?>
                                            <tr>
                                                <td><?= $p['no_penarikan'] ?></td>
                                                <td><?= $p['nama_nasabah'] ?></td>
                                                <td>Rp <?= number_format($p['jumlah'], 0, ',', '.') ?></td>
                                                <td><?= $p['nama_petugas'] ?></td>
                                                <td><?= date('d/m/Y H:i', strtotime($p['tanggal_penarikan'])) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#penarikanTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json'
                },
                order: [[4, 'desc']]
            });
        });

        $('#pilihNasabah').change(function() {
            const saldo = $(this).find(':selected').data('saldo');
            if (saldo !== undefined) {
                $('#saldoSaatIni').val('Rp ' + new Intl.NumberFormat('id-ID').format(saldo));
            } else {
                $('#saldoSaatIni').val('');
            }
        });

        $('#jumlahPenarikan').on('input', function() {
            const jumlah = parseInt($(this).val()) || 0;
            const saldo = parseInt($('#pilihNasabah').find(':selected').data('saldo')) || 0;
            const btn = $('#btnTarik');
            
            if (jumlah > saldo) {
                btn.prop('disabled', true);
                btn.addClass('btn-danger').removeClass('btn-warning');
                btn.html('<i class="bi bi-exclamation-triangle"></i> Saldo Tidak Cukup');
            } else if (jumlah > 0) {
                btn.prop('disabled', false);
                btn.removeClass('btn-danger').addClass('btn-warning');
                btn.html('<i class="bi bi-cash"></i> Proses Penarikan');
            } else {
                btn.prop('disabled', true);
                btn.removeClass('btn-danger').addClass('btn-warning');
                btn.html('<i class="bi bi-cash"></i> Proses Penarikan');
            }
        });
    </script>
</body>
</html>