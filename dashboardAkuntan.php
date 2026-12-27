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

// Semua pesanan ditampilkan; satu pesanan dihitung sebagai satu transaksi.
// Pembayaran diambil satu kali per pesanan agar tidak menggandakan baris.
$transaksiTerbaru = $db->query("
    SELECT
        p.id_pesanan,
        p.kode_pesanan,
        p.tanggal_pesanan,
        p.total_harga,
        p.status_pesanan,
        COALESCE(pb.status_pembayaran, 'pending') AS status_pembayaran,
        COALESCE(pb.metode_pembayaran, '-') AS metode_pembayaran,
        COALESCE(dp.jumlah_produk, 0) AS jumlah_produk
    FROM pesanan p
    LEFT JOIN pembayaran pb
        ON pb.id_pembayaran = (
            SELECT MAX(pb2.id_pembayaran)
            FROM pembayaran pb2
            WHERE pb2.id_pesanan = p.id_pesanan
        )
    LEFT JOIN (
        SELECT id_pesanan, SUM(jumlah) AS jumlah_produk
        FROM detail_pesanan
        GROUP BY id_pesanan
    ) dp ON dp.id_pesanan = p.id_pesanan
    ORDER BY p.tanggal_pesanan DESC, p.id_pesanan DESC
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
foreach ($grafikBulan as $row) {
    $labelBulan[] = 'Tgl ' . $row['label_waktu'];
    $dataMasukBulan[] = (float) $row['pemasukan'];
}

$labelTahun = [];
$dataMasukTahun = [];
foreach ($grafikTahun as $row) {
    $nomorBulan = (int) $row['label_waktu'];
    $labelTahun[] = $namaBulan[$nomorBulan] ?? (string) $nomorBulan;
    $dataMasukTahun[] = (float) $row['pemasukan'];
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Akuntan - E-commerce ATK</title>

    <link rel="stylesheet" href="asset/css/dashboardAkuntan.css?v=<?= filemtime(__DIR__ . '/asset/css/dashboardAkuntan.css') ?>">
    <link rel="stylesheet" href="asset/css/navbar.css?v=<?= filemtime(__DIR__ . '/asset/css/navbar.css') ?>">

    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="asset/css/theme.css?v=<?= filemtime(__DIR__ . '/asset/css/theme.css') ?>">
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
                    <span>Buana Supplay</span>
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

                <a href="pages/laporanKeuangan.php">
                    <i class="ph ph-chart-line"></i>
                    <span>Laporan Keuangan</span>
                </a>

            </nav>

            <div class="akuntan-sidebar-footer">
                <h4>About Us</h4>
                <p>Universitas Buana Perjuangan Karawang, Jalan Ronggo Waluyo Sirnabaya, Jl. HS.Ronggo Waluyo No.184, Puseurjaya, Karawanga</p>
                <p>085775850769</p>
                <p>buanasupplaymail@gmail.com</p>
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
                        <a href="pages/pemasukan.php">Lihat Semua</a>
                    </div>

                    <div class="transaction-placeholder">
                        <?php if ($transaksiTerbaru && $transaksiTerbaru->num_rows > 0): ?>
                            <div class="akuntan-recent-list">
                                <?php while ($trx = $transaksiTerbaru->fetch_assoc()): ?>
                                    <?php
                                        $statusPembayaran = $trx['status_pembayaran'];
                                        $labelPembayaran = [
                                            'pending' => 'Belum dibayar',
                                            'berhasil' => 'Pembayaran berhasil',
                                            'kedaluwarsa' => 'Kedaluwarsa',
                                            'gagal' => 'Pembayaran gagal',
                                            'dibatalkan' => 'Dibatalkan'
                                        ][$statusPembayaran] ?? $statusPembayaran;
                                    ?>
                                    <div class="akuntan-recent-item">
                                            <div>
                                                <strong><?= htmlspecialchars($trx['kode_pesanan']) ?></strong>
                                                <small><?= (int) $trx['jumlah_produk'] ?> item · <?= htmlspecialchars($labelPembayaran) ?></small>
                                                <small><?= date('d/m/Y H:i', strtotime($trx['tanggal_pesanan'])) ?></small>
                                            </div>
                                            <strong class="<?= $statusPembayaran === 'berhasil' ? 'finance-income' : '' ?>">
                                                <?= rupiahAkuntan($trx['total_harga']) ?>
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
                    },
                    tahun: {
                        labels: <?= json_encode($labelTahun) ?>,
                        pemasukan: <?= json_encode($dataMasukTahun) ?>,
                    }
                };

                // Menyiapkan data grafik
                function siapkanData(data) {
                    if (!data.labels || data.labels.length === 0) {
                        return {
                            labels: ["Belum ada data"],
                            pemasukan: [0],
                        };
                    }

                    return data;
                }

                // Format Rupiah
                function formatRupiah(value) {
                    return "Rp " + Number(value).toLocaleString("id-ID");
                }

                function formatRupiahSumbu(value) {
                    const nominal = Number(value);
                    const satuan = [
                        { batas: 1000000000, pembagi: 1000000000, akhiran: "M" },
                        { batas: 1000000, pembagi: 1000000, akhiran: "jt" },
                        { batas: 1000, pembagi: 1000, akhiran: "rb" },
                    ].find(function (item) {
                        return Math.abs(nominal) >= item.batas;
                    });

                    if (!satuan) {
                        return formatRupiah(nominal);
                    }

                    const ringkas = (nominal / satuan.pembagi).toLocaleString("id-ID", {
                        maximumFractionDigits: 1
                    });

                    return "Rp " + ringkas + " " + satuan.akhiran;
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
                                backgroundColor: "#C76B3D",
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
                                backgroundColor: "#172B4D",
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
                                    color: "#7B8490",
                                    autoSkip: true,
                                    maxTicksLimit: 7,
                                    maxRotation: 0,
                                    minRotation: 0,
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
                                    color: "#7B8490",
                                    font: {
                                        size: 11
                                    },
                                    callback: function (value) {
                                        return formatRupiahSumbu(value);
                                    }
                                },

                                grid: {
                                    color: "#E4E0D7",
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
