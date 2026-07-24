<?php
// admin/export_excel.php
require_once '../config/database.php';
checkAccess(['admin', 'petugas', 'kepala_desa']);

$jenis = isset($_GET['jenis']) ? $_GET['jenis'] : 'setoran';
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');

header('Content-Type: application/vnd.ms-excel');
$filename = 'laporan_' . $jenis . '_' . date('Ymd_His') . '.xls';
header('Content-Disposition: attachment; filename="' . $filename . '"');
?>
<html>
<head>
    <meta charset="UTF-8">
    <title>Laporan Bank Sampah - <?= ucfirst($jenis) ?></title>
    <style>
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #000; padding: 5px; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <h2>Laporan Bank Sampah - <?= ucfirst($jenis) ?></h2>
    <p>
        <?php 
        if ($jenis == 'keuangan') {
            echo "Bulan: " . date('F Y', strtotime($bulan . '-01'));
        } else {
            echo "Periode: " . date('d F Y', strtotime($tanggal_awal)) . " s/d " . date('d F Y', strtotime($tanggal_akhir));
        }
        ?>
    </p>

    <?php if ($jenis == 'setoran'): ?>
        <?php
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
        ?>
        <table>
            <thead>
                <tr>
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
            <tbody>
                <?php foreach ($data as $d): 
                    $total_setoran += $d['total_harga'];
                    $total_berat += $d['total_berat'];
                ?>
                <tr>
                    <td><?= $d['no_transaksi'] ?></td>
                    <td><?= $d['tanggal'] ?></td>
                    <td><?= $d['nasabah'] ?></td>
                    <td><?= $d['no_rekening'] ?></td>
                    <td><?= $d['detail_sampah'] ?></td>
                    <td><?= $d['total_berat'] ?></td>
                    <td><?= $d['total_harga'] ?></td>
                    <td><?= $d['petugas'] ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5" style="text-align: right; font-weight: bold;">TOTAL</td>
                    <td style="font-weight: bold;"><?= $total_berat ?></td>
                    <td style="font-weight: bold;"><?= $total_setoran ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

    <?php elseif ($jenis == 'penjualan'): ?>
        <?php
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
        ?>
        <table>
            <thead>
                <tr>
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
            <tbody>
                <?php foreach ($data as $d): 
                    $total_penjualan += $d['total_harga'];
                    $total_berat += $d['berat'];
                ?>
                <tr>
                    <td><?= $d['no_penjualan'] ?></td>
                    <td><?= $d['tanggal'] ?></td>
                    <td><?= $d['nama_sampah'] ?></td>
                    <td><?= $d['nama_pengepul'] ?></td>
                    <td><?= $d['berat'] ?></td>
                    <td><?= $d['harga_jual'] ?></td>
                    <td><?= $d['total_harga'] ?></td>
                    <td><?= $d['petugas'] ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" style="text-align: right; font-weight: bold;">TOTAL</td>
                    <td style="font-weight: bold;"><?= $total_berat ?></td>
                    <td></td>
                    <td style="font-weight: bold;"><?= $total_penjualan ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

    <?php elseif ($jenis == 'kas'): ?>
        <?php
        $query = "SELECT * FROM buku_kas WHERE tanggal BETWEEN ? AND ? ORDER BY tanggal ASC, id_kas ASC";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$tanggal_awal, $tanggal_akhir]);
        $data = $stmt->fetchAll();
        
        $query_awal = "SELECT saldo FROM buku_kas WHERE tanggal < ? ORDER BY tanggal DESC, id_kas DESC LIMIT 1";
        $stmt = $pdo->prepare($query_awal);
        $stmt->execute([$tanggal_awal]);
        $saldo_awal = $stmt->fetch();
        $saldo_running = $saldo_awal ? $saldo_awal['saldo'] : 0;
        ?>
        <table>
            <thead>
                <tr>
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
                    <td style="font-weight: bold;"><?= $saldo_running ?></td>
                </tr>
                <?php foreach ($data as $d): 
                    if ($d['jenis'] == 'masuk') {
                        $saldo_running += $d['jumlah'];
                    } else {
                        $saldo_running -= $d['jumlah'];
                    }
                ?>
                <tr>
                    <td><?= $d['no_transaksi'] ?></td>
                    <td><?= date('Y-m-d', strtotime($d['tanggal'])) ?></td>
                    <td><?= ucfirst($d['jenis']) ?></td>
                    <td><?= $d['kategori'] ?></td>
                    <td><?= $d['keterangan'] ?></td>
                    <td><?= $d['jenis'] == 'masuk' ? $d['jumlah'] : '' ?></td>
                    <td><?= $d['jenis'] == 'keluar' ? $d['jumlah'] : '' ?></td>
                    <td><?= $saldo_running ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="7" style="text-align: right; font-weight: bold;">SALDO AKHIR</td>
                    <td style="font-weight: bold;"><?= $saldo_running ?></td>
                </tr>
            </tfoot>
        </table>

    <?php elseif ($jenis == 'keuangan'): ?>
        <?php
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
        ?>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Kategori</th>
                    <th>Jenis</th>
                    <th>Masuk (Rp)</th>
                    <th>Keluar (Rp)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $d): 
                    if ($d['jenis'] == 'masuk') {
                        $total_masuk += $d['jumlah'];
                    } else {
                        $total_keluar += $d['jumlah'];
                    }
                ?>
                <tr>
                    <td><?= date('Y-m-d', strtotime($d['tanggal'])) ?></td>
                    <td><?= $d['kategori'] ?></td>
                    <td><?= ucfirst($d['jenis']) ?></td>
                    <td><?= $d['jenis'] == 'masuk' ? $d['jumlah'] : '' ?></td>
                    <td><?= $d['jenis'] == 'keluar' ? $d['jumlah'] : '' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align: right; font-weight: bold;">TOTAL</td>
                    <td style="font-weight: bold;"><?= $total_masuk ?></td>
                    <td style="font-weight: bold;"><?= $total_keluar ?></td>
                </tr>
                <tr>
                    <td colspan="3" style="text-align: right; font-weight: bold;">LABA / RUGI</td>
                    <td colspan="2" style="font-weight: bold; text-align: center;"><?= $total_masuk - $total_keluar ?></td>
                </tr>
            </tfoot>
        </table>
    <?php endif; ?>
</body>
</html>