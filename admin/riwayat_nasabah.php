<!-- Di bagian header, tambahkan tombol print -->
<div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
    <div>
        <h1 class="h2">
            <i class="bi bi-clock-history text-info"></i> Riwayat Nasabah
        </h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="nasabah.php">Data Nasabah</a></li>
                <li class="breadcrumb-item active">Riwayat</li>
            </ol>
        </nav>
    </div>
    <div>
        <a href="print_riwayat.php?id=<?= $id_nasabah ?>" class="btn btn-success" target="_blank">
            <i class="bi bi-printer"></i> Print
        </a>
        <a href="nasabah.php" class="btn btn-back">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>
</div>