<?php
require_once __DIR__ . '/auth.php';
wajibLogin([3]);

require_once __DIR__ . '/connect.php';

$namaAkuntan = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Akuntan';

function rupiahAkuntan($angka)
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

// Ringkasan seluruh transaksi keuangan
$sqlRingkasan = "
    SELECT
        COUNT(*) AS total_transaksi,
        COALESCE(SUM(CASE WHEN jenis_transaksi = 'pemasukan' THEN jumlah ELSE 0 END), 0) AS total_pemasukan,
        COALESCE(SUM(CASE WHEN jenis_transaksi = 'pengeluaran' THEN jumlah ELSE 0 END), 0) AS total_pengeluaran
    FROM transaksi_keuangan
";
$hasilRingkasan = $db->query($sqlRingkasan);
$ringkasan = $hasilRingkasan ? $hasilRingkasan->fetch_assoc() : [
    'total_transaksi' => 0,
    'total_pemasukan' => 0,
    'total_pengeluaran' => 0
];

// Data grafik bulan ini: dikelompokkan per tanggal
$grafikBulan = [];
$hasilBulan = $db->query("
    SELECT
        DAY(tanggal_transaksi) AS label_waktu,
        SUM(CASE WHEN jenis_transaksi = 'pemasukan' THEN jumlah ELSE 0 END) AS pemasukan,
        SUM(CASE WHEN jenis_transaksi = 'pengeluaran' THEN jumlah ELSE 0 END) AS pengeluaran
    FROM transaksi_keuangan
    WHERE YEAR(tanggal_transaksi) = YEAR(CURDATE())
      AND MONTH(tanggal_transaksi) = MONTH(CURDATE())
    GROUP BY DAY(tanggal_transaksi)
    ORDER BY DAY(tanggal_transaksi)
");
if ($hasilBulan) {
    while ($row = $hasilBulan->fetch_assoc()) {
        $grafikBulan[] = $row;
    }
}

// Data grafik tahun ini: dikelompokkan per bulan
$grafikTahun = [];
$hasilTahun = $db->query("
    SELECT
        MONTH(tanggal_transaksi) AS label_waktu,
        SUM(CASE WHEN jenis_transaksi = 'pemasukan' THEN jumlah ELSE 0 END) AS pemasukan,
        SUM(CASE WHEN jenis_transaksi = 'pengeluaran' THEN jumlah ELSE 0 END) AS pengeluaran
    FROM transaksi_keuangan
    WHERE YEAR(tanggal_transaksi) = YEAR(CURDATE())
    GROUP BY MONTH(tanggal_transaksi)
    ORDER BY MONTH(tanggal_transaksi)
");
if ($hasilTahun) {
    while ($row = $hasilTahun->fetch_assoc()) {
        $grafikTahun[] = $row;
    }
}

// Lima transaksi keuangan terbaru
$transaksiTerbaru = $db->query("
    SELECT id_transaksi, jenis_transaksi, kategori, keterangan, jumlah, tanggal_transaksi
    FROM transaksi_keuangan
    ORDER BY tanggal_transaksi DESC, id_transaksi DESC
    LIMIT 5
");

$namaBulan = [
    1 => 'Jan',
    2 => 'Feb',
    3 => 'Mar',
    4 => 'Apr',
    5 => 'Mei',
    6 => 'Jun',
    7 => 'Jul',
    8 => 'Agu',
    9 => 'Sep',
    10 => 'Okt',
    11 => 'Nov',
    12 => 'Des'
];

$labelBulan = [];
$dataMasukBulan = [];
$dataKeluarBulan = [];
foreach ($grafikBulan as $row) {
    $labelBulan[] = 'Tgl ' . $row['label_waktu'];
    $dataMasukBulan[] = (float) $row['pemasukan'];
    $dataKeluarBulan[] = (float) $row['pengeluaran'];
}

$labelTahun = [];
$dataMasukTahun = [];
$dataKeluarTahun = [];
foreach ($grafikTahun as $row) {
    $nomorBulan = (int) $row['label_waktu'];
    $labelTahun[] = $namaBulan[$nomorBulan] ?? (string) $nomorBulan;
    $dataMasukTahun[] = (float) $row['pemasukan'];
    $dataKeluarTahun[] = (float) $row['pengeluaran'];
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Akuntan - E-commerce ATK</title>

    <link rel="stylesheet" href="asset/css/dashboardAkuntan.css">
    <link rel="stylesheet" href="asset/css/navbar.css">

    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>

<body>

    <?php
    $navbarRole = 'akuntan';
    include_once __DIR__ . '/layout/navbar.php';
    ?>

    <div class="akuntan-layout">

        <!-- SIDEBAR -->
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

                <a href="dashboardAkuntan.php" class="active">
                    <i class="ph ph-squares-four"></i>
                    <span>Dashboard</span>
                </a>

                <a href="pages/pemasukan.php">
                    <i class="ph ph-trend-up"></i>
                    <span>Pemasukan</span>
                </a>

                <a href="pages/pengeluaran.php">
                    <i class="ph ph-trend-down"></i>
                    <span>Pengeluaran</span>
                </a>

                <a href="pages/transaksiKeuangan.php">
                    <i class="ph ph-receipt"></i>
                    <span>Transaksi Keuangan</span>
                </a>

                <a href="pages/laporanKeuangan.php">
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

        <!-- KONTEN DASHBOARD -->
        <main class="akuntan-content">

            <div class="akuntan-heading">
                <div>
                    <h1>Dashboard Akuntan</h1>
                    <p>Selamat datang, <?= htmlspecialchars($namaAkuntan); ?>!</p>
                </div>

                <div class="akuntan-date">
                    <i class="ph ph-calendar-blank"></i>
                    <span><?= date('d F Y'); ?></span>
                    <a href="pages/laporanKeuangan.php" class="akuntan-report-link">Laporan Keuangan</a>
                </div>
            </div>

            <!-- RINGKASAN -->
            <section class="akuntan-summary">

                <div class="summary-card">
                    <div class="summary-icon blue">
                        <i class="ph ph-receipt"></i>
                    </div>
                    <div>
                        <p>Total Transaksi</p>
                        <h2><?= (int) $ringkasan['total_transaksi'] ?></h2>
                        <small>Transaksi tercatat</small>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon green">
                        <i class="ph ph-trend-up"></i>
                    </div>
                    <div>
                        <p>Total Pemasukan</p>
                        <h2><?= rupiahAkuntan($ringkasan['total_pemasukan']) ?></h2>
                        <small>Akumulasi pemasukan</small>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon red">
                        <i class="ph ph-trend-down"></i>
                    </div>
                    <div>
                        <p>Total Pengeluaran</p>
                        <h2><?= rupiahAkuntan($ringkasan['total_pengeluaran']) ?></h2>
                        <small>Akumulasi pengeluaran</small>
                    </div>
                </div>

            </section>

            <!-- GRAFIK DAN DETAIL -->
            <section class="akuntan-main-grid">

                <div class="akuntan-panel">
                    <div class="panel-heading">
                        <h3>Grafik Keuangan</h3>
                        <select id="filterGrafik">
                            <option value="bulan">Bulan Ini</option>
                            <option value="tahun">Tahun Ini</option>
                        </select>
                    </div>

                    <div class="chart-placeholder">
                        <canvas id="grafikKeuangan"></canvas>
                    </div>
                </div>

                <div class="akuntan-panel">
                    <div class="panel-heading">
                        <h3>Detail Transaksi</h3>
                        <a href="pages/transaksiKeuangan.php">Lihat Semua</a>
                    </div>

                    <div class="transaction-placeholder">
                        <?php if ($transaksiTerbaru && $transaksiTerbaru->num_rows > 0): ?>
                            <div class="akuntan-recent-list">
                                <?php while ($trx = $transaksiTerbaru->fetch_assoc()): ?>
                                    <div class="akuntan-recent-item">
                                        <div>
                                            <strong><?= htmlspecialchars($trx['kategori']) ?></strong>
                                            <small><?= htmlspecialchars($trx['keterangan'] ?? '-') ?></small>
                                            <small><?= date('d/m/Y H:i', strtotime($trx['tanggal_transaksi'])) ?></small>
                                        </div>
                                        <strong
                                            class="<?= $trx['jenis_transaksi'] === 'pemasukan' ? 'finance-income' : 'finance-expense' ?>">
                                            <?= $trx['jenis_transaksi'] === 'pemasukan' ? '+' : '-' ?>
                                            <?= rupiahAkuntan($trx['jumlah']) ?>
                                        </strong>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p>Belum ada transaksi keuangan.</p>
                        <?php endif; ?>
                    </div>
                </div>

            </section>


        </main>


        <!-- Library Chart.js -->
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

        <!-- JavaScript Navbar dan Dashboard -->
        <script src="asset/js/navbar.js"></script>
        <script src="asset/js/dashboardAkuntan.js"></script>


        <!-- Grafik Keuangan -->
        <script>
            document.addEventListener("DOMContentLoaded", function () {

                const canvas = document.getElementById("grafikKeuangan");
                const filter = document.getElementById("filterGrafik");

                if (!canvas || typeof Chart === "undefined") {
                    return;
                }

                // Data dari database PHP
                const dataGrafik = {
                    bulan: {
                        labels: <?= json_encode($labelBulan) ?>,
                        pemasukan: <?= json_encode($dataMasukBulan) ?>,
                        pengeluaran: <?= json_encode($dataKeluarBulan) ?>
                    },
                    tahun: {
                        labels: <?= json_encode($labelTahun) ?>,
                        pemasukan: <?= json_encode($dataMasukTahun) ?>,
                        pengeluaran: <?= json_encode($dataKeluarTahun) ?>
                    }
                };

                // Menyiapkan data grafik
                function siapkanData(data) {
                    if (!data.labels || data.labels.length === 0) {
                        return {
                            labels: ["Belum ada data"],
                            pemasukan: [0],
                            pengeluaran: [0]
                        };
                    }

                    return data;
                }

                // Format Rupiah
                function formatRupiah(value) {
                    return "Rp " + Number(value).toLocaleString("id-ID");
                }

                // Membuat grafik
                const grafik = new Chart(canvas, {
                    type: "bar",

                    data: {
                        labels: [],
                        datasets: [
                            {
                                label: "Pemasukan",
                                data: [],
                                backgroundColor: "#2eaf75",
                                borderRadius: 6,
                                borderSkipped: false,
                                categoryPercentage: 0.45,
                                barPercentage: 0.65,
                                maxBarThickness: 55
                            },
                            {
                                label: "Pengeluaran",
                                data: [],
                                backgroundColor: "#e15b64",
                                borderRadius: 6,
                                borderSkipped: false,
                                categoryPercentage: 0.45,
                                barPercentage: 0.65,
                                maxBarThickness: 55
                            }
                        ]
                    },

                    options: {
                        responsive: true,
                        maintainAspectRatio: false,

                        interaction: {
                            mode: "index",
                            intersect: false
                        },

                        layout: {
                            padding: {
                                top: 8,
                                right: 12,
                                bottom: 5,
                                left: 5
                            }
                        },

                        plugins: {
                            legend: {
                                position: "top",
                                align: "center",

                                labels: {
                                    usePointStyle: false,
                                    boxWidth: 28,
                                    boxHeight: 10,
                                    padding: 16,
                                    font: {
                                        size: 12
                                    }
                                }
                            },

                            tooltip: {
                                backgroundColor: "#263238",
                                titleFont: {
                                    size: 12
                                },
                                bodyFont: {
                                    size: 12
                                },
                                padding: 12,
                                displayColors: true,

                                callbacks: {
                                    label: function (context) {
                                        return context.dataset.label + ": " +
                                            formatRupiah(context.raw);
                                    }
                                }
                            }
                        },

                        scales: {
                            x: {
                                grid: {
                                    display: false
                                },
                                ticks: {
                                    color: "#777",
                                    font: {
                                        size: 11
                                    }
                                },
                                border: {
                                    display: false
                                }
                            },

                            y: {
                                beginAtZero: true,

                                ticks: {
                                    color: "#777",
                                    font: {
                                        size: 11
                                    },
                                    callback: function (value) {
                                        return formatRupiah(value);
                                    }
                                },

                                grid: {
                                    color: "#e9ecef",
                                    drawBorder: false
                                },

                                border: {
                                    display: false
                                }
                            }
                        }
                    }
                });

                // Memperbarui grafik berdasarkan filter
                function perbaruiGrafik(jenis) {
                    const data = siapkanData(dataGrafik[jenis]);

                    grafik.data.labels = data.labels;
                    grafik.data.datasets[0].data = data.pemasukan;
                    grafik.data.datasets[1].data = data.pengeluaran;

                    grafik.update();
                }

                // Tampilan awal
                perbaruiGrafik("bulan");

                // Filter Bulan Ini / Tahun Ini
                filter?.addEventListener("change", function () {
                    if (dataGrafik[this.value]) {
                        perbaruiGrafik(this.value);
                    }
                });

            });
        </script>

        </script>
</body>

</html>


</body>

</html>