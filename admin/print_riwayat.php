<?php
// admin/print_riwayat.php
require_once '../config/database.php';
checkRole('admin');

$id_nasabah = isset($_GET['id']) ? $_GET['id'] : 0;

if ($id_nasabah == 0) {
    header('Location: nasabah.php');
    exit();
}

// Ambil data nasabah
$stmt = $pdo->prepare("SELECT * FROM nasabah WHERE id_nasabah = ?");
$stmt->execute([$id_nasabah]);
$nasabah = $stmt->fetch();

if (!$nasabah) {
    header('Location: nasabah.php');
    exit();
}

// Ambil riwayat setor sampah dengan detail
$querySetor = "SELECT 
                ts.no_transaksi,
                ts.tanggal_transaksi as tanggal,
                ts.total_berat as total_berat,
                ts.total_harga as total_harga,
                (
                    SELECT GROUP_CONCAT(
                        CONCAT(
                            s.nama_sampah, 
                            '||', 
                            ds.berat, 
                            '||', 
                            s.harga_beli,
                            '||',
                            ds.subtotal
                        ) SEPARATOR ';;'
                    ) 
                    FROM detail_setor ds 
                    JOIN sampah s ON ds.id_sampah = s.id_sampah 
                    WHERE ds.id_transaksi = ts.id_transaksi
                ) as detail_sampah
              FROM transaksi_setor ts
              WHERE ts.id_nasabah = ?
              ORDER BY ts.tanggal_transaksi DESC";

$stmt = $pdo->prepare($querySetor);
$stmt->execute([$id_nasabah]);
$setor = $stmt->fetchAll();

// Ambil riwayat penarikan
$queryPenarikan = "SELECT 
                    no_penarikan as no_transaksi,
                    tanggal_penarikan as tanggal,
                    jumlah,
                    keterangan
                  FROM penarikan
                  WHERE id_nasabah = ?
                  ORDER BY tanggal_penarikan DESC";

$stmt = $pdo->prepare($queryPenarikan);
$stmt->execute([$id_nasabah]);
$penarikan = $stmt->fetchAll();

// Hitung total
$totalSetor = array_sum(array_column($setor, 'total_harga'));
$totalBerat = array_sum(array_column($setor, 'total_berat'));
$totalPenarikan = array_sum(array_column($penarikan, 'jumlah'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Riwayat - <?= $nasabah['nama'] ?></title>
    
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="print-container" id="printArea">
        <!-- Tombol Aksi (Tidak tampil saat print) -->
        <div class="no-print text-center" style="margin-bottom: 20px;">
            <button onclick="window.print()" class="btn-print">
                <i class="bi bi-printer"></i> 🖨️ Print / Cetak
            </button>
            <a href="riwayat_nasabah.php?id=<?= $id_nasabah ?>" class="btn-back">
                ⬅ Kembali
            </a>
        </div>

        <!-- Header -->
        <div class="header">
            <h1>Bank Sampah</h1>
            <h2>Laporan Riwayat Nasabah</h2>
            <div class="subtitle">Dicetak: <?= date('d F Y H:i:s') ?></div>
        </div>

        <!-- Informasi Nasabah -->
        <div class="info-nasabah">
            <table>
                <tr>
                    <td class="label">Nama Nasabah</td>
                    <td>: <?= $nasabah['nama'] ?></td>
                    <td class="label">No. Rekening</td>
                    <td>: <?= $nasabah['no_rekening'] ?></td>
                </tr>
                <tr>
                    <td class="label">Alamat</td>
                    <td>: <?= $nasabah['alamat'] ?: '-' ?></td>
                    <td class="label">No. Telepon</td>
                    <td>: <?= $nasabah['no_telp'] ?: '-' ?></td>
                </tr>
                <tr>
                    <td class="label">Status</td>
                    <td>: <?= ucfirst($nasabah['status']) ?></td>
                    <td class="label">Tanggal Daftar</td>
                    <td>: <?= date('d F Y', strtotime($nasabah['tanggal_daftar'])) ?></td>
                </tr>
                <tr>
                    <td colspan="4" style="text-align: center; padding-top: 10px;">
                        <div class="total-saldo">
                            Saldo Akhir: <span>Rp <?= number_format($nasabah['saldo'], 0, ',', '.') ?></span>
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Ringkasan -->
        <table style="margin-bottom: 20px;">
            <tr>
                <td style="border: none; width: 25%; text-align: center; background: #d4edda; padding: 10px; border-radius: 5px;">
                    <div><strong>Total Setor</strong></div>
                    <div style="font-size: 18px; font-weight: bold; color: #28a745;">
                        Rp <?= number_format($totalSetor, 0, ',', '.') ?>
                    </div>
                </td>
                <td style="border: none; width: 25%; text-align: center; background: #d1ecf1; padding: 10px; border-radius: 5px;">
                    <div><strong>Total Berat</strong></div>
                    <div style="font-size: 18px; font-weight: bold; color: #17a2b8;">
                        <?= number_format($totalBerat, 2) ?> kg
                    </div>
                </td>
                <td style="border: none; width: 25%; text-align: center; background: #f8d7da; padding: 10px; border-radius: 5px;">
                    <div><strong>Total Penarikan</strong></div>
                    <div style="font-size: 18px; font-weight: bold; color: #dc3545;">
                        Rp <?= number_format($totalPenarikan, 0, ',', '.') ?>
                    </div>
                </td>
                <td style="border: none; width: 25%; text-align: center; background: #fff3cd; padding: 10px; border-radius: 5px;">
                    <div><strong>Total Transaksi</strong></div>
                    <div style="font-size: 18px; font-weight: bold; color: #ffc107;">
                        <?= count($setor) + count($penarikan) ?>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Riwayat Setor Sampah -->
        <div class="section-title">A. RIWAYAT SETOR SAMPAH</div>
        
        <?php if (count($setor) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th style="width: 15%;">No. Transaksi</th>
                    <th style="width: 15%;">Tanggal</th>
                    <th style="width: 40%;">Detail Sampah</th>
                    <th style="width: 15%;">Total Berat</th>
                    <th style="width: 15%;">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($setor as $s): ?>
                    <tr>
                        <td><strong><?= $s['no_transaksi'] ?></strong></td>
                        <td><?= date('d/m/Y H:i', strtotime($s['tanggal'])) ?></td>
                        <td>
                            <?php 
                            $details = explode(';;', $s['detail_sampah']);
                            foreach ($details as $detail):
                                if (empty($detail)) continue;
                                list($nama, $berat, $harga, $subtotal) = explode('||', $detail);
                            ?>
                                <div class="detail-item">
                                    <?= $nama ?> 
                                    (<?= number_format($berat, 2) ?> kg × Rp <?= number_format($harga, 0, ',', '.') ?>)
                                    = Rp <?= number_format($subtotal, 0, ',', '.') ?>
                                </div>
                            <?php endforeach; ?>
                        </td>
                        <td class="text-center"><?= number_format($s['total_berat'], 2) ?> kg</td>
                        <td class="text-right text-success">
                            <strong>Rp <?= number_format($s['total_harga'], 0, ',', '.') ?></strong>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="table-total">
                    <td colspan="3" class="text-right"><strong>TOTAL SETOR</strong></td>
                    <td class="text-center"><strong><?= number_format($totalBerat, 2) ?> kg</strong></td>
                    <td class="text-right text-success">
                        <strong>Rp <?= number_format($totalSetor, 0, ',', '.') ?></strong>
                    </td>
                </tr>
            </tfoot>
        </table>
        <?php else: ?>
        <p style="text-align: center; padding: 20px; background: #f5f5f5; border-radius: 5px;">
            <em>Belum ada riwayat setor sampah</em>
        </p>
        <?php endif; ?>

        <!-- Riwayat Penarikan -->
        <div class="section-title warning">B. RIWAYAT PENARIKAN</div>
        
        <?php if (count($penarikan) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th style="width: 20%;">No. Transaksi</th>
                    <th style="width: 20%;">Tanggal</th>
                    <th style="width: 40%;">Keterangan</th>
                    <th style="width: 20%;">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($penarikan as $p): ?>
                    <tr>
                        <td><strong><?= $p['no_transaksi'] ?></strong></td>
                        <td><?= date('d/m/Y H:i', strtotime($p['tanggal'])) ?></td>
                        <td><?= $p['keterangan'] ?: '-' ?></td>
                        <td class="text-right text-danger">
                            <strong>Rp <?= number_format($p['jumlah'], 0, ',', '.') ?></strong>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="table-total">
                    <td colspan="3" class="text-right"><strong>TOTAL PENARIKAN</strong></td>
                    <td class="text-right text-danger">
                        <strong>Rp <?= number_format($totalPenarikan, 0, ',', '.') ?></strong>
                    </td>
                </tr>
            </tfoot>
        </table>
        <?php else: ?>
        <p style="text-align: center; padding: 20px; background: #f5f5f5; border-radius: 5px;">
            <em>Belum ada riwayat penarikan</em>
        </p>
        <?php endif; ?>

        <!-- Saldo Akhir -->
        <div style="margin-top: 30px; padding: 15px; background: #28a745; color: white; border-radius: 5px; text-align: center;">
            <table style="width: 100%; margin: 0; border: none;">
                <tr>
                    <td style="border: none; width: 33%; text-align: center; font-size: 14px;">
                        Total Setor<br>
                        <strong style="font-size: 18px;">Rp <?= number_format($totalSetor, 0, ',', '.') ?></strong>
                    </td>
                    <td style="border: none; width: 33%; text-align: center; font-size: 14px;">
                        Total Penarikan<br>
                        <strong style="font-size: 18px;">Rp <?= number_format($totalPenarikan, 0, ',', '.') ?></strong>
                    </td>
                    <td style="border: none; width: 34%; text-align: center; font-size: 14px; background: rgba(255,255,255,0.2); border-radius: 5px; padding: 10px;">
                        SALDO AKHIR<br>
                        <strong style="font-size: 22px;">Rp <?= number_format($nasabah['saldo'], 0, ',', '.') ?></strong>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>
                Laporan ini dicetak secara otomatis dari sistem Bank Sampah<br>
                <?= date('d F Y H:i:s') ?> - Dinas Lingkungan Hidup
            </p>
        </div>
    </div>

    <script>
        // Auto print saat halaman dimuat (jika ada parameter print=1)
        <?php if (isset($_GET['print']) && $_GET['print'] == 1): ?>
        window.onload = function() {
            window.print();
        }
        <?php endif; ?>
    </script>
</body>
</html>