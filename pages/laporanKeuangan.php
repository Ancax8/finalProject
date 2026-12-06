<?php
require_once __DIR__ . '/../auth.php';
wajibLogin([3]);

require_once __DIR__ . '/../connect.php';

function rupiahLaporan($angka)
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

$tanggalAwal = $_GET['tanggal_awal'] ?? date('Y-m-01');
$tanggalAkhir = $_GET['tanggal_akhir'] ?? date('Y-m-d');

// Pastikan nilai tanggal sesuai format YYYY-MM-DD.
$formatTanggal = '/^\d{4}-\d{2}-\d{2}$/';
if (!preg_match($formatTanggal, $tanggalAwal)) {
    $tanggalAwal = date('Y-m-01');
}
if (!preg_match($formatTanggal, $tanggalAkhir)) {
    $tanggalAkhir = date('Y-m-d');
}

$error = '';
$transaksi = [];
$totalPemasukan = 0;
$totalPengeluaran = 0;
$totalTransaksi = 0;

if ($tanggalAwal > $tanggalAkhir) {
    $error = 'Tanggal awal tidak boleh melebihi tanggal akhir.';
} else {
    $stmtRingkasan = $db->prepare("
        SELECT
            COUNT(*) AS total_transaksi,
            COALESCE(SUM(CASE WHEN jenis_transaksi = 'pemasukan' THEN jumlah ELSE 0 END), 0) AS total_pemasukan,
            COALESCE(SUM(CASE WHEN jenis_transaksi = 'pengeluaran' THEN jumlah ELSE 0 END), 0) AS total_pengeluaran
        FROM transaksi_keuangan
        WHERE tanggal_transaksi >= ?
          AND tanggal_transaksi < DATE_ADD(?, INTERVAL 1 DAY)
    ");

    if (!$stmtRingkasan) {
        $error = 'Gagal menyiapkan ringkasan laporan: ' . $db->error;
    } else {
        $stmtRingkasan->bind_param('ss', $tanggalAwal, $tanggalAkhir);
        if ($stmtRingkasan->execute()) {
            $hasilRingkasan = $stmtRingkasan->get_result()->fetch_assoc();
            $totalTransaksi = (int) ($hasilRingkasan['total_transaksi'] ?? 0);
            $totalPemasukan = (float) ($hasilRingkasan['total_pemasukan'] ?? 0);
            $totalPengeluaran = (float) ($hasilRingkasan['total_pengeluaran'] ?? 0);
        } else {
            $error = 'Gagal mengambil ringkasan laporan: ' . $stmtRingkasan->error;
        }
        $stmtRingkasan->close();
    }

    if ($error === '') {
        $stmtTransaksi = $db->prepare("
            SELECT id_transaksi, id_pesanan, jenis_transaksi, kategori,
                   keterangan, jumlah, tanggal_transaksi
            FROM transaksi_keuangan
            WHERE tanggal_transaksi >= ?
              AND tanggal_transaksi < DATE_ADD(?, INTERVAL 1 DAY)
            ORDER BY tanggal_transaksi DESC, id_transaksi DESC
        ");

        if (!$stmtTransaksi) {
            $error = 'Gagal menyiapkan daftar transaksi: ' . $db->error;
        } else {
            $stmtTransaksi->bind_param('ss', $tanggalAwal, $tanggalAkhir);
            if ($stmtTransaksi->execute()) {
                $hasilTransaksi = $stmtTransaksi->get_result();
                while ($baris = $hasilTransaksi->fetch_assoc()) {
                    $transaksi[] = $baris;
                }
            } else {
                $error = 'Gagal mengambil daftar transaksi: ' . $stmtTransaksi->error;
            }
            $stmtTransaksi->close();
        }
    }
}

$saldoBersih = $totalPemasukan - $totalPengeluaran;
$namaAkuntan = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Akuntan';
$navbarRole = 'akuntan';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan | E-commerce ATK</title>
    <link rel="stylesheet" href="../asset/css/navbar.css">
    <link rel="stylesheet" href="../asset/css/kelolakeuangan.css">
    <link rel="stylesheet" href="../asset/css/dashboardAkuntan.css">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>

</head>

<body>
    <?php include __DIR__ . '/../layout/navbar.php'; ?>
    <!-- SIDEBAR -->
    <!-- SIDEBAR AKUNTAN -->
    <aside class="akuntan-sidebar" id="akuntanSidebar">

        <div class="akuntan-sidebar-header">
            <div class="akuntan-store">
                <i class="ph ph-storefront"></i>
                <span>Nama Toko</span>
            </div>

            <button type="button" id="akuntanSidebarClose">
                <i class="ph ph-x"></i>
            </button>
        </div>

        <nav class="akuntan-sidebar-menu">

            <a href="../dashboardAkuntan.php">
                <i class="ph ph-squares-four"></i>
                <span>Dashboard</span>
            </a>

            <a href="pemasukan.php">
                <i class="ph ph-trend-up"></i>
                <span>Pemasukan</span>
            </a>

            <a href="laporanKeuangan.php" class="active">
                <i class="ph ph-chart-line"></i>
                <span>Laporan Keuangan</span>
            </a>

        </nav>

        <div class="akuntan-sidebar-footer">
            <h4>About Us</h4>
            <p>Alamat Utama Kita</p>
            <p>Nomor Telepon</p>
            <p>Alamat Email Kita</p>
        </div>

    </aside>

    <div class="akuntan-overlay" id="akuntanOverlay"></div>
    <main class="report-container">
        <div class="report-heading">
            <div>
                <h1>Laporan Keuangan</h1>
                <p>Ringkasan pemasukan dan pengeluaran E-commerce ATK.</p>
            </div>
            <div class="report-heading-actions no-print">
                <a class="back-link" href="../dashboardAkuntan.php">
                    <i class="ph ph-arrow-left"></i> Dashboard
                </a>
                <button class="print-button" type="button" id="btnCetakLaporan">
                    <i class="ph ph-printer"></i> Cetak Laporan
                </button>
            </div>
        </div>

        <section class="report-panel filter-panel no-print">
            <form method="GET" class="filter-form" id="filterLaporan">
                <div class="filter-field">
                    <label for="tanggal_awal">Dari tanggal</label>
                    <input type="date" id="tanggal_awal" name="tanggal_awal"
                        value="<?= htmlspecialchars($tanggalAwal) ?>" required>
                </div>

                <div class="filter-field">
                    <label for="tanggal_akhir">Sampai tanggal</label>
                    <input type="date" id="tanggal_akhir" name="tanggal_akhir"
                        value="<?= htmlspecialchars($tanggalAkhir) ?>" required>
                </div>

                <button type="submit" class="show-button">
                    Tampilkan
                </button>

                <button type="button" class="export-button" id="btnExportExcel"
                    data-export-url="exportLaporanKeuangan.php">
                    <i class="ph ph-file-xls"></i>
                    Export Excel
                </button>
            </form>
        </section>

        <?php if ($error !== ''): ?>
            <div class="error-message"><?= htmlspecialchars($error) ?></div>
        <?php else: ?>
            <section class="summary-grid">
                <div class="summary-card">
                    <span>Total Transaksi</span>
                    <strong><?= $totalTransaksi ?></strong>
                </div>
                <div class="summary-card">
                    <span>Total Pemasukan</span>
                    <strong class="income"><?= rupiahLaporan($totalPemasukan) ?></strong>
                </div>
                <div class="summary-card">
                    <span>Total Pengeluaran</span>
                    <strong class="expense"><?= rupiahLaporan($totalPengeluaran) ?></strong>
                </div>
                <div class="summary-card">
                    <span>Saldo Bersih</span>
                    <strong class="net"><?= rupiahLaporan($saldoBersih) ?></strong>
                </div>
            </section>

            <section class="report-panel table-panel">
                <div class="report-table-heading">
                    <h2>Rincian Transaksi</h2>
                    <span><?= count($transaksi) ?> data</span>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Kategori</th>
                                <th>Keterangan</th>
                                <th>ID Pesanan</th>
                                <th style="text-align:right">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($transaksi) > 0): ?>
                                <?php foreach ($transaksi as $index => $row): ?>
                                    <?php $isIncome = $row['jenis_transaksi'] === 'pemasukan'; ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($row['tanggal_transaksi'])) ?></td>
                                        <td>
                                            <span class="type-label <?= $isIncome ? 'income' : 'expense' ?>">
                                                <?= htmlspecialchars($row['jenis_transaksi']) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($row['kategori']) ?></td>
                                        <td><?= htmlspecialchars($row['keterangan'] ?? '-') ?></td>
                                        <td><?= $row['id_pesanan'] === null ? '-' : (int) $row['id_pesanan'] ?></td>
                                        <td class="amount <?= $isIncome ? 'income' : 'expense' ?>">
                                            <?= $isIncome ? '+' : '-' ?>             <?= rupiahLaporan($row['jumlah']) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="empty-state">Tidak ada transaksi pada rentang tanggal ini.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <p class="report-meta">
                    Periode laporan: <?= date('d/m/Y', strtotime($tanggalAwal)) ?>
                    sampai <?= date('d/m/Y', strtotime($tanggalAkhir)) ?>.
                    Dicetak oleh <?= htmlspecialchars($namaAkuntan) ?> pada <?= date('d/m/Y H:i') ?>.
                </p>
            </section>
        <?php endif; ?>
    </main>
    <script src="../asset/js/kelolakeuangan.js"></script>
    <script src="../asset/js/dashboardAkuntan.js"></script>
</body>

</html>