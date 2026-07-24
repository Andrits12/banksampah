<?php
// admin/export_pdf.php
require_once '../config/database.php';
checkAccess(['admin', 'petugas', 'kepala_desa']);

// Autoload DomPDF
require_once '../vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$jenis = isset($_GET['jenis']) ? $_GET['jenis'] : 'setoran';
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');

$periode_text = "";
if ($jenis == 'keuangan') {
    $periode_text = "Bulan: " . date('F Y', strtotime($bulan . '-01'));
} else {
    $periode_text = "Periode: " . date('d F Y', strtotime($tanggal_awal)) . " s/d " . date('d F Y', strtotime($tanggal_akhir));
}

$html = '
<h2 style="text-align:center;">Laporan Bank Sampah - ' . ucfirst($jenis) . '</h2>
<p style="text-align:center;">' . $periode_text . '</p>
<table border="1" width="100%" cellpadding="5" style="border-collapse: collapse; font-size: 12px;">
';

if ($jenis == 'setoran') {
    $query = "SELECT 
                ts.no_transaksi, ts.tanggal_transaksi as tanggal, n.nama as nasabah,
                n.no_rekening, ts.total_berat, ts.total_harga,
                GROUP_CONCAT(CONCAT(s.nama_sampah, ' (', ds.berat, ' kg)') SEPARATOR ', ') as detail_sampah,
                p.nama as petugas
              FROM transaksi_setor ts
              JOIN nasabah n ON ts.id_nasabah = n.id_nasabah
              JOIN detail_setor ds ON ts.id_transaksi = ds.id_transaksi
              JOIN sampah s ON ds.id_sampah = s.id_sampah
              JOIN petugas p ON ts.id_petugas = p.id_petugas
              WHERE DATE(ts.tanggal_transaksi) BETWEEN ? AND ?
              GROUP BY ts.id_transaksi
              ORDER BY ts.tanggal_transaksi ASC";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$tanggal_awal, $tanggal_akhir]);
    $data = $stmt->fetchAll();
    
    $total_setoran = 0;
    $total_berat = 0;
    
    $html .= '
    <thead>
        <tr style="background-color: #f2f2f2;">
            <th>No. Transaksi</th>
            <th>Tanggal</th>
            <th>Nasabah</th>
            <th>No. Rekening</th>
            <th>Detail Sampah</th>
            <th>Berat (kg)</th>
            <th>Total (Rp)</th>
            <th>Petugas</th>
        </tr>
    </thead>
    <tbody>';
    
    foreach ($data as $d) {
        $total_setoran += $d['total_harga'];
        $total_berat += $d['total_berat'];
        $html .= '<tr>
            <td>' . $d['no_transaksi'] . '</td>
            <td>' . $d['tanggal'] . '</td>
            <td>' . $d['nasabah'] . '</td>
            <td>' . $d['no_rekening'] . '</td>
            <td>' . $d['detail_sampah'] . '</td>
            <td>' . $d['total_berat'] . '</td>
            <td>' . number_format($d['total_harga'], 0, ',', '.') . '</td>
            <td>' . $d['petugas'] . '</td>
        </tr>';
    }
    
    $html .= '</tbody>
    <tfoot>
        <tr>
            <td colspan="5" style="text-align: right; font-weight: bold;">TOTAL</td>
            <td style="font-weight: bold;">' . $total_berat . '</td>
            <td style="font-weight: bold;">' . number_format($total_setoran, 0, ',', '.') . '</td>
            <td></td>
        </tr>
    </tfoot>';
    
} elseif ($jenis == 'penjualan') {
    $query = "SELECT 
                ps.no_penjualan, ps.tanggal_penjualan as tanggal, s.nama_sampah,
                ps.berat, ps.harga_jual, ps.total_harga, ps.nama_pengepul,
                p.nama as petugas
              FROM penjualan_sampah ps
              JOIN sampah s ON ps.id_sampah = s.id_sampah
              JOIN petugas p ON ps.id_petugas = p.id_petugas
              WHERE DATE(ps.tanggal_penjualan) BETWEEN ? AND ?
              ORDER BY ps.tanggal_penjualan ASC";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$tanggal_awal, $tanggal_akhir]);
    $data = $stmt->fetchAll();
    
    $total_penjualan = 0;
    $total_berat = 0;
    
    $html .= '
    <thead>
        <tr style="background-color: #f2f2f2;">
            <th>No. Penjualan</th>
            <th>Tanggal</th>
            <th>Jenis Sampah</th>
            <th>Pengepul</th>
            <th>Berat (kg)</th>
            <th>Harga/kg (Rp)</th>
            <th>Total (Rp)</th>
            <th>Petugas</th>
        </tr>
    </thead>
    <tbody>';
    
    foreach ($data as $d) {
        $total_penjualan += $d['total_harga'];
        $total_berat += $d['berat'];
        $html .= '<tr>
            <td>' . $d['no_penjualan'] . '</td>
            <td>' . $d['tanggal'] . '</td>
            <td>' . $d['nama_sampah'] . '</td>
            <td>' . $d['nama_pengepul'] . '</td>
            <td>' . $d['berat'] . '</td>
            <td>' . number_format($d['harga_jual'], 0, ',', '.') . '</td>
            <td>' . number_format($d['total_harga'], 0, ',', '.') . '</td>
            <td>' . $d['petugas'] . '</td>
        </tr>';
    }
    
    $html .= '</tbody>
    <tfoot>
        <tr>
            <td colspan="4" style="text-align: right; font-weight: bold;">TOTAL</td>
            <td style="font-weight: bold;">' . $total_berat . '</td>
            <td></td>
            <td style="font-weight: bold;">' . number_format($total_penjualan, 0, ',', '.') . '</td>
            <td></td>
        </tr>
    </tfoot>';

} elseif ($jenis == 'kas') {
    $query = "SELECT * FROM buku_kas WHERE tanggal BETWEEN ? AND ? ORDER BY tanggal ASC, id_kas ASC";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$tanggal_awal, $tanggal_akhir]);
    $data = $stmt->fetchAll();
    
    $query_awal = "SELECT saldo FROM buku_kas WHERE tanggal < ? ORDER BY tanggal DESC, id_kas DESC LIMIT 1";
    $stmt = $pdo->prepare($query_awal);
    $stmt->execute([$tanggal_awal]);
    $saldo_awal = $stmt->fetch();
    $saldo_running = $saldo_awal ? $saldo_awal['saldo'] : 0;
    
    $html .= '
    <thead>
        <tr style="background-color: #f2f2f2;">
            <th>No. Transaksi</th>
            <th>Tanggal</th>
            <th>Jenis</th>
            <th>Kategori</th>
            <th>Keterangan</th>
            <th>Masuk (Rp)</th>
            <th>Keluar (Rp)</th>
            <th>Saldo (Rp)</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td colspan="7" style="text-align: right; font-weight: bold;">Saldo Awal</td>
            <td style="font-weight: bold;">' . number_format($saldo_running, 0, ',', '.') . '</td>
        </tr>';
        
    foreach ($data as $d) {
        if ($d['jenis'] == 'masuk') {
            $saldo_running += $d['jumlah'];
        } else {
            $saldo_running -= $d['jumlah'];
        }
        $html .= '<tr>
            <td>' . $d['no_transaksi'] . '</td>
            <td>' . date('Y-m-d', strtotime($d['tanggal'])) . '</td>
            <td>' . ucfirst($d['jenis']) . '</td>
            <td>' . $d['kategori'] . '</td>
            <td>' . $d['keterangan'] . '</td>
            <td>' . ($d['jenis'] == 'masuk' ? number_format($d['jumlah'], 0, ',', '.') : '') . '</td>
            <td>' . ($d['jenis'] == 'keluar' ? number_format($d['jumlah'], 0, ',', '.') : '') . '</td>
            <td>' . number_format($saldo_running, 0, ',', '.') . '</td>
        </tr>';
    }
    
    $html .= '</tbody>
    <tfoot>
        <tr>
            <td colspan="7" style="text-align: right; font-weight: bold;">SALDO AKHIR</td>
            <td style="font-weight: bold;">' . number_format($saldo_running, 0, ',', '.') . '</td>
        </tr>
    </tfoot>';

} elseif ($jenis == 'keuangan') {
    $query = "SELECT 'Pendapatan Setor' as kategori, tanggal_transaksi as tanggal, total_harga as jumlah, 'masuk' as jenis 
              FROM transaksi_setor 
              WHERE MONTH(tanggal_transaksi) = MONTH(?) AND YEAR(tanggal_transaksi) = YEAR(?)
              UNION ALL
              SELECT 'Pendapatan Penjualan' as kategori, tanggal_penjualan as tanggal, total_harga as jumlah, 'masuk' as jenis 
              FROM penjualan_sampah 
              WHERE MONTH(tanggal_penjualan) = MONTH(?) AND YEAR(tanggal_penjualan) = YEAR(?)
              UNION ALL
              SELECT 'Pengeluaran' as kategori, tanggal as tanggal, jumlah, 'keluar' as jenis 
              FROM pengeluaran 
              WHERE MONTH(tanggal) = MONTH(?) AND YEAR(tanggal) = YEAR(?)
              ORDER BY tanggal ASC";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$bulan . '-01', $bulan . '-01', $bulan . '-01', $bulan . '-01', $bulan . '-01', $bulan . '-01']);
    $data = $stmt->fetchAll();
    
    $total_masuk = 0;
    $total_keluar = 0;
    
    $html .= '
    <thead>
        <tr style="background-color: #f2f2f2;">
            <th>Tanggal</th>
            <th>Kategori</th>
            <th>Jenis</th>
            <th>Masuk (Rp)</th>
            <th>Keluar (Rp)</th>
        </tr>
    </thead>
    <tbody>';
    
    foreach ($data as $d) {
        if ($d['jenis'] == 'masuk') {
            $total_masuk += $d['jumlah'];
        } else {
            $total_keluar += $d['jumlah'];
        }
        $html .= '<tr>
            <td>' . date('Y-m-d', strtotime($d['tanggal'])) . '</td>
            <td>' . $d['kategori'] . '</td>
            <td>' . ucfirst($d['jenis']) . '</td>
            <td>' . ($d['jenis'] == 'masuk' ? number_format($d['jumlah'], 0, ',', '.') : '') . '</td>
            <td>' . ($d['jenis'] == 'keluar' ? number_format($d['jumlah'], 0, ',', '.') : '') . '</td>
        </tr>';
    }
    
    $html .= '</tbody>
    <tfoot>
        <tr>
            <td colspan="3" style="text-align: right; font-weight: bold;">TOTAL</td>
            <td style="font-weight: bold;">' . number_format($total_masuk, 0, ',', '.') . '</td>
            <td style="font-weight: bold;">' . number_format($total_keluar, 0, ',', '.') . '</td>
        </tr>
        <tr>
            <td colspan="3" style="text-align: right; font-weight: bold;">LABA / RUGI</td>
            <td colspan="2" style="font-weight: bold; text-align: center;">' . number_format($total_masuk - $total_keluar, 0, ',', '.') . '</td>
        </tr>
    </tfoot>';
}

$html .= '</table>';

// DomPDF setup
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream('laporan_' . $jenis . '_' . date('Ymd_His') . '.pdf');
?>