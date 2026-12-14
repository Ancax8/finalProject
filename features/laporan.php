<?php
// ==========================================
// LAPORAN PENJUALAN SUPER ADMIN
// ==========================================

require_once __DIR__ . '/../connect.php';

// Ambil filter tanggal dari URL
$tanggalMulai = $_GET['tanggal_mulai'] ?? '';
$tanggalAkhir = $_GET['tanggal_akhir'] ?? '';

// Validasi format tanggal
function validasiTanggalLaporan($tanggal)
{
    if (empty($tanggal)) {
        return '';
    }

    $format = DateTime::createFromFormat('Y-m-d', $tanggal);

    if ($format && $format->format('Y-m-d') === $tanggal) {
        return $tanggal;
    }

    return '';
}

$tanggalMulai = validasiTanggalLaporan($tanggalMulai);
$tanggalAkhir = validasiTanggalLaporan($tanggalAkhir);

// Buat kondisi filter tanggal
$filterTanggal = "";

if ($tanggalMulai !== '') {
    $filterTanggal .= " AND tanggal_pesanan >= '$tanggalMulai 00:00:00'";
}

if ($tanggalAkhir !== '') {
    $filterTanggal .= " AND tanggal_pesanan < DATE_ADD('$tanggalAkhir', INTERVAL 1 DAY)";
}

// ==========================================
// 1. TOTAL TRANSAKSI DAN TOTAL PENJUALAN
// ==========================================

$sqlRingkasan = "
    SELECT
        COUNT(*) AS total_transaksi,
        COALESCE(SUM(p.total_harga), 0) AS total_penjualan
    FROM pesanan p
    INNER JOIN pembayaran pb ON pb.id_pesanan = p.id_pesanan
    WHERE pb.status_pembayaran = 'berhasil'
    $filterTanggal
";

$resultRingkasan = mysqli_query($db, $sqlRingkasan);

$dataRingkasan = mysqli_fetch_assoc($resultRingkasan);

$totalTransaksi = $dataRingkasan['total_transaksi'] ?? 0;
$totalPenjualan = $dataRingkasan['total_penjualan'] ?? 0;

// ==========================================
// 2. TOTAL BARANG TERJUAL
// ==========================================

$sqlBarang = "
    SELECT COALESCE(SUM(dp.jumlah), 0) AS barang_terjual
    FROM detail_pesanan dp
    INNER JOIN pesanan p
        ON dp.id_pesanan = p.id_pesanan
    INNER JOIN pembayaran pb
        ON pb.id_pesanan = p.id_pesanan
    WHERE pb.status_pembayaran = 'berhasil'
    " . str_replace(
    'tanggal_pesanan',
    'p.tanggal_pesanan',
    $filterTanggal
);

$resultBarang = mysqli_query($db, $sqlBarang);

$dataBarang = mysqli_fetch_assoc($resultBarang);

$barangTerjual = $dataBarang['barang_terjual'] ?? 0;

// ==========================================
// 3. RIWAYAT PENJUALAN
// ==========================================

$sqlRiwayat = "
    SELECT
        p.id_pesanan,
        p.kode_pesanan,
        p.tanggal_pesanan,
        p.total_harga,
        p.status_pesanan,
        COALESCE(u.fullname, 'Akun dihapus') AS fullname
    FROM pesanan p
    LEFT JOIN users u
        ON p.id_pengguna = u.id_user
    INNER JOIN pembayaran pb
        ON pb.id_pesanan = p.id_pesanan
    WHERE pb.status_pembayaran = 'berhasil'
    " . str_replace(
    'tanggal_pesanan',
    'p.tanggal_pesanan',
    $filterTanggal
) . "
    ORDER BY p.tanggal_pesanan DESC
";

$resultRiwayat = mysqli_query($db, $sqlRiwayat);

// Format rupiah
function formatRupiahLaporan($angka)
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}
?>

<div class="laporan-container">

    <!-- HEADER -->
    <div class="laporan-header">
        <div>
            <h2>Laporan Penjualan</h2>
            <p>Pantau aktivitas dan performa penjualan E-commerce ATK.</p>
        </div>
    </div>

    <!-- FILTER PERIODE -->
    <div class="laporan-filter">

        <form method="GET" action="dashboardSuper.php" class="laporan-filter-form">

            <input type="hidden" name="fitur" value="laporan">

            <div class="filter-group">
                <label for="tanggalMulai">Tanggal Mulai</label>
                <input type="date" id="tanggalMulai" name="tanggal_mulai"
                    value="<?= htmlspecialchars($tanggalMulai) ?>">
            </div>

            <div class="filter-group">
                <label for="tanggalAkhir">Tanggal Akhir</label>
                <input type="date" id="tanggalAkhir" name="tanggal_akhir"
                    value="<?= htmlspecialchars($tanggalAkhir) ?>">
            </div>

            <button type="submit" class="btn-filter">
                <i class="ph ph-funnel"></i>
                Terapkan Filter
            </button>

        </form>

        <!-- EXPORT EXCEL -->
        <form method="GET" action="features/exportLaporanPenjualan.php">

            <input type="hidden" name="tanggal_mulai" value="<?= htmlspecialchars($tanggalMulai) ?>">

            <input type="hidden" name="tanggal_akhir" value="<?= htmlspecialchars($tanggalAkhir) ?>">

            <button type="submit" class="btn-filter">
                <i class="ph ph-file-xls"></i>
                Export Excel
            </button>

        </form>

    </div>
    <!-- RINGKASAN PENJUALAN -->
    <div class="laporan-statistik">

        <div class="statistik-card">
            <div class="statistik-icon biru">
                <i class="ph ph-shopping-cart"></i>
            </div>
            <div>
                <p>Total Transaksi</p>
                <h3><?= number_format($totalTransaksi, 0, ',', '.') ?></h3>
            </div>
        </div>

        <div class="statistik-card">
            <div class="statistik-icon hijau">
                <i class="ph ph-money"></i>
            </div>
            <div>
                <p>Total Penjualan</p>
                <h3><?= formatRupiahLaporan($totalPenjualan) ?></h3>
            </div>
        </div>

        <div class="statistik-card">
            <div class="statistik-icon ungu">
                <i class="ph ph-package"></i>
            </div>
            <div>
                <p>Barang Terjual</p>
                <h3><?= number_format($barangTerjual, 0, ',', '.') ?></h3>
            </div>
        </div>

    </div>

    <!-- TABEL TRANSAKSI -->
    <div class="laporan-tabel-container">

        <div class="laporan-tabel-header">
            <div>
                <h3>Riwayat Penjualan</h3>
                <p>Daftar transaksi dengan pembayaran yang berhasil.</p>
            </div>
        </div>

        <div class="table-container">
            <table class="table-produk">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>ID Transaksi</th>
                        <th>Tanggal</th>
                        <th>Pelanggan</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($resultRiwayat && mysqli_num_rows($resultRiwayat) > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($resultRiwayat)): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    <?= htmlspecialchars($row['kode_pesanan']) ?>
                                </td>

                                <td>
                                    <?= date('d-m-Y', strtotime($row['tanggal_pesanan'])) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['fullname']) ?>
                                </td>

                                <td>
                                    <?= formatRupiahLaporan($row['total_harga']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['status_pesanan']) ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty-data">
                                Belum ada transaksi dengan pembayaran berhasil.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>
        </div>

    </div>

</div>
