<?php
// admin/export_excel.php
require_once '../config/database.php';
checkRole('admin');

$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="laporan_bank_sampah_' . date('Ymd') . '.xls"');

$query = "SELECT ts.*, n.nama as nama_nasabah, p.nama as nama_petugas 
          FROM transaksi_setor ts 
          JOIN nasabah n ON ts.id_nasabah = n.id_nasabah 
          JOIN petugas p ON ts.id_petugas = p.id_petugas 
          WHERE DATE(ts.tanggal_transaksi) BETWEEN ? AND ? 
          ORDER BY ts.tanggal_transaksi DESC";
$stmt = $pdo->prepare($query);
$stmt->execute([$tanggal_awal, $tanggal_akhir]);
$transaksi = $stmt->fetchAll();
?>

<html>
<head>
    <meta charset="UTF-8">
    <title>Laporan Bank Sampah</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h2>Laporan Bank Sampah</h2>
    <p>Periode: <?= $tanggal_awal ?> s/d <?= $tanggal_akhir ?></p>
    <table border="1" cellpadding="5">
        <thead>
            <tr>
                <th>No. Transaksi</th>
                <th>Tanggal</th>
                <th>Nasabah</th>
                <th>Petugas</th>
                <th>Berat (kg)</th>
                <th>Total (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($transaksi as $t): ?>
                <tr>
                    <td><?= $t['no_transaksi'] ?></td>
                    <td><?= $t['tanggal_transaksi'] ?></td>
                    <td><?= $t['nama_nasabah'] ?></td>
                    <td><?= $t['nama_petugas'] ?></td>
                    <td><?= $t['total_berat'] ?></td>
                    <td><?= $t['total_harga'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>