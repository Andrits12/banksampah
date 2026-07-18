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
    <style>
        @media print {
            body {
                margin: 0;
                padding: 20px;
                font-size: 12px;
            }
            .no-print {
                display: none !important;
            }
            .page-break {
                page-break-after: always;
            }
        }
        
        body {
            font-family: 'Times New Roman', Times, serif;
            margin: 20px;
            padding: 20px;
            background: white;
        }
        
        .print-container {
            max-width: 210mm;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            text-align: center;
            border-bottom: 3px double #333;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        
        .header h1 {
            margin: 0;
            font-size: 24px;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        
        .header h2 {
            margin: 5px 0 0;
            font-size: 18px;
            color: #555;
        }
        
        .header .subtitle {
            font-size: 14px;
            color: #777;
            margin-top: 5px;
        }
        
        .info-nasabah {
            background: #f5f5f5;
            padding: 15px;
            border: 1px solid #ddd;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        
        .info-nasabah table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .info-nasabah td {
            padding: 5px 10px;
            font-size: 13px;
        }
        
        .info-nasabah .label {
            font-weight: bold;
            width: 150px;
        }
        
        .info-nasabah .saldo {
            font-size: 18px;
            font-weight: bold;
            color: #28a745;
        }
        
        .section-title {
            font-size: 16px;
            font-weight: bold;
            padding: 8px 12px;
            margin: 20px 0 10px;
            background: #28a745;
            color: white;
            border-radius: 3px;
        }
        
        .section-title.warning {
            background: #ffc107;
            color: #333;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        
        table th {
            background: #f5f5f5;
            border: 1px solid #ddd;
            padding: 8px 10px;
            text-align: left;
            font-size: 12px;
            font-weight: bold;
        }
        
        table td {
            border: 1px solid #ddd;
            padding: 8px 10px;
            font-size: 12px;
            vertical-align: top;
        }
        
        table .sub-detail {
            padding-left: 20px;
            font-size: 11px;
            color: #555;
        }
        
        .table-total {
            background: #f8f9fa;
            font-weight: bold;
        }
        
        .table-total td {
            border-top: 2px solid #333;
        }
        
        .text-success {
            color: #28a745;
        }
        
        .text-danger {
            color: #dc3545;
        }
        
        .text-center {
            text-align: center;
        }
        
        .text-right {
            text-align: right;
        }
        
        .text-bold {
            font-weight: bold;
        }
        
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
            font-size: 12px;
            color: #777;
            text-align: center;
        }
        
        .btn-print {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 30px;
            font-size: 16px;
            border-radius: 5px;
            cursor: pointer;
            margin: 10px 0;
        }
        
        .btn-print:hover {
            background: #0056b3;
        }
        
        .btn-back {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 30px;
            font-size: 16px;
            border-radius: 5px;
            cursor: pointer;
            margin: 10px 5px;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-back:hover {
            background: #5a6268;
            color: white;
        }
        
        .total-saldo {
            background: #28a745;
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            margin-top: 10px;
        }
        
        .total-saldo span {
            font-size: 20px;
        }
        
        .badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
        }
        
        .badge-success {
            background: #28a745;
            color: white;
        }
        
        .badge-warning {
            background: #ffc107;
            color: #333;
        }
        
        .detail-item {
            padding: 3px 0;
            border-bottom: 1px dashed #eee;
        }
        
        .detail-item:last-child {
            border-bottom: none;
        }
        
        @page {
            size: A4;
            margin: 15mm;
        }
    </style>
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