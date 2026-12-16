<?php
require_once __DIR__ . '/auth.php';
wajibLogin([1, 2]);

require_once __DIR__ . '/connect.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_status'])) {
    $idPesanan = (int) ($_POST['id_pesanan'] ?? 0);
    $statusBaru = is_string($_POST['status_pesanan'] ?? null) ? $_POST['status_pesanan'] : '';
    $transisiDiizinkan = ['diproses' => 'dikirim', 'dikirim' => 'selesai'];

    try {
        if ($idPesanan <= 0) {
            throw new RuntimeException('Invalid order ID.');
        }

        $db->begin_transaction();
        $stmt = $db->prepare(
            'SELECT p.status_pesanan, pb.status_pembayaran
             FROM pesanan p
             INNER JOIN pembayaran pb ON pb.id_pesanan = p.id_pesanan
             WHERE p.id_pesanan = ?
             FOR UPDATE'
        );
        $stmt->bind_param('i', $idPesanan);
        $stmt->execute();
        $pesananSaatIni = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $statusSaatIni = (string) ($pesananSaatIni['status_pesanan'] ?? '');
        if (
            !$pesananSaatIni ||
            $pesananSaatIni['status_pembayaran'] !== 'berhasil' ||
            ($transisiDiizinkan[$statusSaatIni] ?? null) !== $statusBaru
        ) {
            throw new RuntimeException('Invalid order transition.');
        }

        $stmt = $db->prepare(
            'UPDATE pesanan
             SET status_pesanan = ?
             WHERE id_pesanan = ? AND status_pesanan = ?'
        );
        $stmt->bind_param('sis', $statusBaru, $idPesanan, $statusSaatIni);
        $stmt->execute();

        if ($stmt->affected_rows !== 1) {
            $stmt->close();
            throw new RuntimeException('Order status update failed.');
        }

        $stmt->close();
        $db->commit();
        $success = 'Status pesanan berhasil diperbarui.';
    } catch (Throwable $e) {
        try {
            $db->rollback();
        } catch (Throwable $ignored) {
        }
        $error = 'Perubahan status tidak valid atau gagal disimpan.';
    }
}

// Ambil ringkasan transaksi saja. Detail barang dimuat terpisah saat diminta Admin.
$dataPesanan = $db->query("
    SELECT
        pesanan.id_pesanan,
        pesanan.id_pengguna,
        pesanan.kode_pesanan,
        pesanan.tanggal_pesanan,
        pesanan.total_harga,
        pesanan.status_pesanan,
        pembayaran.metode_pembayaran,
        pembayaran.status_pembayaran
    FROM pesanan
    LEFT JOIN pembayaran
        ON pesanan.id_pesanan = pembayaran.id_pesanan
    ORDER BY pesanan.tanggal_pesanan DESC
");

if (!$dataPesanan) {
    die('Gagal mengambil transaksi: ' . htmlspecialchars($db->error, ENT_QUOTES, 'UTF-8'));
}

$daftarPesanan = [];
$jumlahPerluDikirim = 0;

while ($pesanan = $dataPesanan->fetch_assoc()) {
    $pesanan['id_pesanan'] = (int) $pesanan['id_pesanan'];
    $pesanan['id_pengguna'] = $pesanan['id_pengguna'] !== null
        ? (int) $pesanan['id_pengguna']
        : null;
    $pesanan['total_harga'] = (float) $pesanan['total_harga'];

    if (
        $pesanan['status_pesanan'] === 'diproses' &&
        $pesanan['status_pembayaran'] === 'berhasil'
    ) {
        $jumlahPerluDikirim++;
    }

    $daftarPesanan[] = $pesanan;
}

function rupiah($angka)
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

function labelStatus($status)
{
    return ucwords(str_replace('_', ' ', (string) $status));
}

$navbarRole = 'admin';
$pesananJson = json_encode(
    $daftarPesanan,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Transaksi | E-commerce ATK</title>
    <link rel="stylesheet" href="asset/css/navbar.css">
    <link rel="stylesheet" href="asset/css/kelolaTransaksi.css">
    <link rel="stylesheet" href="asset/css/theme.css?v=<?= filemtime(__DIR__ . '/asset/css/theme.css') ?>">
</head>
<body>
    <?php include 'layout/navbar.php'; ?>

    <main class="transaction-container">
        <div class="transaction-heading">
            <div>
                <h1>Kelola Transaksi</h1>
                <p>Kelola pesanan yang dibuat oleh pelanggan.</p>
            </div>
            <a href="dashboardAdmin.php" class="back-dashboard">
                <i class="ph ph-arrow-left"></i>
                Kembali ke Dashboard
            </a>
        </div>

        <?php if ($success !== ''): ?>
            <div class="notice success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="notice error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <section class="transaction-stat">
            <div class="stat-card">
                <span>Pesanan Perlu Dikirim</span>
                <h2><?= $jumlahPerluDikirim ?></h2>
                <p>Pembayaran berhasil dan menunggu pengiriman</p>
            </div>
        </section>

        <section class="transaction-content">
            <div class="transaction-title">
                <h2>Daftar Pesanan</h2>
                <span id="transaction-total"><?= count($daftarPesanan) ?> Transaksi</span>
            </div>

            <div class="transaction-tools">
                <label class="transaction-search">
                    <span class="sr-only">Cari transaksi</span>
                    <i class="ph ph-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="transaction-search" placeholder="Cari kode pesanan atau ID pengguna..." autocomplete="off">
                </label>
                <div class="transaction-tabs" role="tablist" aria-label="Filter status pesanan">
                    <button type="button" class="transaction-tab active" data-filter="semua" role="tab" aria-selected="true">Semua Pesanan <span data-count="semua">0</span></button>
                    <button type="button" class="transaction-tab" data-filter="menunggu_pembayaran" role="tab" aria-selected="false">Menunggu Pembayaran <span data-count="menunggu_pembayaran">0</span></button>
                    <button type="button" class="transaction-tab" data-filter="perlu_dikirim" role="tab" aria-selected="false">Perlu Dikirim <span data-count="perlu_dikirim">0</span></button>
                    <button type="button" class="transaction-tab" data-filter="dikirim" role="tab" aria-selected="false">Dalam Pengiriman <span data-count="dikirim">0</span></button>
                    <button type="button" class="transaction-tab" data-filter="selesai" role="tab" aria-selected="false">Selesai <span data-count="selesai">0</span></button>
                    <button type="button" class="transaction-tab" data-filter="dibatalkan" role="tab" aria-selected="false">Dibatalkan <span data-count="dibatalkan">0</span></button>
                </div>
            </div>

            <div id="transaction-list" class="transaction-list" aria-live="polite"></div>
            <div id="transaction-empty" class="empty-transaction" hidden>Belum ada transaksi yang sesuai.</div>

            <div class="transaction-pagination">
                <p id="pagination-info">Menampilkan 0 transaksi</p>
                <div class="pagination-controls">
                    <button type="button" id="page-prev" aria-label="Halaman sebelumnya" disabled>‹</button>
                    <span id="page-current">1 / 1</span>
                    <button type="button" id="page-next" aria-label="Halaman berikutnya" disabled>›</button>
                </div>
            </div>
        </section>
    </main>

    <script id="transaction-data" type="application/json"><?= $pesananJson ?: '[]' ?></script>
    <script src="asset/js/kelolaTransaksi.js" defer></script>
</body>
</html>
