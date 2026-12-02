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
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #f4f7f9;
            color: #24323d;
            font-family: Arial, sans-serif;
        }
        .report-container {
            width: min(1180px, calc(100% - 40px));
            margin: 35px auto;
        }
        .report-heading, .report-heading-actions, .filter-form,
        .summary-grid, .report-table-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .report-heading { margin-bottom: 24px; }
        .report-heading h1 { margin: 0 0 7px; font-size: 28px; }
        .report-heading p { margin: 0; color: #71808c; }
        .back-link, .print-button {
            border: 0;
            border-radius: 8px;
            padding: 11px 15px;
            text-decoration: none;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
        }
        .back-link { background: #e7eef2; color: #344b5a; }
        .print-button { background: #247b87; color: #fff; }
        .report-panel, .summary-card {
            background: #fff;
            border: 1px solid #e5ebef;
            border-radius: 12px;
            box-shadow: 0 4px 16px rgba(25, 50, 65, .04);
        }
        .filter-panel { padding: 20px; margin-bottom: 20px; }
        .filter-form { justify-content: flex-start; flex-wrap: wrap; }
        .filter-field { display: grid; gap: 7px; }
        .filter-field label { font-size: 13px; color: #5e6d78; font-weight: 600; }
        .filter-field input {
            min-height: 40px; padding: 8px 10px;
            border: 1px solid #d5dfe5; border-radius: 7px;
        }
        .filter-form button {
            align-self: end; min-height: 40px; border: 0; border-radius: 7px;
            padding: 0 18px; background: #247b87; color: white; cursor: pointer;
        }
        .summary-grid {
            display: grid; grid-template-columns: repeat(4, 1fr);
            margin-bottom: 20px;
        }
        .summary-card { padding: 19px; }
        .summary-card span { display: block; color: #71808c; font-size: 13px; margin-bottom: 9px; }
        .summary-card strong { font-size: 21px; overflow-wrap: anywhere; }
        .income { color: #168653; }
        .expense { color: #d14d56; }
        .net { color: #247b87; }
        .table-panel { padding: 20px; overflow: hidden; }
        .report-table-heading { margin-bottom: 16px; }
        .report-table-heading h2 { margin: 0; font-size: 19px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 760px; }
        th, td { padding: 13px 12px; text-align: left; border-bottom: 1px solid #edf1f3; font-size: 13px; }
        th { color: #64737e; background: #f7f9fa; font-weight: 700; }
        td.amount { text-align: right; white-space: nowrap; font-weight: 600; }
        .type-label {
            display: inline-block; padding: 5px 9px; border-radius: 20px;
            font-size: 11px; font-weight: 700; text-transform: capitalize;
        }
        .type-label.income { background: #e6f6ee; }
        .type-label.expense { background: #fff0f0; }
        .empty-state { padding: 35px; text-align: center; color: #71808c; }
        .error-message {
            margin-bottom: 18px; padding: 12px 15px; border-radius: 8px;
            color: #a52f38; background: #fff0f0;
        }
        .report-meta { color: #71808c; font-size: 12px; margin-top: 18px; }
        @media (max-width: 800px) {
            .summary-grid { grid-template-columns: repeat(2, 1fr); }
            .report-heading { align-items: flex-start; flex-direction: column; }
        }
        @media (max-width: 480px) {
            .report-container { width: calc(100% - 24px); margin: 22px auto; }
            .summary-grid { grid-template-columns: 1fr; }
            .summary-card strong { font-size: 19px; }
        }
        @media print {
            body { background: #fff; }
            .report-container { width: 100%; margin: 0; }
            .no-print, .navbar, header, nav { display: none !important; }
            .report-panel, .summary-card { box-shadow: none; }
            .filter-panel { display: none; }
            .summary-grid { grid-template-columns: repeat(4, 1fr); }
            th, td { padding: 8px; }
            .table-panel { padding: 0; border: 0; }
            .report-heading { margin-bottom: 18px; }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../layout/navbar.php'; ?>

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
                <button class="print-button" type="button" onclick="window.print()">
                    <i class="ph ph-printer"></i> Cetak Laporan
                </button>
            </div>
        </div>

        <section class="report-panel filter-panel no-print">
            <form method="GET" class="filter-form">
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
                <button type="submit">Tampilkan</button>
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
                                            <?= $isIncome ? '+' : '-' ?> <?= rupiahLaporan($row['jumlah']) ?>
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
</body>
</html>
