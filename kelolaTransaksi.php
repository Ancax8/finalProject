
<?php
require_once __DIR__ . '/auth.php';
wajibLogin([1,2]);

require_once __DIR__ . '/connect.php';

// Pesan notifikasi
$success = '';
$error = '';

// Proses perubahan status pesanan dan pencatatan pemasukan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_status'])) {
    $idPesanan = (int) ($_POST['id_pesanan'] ?? 0);
    $statusBaru = $_POST['status_pesanan'] ?? '';

    $daftarStatus = [
        'menunggu_pembayaran',
        'menunggu_verifikasi',
        'diproses',
        'dikirim',
        'selesai',
        'dibatalkan'
    ];

    if ($idPesanan <= 0 || !in_array($statusBaru, $daftarStatus, true)) {
        $error = "Data perubahan status tidak valid.";
    } else {
        try {
            $db->begin_transaction();

            $stmt = $db->prepare("
                UPDATE pesanan
                SET status_pesanan = ?
                WHERE id_pesanan = ?
            ");

            if (!$stmt) {
                throw new Exception("Gagal menyiapkan perubahan status: " . $db->error);
            }

            $stmt->bind_param("si", $statusBaru, $idPesanan);

            if (!$stmt->execute()) {
                throw new Exception("Gagal memperbarui status pesanan: " . $stmt->error);
            }
            $stmt->close();

            // Pemasukan hanya dicatat ketika status pesanan menjadi selesai.
            // INSERT IGNORE + UNIQUE id_pesanan mencegah pemasukan ganda.
            if ($statusBaru === 'selesai') {
                $stmtPemasukan = $db->prepare("
                    INSERT IGNORE INTO transaksi_keuangan
                        (id_pesanan, jenis_transaksi, kategori, keterangan, jumlah)
                    SELECT
                        id_pesanan,
                        'pemasukan',
                        'Penjualan',
                        CONCAT('Pemasukan dari pesanan ', kode_pesanan),
                        total_harga
                    FROM pesanan
                    WHERE id_pesanan = ?
                      AND status_pesanan = 'selesai'
                ");

                if (!$stmtPemasukan) {
                    throw new Exception("Gagal menyiapkan pencatatan pemasukan: " . $db->error);
                }

                $stmtPemasukan->bind_param("i", $idPesanan);

                if (!$stmtPemasukan->execute()) {
                    throw new Exception("Gagal mencatat pemasukan: " . $stmtPemasukan->error);
                }
                $stmtPemasukan->close();
            }

            $db->commit();
            $success = "Status pesanan berhasil diperbarui.";
        } catch (Throwable $e) {
            $db->rollback();
            $error = "Perubahan gagal disimpan. " . $e->getMessage();
        }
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

// Hitung jumlah transaksi yang belum diproses
$dataJumlah = $db->query("
    SELECT COUNT(*) AS total
    FROM pesanan
    WHERE status_pesanan IN (
        'menunggu_pembayaran',
        'menunggu_verifikasi'
    )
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
                <span>Pesanan Menunggu</span>
                <h2><?= $jumlahMenunggu ?></h2>
                <p>Menunggu pembayaran atau verifikasi</p>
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
                                    <?= (int) $pesanan['id_pengguna'] ?>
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

                        <form method="POST" class="status-form">

                            <input
                                type="hidden"
                                name="id_pesanan"
                                value="<?= (int) $pesanan['id_pesanan'] ?>"
                            >

                            <label>Ubah Status Pesanan</label>

                            <select name="status_pesanan" required>

                                <?php
                                foreach ([
                                    'menunggu_pembayaran',
                                    'menunggu_verifikasi',
                                    'diproses',
                                    'dikirim',
                                    'selesai',
                                    'dibatalkan'
                                ] as $status):
                                ?>

                                    <option
                                        value="<?= $status ?>"
                                        <?= $pesanan['status_pesanan'] === $status ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars(labelStatus($status)) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <button type="submit" name="ubah_status">
                                Simpan Status
                            </button>

                        </form>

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
