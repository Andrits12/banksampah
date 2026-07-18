<?php
// admin/laporan.php - VERSI TERBARU DENGAN SEMUA JENIS LAPORAN
require_once '../config/database.php';
checkAccess(['admin', 'petugas', 'kepala_desa']);

// Ambil parameter
$jenis_laporan = isset($_GET['jenis']) ? $_GET['jenis'] : 'setoran';
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');

// ============================================================
// DATA UNTUK SETORAN SAMPAH
// ============================================================
$data_setoran = array();
$total_setoran = 0;
$total_berat = 0;

if ($jenis_laporan == 'setoran') {
    try {
        $query = "SELECT 
                    ts.no_transaksi,
                    ts.tanggal_transaksi as tanggal,
                    n.nama as nasabah,
                    n.no_rekening,
                    ts.total_berat,
                    ts.total_harga,
                    GROUP_CONCAT(CONCAT(s.nama_sampah, ' (', ds.berat, ' kg, Rp ', FORMAT(ds.subtotal, 0), ')') SEPARATOR '<br>') as detail_sampah,
                    p.nama as petugas
                  FROM transaksi_setor ts
                  JOIN nasabah n ON ts.id_nasabah = n.id_nasabah
                  JOIN detail_setor ds ON ts.id_transaksi = ds.id_transaksi
                  JOIN sampah s ON ds.id_sampah = s.id_sampah
                  JOIN petugas p ON ts.id_petugas = p.id_petugas
                  WHERE DATE(ts.tanggal_transaksi) BETWEEN ? AND ?
                  GROUP BY ts.id_transaksi
                  ORDER BY ts.tanggal_transaksi DESC";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$tanggal_awal, $tanggal_akhir]);
        $data_setoran = $stmt->fetchAll();
        
        foreach ($data_setoran as $d) {
            $total_setoran += $d['total_harga'];
            $total_berat += $d['total_berat'];
        }
    } catch (PDOException $e) {
        $error_setoran = "Error: " . $e->getMessage();
    }
}

// ============================================================
// DATA UNTUK PENJUALAN SAMPAH
// ============================================================
$data_penjualan = array();
$total_penjualan = 0;
$total_berat_jual = 0;

if ($jenis_laporan == 'penjualan') {
    try {
        $query = "SELECT 
                    ps.no_penjualan,
                    ps.tanggal_penjualan as tanggal,
                    s.nama_sampah,
                    ps.berat,
                    ps.harga_jual,
                    ps.total_harga,
                    ps.nama_pengepul,
                    ps.no_telp_pengepul,
                    ps.keterangan,
                    p.nama as petugas
                  FROM penjualan_sampah ps
                  JOIN sampah s ON ps.id_sampah = s.id_sampah
                  JOIN petugas p ON ps.id_petugas = p.id_petugas
                  WHERE DATE(ps.tanggal_penjualan) BETWEEN ? AND ?
                  ORDER BY ps.tanggal_penjualan DESC";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$tanggal_awal, $tanggal_akhir]);
        $data_penjualan = $stmt->fetchAll();
        
        foreach ($data_penjualan as $d) {
            $total_penjualan += $d['total_harga'];
            $total_berat_jual += $d['berat'];
        }
    } catch (PDOException $e) {
        $error_penjualan = "Error: " . $e->getMessage();
    }
}

// ============================================================
// DATA UNTUK BUKU KAS
// ============================================================
$data_kas = array();
$saldo_running = 0;

if ($jenis_laporan == 'kas') {
    try {
        $query = "SELECT * FROM buku_kas 
                  WHERE tanggal BETWEEN ? AND ?
                  ORDER BY tanggal ASC, id_kas ASC";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$tanggal_awal, $tanggal_akhir]);
        $data_kas = $stmt->fetchAll();
        
        $query_awal = "SELECT saldo FROM buku_kas 
                       WHERE tanggal < ? 
                       ORDER BY tanggal DESC, id_kas DESC LIMIT 1";
        $stmt = $pdo->prepare($query_awal);
        $stmt->execute([$tanggal_awal]);
        $saldo_awal_kas = $stmt->fetch();
        $saldo_running = $saldo_awal_kas ? $saldo_awal_kas['saldo'] : 0;
        
        foreach ($data_kas as &$d) {
            if ($d['jenis'] == 'masuk') {
                $saldo_running += $d['jumlah'];
            } else {
                $saldo_running -= $d['jumlah'];
            }
            $d['saldo_running'] = $saldo_running;
        }
    } catch (PDOException $e) {
        $error_kas = "Error: " . $e->getMessage();
    }
}

// ============================================================
// DATA UNTUK KEUANGAN BULANAN
// ============================================================
$data_keuangan = array();
$pendapatan_setor = 0;
$pendapatan_jual = 0;
$pengeluaran = 0;
$saldo_awal = 0;
$total_pendapatan = 0;
$saldo_akhir = 0;

if ($jenis_laporan == 'keuangan') {
    try {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_harga), 0) as total FROM transaksi_setor 
                              WHERE MONTH(tanggal_transaksi) = MONTH(?) AND YEAR(tanggal_transaksi) = YEAR(?)");
        $stmt->execute([$bulan . '-01', $bulan . '-01']);
        $pendapatan_setor = $stmt->fetch()['total'];
        
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_harga), 0) as total FROM penjualan_sampah 
                              WHERE MONTH(tanggal_penjualan) = MONTH(?) AND YEAR(tanggal_penjualan) = YEAR(?)");
        $stmt->execute([$bulan . '-01', $bulan . '-01']);
        $pendapatan_jual = $stmt->fetch()['total'];
        
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(jumlah), 0) as total FROM pengeluaran 
                              WHERE MONTH(tanggal) = MONTH(?) AND YEAR(tanggal) = YEAR(?)");
        $stmt->execute([$bulan . '-01', $bulan . '-01']);
        $pengeluaran = $stmt->fetch()['total'];
        
        $stmt = $pdo->prepare("SELECT saldo FROM buku_kas 
                              WHERE tanggal < ? 
                              ORDER BY tanggal DESC, id_kas DESC LIMIT 1");
        $stmt->execute([$bulan . '-01']);
        $saldo_awal_data = $stmt->fetch();
        $saldo_awal = $saldo_awal_data ? $saldo_awal_data['saldo'] : 0;
        
        $total_pendapatan = $pendapatan_setor + $pendapatan_jual;
        $saldo_akhir = $saldo_awal + $total_pendapatan - $pengeluaran;
        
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
                  ORDER BY tanggal DESC";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$bulan . '-01', $bulan . '-01', $bulan . '-01', $bulan . '-01', $bulan . '-01', $bulan . '-01']);
        $data_keuangan = $stmt->fetchAll();
    } catch (PDOException $e) {
        $error_keuangan = "Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Bank Sampah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
    <style>
        .sidebar { min-height: 100vh; background: #2d3436; }
        .sidebar .nav-link { color: #dfe6e9; padding: 10px 20px; border-radius: 5px; margin: 2px 0; }
        .sidebar .nav-link:hover { background: #34495e; color: white; }
        .sidebar .nav-link.active { background: #00b894; color: white; }
        .sidebar .nav-link i { margin-right: 10px; }
        .sidebar .nav .nav .nav-link { padding-left: 40px; font-size: 14px; }
        
        .stat-card { border-radius: 10px; padding: 20px; color: white; }
        .stat-card .number { font-size: 28px; font-weight: bold; }
        
        .badge-jenis { padding: 5px 12px; border-radius: 20px; font-size: 12px; }
        .badge-masuk { background: #d4edda; color: #155724; }
        .badge-keluar { background: #f8d7da; color: #721c24; }
        
        .laporan-header {
            background: linear-gradient(135deg, #2d3436 0%, #000000 100%);
            color: white;
            padding: 20px 30px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .btn-print { background: #007bff; color: white; border: none; padding: 8px 20px; border-radius: 5px; cursor: pointer; }
        .btn-print:hover { background: #0056b3; color: white; }
        .btn-excel { background: #28a745; color: white; border: none; padding: 8px 20px; border-radius: 5px; cursor: pointer; }
        .btn-excel:hover { background: #1e7e34; color: white; }
        .btn-pdf { background: #dc3545; color: white; border: none; padding: 8px 20px; border-radius: 5px; cursor: pointer; }
        .btn-pdf:hover { background: #c82333; color: white; }
        
        .menu-laporan {
            background: white;
            border-radius: 10px;
            padding: 10px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .menu-laporan .nav-link {
            color: #2d3436;
            border-radius: 0;
            padding: 12px 25px;
            border-bottom: 3px solid transparent;
            text-align: center;
        }
        .menu-laporan .nav-link:hover { background: #f8f9fa; }
        .menu-laporan .nav-link.active {
            background: transparent;
            color: #00b894;
            border-bottom: 3px solid #00b894;
            font-weight: bold;
        }
        .menu-laporan .nav-link i { margin-right: 8px; }
        .menu-laporan .nav-link small {
            display: block;
            font-size: 10px;
            color: #999;
            font-weight: normal;
        }
        .menu-laporan .nav-link.active small { color: #00b894; }
        
        .keuangan-summary .item { text-align: center; padding: 15px; border-radius: 8px; margin-bottom: 10px; }
        .keuangan-summary .item.pendapatan { background: #d4edda; border-left: 4px solid #28a745; }
        .keuangan-summary .item.pengeluaran { background: #f8d7da; border-left: 4px solid #dc3545; }
        .keuangan-summary .item.saldo { background: #d1ecf1; border-left: 4px solid #17a2b8; }
        .keuangan-summary .item .label { font-size: 14px; color: #6c757d; }
        .keuangan-summary .item .value { font-size: 22px; font-weight: bold; }
        
        .total-row { background: #f8f9fa; font-weight: bold; }
        .total-row td { border-top: 2px solid #333; }
        .detail-sampah { font-size: 13px; }
        .breadcrumb-item a { color: white; text-decoration: none; }
        .breadcrumb-item a:hover { color: #00b894; }
        .breadcrumb-item.active { color: #ccc; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <main class="col-md-10 ms-sm-auto px-md-4">
                <!-- Header -->
                <div class="laporan-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h2><i class="bi bi-file-earmark-text"></i> Laporan Bank Sampah</h2>
                            <nav aria-label="breadcrumb">
                                <ol class="breadcrumb mb-0">
                                    <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                                    <li class="breadcrumb-item active">Laporan</li>
                                </ol>
                            </nav>
                            <small style="color: #ccc;">
                                <?php 
                                if ($jenis_laporan == 'setoran' || $jenis_laporan == 'penjualan' || $jenis_laporan == 'kas') {
                                    echo "Periode: " . date('d F Y', strtotime($tanggal_awal)) . " - " . date('d F Y', strtotime($tanggal_akhir));
                                } else {
                                    echo "Bulan: " . date('F Y', strtotime($bulan . '-01'));
                                }
                                ?>
                            </small>
                        </div>
                        <div>
                            <button class="btn-print" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
                            <button class="btn-excel" onclick="alert('Fitur export Excel akan segera ditambahkan')"><i class="bi bi-file-excel"></i> Excel</button>
                            <button class="btn-pdf" onclick="alert('Fitur export PDF akan segera ditambahkan')"><i class="bi bi-file-pdf"></i> PDF</button>
                        </div>
                    </div>
                </div>

                <!-- MENU LAPORAN -->
                <div class="menu-laporan">
                    <ul class="nav nav-pills justify-content-center">
                        <li class="nav-item">
                            <a class="nav-link <?php echo $jenis_laporan == 'setoran' ? 'active' : ''; ?>" 
                               href="?jenis=setoran&tanggal_awal=<?php echo $tanggal_awal; ?>&tanggal_akhir=<?php echo $tanggal_akhir; ?>">
                                <i class="bi bi-box-arrow-in-right text-success"></i> Setoran Sampah
                                <small>Nasabah → Bank</small>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $jenis_laporan == 'penjualan' ? 'active' : ''; ?>" 
                               href="?jenis=penjualan&tanggal_awal=<?php echo $tanggal_awal; ?>&tanggal_akhir=<?php echo $tanggal_akhir; ?>">
                                <i class="bi bi-box-arrow-right text-warning"></i> Penjualan Sampah
                                <small>Bank → Pengepul</small>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $jenis_laporan == 'kas' ? 'active' : ''; ?>" 
                               href="?jenis=kas&tanggal_awal=<?php echo $tanggal_awal; ?>&tanggal_akhir=<?php echo $tanggal_akhir; ?>">
                                <i class="bi bi-book text-info"></i> Buku Kas
                                <small>Transaksi Keuangan</small>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $jenis_laporan == 'keuangan' ? 'active' : ''; ?>" 
                               href="?jenis=keuangan&bulan=<?php echo $bulan; ?>">
                                <i class="bi bi-graph-up text-primary"></i> Keuangan Bulanan
                                <small>Pendapatan & Pengeluaran</small>
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <input type="hidden" name="jenis" value="<?php echo $jenis_laporan; ?>">
                            <?php if ($jenis_laporan == 'keuangan'): ?>
                            <div class="col-md-4">
                                <label class="form-label">Bulan</label>
                                <input type="month" class="form-control" name="bulan" value="<?php echo $bulan; ?>">
                            </div>
                            <?php else: ?>
                            <div class="col-md-4">
                                <label class="form-label">Tanggal Awal</label>
                                <input type="date" class="form-control" name="tanggal_awal" value="<?php echo $tanggal_awal; ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tanggal Akhir</label>
                                <input type="date" class="form-control" name="tanggal_akhir" value="<?php echo $tanggal_akhir; ?>">
                            </div>
                            <?php endif; ?>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Filter</button>
                                <a href="?jenis=<?php echo $jenis_laporan; ?>" class="btn btn-secondary ms-2">
                                    <i class="bi bi-arrow-counterclockwise"></i> Reset
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- ========================================================== -->
                <!-- 1. LAPORAN SETORAN SAMPAH (Nasabah → Bank) -->
                <!-- ========================================================== -->
                <?php if ($jenis_laporan == 'setoran'): ?>
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-box-arrow-in-right"></i> Laporan Setoran Sampah (Nasabah → Bank)</h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <div class="stat-card" style="background: linear-gradient(135deg, #00b894 0%, #00cec9 100%);">
                                    <small>Total Setoran</small>
                                    <div class="number">Rp <?php echo number_format($total_setoran, 0, ',', '.'); ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                    <small>Total Berat</small>
                                    <div class="number"><?php echo number_format($total_berat, 2); ?> kg</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                                    <small>Jumlah Transaksi</small>
                                    <div class="number"><?php echo count($data_setoran); ?></div>
                                </div>
                            </div>
                        </div>

                        <?php if (isset($error_setoran)): ?>
                        <div class="alert alert-danger"><?php echo $error_setoran; ?></div>
                        <?php endif; ?>

                        <?php if (count($data_setoran) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" id="laporanSetoranTable">
                                <thead>
                                    <tr>
                                        <th>No. Transaksi</th>
                                        <th>Tanggal</th>
                                        <th>Nasabah</th>
                                        <th>No. Rekening</th>
                                        <th>Detail Sampah</th>
                                        <th>Berat</th>
                                        <th>Total</th>
                                        <th>Petugas</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($data_setoran as $d): ?>
                                    <tr>
                                        <td><span class="badge bg-secondary"><?php echo $d['no_transaksi']; ?></span></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($d['tanggal'])); ?></td>
                                        <td><?php echo $d['nasabah']; ?></td>
                                        <td><?php echo $d['no_rekening']; ?></td>
                                        <td class="detail-sampah"><?php echo $d['detail_sampah']; ?></td>
                                        <td><?php echo number_format($d['total_berat'], 2); ?> kg</td>
                                        <td class="text-success"><strong>Rp <?php echo number_format($d['total_harga'], 0, ',', '.'); ?></strong></td>
                                        <td><?php echo $d['petugas']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="total-row">
                                        <td colspan="5" class="text-end"><strong>TOTAL</strong></td>
                                        <td><strong><?php echo number_format($total_berat, 2); ?> kg</strong></td>
                                        <td><strong>Rp <?php echo number_format($total_setoran, 0, ',', '.'); ?></strong></td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-4">
                            <i class="bi bi-inbox" style="font-size: 48px; color: #ccc;"></i>
                            <p class="mt-2">Belum ada data setoran sampah pada periode ini</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- ========================================================== -->
                <!-- 2. LAPORAN PENJUALAN SAMPAH (Bank → Pengepul) -->
                <!-- ========================================================== -->
                <?php if ($jenis_laporan == 'penjualan'): ?>
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="bi bi-box-arrow-right"></i> Laporan Penjualan Sampah (Bank → Pengepul)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error_penjualan)): ?>
                        <div class="alert alert-danger"><?php echo $error_penjualan; ?></div>
                        <?php endif; ?>

                        <div class="row mb-4">
                            <div class="col-md-4">
                                <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                                    <small>Total Penjualan</small>
                                    <div class="number">Rp <?php echo number_format($total_penjualan, 0, ',', '.'); ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                                    <small>Total Berat Terjual</small>
                                    <div class="number"><?php echo number_format($total_berat_jual, 2); ?> kg</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                                    <small>Jumlah Transaksi</small>
                                    <div class="number"><?php echo count($data_penjualan); ?></div>
                                </div>
                            </div>
                        </div>

                        <?php if (count($data_penjualan) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" id="laporanPenjualanTable">
                                <thead>
                                    <tr>
                                        <th>No. Penjualan</th>
                                        <th>Tanggal</th>
                                        <th>Jenis Sampah</th>
                                        <th>Berat</th>
                                        <th>Harga/kg</th>
                                        <th>Total</th>
                                        <th>Pengepul</th>
                                        <th>Petugas</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($data_penjualan as $d): ?>
                                    <tr>
                                        <td><span class="badge bg-secondary"><?php echo $d['no_penjualan']; ?></span></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($d['tanggal'])); ?></td>
                                        <td><?php echo $d['nama_sampah']; ?></td>
                                        <td><?php echo number_format($d['berat'], 2); ?> kg</td>
                                        <td>Rp <?php echo number_format($d['harga_jual'], 0, ',', '.'); ?></td>
                                        <td class="text-warning"><strong>Rp <?php echo number_format($d['total_harga'], 0, ',', '.'); ?></strong></td>
                                        <td><?php echo $d['nama_pengepul']; ?></td>
                                        <td><?php echo $d['petugas']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="total-row">
                                        <td colspan="3" class="text-end"><strong>TOTAL</strong></td>
                                        <td><strong><?php echo number_format($total_berat_jual, 2); ?> kg</strong></td>
                                        <td></td>
                                        <td><strong>Rp <?php echo number_format($total_penjualan, 0, ',', '.'); ?></strong></td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-4">
                            <i class="bi bi-inbox" style="font-size: 48px; color: #ccc;"></i>
                            <p class="mt-2">Belum ada data penjualan sampah pada periode ini</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- ========================================================== -->
                <!-- 3. LAPORAN BUKU KAS -->
                <!-- ========================================================== -->
                <?php if ($jenis_laporan == 'kas'): ?>
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bi bi-book"></i> Laporan Buku Kas</h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error_kas)): ?>
                        <div class="alert alert-danger"><?php echo $error_kas; ?></div>
                        <?php endif; ?>

                        <?php if (count($data_kas) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" id="laporanKasTable">
                                <thead>
                                    <tr>
                                        <th>No. Transaksi</th>
                                        <th>Tanggal</th>
                                        <th>Jenis</th>
                                        <th>Kategori</th>
                                        <th>Keterangan</th>
                                        <th>Jumlah</th>
                                        <th>Saldo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($data_kas as $d): ?>
                                    <tr>
                                        <td><span class="badge bg-secondary"><?php echo $d['no_transaksi']; ?></span></td>
                                        <td><?php echo date('d/m/Y', strtotime($d['tanggal'])); ?></td>
                                        <td>
                                            <span class="badge badge-jenis <?php echo $d['jenis'] == 'masuk' ? 'badge-masuk' : 'badge-keluar'; ?>">
                                                <?php echo ucfirst($d['jenis']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $d['kategori']; ?></td>
                                        <td><?php echo $d['keterangan']; ?></td>
                                        <td class="<?php echo $d['jenis'] == 'masuk' ? 'text-success' : 'text-danger'; ?>">
                                            <strong><?php echo $d['jenis'] == 'masuk' ? '+' : '-'; ?> Rp <?php echo number_format($d['jumlah'], 0, ',', '.'); ?></strong>
                                        </td>
                                        <td><strong>Rp <?php echo number_format($d['saldo_running'], 0, ',', '.'); ?></strong></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="total-row">
                                        <td colspan="6" class="text-end"><strong>SALDO AKHIR</strong></td>
                                        <td><strong>Rp <?php echo number_format($saldo_running, 0, ',', '.'); ?></strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-4">
                            <i class="bi bi-inbox" style="font-size: 48px; color: #ccc;"></i>
                            <p class="mt-2">Belum ada data buku kas pada periode ini</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- ========================================================== -->
                <!-- 4. LAPORAN KEUANGAN BULANAN -->
                <!-- ========================================================== -->
                <?php if ($jenis_laporan == 'keuangan'): ?>
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-graph-up"></i> Laporan Keuangan Bulanan - <?php echo date('F Y', strtotime($bulan . '-01')); ?></h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error_keuangan)): ?>
                        <div class="alert alert-danger"><?php echo $error_keuangan; ?></div>
                        <?php endif; ?>

                        <div class="keuangan-summary">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="item pendapatan">
                                        <div class="label"><i class="bi bi-arrow-up-circle"></i> Pendapatan Setor</div>
                                        <div class="value text-success">Rp <?php echo number_format($pendapatan_setor, 0, ',', '.'); ?></div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="item pendapatan">
                                        <div class="label"><i class="bi bi-arrow-up-circle"></i> Pendapatan Penjualan</div>
                                        <div class="value text-success">Rp <?php echo number_format($pendapatan_jual, 0, ',', '.'); ?></div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="item pengeluaran">
                                        <div class="label"><i class="bi bi-arrow-down-circle"></i> Pengeluaran</div>
                                        <div class="value text-danger">Rp <?php echo number_format($pengeluaran, 0, ',', '.'); ?></div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="item saldo">
                                        <div class="label"><i class="bi bi-wallet2"></i> Saldo Akhir</div>
                                        <div class="value text-info">Rp <?php echo number_format($saldo_akhir, 0, ',', '.'); ?></div>
                                    </div>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-4">
                                    <div class="item" style="background: #e8f5e9; border-left: 4px solid #4caf50;">
                                        <div class="label">Total Pendapatan</div>
                                        <div class="value text-success">Rp <?php echo number_format($total_pendapatan, 0, ',', '.'); ?></div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="item" style="background: #fff3e0; border-left: 4px solid #ff9800;">
                                        <div class="label">Saldo Awal</div>
                                        <div class="value text-warning">Rp <?php echo number_format($saldo_awal, 0, ',', '.'); ?></div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="item" style="background: #e3f2fd; border-left: 4px solid #2196f3;">
                                        <div class="label">Laba/Rugi</div>
                                        <div class="value text-info">Rp <?php echo number_format($total_pendapatan - $pengeluaran, 0, ',', '.'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if (count($data_keuangan) > 0): ?>
                        <h6 class="mt-4"><i class="bi bi-list-ul"></i> Detail Transaksi Bulanan</h6>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" id="laporanKeuanganTable">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Kategori</th>
                                        <th>Jumlah</th>
                                        <th>Jenis</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($data_keuangan as $d): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($d['tanggal'])); ?></td>
                                        <td><?php echo $d['kategori']; ?></td>
                                        <td class="<?php echo $d['jenis'] == 'masuk' ? 'text-success' : 'text-danger'; ?>">
                                            <strong>Rp <?php echo number_format($d['jumlah'], 0, ',', '.'); ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge badge-jenis <?php echo $d['jenis'] == 'masuk' ? 'badge-masuk' : 'badge-keluar'; ?>">
                                                <?php echo $d['jenis'] == 'masuk' ? 'Masuk' : 'Keluar'; ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-4">
                            <i class="bi bi-inbox" style="font-size: 48px; color: #ccc;"></i>
                            <p class="mt-2">Belum ada transaksi pada bulan ini</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

            </main>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            <?php if ($jenis_laporan == 'setoran' && count($data_setoran) > 0): ?>
            $('#laporanSetoranTable').DataTable({
                language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
                order: [[1, 'desc']],
                pageLength: 10
            });
            <?php endif; ?>

            <?php if ($jenis_laporan == 'penjualan' && count($data_penjualan) > 0): ?>
            $('#laporanPenjualanTable').DataTable({
                language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
                order: [[1, 'desc']],
                pageLength: 10
            });
            <?php endif; ?>

            <?php if ($jenis_laporan == 'kas' && count($data_kas) > 0): ?>
            $('#laporanKasTable').DataTable({
                language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
                order: [[1, 'desc']],
                pageLength: 10
            });
            <?php endif; ?>

            <?php if ($jenis_laporan == 'keuangan' && count($data_keuangan) > 0): ?>
            $('#laporanKeuanganTable').DataTable({
                language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
                order: [[0, 'desc']],
                pageLength: 10
            });
            <?php endif; ?>
        });
    </script>
</body>
</html>