
<?php
require_once __DIR__ . '/auth.php';
wajibLogin([1,2]);

require_once __DIR__ . '/connect.php';

// Pesan notifikasi
$success = '';
$error = '';

// Admin/Super Admin hanya boleh memajukan pesanan sesuai transisi yang diizinkan.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_status'])) {
    $idPesanan = (int) ($_POST['id_pesanan'] ?? 0);
    $statusBaru = is_string($_POST['status_pesanan'] ?? null) ? $_POST['status_pesanan'] : '';
    $transisiDiizinkan = ['diproses' => 'dikirim', 'dikirim' => 'selesai'];

    try {
        if ($idPesanan <= 0) {
            throw new RuntimeException('Invalid order ID.');
        }
        $db->begin_transaction();
        $stmt = $db->prepare('SELECT p.status_pesanan, pb.status_pembayaran FROM pesanan p INNER JOIN pembayaran pb ON pb.id_pesanan = p.id_pesanan WHERE p.id_pesanan = ? FOR UPDATE');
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

        $stmt = $db->prepare('UPDATE pesanan SET status_pesanan = ? WHERE id_pesanan = ? AND status_pesanan = ?');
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
        try { $db->rollback(); } catch (Throwable $ignored) {}
        $error = 'Perubahan status tidak valid atau gagal disimpan.';
    }
}

// Ambil seluruh pesanan dan informasi pembayaran
$dataPesanan = $db->query("
    SELECT
        pesanan.id_pesanan,
        pesanan.id_pengguna,
        pesanan.kode_pesanan,
        pesanan.tanggal_pesanan,
        pesanan.total_harga,
        pesanan.status_pesanan,
        pembayaran.metode_pembayaran,
        pembayaran.status_pembayaran,
        pembayaran.nama_pengirim,
        pembayaran.bank_pengirim
    FROM pesanan
    LEFT JOIN pembayaran
        ON pesanan.id_pesanan = pembayaran.id_pesanan
    ORDER BY pesanan.tanggal_pesanan DESC
");

if (!$dataPesanan) {
    die("Gagal mengambil transaksi: " . $db->error);
}

// Pesanan yang sudah dibayar dan menunggu diserahkan ke pengiriman.
$dataJumlah = $db->query("
    SELECT COUNT(*) AS total
    FROM pesanan
    WHERE status_pesanan = 'diproses'
");

$jumlahMenunggu = $dataJumlah
    ? (int) $dataJumlah->fetch_assoc()['total']
    : 0;

function rupiah($angka)
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

function labelStatus($status)
{
    return ucwords(str_replace('_', ' ', $status));
}

$navbarRole = 'admin';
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

    <?php include "layout/navbar.php"; ?>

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
            <div class="notice success">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="notice error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <section class="transaction-stat">
            <div class="stat-card">
                <span>Pesanan Perlu Dikirim</span>
                <h2><?= $jumlahMenunggu ?></h2>
                <p>Pembayaran berhasil dan menunggu pengiriman</p>
            </div>
        </section>

        <section class="transaction-content">

            <div class="transaction-title">
                <h2>Daftar Pesanan</h2>
                <span><?= $dataPesanan->num_rows ?> Transaksi</span>
            </div>

            <?php if ($dataPesanan->num_rows > 0): ?>

                <?php while ($pesanan = $dataPesanan->fetch_assoc()): ?>

                    <article class="transaction-card">

                        <div class="transaction-header">

                            <div>
                                <strong>
                                    <?= htmlspecialchars($pesanan['kode_pesanan']) ?>
                                </strong>

                                <small>
                                    <?= htmlspecialchars($pesanan['tanggal_pesanan']) ?>
                                </small>
                            </div>

                            <span class="status">
                                <?= htmlspecialchars(labelStatus($pesanan['status_pesanan'])) ?>
                            </span>

                        </div>

                        <div class="transaction-info">

                            <p>
                                ID Pengguna:
                                <strong>
                                    <?= $pesanan['id_pengguna'] !== null ? (int) $pesanan['id_pengguna'] : 'Akun dihapus' ?>
                                </strong>
                            </p>

                            <p>
                                Total:
                                <strong>
                                    <?= rupiah($pesanan['total_harga']) ?>
                                </strong>
                            </p>

                            <p>
                                Metode pembayaran:
                                <strong>
                                    <?= htmlspecialchars($pesanan['metode_pembayaran'] ?? '-') ?>
                                </strong>
                            </p>

                            <p>
                                Status pembayaran:
                                <strong>
                                    <?= htmlspecialchars(
                                        labelStatus($pesanan['status_pembayaran'] ?? 'belum_ada')
                                    ) ?>
                                </strong>
                            </p>

                        </div>

                        <details class="transaction-detail">

                            <summary>Lihat Detail Barang</summary>

                            <?php
                            $stmtDetail = $db->prepare("
                                SELECT
                                    nama_barang,
                                    harga,
                                    jumlah,
                                    subtotal
                                FROM detail_pesanan
                                WHERE id_pesanan = ?
                            ");

                            $stmtDetail->bind_param(
                                "i",
                                $pesanan['id_pesanan']
                            );

                            $stmtDetail->execute();

                            $detailBarang = $stmtDetail->get_result();
                            ?>

                            <div class="detail-list">

                                <?php if ($detailBarang->num_rows > 0): ?>

                                    <?php while ($barang = $detailBarang->fetch_assoc()): ?>

                                        <div class="detail-item">

                                            <span>
                                                <?= htmlspecialchars($barang['nama_barang']) ?>
                                                × <?= (int) $barang['jumlah'] ?>
                                            </span>

                                            <strong>
                                                <?= rupiah($barang['subtotal']) ?>
                                            </strong>

                                        </div>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <p>Detail barang tidak ditemukan.</p>

                                <?php endif; ?>

                            </div>

                            <?php $stmtDetail->close(); ?>

                        </details>

                        <?php
                        $statusTransisiAdmin = [
                            'diproses' => 'dikirim',
                            'dikirim' => 'selesai'
                        ][$pesanan['status_pesanan']] ?? null;
                        ?>
                        <?php if ($statusTransisiAdmin !== null): ?>
                        <form method="POST" class="status-form">

                            <input
                                type="hidden"
                                name="id_pesanan"
                                value="<?= (int) $pesanan['id_pesanan'] ?>"
                            >

                            <input type="hidden" name="status_pesanan" value="<?= htmlspecialchars($statusTransisiAdmin) ?>">
                            <button type="submit" name="ubah_status">
                                Tandai <?= htmlspecialchars(labelStatus($statusTransisiAdmin)) ?>
                            </button>

                        </form>
                        <?php endif; ?>

                    </article>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="empty-transaction">
                    Belum ada pesanan dari pelanggan.
                </div>

            <?php endif; ?>

        </section>

    </main>

</body>
</html>
