
<?php
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/webhook_error.log');
error_reporting(E_ALL);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../config/midtrans.php';

header('Content-Type: application/json');

function kirimRespons($kode, $pesan)
{
    http_response_code($kode);

    echo json_encode([
        'status' => $kode === 200 ? 'success' : 'error',
        'message' => $pesan
    ]);

    exit;
}

function catatWebhookMidtrans(string $event, array $context = []): void
{
    // Catat metadata diagnostik saja. Payload, signature, dan secret key tidak dicatat.
    error_log('MIDTRANS_WEBHOOK ' . json_encode(
        ['event' => $event] + $context,
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    ));
}

// 1. Hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    kirimRespons(405, 'Method tidak diizinkan.');
}

// 2. Pastikan Signature Secret Key tersedia
if (
    !isset($midtransSignatureKey) ||
    trim($midtransSignatureKey) === ''
) {
    error_log('Midtrans Signature Secret Key belum tersedia.');
    kirimRespons(500, 'Konfigurasi pembayaran belum tersedia.');
}

// 3. Ambil notifikasi Midtrans
$rawInput = file_get_contents('php://input');
$notification = json_decode($rawInput, true);

if (!is_array($notification)) {
    kirimRespons(400, 'Format notifikasi tidak valid.');
}

$orderId = (string)($notification['order_id'] ?? '');
$statusCode = (string)($notification['status_code'] ?? '');
$grossAmount = (string)($notification['gross_amount'] ?? '');
$signatureKey = (string)($notification['signature_key'] ?? '');

$transactionStatus = strtolower(
    (string)($notification['transaction_status'] ?? '')
);

$fraudStatus = strtolower(
    (string)($notification['fraud_status'] ?? '')
);

$transactionId = $notification['transaction_id'] ?? null;
$paymentType = $notification['payment_type'] ?? null;

catatWebhookMidtrans('received', [
    'order_id' => substr($orderId, 0, 100),
    'transaction_status' => substr($transactionStatus, 0, 40),
    'status_code' => substr($statusCode, 0, 10),
]);

// 4. Validasi data wajib
if (
    $orderId === '' ||
    $statusCode === '' ||
    $grossAmount === '' ||
    $transactionStatus === '' ||
    $signatureKey === '' ||
    !is_numeric($grossAmount)
) {
    kirimRespons(400, 'Data notifikasi tidak lengkap atau tidak valid.');
}

// 5. Verifikasi signature menggunakan Signature Secret Key
$expectedSignature = hash(
    'sha512',
    $orderId .
    $statusCode .
    $grossAmount .
    $midtransSignatureKey
);

if (!hash_equals($expectedSignature, $signatureKey)) {
    catatWebhookMidtrans('rejected_signature', ['order_id' => substr($orderId, 0, 100)]);
    kirimRespons(403, 'Signature tidak valid.');
}

// 6. Tentukan status pembayaran
$isPaid =
    (
        $transactionStatus === 'settlement' &&
        $statusCode === '200'
    ) ||
    (
        $transactionStatus === 'capture' &&
        $statusCode === '200' &&
        $fraudStatus === 'accept'
    );

$statusBaru = null;

if ($isPaid) {

    $statusBaru = 'berhasil';

} elseif ($transactionStatus === 'pending') {

    $statusBaru = 'pending';

} elseif ($transactionStatus === 'expire') {

    $statusBaru = 'kedaluwarsa';

} elseif ($transactionStatus === 'deny') {

    $statusBaru = 'gagal';

} elseif ($transactionStatus === 'failure') {

    $statusBaru = 'gagal';

} elseif ($transactionStatus === 'cancel') {

    $statusBaru = 'dibatalkan';

} else {
    // Refund dan status lain dicatat untuk rekonsiliasi, tanpa dianggap pembayaran baru.
    $statusBaru = null;
}

catatWebhookMidtrans('signature_valid', [
    'order_id' => substr($orderId, 0, 100),
    'transaction_status' => $transactionStatus,
    'mapped_payment_status' => $statusBaru,
]);

try {

    // 7. Mulai transaksi database
    $db->begin_transaction();

    // 8. Ambil pembayaran dan pesanan dengan penguncian data
    $stmt = $db->prepare("
        SELECT
            p.id_pesanan,
            p.jumlah_bayar,
            p.status_pembayaran,
            p.status_transaksi_midtrans,
            p.order_id_midtrans,
            p.transaction_id,
            ps.total_harga,
            ps.status_pesanan,
            ps.stok_dikembalikan
        FROM pembayaran p
        INNER JOIN pesanan ps
            ON ps.id_pesanan = p.id_pesanan
        WHERE p.order_id_midtrans = ?
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->bind_param('s', $orderId);

    if (!$stmt->execute()) {
        throw new Exception($stmt->error);
    }

    $result = $stmt->get_result();
    $data = $result->fetch_assoc();

    $stmt->close();

    if (!$data) {
    catatWebhookMidtrans('order_not_found', [
        'order_id' => substr($orderId, 0, 100)
    ]);

    // Test Notification Midtrans bukan transaksi pesanan asli.
    if (strpos($orderId, 'payment_notif_test_') === 0) {
        $db->commit();

        kirimRespons(200, 'Test Notification berhasil diterima.');
    }

    // Order asli yang tidak ditemukan tetap dianggap masalah.
    throw new Exception('Pesanan tidak ditemukan: ' . $orderId);
}

    catatWebhookMidtrans('order_matched', [
        'order_id' => substr($orderId, 0, 100),
        'id_pesanan' => (int) $data['id_pesanan'],
        'payment_status_before' => $data['status_pembayaran'],
        'order_status_before' => $data['status_pesanan'],
    ]);

    // 9. Validasi nominal pembayaran
    $jumlahBayar = number_format(
        (float)$data['jumlah_bayar'],
        2,
        '.',
        ''
    );

    $totalPesanan = number_format(
        (float)$data['total_harga'],
        2,
        '.',
        ''
    );

    $jumlahNotifikasi = number_format(
        (float)$grossAmount,
        2,
        '.',
        ''
    );

    if (
        $jumlahBayar !== $jumlahNotifikasi ||
        $totalPesanan !== $jumlahNotifikasi
    ) {
        catatWebhookMidtrans('amount_mismatch', [
            'order_id' => substr($orderId, 0, 100),
            'id_pesanan' => (int) $data['id_pesanan'],
        ]);
        throw new Exception('Nominal pembayaran tidak sesuai.');
    }

    $idPesanan = (int)$data['id_pesanan'];
    $statusLama = $data['status_pembayaran'];
    $stockReturned = (int)$data['stok_dikembalikan'];

    // 10. Notifikasi pending
    if ($statusBaru === 'pending') {

        // Jangan mengubah transaksi yang sudah selesai diproses
        if ($statusLama === 'pending') {

            $stmt = $db->prepare("
                UPDATE pembayaran
                SET
                    transaction_id = COALESCE(?, transaction_id),
                    payment_type = COALESCE(?, payment_type),
                    status_transaksi_midtrans = ?
                WHERE id_pesanan = ?
                  AND status_pembayaran = 'pending'
            ");

            $stmt->bind_param(
                'sssi',
                $transactionId,
                $paymentType,
                $transactionStatus,
                $idPesanan
            );

            if (!$stmt->execute()) {
                throw new Exception($stmt->error);
            }

            $affectedRows = $stmt->affected_rows;

            $stmt->close();
            catatWebhookMidtrans('pending_saved', [
                'order_id' => substr($orderId, 0, 100),
                'id_pesanan' => $idPesanan,
                'affected_rows' => $affectedRows,
            ]);
        }

        $db->commit();
        catatWebhookMidtrans('committed', [
            'order_id' => substr($orderId, 0, 100),
            'payment_status' => $statusLama,
            'order_status' => $data['status_pesanan'],
        ]);

        kirimRespons(200, 'Notifikasi pending diterima.');
    }

    // 11. Pembayaran berhasil
    if ($statusBaru === 'berhasil') {

        // Perbarui status pembayaran.
        // Tetap menerima settlement terlambat agar uang yang masuk tercatat.
        $stmt = $db->prepare("
            UPDATE pembayaran
            SET
                status_pembayaran = 'berhasil',
                transaction_id = COALESCE(?, transaction_id),
                payment_type = COALESCE(?, payment_type),
                status_transaksi_midtrans = ?,
                paid_at = COALESCE(paid_at, NOW()),
                tanggal_pembayaran = COALESCE(tanggal_pembayaran, NOW())
            WHERE id_pesanan = ?
        ");

        $stmt->bind_param(
            'sssi',
            $transactionId,
            $paymentType,
            $transactionStatus,
            $idPesanan
        );

        if (!$stmt->execute()) {
            throw new Exception($stmt->error);
        }

        $paymentAffectedRows = $stmt->affected_rows;

        $stmt->close();

        // Proses pesanan hanya jika stok belum dikembalikan
        if ($stockReturned === 0) {

            $stmt = $db->prepare("
                UPDATE pesanan
                SET status_pesanan = 'diproses'
                WHERE id_pesanan = ?
                  AND status_pesanan = 'menunggu_pembayaran'
                  AND stok_dikembalikan = 0
            ");

            $stmt->bind_param('i', $idPesanan);

            if (!$stmt->execute()) {
                throw new Exception($stmt->error);
            }

            $orderAffectedRows = $stmt->affected_rows;

            $stmt->close();

            catatWebhookMidtrans('order_status_update', [
                'order_id' => substr($orderId, 0, 100),
                'id_pesanan' => $idPesanan,
                'new_status' => $orderAffectedRows === 1 ? 'diproses' : $data['status_pesanan'],
                'affected_rows' => $orderAffectedRows,
            ]);

        } else {

            // Pembayaran terlambat setelah stok dikembalikan.
            // Jangan otomatis mengaktifkan pesanan kembali.
            error_log(
                'MIDTRANS LATE PAYMENT: Pesanan ' .
                $idPesanan .
                ' sudah dikembalikan stoknya. Perlu pemeriksaan manual.'
            );
        }

        catatWebhookMidtrans('payment_status_update', [
            'order_id' => substr($orderId, 0, 100),
            'id_pesanan' => $idPesanan,
            'new_status' => 'berhasil',
            'affected_rows' => $paymentAffectedRows,
        ]);

        // Catat pemasukan satu kali.
        // UNIQUE pada id_pesanan mencegah pemasukan ganda.
        $stmt = $db->prepare("
            INSERT INTO transaksi_keuangan (
                id_pesanan,
                jenis_transaksi,
                kategori,
                keterangan,
                jumlah,
                tanggal_transaksi
            )
            VALUES (
                ?,
                'pemasukan',
                'Penjualan',
                ?,
                ?,
                NOW()
            )
            ON DUPLICATE KEY UPDATE
                id_pesanan = id_pesanan
        ");

        $keterangan = 'Pembayaran pesanan ' . $orderId;
        $jumlah = (float)$data['jumlah_bayar'];

        $stmt->bind_param(
            'isd',
            $idPesanan,
            $keterangan,
            $jumlah
        );

        if (!$stmt->execute()) {
            throw new Exception($stmt->error);
        }

        $stmt->close();

    } else {

        // Simpan status gateway terbaru (termasuk refund) untuk rekonsiliasi.
        // Status internal pembayaran/pesanan tidak dinaikkan atau diturunkan di sini.
        $isRefundStatus = in_array($transactionStatus, ['refund', 'partial_refund'], true);

        if ($statusBaru === null || $statusLama !== 'pending') {

            // Callback gagal/menunggu yang datang setelah pembayaran diproses adalah callback lama.
            // Jangan timpa status gateway yang lebih baru, kecuali notifikasi refund yang perlu ditinjau.
            if ($statusLama !== 'pending' && !$isRefundStatus) {
                catatWebhookMidtrans('stale_notification_ignored', [
                    'order_id' => substr($orderId, 0, 100),
                    'id_pesanan' => $idPesanan,
                    'transaction_status' => $transactionStatus,
                    'payment_status' => $statusLama,
                    'order_status' => $data['status_pesanan'],
                ]);

                $db->commit();
                kirimRespons(200, 'Notifikasi lama diabaikan karena status sudah diproses.');
            }

            $stmt = $db->prepare("
                UPDATE pembayaran
                SET
                    status_transaksi_midtrans = ?,
                    transaction_id = COALESCE(?, transaction_id),
                    payment_type = COALESCE(?, payment_type)
                WHERE id_pesanan = ?
            ");

            $stmt->bind_param(
                'sssi',
                $transactionStatus,
                $transactionId,
                $paymentType,
                $idPesanan
            );

            if (!$stmt->execute()) {
                throw new Exception($stmt->error);
            }

            $metadataAffectedRows = $stmt->affected_rows;
            $stmt->close();

            $event = $isRefundStatus
                ? 'refund_recorded_manual_review'
                : 'status_recorded_without_order_transition';

            catatWebhookMidtrans($event, [
                'order_id' => substr($orderId, 0, 100),
                'id_pesanan' => $idPesanan,
                'transaction_status' => $transactionStatus,
                'payment_status_unchanged' => $statusLama,
                'order_status_unchanged' => $data['status_pesanan'],
                'affected_rows' => $metadataAffectedRows,
            ]);

            $db->commit();
            kirimRespons(200, 'Status transaksi Midtrans dicatat.');
        }

        // 12. Pembayaran expire, deny, atau cancel

        // Hanya proses jika status sebelumnya masih pending.
        // Jangan mengubah pembayaran yang sudah berhasil.
        if ($statusLama !== 'pending') {

            $db->commit();

            kirimRespons(
                200,
                'Notifikasi lama diabaikan karena status sudah diproses.'
            );
        }

        $stmt = $db->prepare("
            UPDATE pembayaran
            SET
                status_pembayaran = ?,
                status_transaksi_midtrans = ?
            WHERE id_pesanan = ?
              AND status_pembayaran = 'pending'
        ");

        $stmt->bind_param(
            'ssi',
            $statusBaru,
            $transactionStatus,
            $idPesanan
        );

        if (!$stmt->execute()) {
            throw new Exception($stmt->error);
        }

        $stmt->close();

        // 13. Kembalikan stok hanya jika belum pernah dikembalikan
        if ($stockReturned === 0) {

            $stmt = $db->prepare("
                SELECT id_barang, jumlah
                FROM detail_pesanan
                WHERE id_pesanan = ?
                FOR UPDATE
            ");

            $stmt->bind_param('i', $idPesanan);

            if (!$stmt->execute()) {
                throw new Exception($stmt->error);
            }

            $resultDetail = $stmt->get_result();

            $stmtStok = $db->prepare("
                UPDATE barang
                SET jumlah = jumlah + ?
                WHERE id_barang = ?
            ");

            while ($detail = $resultDetail->fetch_assoc()) {

                $quantity = (int)$detail['jumlah'];
                $productId = (int)$detail['id_barang'];

                $stmtStok->bind_param(
                    'ii',
                    $quantity,
                    $productId
                );

                if (!$stmtStok->execute()) {
                    throw new Exception($stmtStok->error);
                }

                if ($stmtStok->affected_rows !== 1) {
                    throw new Exception(
                        'Barang tidak ditemukan saat pengembalian stok: ' .
                        $productId
                    );
                }
            }

            $stmtStok->close();
            $stmt->close();

            // Tandai stok sudah dikembalikan
            $stmt = $db->prepare("
                UPDATE pesanan
                SET
                    status_pesanan = 'dibatalkan',
                    stok_dikembalikan = 1
                WHERE id_pesanan = ?
                  AND stok_dikembalikan = 0
            ");

            $stmt->bind_param('i', $idPesanan);

            if (!$stmt->execute()) {
                throw new Exception($stmt->error);
            }

            $stmt->close();
        }
    }

    // 14. Simpan seluruh perubahan database
    $db->commit();

    catatWebhookMidtrans('committed', [
        'order_id' => substr($orderId, 0, 100),
        'payment_status' => $statusBaru,
        'id_pesanan' => $idPesanan,
    ]);

    kirimRespons(200, 'Notifikasi berhasil diproses.');

} catch (Throwable $e) {

    // Batalkan perubahan jika terjadi kesalahan
    try {
        $db->rollback();
    } catch (Throwable $rollbackError) {
        error_log(
            'Midtrans rollback error: ' .
            $rollbackError->getMessage()
        );
    }

    catatWebhookMidtrans('processing_error', [
        'order_id' => substr($orderId, 0, 100),
        'error_type' => get_class($e),
        'error' => $e->getMessage(),
    ]);

    kirimRespons(
        500,
        'Terjadi kesalahan saat memproses notifikasi.'
    );
}
