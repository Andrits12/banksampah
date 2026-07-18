<?php
// admin/setor.php - REVISI dengan notifikasi sukses dan tombol kembali
require_once '../config/database.php';
checkAccess(['admin', 'petugas']);

// Get data untuk dropdown
$nasabah = $pdo->query("SELECT * FROM nasabah WHERE status='aktif' ORDER BY nama")->fetchAll();
$sampah = $pdo->query("SELECT * FROM sampah ORDER BY nama_sampah")->fetchAll();

// Proses transaksi setor
$showSuccess = false;
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'setor') {
    try {
        $pdo->beginTransaction();
        
        $no_transaksi = generateNoTransaksi('TRX');
        $id_nasabah = $_POST['id_nasabah'];
        $id_petugas = $_SESSION['user_id'];
        $total_berat = 0;
        $total_harga = 0;
        
        // Insert transaksi utama
        $stmt = $pdo->prepare("INSERT INTO transaksi_setor (no_transaksi, id_nasabah, id_petugas, total_berat, total_harga) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$no_transaksi, $id_nasabah, $id_petugas, 0, 0]);
        $id_transaksi = $pdo->lastInsertId();
        
        // Insert detail transaksi
        foreach ($_POST['sampah'] as $item) {
            if (!empty($item['id_sampah']) && !empty($item['berat'])) {
                $id_sampah = $item['id_sampah'];
                $berat = $item['berat'];
                
                // Ambil harga sampah
                $sampahData = $pdo->prepare("SELECT harga_beli FROM sampah WHERE id_sampah = ?");
                $sampahData->execute([$id_sampah]);
                $harga = $sampahData->fetch()['harga_beli'];
                
                $subtotal = $berat * $harga;
                $total_berat += $berat;
                $total_harga += $subtotal;
                
                $stmt = $pdo->prepare("INSERT INTO detail_setor (id_transaksi, id_sampah, berat, subtotal) VALUES (?, ?, ?, ?)");
                $stmt->execute([$id_transaksi, $id_sampah, $berat, $subtotal]);
                
                // Update stok sampah
                $stmt = $pdo->prepare("UPDATE sampah SET stok = stok + ? WHERE id_sampah = ?");
                $stmt->execute([$berat, $id_sampah]);
            }
        }
        
        // Update total transaksi
        $stmt = $pdo->prepare("UPDATE transaksi_setor SET total_berat = ?, total_harga = ? WHERE id_transaksi = ?");
        $stmt->execute([$total_berat, $total_harga, $id_transaksi]);
        
        // Update saldo nasabah
        $stmt = $pdo->prepare("UPDATE nasabah SET saldo = saldo + ? WHERE id_nasabah = ?");
        $stmt->execute([$total_harga, $id_nasabah]);
        
        $pdo->commit();
        
        // Ambil nama nasabah
        $stmt = $pdo->prepare("SELECT nama FROM nasabah WHERE id_nasabah = ?");
        $stmt->execute([$id_nasabah]);
        $namaNasabah = $stmt->fetch()['nama'];
        
        $showSuccess = true;
        $successMessage = "
            <div class='text-center'>
                <i class='bi bi-check-circle-fill text-success' style='font-size: 64px;'></i>
                <h4 class='mt-3'>Proses Setor Sampah Berhasil!</h4>
                <hr>
                <div class='row'>
                    <div class='col-md-6'>
                        <strong>No. Transaksi:</strong><br>
                        <span class='badge bg-primary' style='font-size: 16px;'>{$no_transaksi}</span>
                    </div>
                    <div class='col-md-6'>
                        <strong>Nasabah:</strong><br>
                        <span>{$namaNasabah}</span>
                    </div>
                </div>
                <div class='row mt-2'>
                    <div class='col-md-6'>
                        <strong>Total Berat:</strong><br>
                        <span class='badge bg-info' style='font-size: 16px;'>" . number_format($total_berat, 2) . " kg</span>
                    </div>
                    <div class='col-md-6'>
                        <strong>Total Harga:</strong><br>
                        <span class='badge bg-success' style='font-size: 16px;'>Rp " . number_format($total_harga, 0, ',', '.') . "</span>
                    </div>
                </div>
                <hr>
                <div class='d-grid gap-2 d-md-flex justify-content-md-center'>
                    <a href='setor.php' class='btn btn-primary me-md-2'>
                        <i class='bi bi-plus-circle'></i> Setor Lagi
                    </a>
                    <a href='dashboard.php' class='btn btn-secondary'>
                        <i class='bi bi-house'></i> Ke Dashboard
                    </a>
                </div>
            </div>
        ";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Terjadi kesalahan: " . $e->getMessage();
        header('Location: setor.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setor Sampah</title>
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
        .success-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }
        .success-modal {
            background: white;
            border-radius: 15px;
            padding: 40px;
            max-width: 500px;
            width: 90%;
            animation: slideDown 0.5s ease;
        }
        @keyframes slideDown {
            from {
                transform: translateY(-100px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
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
                    <h1 class="h2">Setor Sampah</h1>
                    <div>
                        <span class="badge bg-success"><?= $_SESSION['role'] ?></span>
                        <span class="badge bg-primary"><?= $_SESSION['nama'] ?></span>
                    </div>
                </div>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?= $_SESSION['error'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <!-- Form Setor Sampah -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Form Setor Sampah</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="formSetor">
                                    <input type="hidden" name="action" value="setor">
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-6">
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
                                        <div class="col-md-6">
                                            <label class="form-label">Tanggal</label>
                                            <input type="date" class="form-control" name="tanggal" value="<?= date('Y-m-d') ?>" readonly>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Detail Sampah</label>
                                        <div id="sampahContainer">
                                            <div class="row mb-2 sampah-row">
                                                <div class="col-md-5">
                                                    <select class="form-select" name="sampah[0][id_sampah]" required>
                                                        <option value="">-- Pilih Sampah --</option>
                                                        <?php foreach ($sampah as $s): ?>
                                                            <option value="<?= $s['id_sampah'] ?>" data-harga="<?= $s['harga_beli'] ?>">
                                                                <?= $s['nama_sampah'] ?> - Rp <?= number_format($s['harga_beli'], 0, ',', '.') ?>/kg
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-3">
                                                    <input type="number" class="form-control" name="sampah[0][berat]" placeholder="Berat (kg)" step="0.01" required>
                                                </div>
                                                <div class="col-md-3">
                                                    <input type="text" class="form-control subtotal" placeholder="Subtotal" readonly>
                                                </div>
                                                <div class="col-md-1">
                                                    <button type="button" class="btn btn-danger remove-row">
                                                        <i class="bi bi-x"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-success btn-sm mt-2" id="addRow">
                                            <i class="bi bi-plus-circle"></i> Tambah Sampah
                                        </button>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Total Berat</label>
                                            <input type="text" class="form-control" id="totalBerat" readonly value="0 kg">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Total Harga</label>
                                            <input type="text" class="form-control" id="totalHarga" readonly value="Rp 0">
                                        </div>
                                    </div>

                                    <button type="submit" class="btn btn-primary" id="btnSetor">
                                        <i class="bi bi-check-circle"></i> Proses Setor
                                    </button>
                                    <a href="dashboard.php" class="btn btn-secondary">
                                        <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
                                    </a>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informasi</h5>
                            </div>
                            <div class="card-body">
                                <h6>Harga Sampah Saat Ini:</h6>
                                <?php foreach ($sampah as $s): ?>
                                    <div class="d-flex justify-content-between mb-1">
                                        <span><?= $s['nama_sampah'] ?></span>
                                        <span class="badge bg-success">Rp <?= number_format($s['harga_beli'], 0, ',', '.') ?>/kg</span>
                                    </div>
                                <?php endforeach; ?>
                                <hr>
                                <div class="text-center">
                                    <i class="bi bi-recycle text-success" style="font-size: 48px;"></i>
                                    <p class="mt-2">Pastikan data yang dimasukkan sudah benar</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal Notifikasi Sukses -->
    <?php if ($showSuccess): ?>
    <div class="success-overlay" id="successOverlay">
        <div class="success-modal">
            <?= $successMessage ?>
        </div>
    </div>
    <script>
        // Auto close setelah 10 detik
        setTimeout(function() {
            document.getElementById('successOverlay').style.display = 'none';
        }, 10000);
    </script>
    <?php endif; ?>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let rowIndex = 1;

        $('#addRow').click(function() {
            const newRow = `
                <div class="row mb-2 sampah-row">
                    <div class="col-md-5">
                        <select class="form-select" name="sampah[${rowIndex}][id_sampah]" required>
                            <option value="">-- Pilih Sampah --</option>
                            <?php foreach ($sampah as $s): ?>
                                <option value="<?= $s['id_sampah'] ?>" data-harga="<?= $s['harga_beli'] ?>">
                                    <?= $s['nama_sampah'] ?> - Rp <?= number_format($s['harga_beli'], 0, ',', '.') ?>/kg
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <input type="number" class="form-control" name="sampah[${rowIndex}][berat]" placeholder="Berat (kg)" step="0.01" required>
                    </div>
                    <div class="col-md-3">
                        <input type="text" class="form-control subtotal" placeholder="Subtotal" readonly>
                    </div>
                    <div class="col-md-1">
                        <button type="button" class="btn btn-danger remove-row">
                            <i class="bi bi-x"></i>
                        </button>
                    </div>
                </div>
            `;
            $('#sampahContainer').append(newRow);
            rowIndex++;
            calculateTotal();
        });

        $(document).on('click', '.remove-row', function() {
            if ($('.sampah-row').length > 1) {
                $(this).closest('.sampah-row').remove();
                calculateTotal();
            }
        });

        $(document).on('change', '.sampah-row select, .sampah-row input[type="number"]', function() {
            calculateTotal();
        });

        function calculateTotal() {
            let totalBerat = 0;
            let totalHarga = 0;

            $('.sampah-row').each(function() {
                const select = $(this).find('select');
                const berat = parseFloat($(this).find('input[type="number"]').val()) || 0;
                const harga = parseFloat(select.find('option:selected').data('harga')) || 0;
                const subtotal = berat * harga;

                $(this).find('.subtotal').val(subtotal > 0 ? 'Rp ' + subtotal.toLocaleString('id-ID') : '');
                
                totalBerat += berat;
                totalHarga += subtotal;
            });

            $('#totalBerat').val(totalBerat.toFixed(2) + ' kg');
            $('#totalHarga').val('Rp ' + totalHarga.toLocaleString('id-ID'));
        }

        // Validasi form sebelum submit
        $('#formSetor').submit(function(e) {
            const totalBerat = parseFloat($('#totalBerat').val()) || 0;
            if (totalBerat <= 0) {
                e.preventDefault();
                alert('Minimal 1 item sampah dengan berat lebih dari 0!');
                return false;
            }
            
            // Disable button untuk menghindari double submit
            $('#btnSetor').prop('disabled', true);
            $('#btnSetor').html('<i class="bi bi-hourglass-split"></i> Memproses...');
            return true;
        });
    </script>
</body>
</html>