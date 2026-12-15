<?php
require_once __DIR__ . '/../auth.php';
wajibLogin([3]);
require_once __DIR__ . '/../connect.php';

$namaAkuntan = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Akuntan';
$navbarRole = 'akuntan';

function formatRupiahPemasukan($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

function tanggalValidPemasukan(string $tanggal): bool
{
    $date = DateTime::createFromFormat('!Y-m-d', $tanggal);
    return $date !== false && $date->format('Y-m-d') === $tanggal;
}

// Default periode: awal bulan sampai hari ini.
$tanggalAwal = trim((string) ($_GET['tanggal_awal'] ?? date('Y-m-01')));
$tanggalAkhir = trim((string) ($_GET['tanggal_akhir'] ?? date('Y-m-d')));
$kategori = trim((string) ($_GET['kategori'] ?? ''));

$daftarKategori = ['Penjualan', 'Modal', 'Pendapatan Lainnya'];
$error = '';
$transaksi = [];
$totalPemasukan = 0.0;
$pemasukanBulanIni = 0.0;
$totalTransaksi = 0;

if (!tanggalValidPemasukan($tanggalAwal)) {
    $tanggalAwal = date('Y-m-01');
}
if (!tanggalValidPemasukan($tanggalAkhir)) {
    $tanggalAkhir = date('Y-m-d');
}
if ($kategori !== '' && !in_array($kategori, $daftarKategori, true)) {
    $kategori = '';
}

if ($tanggalAwal > $tanggalAkhir) {
    $error = 'Tanggal awal tidak boleh melebihi tanggal akhir.';
} else {
    // Ringkasan total seluruh pemasukan dan pemasukan bulan berjalan.
    $sqlRingkasan = "
        SELECT
            COALESCE(SUM(jumlah), 0) AS total_pemasukan,
            COALESCE(SUM(
                CASE
                    WHEN tanggal_transaksi >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
                     AND tanggal_transaksi < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
                    THEN jumlah ELSE 0
                END
            ), 0) AS pemasukan_bulan_ini,
            COUNT(*) AS total_transaksi
        FROM transaksi_keuangan
        WHERE jenis_transaksi = 'pemasukan'
    ";
    $hasilRingkasan = $db->query($sqlRingkasan);

    if ($hasilRingkasan) {
        $ringkasan = $hasilRingkasan->fetch_assoc();
        $totalPemasukan = (float) ($ringkasan['total_pemasukan'] ?? 0);
        $pemasukanBulanIni = (float) ($ringkasan['pemasukan_bulan_ini'] ?? 0);
        $totalTransaksi = (int) ($ringkasan['total_transaksi'] ?? 0);
    } else {
        $error = 'Gagal mengambil ringkasan pemasukan.';
        error_log('Query ringkasan pemasukan gagal: ' . $db->error);
    }

    // Daftar pemasukan mengikuti tanggal awal, tanggal akhir, dan kategori.
    if ($error === '') {
        $sqlTransaksi = "
            SELECT id_transaksi, tanggal_transaksi, keterangan, kategori, jumlah
            FROM transaksi_keuangan
            WHERE jenis_transaksi = 'pemasukan'
              AND tanggal_transaksi >= ?
              AND tanggal_transaksi < DATE_ADD(?, INTERVAL 1 DAY)
              AND (? = '' OR kategori = ?)
            ORDER BY tanggal_transaksi DESC, id_transaksi DESC
        ";

        $stmt = $db->prepare($sqlTransaksi);
        if (!$stmt) {
            $error = 'Gagal menyiapkan daftar pemasukan.';
            error_log('Prepare daftar pemasukan gagal: ' . $db->error);
        } else {
            $stmt->bind_param('ssss', $tanggalAwal, $tanggalAkhir, $kategori, $kategori);
            if ($stmt->execute()) {
                $hasilTransaksi = $stmt->get_result();
                while ($row = $hasilTransaksi->fetch_assoc()) {
                    $transaksi[] = $row;
                }
            } else {
                $error = 'Gagal mengambil data pemasukan.';
                error_log('Execute daftar pemasukan gagal: ' . $stmt->error);
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemasukan - E-commerce ATK</title>
    <link rel="stylesheet" href="../asset/css/navbar.css">
    <link rel="stylesheet" href="../asset/css/theme.css">
    <link rel="stylesheet" href="../asset/css/dashboardAkuntan.css">
    <link rel="stylesheet" href="../asset/css/pemasukan.css">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body>
    <?php include_once __DIR__ . '/../layout/navbar.php'; ?>

    <div class="akuntan-layout">
        <aside class="akuntan-sidebar" id="akuntanSidebar">
            <div class="akuntan-sidebar-header">
                <div class="akuntan-store">
                    <i class="ph ph-storefront"></i>
                    <span>Buana Supply</span>
                </div>
                <button type="button" id="akuntanSidebarClose" aria-label="Tutup sidebar">
                    <i class="ph ph-x"></i>
                </button>
            </div>

            <nav class="akuntan-sidebar-menu">
                <a href="../dashboardAkuntan.php">
                    <i class="ph ph-squares-four"></i><span>Dashboard</span>
                </a>
                <a href="pemasukan.php" class="active">
                    <i class="ph ph-trend-up"></i><span>Pemasukan</span>
                </a>
                <a href="laporanKeuangan.php">
                    <i class="ph ph-chart-line"></i><span>Laporan Keuangan</span>
                </a>
            </nav>

            <div class="akuntan-sidebar-footer">
                <h4>About Us</h4>
                <p>Universitas Buana Perjuangan Karawang, Jalan Ronggo Waluyo Sirnabaya, Jl. HS.Ronggo Waluyo No.184, Puseurjaya, Karawang</p>
                <p>085775850769</p>
                <p>buanasupplaymail@gmail.com</p>
            </div>
        </aside>

        <div class="akuntan-overlay" id="akuntanOverlay"></div>

        <main class="akuntan-content">
            <div class="akuntan-heading">
                <div class="akuntan-heading-info">
                    <h1>Data Pemasukan</h1>
                    <p>Kelola dan pantau seluruh pemasukan toko.</p>
                </div>
                <div class="akuntan-heading-actions">
                    <div class="akuntan-date">
                        <i class="ph ph-calendar-blank"></i>
                        <span><?= date('d F Y'); ?></span>
                    </div>
                    <a href="../dashboardAkuntan.php" class="back-dashboard">
                        <i class="ph ph-arrow-left"></i> Dashboard
                    </a>
                </div>
            </div>

            <section class="income-summary">
                <div class="income-summary-card">
                    <div class="income-summary-icon"><i class="ph ph-wallet"></i></div>
                    <div>
                        <p>Total Pemasukan</p>
                        <h2><?= formatRupiahPemasukan($totalPemasukan) ?></h2>
                        <small>Seluruh pemasukan tercatat</small>
                    </div>
                </div>
                <div class="income-summary-card">
                    <div class="income-summary-icon"><i class="ph ph-calendar-check"></i></div>
                    <div>
                        <p>Pemasukan Bulan Ini</p>
                        <h2><?= formatRupiahPemasukan($pemasukanBulanIni) ?></h2>
                        <small>Akumulasi bulan berjalan</small>
                    </div>
                </div>
                <div class="income-summary-card">
                    <div class="income-summary-icon"><i class="ph ph-receipt"></i></div>
                    <div>
                        <p>Jumlah Transaksi</p>
                        <h2><?= number_format($totalTransaksi, 0, ',', '.') ?></h2>
                        <small>Total transaksi pemasukan</small>
                    </div>
                </div>
            </section>

            <section class="income-table-panel">
                <div class="income-table-header">
                    <div>
                        <h3>Riwayat Pemasukan</h3>
                        <p>Gunakan rentang tanggal untuk menampilkan transaksi pemasukan.</p>
                    </div>
                </div>

                <form method="GET" action="pemasukan.php" class="income-filter" id="filterIncome">
                    <div class="income-filter-group">
                        <label for="tanggal_awal">Tanggal Awal</label>
                        <input type="date" id="tanggal_awal" name="tanggal_awal"
                            value="<?= htmlspecialchars($tanggalAwal, ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="income-filter-group">
                        <label for="tanggal_akhir">Tanggal Akhir</label>
                        <input type="date" id="tanggal_akhir" name="tanggal_akhir"
                            value="<?= htmlspecialchars($tanggalAkhir, ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="income-filter-group">
                        <label for="filterKategori">Kategori</label>
                        <select id="filterKategori" name="kategori">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($daftarKategori as $namaKategori): ?>
                                <option value="<?= htmlspecialchars($namaKategori, ENT_QUOTES, 'UTF-8') ?>"
                                    <?= $kategori === $namaKategori ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($namaKategori, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="submit-filter-income">
                        <i class="ph ph-magnifying-glass"></i> Submit
                    </button>
                </form>

                <?php if ($error !== ''): ?>
                    <div class="income-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <div class="income-table-wrapper">
                    <table class="income-table">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Tanggal</th>
                                <th>Keterangan</th>
                                <th>Kategori</th>
                                <th>Nominal</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($error === '' && count($transaksi) > 0): ?>
                                <?php foreach ($transaksi as $index => $row): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($row['tanggal_transaksi'])) ?></td>
                                        <td><?= htmlspecialchars($row['keterangan'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($row['kategori'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="income-amount"><?= formatRupiahPemasukan($row['jumlah']) ?></td>
                                        <td>-</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php elseif ($error === ''): ?>
                                <tr>
                                    <td colspan="6" class="income-empty">
                                        <i class="ph ph-receipt"></i>
                                        <strong>Belum Ada Data Pemasukan</strong>
                                        <span>Tidak ada pemasukan pada rentang tanggal dan kategori tersebut.</span>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <script src="../asset/js/dashboardAkuntan.js"></script>
</body>
</html>