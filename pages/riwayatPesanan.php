<?php
session_start();

require_once __DIR__ . '/../auth.php';
wajibLogin([4]);

require_once __DIR__ . '/../connect.php';

// Halaman riwayat hanya membutuhkan Client Key untuk pembayaran ulang.
// Tidak memuat SDK/config server Midtrans agar riwayat tetap dapat dibuka
// walaupun konfigurasi pembayaran belum tersedia.
$midtransClientKey = trim((string) (
    getenv('MIDTRANS_CLIENT_KEY')
    ?: ($_SERVER['MIDTRANS_CLIENT_KEY'] ?? ($_ENV['MIDTRANS_CLIENT_KEY'] ?? ''))
));

$userId = (int) ($_SESSION['user_id'] ?? 0);

if ($userId <= 0) {
    header("Location: dashboardUser.php");
    exit;
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah($value): string
{
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

// Label status pesanan
$statusLabels = [
    'menunggu_pembayaran' => 'Menunggu Pembayaran',
    'diproses' => 'Sedang Diproses',
    'dikirim' => 'Sedang Dikirim',
    'selesai' => 'Selesai',
    'dibatalkan' => 'Dibatalkan'
];

// Ambil semua pesanan milik pengguna yang sedang login
$sql = "
    SELECT
        p.id_pesanan,
        p.kode_pesanan,
        p.tanggal_pesanan,
        p.total_harga,
        p.status_pesanan,
        p.catatan,
        pb.metode_pembayaran,
        pb.status_pembayaran,
        pb.snap_token
    FROM pesanan p
    LEFT JOIN pembayaran pb
        ON p.id_pesanan = pb.id_pesanan
    WHERE p.id_pengguna = ?
    ORDER BY p.tanggal_pesanan DESC
";
$stmt = $db->prepare($sql);

if (!$stmt) {
    die("Gagal mengambil riwayat pesanan: " . $db->error);
}

$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();

$orders = [];

$totalPesanan = 0;
$totalDalamProses = 0;
$totalSelesai = 0;

while ($order = $result->fetch_assoc()) {

    $order['produk'] = [];
    $order['jumlah_produk'] = 0;

    // Ambil rincian produk dari detail_pesanan
    $detailStmt = $db->prepare("
        SELECT
            d.nama_barang,
            d.harga,
            d.jumlah,
            d.subtotal,
            b.gambar
        FROM detail_pesanan d
        LEFT JOIN barang b
            ON d.id_barang = b.id_barang
        WHERE d.id_pesanan = ?
    ");

    if (!$detailStmt) {
        die("Gagal mengambil detail pesanan: " . $db->error);
    }

    $orderId = (int) $order['id_pesanan'];

    $detailStmt->bind_param("i", $orderId);
    $detailStmt->execute();

    $detailResult = $detailStmt->get_result();

    while ($detail = $detailResult->fetch_assoc()) {
        $order['produk'][] = $detail;
        $order['jumlah_produk'] += (int) $detail['jumlah'];
    }

    $detailStmt->close();

    $totalPesanan++;

    if (in_array($order['status_pesanan'], ['diproses', 'dikirim'], true)) {
        $totalDalamProses++;
    }

    if ($order['status_pesanan'] === 'selesai') {
        $totalSelesai++;
    }

    $orders[] = $order;
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Riwayat Pesanan | E-commerce ATK</title>

    <link rel="stylesheet" href="../asset/css/riwayatPesanan.css?v=1">
    <link rel="stylesheet" href="../asset/css/theme.css?v=<?= filemtime(__DIR__ . '/../asset/css/theme.css') ?>">
</head>

<body>
    <a href="dashboardUser.php" class="btn-kembali">
        <span class="icon-kembali">←</span>
        <span>Kembali ke Dashboard</span>
    </a>

    <main class="history-container">

        <header class="history-header">

            <div>
                <span class="eyebrow">AKUN SAYA</span>
                <h1>Riwayat Pesanan</h1>
                <p>
                    Pantau transaksi dan perkembangan pesanan
                    produk ATK kamu.
                </p>
            </div>

            <div class="history-icon">📦</div>

        </header>

        <!-- RINGKASAN -->
        <section class="summary-grid">

            <div class="summary-card">
                <div class="summary-icon blue">🛍️</div>
                <div>
                    <span>Total Pesanan</span>
                    <h2><?= $totalPesanan ?></h2>
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-icon orange">⏳</div>
                <div>
                    <span>Dalam Proses</span>
                    <h2><?= $totalDalamProses ?></h2>
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-icon green">✓</div>
                <div>
                    <span>Pesanan Selesai</span>
                    <h2><?= $totalSelesai ?></h2>
                </div>
            </div>

        </section>

        <!-- PENCARIAN DAN FILTER -->
        <section class="history-content">

            <div class="history-toolbar">

                <div>
                    <h2>Daftar Transaksi</h2>
                    <p>Semua pembelian yang pernah kamu lakukan.</p>
                </div>

                <input type="search" id="searchOrder" placeholder="Cari kode atau nama produk...">

            </div>

            <div class="filter-buttons">

                <button class="filter-btn active" data-filter="semua">
                    Semua
                </button>

                <?php foreach ($statusLabels as $key => $label): ?>
                    <button class="filter-btn" data-filter="<?= e($key) ?>">
                        <?= e($label) ?>
                    </button>
                <?php endforeach; ?>

            </div>

            <!-- DAFTAR PESANAN -->
            <div class="order-list" id="orderList">

                <?php if (empty($orders)): ?>

                    <div class="empty-history">
                        <div>🛒</div>
                        <h3>Belum Ada Pesanan</h3>
                        <p>
                            Kamu belum pernah melakukan transaksi.
                            Yuk, mulai belanja kebutuhan ATK!
                        </p>
                        <a href="dashboardUser.php">
                            Mulai Belanja
                        </a>
                    </div>

                <?php else: ?>

                    <?php foreach ($orders as $order): ?>

                        <?php
                        $status = $order['status_pesanan'];
                        $statusLabel = $statusLabels[$status] ?? $status;

                        $statusClass = $status;

                        $searchText = mb_strtolower(
                            $order['kode_pesanan'] . ' ' .
                            implode(' ', array_column($order['produk'], 'nama_barang')),
                            'UTF-8'
                        );

                        $paymentLabels = [
                            'pending' => 'Belum Dibayar',
                            'berhasil' => 'Pembayaran Berhasil',
                            'kedaluwarsa' => 'Kedaluwarsa',
                            'gagal' => 'Gagal',
                            'dibatalkan' => 'Dibatalkan'
                        ];

                        $paymentStatus = $order['status_pembayaran'] ?? 'pending';

                        $paymentLabel = $paymentLabels[$paymentStatus] ?? $paymentStatus;
                        ?>

                        <article class="order-card" data-status="<?= e($status) ?>" data-search="<?= e($searchText) ?>">

                            <div class="order-top">

                                <div>
                                    <span class="order-label">KODE PESANAN</span>
                                    <h3><?= e($order['kode_pesanan']) ?></h3>
                                    <p>
                                        <?= date(
                                            'd F Y, H:i',
                                            strtotime($order['tanggal_pesanan'])
                                        ) ?>
                                    </p>
                                </div>

                                <span class="status-badge <?= e($statusClass) ?>">
                                    <?= e($statusLabel) ?>
                                </span>

                            </div>

                            <div class="order-products">

                                <?php foreach (array_slice($order['produk'], 0, 3) as $product): ?>

                                    <div class="product-row">

                                        <?php if (!empty($product['gambar'])): ?>

                                            <img src="../asset/gambar/produk/<?= rawurlencode($product['gambar']) ?>"
                                                alt="<?= e($product['nama_barang']) ?>" onerror="this.style.display='none'">

                                        <?php else: ?>

                                            <div class="product-placeholder">📦</div>

                                        <?php endif; ?>

                                        <div class="product-info">
                                            <strong><?= e($product['nama_barang']) ?></strong>
                                            <span>
                                                <?= (int) $product['jumlah'] ?> produk
                                                × <?= rupiah($product['harga']) ?>
                                            </span>
                                        </div>

                                        <strong>
                                            <?= rupiah($product['subtotal']) ?>
                                        </strong>

                                    </div>

                                <?php endforeach; ?>

                                <?php if (count($order['produk']) > 3): ?>
                                    <p class="more-products">
                                        + <?= count($order['produk']) - 3 ?>
                                        produk lainnya
                                    </p>
                                <?php endif; ?>

                            </div>

                            <div class="order-payment">

                                <div>
                                    <span>Metode Pembayaran</span>
                                    <strong>
                                        <?= $order['metode_pembayaran'] === 'qris'
                                            ? 'QRIS'
                                            : 'Transfer Bank' ?>
                                    </strong>
                                </div>

                                <div>
                                    <span>Status Pembayaran</span>
                                    <strong><?= e($paymentLabel) ?></strong>
                                </div>

                                <div class="order-total">
                                    <span>Total Pembayaran</span>
                                    <strong><?= rupiah($order['total_harga']) ?></strong>
                                </div>

                            </div>
                            <?php
                            $paymentStatus = $order['status_pembayaran'] ?? 'pending';

                            $isCancelled =
                                $status === 'dibatalkan' ||
                                in_array($paymentStatus, ['kedaluwarsa', 'dibatalkan', 'gagal'], true);

                            $isPaid = $paymentStatus === 'berhasil';
                            ?>

                            <?php if ($isCancelled): ?>

                                <button type="button" class="btn-bayar-ulang btn-pesanan-batal" disabled>
                                    Pesanan Dibatalkan
                                </button>

                            <?php elseif (!$isPaid && $paymentStatus === 'pending' && !empty($order['snap_token'])): ?>

                                <button type="button" class="btn-bayar-ulang" data-snap-token="<?= e($order['snap_token']) ?>">
                                    Bayar Sekarang
                                </button>

                            <?php endif; ?>
                            <details class="order-detail">

                                <summary>Lihat Detail Pesanan</summary>

                                <div class="detail-content">

                                    <h4>Rincian Produk</h4>

                                    <?php foreach ($order['produk'] as $product): ?>

                                        <div class="detail-product">
                                            <span>
                                                <?= e($product['nama_barang']) ?>
                                                (<?= (int) $product['jumlah'] ?>)
                                            </span>

                                            <strong>
                                                <?= rupiah($product['subtotal']) ?>
                                            </strong>
                                        </div>

                                    <?php endforeach; ?>

                                    <div class="detail-total">
                                        <span>Total</span>
                                        <strong>
                                            <?= rupiah($order['total_harga']) ?>
                                        </strong>
                                    </div>

                                    <h4>Informasi Pengiriman</h4>

                                    <p class="shipping-address">
                                        <?= nl2br(e($order['catatan'] ?? '-')) ?>
                                    </p>

                                </div>

                            </details>

                        </article>

                    <?php endforeach; ?>

                <?php endif; ?>

                <div class="no-search-result" id="noSearchResult" hidden>
                    Pesanan yang kamu cari tidak ditemukan.
                </div>

            </div>

        </section>
        <?php if ($midtransClientKey !== ''): ?>
            <script src="https://app.sandbox.midtrans.com/snap/snap.js"
                data-client-key="<?= e($midtransClientKey) ?>"></script>
        <?php endif; ?>

        <script>
            document.querySelectorAll('.btn-bayar-ulang').forEach(button => {

                button.addEventListener('click', function () {

                    const snapToken = this.dataset.snapToken;

                    if (!snapToken || this.disabled) {
                        return;
                    }

                    this.disabled = true;
                    this.textContent = 'Membuka pembayaran...';

                    if (!window.snap || typeof window.snap.pay !== 'function') {
                        button.disabled = false;
                        button.textContent = 'Bayar Sekarang';
                        alert('Midtrans belum siap. Periksa MIDTRANS_CLIENT_KEY dan koneksi internet.');
                        return;
                    }

                    window.snap.pay(snapToken, {

                        onSuccess: function () {
                            button.textContent = 'Pembayaran Berhasil!';
                            button.disabled = true;

                            setTimeout(function () {
                                window.location.reload();
                            }, 3000);
                        },

                        onPending: function () {
                            button.disabled = false;
                            button.textContent = 'Bayar Sekarang';
                        },

                        onError: function () {
                            button.disabled = false;
                            button.textContent = 'Coba Bayar Kembali';
                        },

                        onClose: function () {
                            button.disabled = false;
                            button.textContent = 'Bayar Sekarang';
                        }

                    });

                });

            });
        </script>
    </main>

    <script src="../asset/js/riwayatPesanan.js?v=1"></script>

</body>

</html>