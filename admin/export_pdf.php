<?php
// admin/export_pdf.php
require_once '../config/database.php';
checkRole('admin');

$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');

// Gunakan library DomPDF
require_once '../../vendor/autoload.php';
use Dompdf\Dompdf;

$query = "SELECT ts.*, n.nama as nama_nasabah, p.nama as nama_petugas 
          FROM transaksi_setor ts 
          JOIN nasabah n ON ts.id_nasabah = n.id_nasabah 
          JOIN petugas p ON ts.id_petugas = p.id_petugas 
          WHERE DATE(ts.tanggal_transaksi) BETWEEN ? AND ? 
          ORDER BY ts.tanggal_transaksi DESC";
$stmt = $pdo->prepare($query);
$stmt->execute([$tanggal_awal, $tanggal_akhir]);
$transaksi = $stmt->fetchAll();

$html = '<h2 style="text-align:center;">Laporan Bank Sampah</h2>';
$html .= '<p style="text-align:center;">Periode: ' . $tanggal_awal . ' s/d ' . $tanggal_akhir . '</p>';
$html .= '<table border="1" width="100%" cellpadding="5">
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
            <tbody>';

foreach ($transaksi as $t) {
    $html .= '<tr>
                <td>' . $t['no_transaksi'] . '</td>
                <td>' . $t['tanggal_transaksi'] . '</td>
                <td>' . $t['nama_nasabah'] . '</td>
                <td>' . $t['nama_petugas'] . '</td>
                <td>' . number_format($t['total_berat'], 2) . '</td>
                <td>' . number_format($t['total_harga'], 0, ',', '.') . '</td>
            </tr>';
}

$html .= '</tbody></table>';

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream('laporan_bank_sampah_' . date('Ymd') . '.pdf');
?>