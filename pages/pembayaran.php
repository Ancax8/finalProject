<?php
session_start();

require_once __DIR__ . '/../auth.php';
wajibLogin([4]);

require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../config/midtrans.php';

// Periksa kesiapan konfigurasi Midtrans
$midtransConfigured = (
    !empty($midtransClientKey) &&
    !empty($midtransServerKey)
);
$midtransSnapJsUrl = $midtransIsProduction
    ? 'https://app.midtrans.com/snap/snap.js'
    : 'https://app.sandbox.midtrans.com/snap/snap.js';

// Tambahkan endpoint callback khusus pada request Snap bila dikonfigurasi.
// Tanpa nilai ini, Midtrans memakai Payment Notification URL dari dashboard.
$midtransNotificationUrl = ambilMidtransKey('MIDTRANS_NOTIFICATION_URL');
if ($midtransNotificationUrl !== '') {
    $notificationUrlParts = parse_url($midtransNotificationUrl);
    if (!is_array($notificationUrlParts)) {
        throw new RuntimeException('MIDTRANS_NOTIFICATION_URL tidak valid.');
    }
    $notificationHost = strtolower(rtrim((string) ($notificationUrlParts['host'] ?? ''), '.'));
    $notificationHostIsLocal =
        $notificationHost === 'localhost' ||
        str_ends_with($notificationHost, '.localhost') ||
        str_ends_with($notificationHost, '.local') ||
        str_ends_with($notificationHost, '.test') ||
        str_ends_with($notificationHost, '.example');
    if (
        !is_array($notificationUrlParts) ||
        strtolower($notificationUrlParts['scheme'] ?? '') !== 'https' ||
        $notificationHost === '' ||
        strpos($notificationHost, '.') === false ||
        filter_var($notificationHost, FILTER_VALIDATE_IP) !== false ||
        $notificationHostIsLocal ||
        (isset($notificationUrlParts['port']) && $notificationUrlParts['port'] !== 443) ||
        isset($notificationUrlParts['user']) ||
        isset($notificationUrlParts['pass'])
    ) {
        throw new RuntimeException('MIDTRANS_NOTIFICATION_URL harus berupa URL HTTPS publik yang valid.');
    }

    \Midtrans\Config::$appendNotifUrl = $midtransNotificationUrl;
}

$userId = (int) ($_SESSION['user_id'] ?? 0);
$dashboardUrl = 'dashboardUser.php';

if ($userId <= 0) {
    header("Location: $dashboardUrl");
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

$error = '';
$success = '';
$checkoutItems = $_SESSION['checkout_items'] ?? [];
$paymentMethod = $_SESSION['checkout_payment_method'] ?? 'bank_transfer';

// Ambil informasi pesanan berhasil setelah redirect
$successData = (
    ($_GET['berhasil'] ?? '') === '1'
    && isset($_SESSION['order_success'])
) ? $_SESSION['order_success'] : null;

// Ambil data profil pengguna dari database
$userStmt = $db->prepare("
    SELECT fullname, alamat
    FROM users
    WHERE id_user = ?
    LIMIT 1
");

if (!$userStmt) {
    die("Gagal mengambil data pengguna: " . $db->error);
}

$userStmt->bind_param("i", $userId);
$userStmt->execute();

$userResult = $userStmt->get_result();
$userData = $userResult->fetch_assoc();

$userStmt->close();

// Nama penerima dan alamat default
$receiverName = $_SESSION['checkout_receiver_name']
    ?? ($userData['fullname'] ?? '');

$receiverAddress = $userData['alamat'] ?? '';

// Jika alamat kosong, gunakan string kosong
$receiverAddress = trim($receiverAddress);

/*
 * REQUEST PERTAMA DARI DASHBOARD:
 * dashboardUser.js mengirimkan cart JSON melalui POST.
 * Harga dan nama produk tidak dipercaya dari browser; semuanya diambil ulang dari database.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'prepare_checkout') {
    $rawCart = $_POST['cart'] ?? '';
    $decodedCart = json_decode($rawCart, true);

    if (!is_array($decodedCart) || count($decodedCart) === 0) {
        $error = 'Keranjang masih kosong. Silakan pilih produk terlebih dahulu.';
    } else {
        $validatedItems = [];
        $total = 0;

        $stmt = $db->prepare("
            SELECT id_barang, barang, harga, jumlah, gambar
            FROM barang
            WHERE id_barang = ? AND status = 'aktif'
            LIMIT 1
        ");

        if (!$stmt) {
            $error = 'Gagal menyiapkan data produk: ' . $db->error;
        } else {
            foreach ($decodedCart as $cartItem) {
                $productId = (int) ($cartItem['id'] ?? 0);
                $quantity = (int) ($cartItem['quantity'] ?? 0);

                if ($productId <= 0 || $quantity <= 0) {
                    $error = 'Data produk dalam keranjang tidak valid.';
                    break;
                }

                $stmt->bind_param('i', $productId);
                $stmt->execute();
                $result = $stmt->get_result();
                $product = $result ? $result->fetch_assoc() : null;

                if (!$product) {
                    $error = 'Salah satu produk sudah tidak tersedia.';
                    break;
                }

                if ($quantity > (int) $product['jumlah']) {
                    $error = 'Stok ' . $product['barang'] . ' tidak mencukupi. Stok tersedia: ' . (int) $product['jumlah'];
                    break;
                }

                $price = (float) $product['harga'];
                $subtotal = $price * $quantity;
                $total += $subtotal;

                $validatedItems[] = [
                    'id_barang' => (int) $product['id_barang'],
                    'nama_barang' => $product['barang'],
                    'harga' => $price,
                    'jumlah' => $quantity,
                    'subtotal' => $subtotal,
                    'gambar' => $product['gambar'] ?? ''
                ];
            }
            $stmt->close();
        }

        if ($error === '' && count($validatedItems) > 0) {

            unset($_SESSION['order_success']);

            $_SESSION['checkout_items'] = $validatedItems;
            $_SESSION['checkout_total'] = $total;
            $_SESSION['checkout_receiver_name'] = $receiverName;
            $_SESSION['checkout_receiver_address'] = $receiverAddress;

            header('Location: pembayaran.php');
            exit;
        }
    }
}

/* Simpan alamat penerima ke database dan session */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'save_address'
) {
    $receiverName = trim($_POST['nama_penerima'] ?? '');
    $receiverAddress = trim($_POST['alamat_penerima'] ?? '');

    if ($receiverName === '' || $receiverAddress === '') {

        $error = 'Nama penerima dan alamat wajib diisi.';

    } elseif (mb_strlen($receiverAddress) > 255) {

        $error = 'Alamat maksimal 255 karakter.';

    } else {

        // Simpan alamat ke tabel users
        $saveStmt = $db->prepare("
            UPDATE users
            SET alamat = ?
            WHERE id_user = ?
        ");

        if (!$saveStmt) {

            $error = 'Gagal menyiapkan penyimpanan alamat: ' . $db->error;

        } else {

            $saveStmt->bind_param("si", $receiverAddress, $userId);

            if ($saveStmt->execute()) {

                $_SESSION['checkout_receiver_name'] = $receiverName;
                $_SESSION['checkout_receiver_address'] = $receiverAddress;

                $success = 'Alamat berhasil disimpan ke profil pengguna.';

            } else {

                $error = 'Gagal menyimpan alamat: ' . $saveStmt->error;

            }

            $saveStmt->close();
        }
    }

    $checkoutItems = $_SESSION['checkout_items'] ?? [];
}

/* Simpan metode pembayaran yang dipilih. */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_method') {
    $method = $_POST['metode_pembayaran'] ?? 'bank_transfer';

    if (in_array($method, ['bank_transfer', 'qris'], true)) {
        $paymentMethod = $method;
        $_SESSION['checkout_payment_method'] = $paymentMethod;
        $success = 'Metode pembayaran berhasil dipilih.';
    } else {
        $error = 'Metode pembayaran tidak valid.';
    }

    $checkoutItems = $_SESSION['checkout_items'] ?? [];
}

/* KONFIRMASI PESANAN DAN PEMBAYARAN */
/* KONFIRMASI PESANAN DAN PEMBAYARAN */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'place_order') {

    $checkoutItems = $_SESSION['checkout_items'] ?? [];
    $receiverName = trim($_SESSION['checkout_receiver_name'] ?? '');
    $receiverAddress = trim($_SESSION['checkout_receiver_address'] ?? '');

    $paymentMethod = $_POST['metode_pembayaran']
        ?? ($_SESSION['checkout_payment_method'] ?? 'bank_transfer');

    if (!$checkoutItems) {
        $error = 'Keranjang checkout kosong. Silakan ulangi dari halaman produk.';

    } elseif ($receiverName === '' || $receiverAddress === '') {
        $error = 'Simpan nama penerima dan alamat terlebih dahulu.';

    } elseif (!in_array($paymentMethod, ['bank_transfer', 'qris'], true)) {
        $error = 'Metode pembayaran tidak valid.';

    } elseif (empty($midtransConfigured)) {
        $error = 'Konfigurasi Midtrans belum lengkap. Atur MIDTRANS_CLIENT_KEY dan MIDTRANS_SERVER_KEY pada environment PHP/Laragon.';

    } else {

        $db->begin_transaction();

        try {

            // 1. Validasi ulang stok dan harga produk
            $totalHarga = 0;
            $validatedItems = [];

            $check = $db->prepare("
                SELECT id_barang, barang, harga, jumlah
                FROM barang
                WHERE id_barang = ? AND status = 'aktif'
                FOR UPDATE
            ");

            if (!$check) {
                throw new Exception('Gagal memeriksa produk: ' . $db->error);
            }

            foreach ($checkoutItems as $item) {

                $productId = (int) $item['id_barang'];
                $quantity = (int) $item['jumlah'];

                $check->bind_param('i', $productId);
                $check->execute();

                $productResult = $check->get_result();
                $product = $productResult->fetch_assoc();

                if (!$product) {
                    throw new Exception(
                        'Produk ' . $item['nama_barang'] . ' sudah tidak tersedia.'
                    );
                }

                if ($quantity <= 0 || $quantity > (int) $product['jumlah']) {
                    throw new Exception(
                        'Stok ' . $product['barang'] . ' tidak mencukupi.'
                    );
                }

                $price = (float) $product['harga'];
                $subtotal = $price * $quantity;

                $totalHarga += $subtotal;

                $validatedItems[] = [
                    'id_barang' => $productId,
                    'nama_barang' => $product['barang'],
                    'harga' => $price,
                    'jumlah' => $quantity,
                    'subtotal' => $subtotal
                ];
            }

            $check->close();

            // 2. Buat kode pesanan
            $kodePesanan = 'ATK-' . date('YmdHis') . '-' . random_int(100, 999);

            $catatan = 'Nama penerima: ' . $receiverName
                . "\nAlamat: " . $receiverAddress;

            // 3. Simpan pesanan
            $orderStmt = $db->prepare("
                INSERT INTO pesanan
                    (id_pengguna, kode_pesanan, total_harga, status_pesanan, catatan)
                VALUES (?, ?, ?, 'menunggu_pembayaran', ?)
            ");

            if (!$orderStmt) {
                throw new Exception('Gagal menyiapkan pesanan: ' . $db->error);
            }

            $orderStmt->bind_param(
                'isds',
                $userId,
                $kodePesanan,
                $totalHarga,
                $catatan
            );

            if (!$orderStmt->execute()) {
                throw new Exception('Gagal menyimpan pesanan: ' . $orderStmt->error);
            }

            $orderId = (int) $db->insert_id;
            $orderStmt->close();

            // 4. Simpan detail pesanan
            $detailStmt = $db->prepare("
                INSERT INTO detail_pesanan
                    (id_pesanan, id_barang, nama_barang, harga, jumlah, subtotal)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            if (!$detailStmt) {
                throw new Exception('Gagal menyiapkan detail pesanan: ' . $db->error);
            }

            foreach ($validatedItems as $item) {

                $detailStmt->bind_param(
                    'iisdid',
                    $orderId,
                    $item['id_barang'],
                    $item['nama_barang'],
                    $item['harga'],
                    $item['jumlah'],
                    $item['subtotal']
                );

                if (!$detailStmt->execute()) {
                    throw new Exception(
                        'Gagal menyimpan detail pesanan: ' . $detailStmt->error
                    );
                }
            }

            $detailStmt->close();

            // 5. Kurangi stok saat checkout
            $stockStmt = $db->prepare("
                UPDATE barang
                SET jumlah = jumlah - ?
                WHERE id_barang = ? AND jumlah >= ?
            ");

            if (!$stockStmt) {
                throw new Exception('Gagal menyiapkan pengurangan stok: ' . $db->error);
            }

            foreach ($validatedItems as $item) {

                $quantity = (int) $item['jumlah'];
                $productId = (int) $item['id_barang'];

                $stockStmt->bind_param(
                    'iii',
                    $quantity,
                    $productId,
                    $quantity
                );

                if (!$stockStmt->execute() || $stockStmt->affected_rows !== 1) {
                    throw new Exception(
                        'Gagal mengurangi stok produk ' . $item['nama_barang']
                    );
                }
            }

            $stockStmt->close();

            
// 6. Buat transaksi Midtrans Snap

// Pastikan Order ID berupa string dan total berupa integer.
$orderIdMidtrans = trim((string) $kodePesanan);
$grossAmountMidtrans = (int) round((float) $totalHarga);

// Validasi sebelum request dikirim ke Midtrans.
if (
    $orderIdMidtrans === '' ||
    strlen($orderIdMidtrans) > 50 ||
    !preg_match('/^[A-Za-z0-9._~-]+$/', $orderIdMidtrans)
) {
    throw new Exception('Order ID Midtrans tidak valid.');
}

if ($grossAmountMidtrans <= 0) {
    throw new Exception('Total pembayaran harus lebih besar dari nol.');
}

// Waktu dan masa berlaku transaksi.
$timezone = new DateTimeZone('Asia/Jakarta');
$now = new DateTime('now', $timezone);

$expiredDate = clone $now;
$expiredDate->modify('+12 hours');

// Bentuk payload Snap secara eksplisit.
$params = [
    'transaction_details' => [
        'order_id' => (string) $orderIdMidtrans,
        'gross_amount' => (int) $grossAmountMidtrans
    ],

    // Redirect setelah pembayaran.
    'callbacks' => [
        'finish' => 'https://buanasupply.hostara.my.id/pages/dashboardUser.php',
        'error' => 'https://buanasupply.hostara.my.id/pages/dashboardUser.php'
    ],

    'enabled_payments' => (
        $paymentMethod === 'qris'
            ? ['other_qris']
            : ['bank_transfer']
    ),

    'expiry' => [
        'start_time' => $now->format('Y-m-d H:i:s O'),
        'unit' => 'hour',
        'duration' => 12
    ]
];

// Catat parameter penting tanpa mencatat kredensial.
error_log(
    '[SNAP REQUEST] ' . json_encode(
        $params['transaction_details'],
        JSON_UNESCAPED_SLASHES
    )
);

// Buat Snap Token.
$snapResponse = \Midtrans\Snap::createTransaction($params);

$snapToken = $snapResponse->token ?? '';
$redirectUrl = $snapResponse->redirect_url ?? '';

if ($snapToken === '' || $redirectUrl === '') {
    throw new Exception('Gagal mendapatkan token pembayaran Midtrans.');
}


            $snapToken = $snapResponse->token;
            $redirectUrl = $snapResponse->redirect_url;

            if (!$snapToken || !$redirectUrl) {
                throw new Exception('Gagal mendapatkan token pembayaran Midtrans.');
            }

            // 7. Simpan informasi pembayaran Midtrans
            $paymentStmt = $db->prepare("
                INSERT INTO pembayaran (
                    id_pesanan,
                    metode_pembayaran,
                    jumlah_bayar,
                    status_pembayaran,
                    order_id_midtrans,
                    snap_token,
                    redirect_url,
                    expired_at
                )
                VALUES (?, ?, ?, 'pending', ?, ?, ?, ?)
            ");

            if (!$paymentStmt) {
                throw new Exception('Gagal menyiapkan pembayaran: ' . $db->error);
            }

            $expiredAt = $expiredDate->format('Y-m-d H:i:s');

            $paymentStmt->bind_param(
                'isdssss',
                $orderId,
                $paymentMethod,
                $totalHarga,
                $orderIdMidtrans,
                $snapToken,
                $redirectUrl,
                $expiredAt
            );

            if (!$paymentStmt->execute()) {
                throw new Exception(
                    'Gagal menyimpan pembayaran: ' . $paymentStmt->error
                );
            }

            $paymentStmt->close();

            // 8. Simpan semua perubahan database
            $db->commit();

            // 9. Simpan informasi untuk halaman pembayaran
            unset(
                $_SESSION['checkout_items'],
                $_SESSION['checkout_total'],
                $_SESSION['checkout_receiver_name'],
                $_SESSION['checkout_receiver_address'],
                $_SESSION['checkout_payment_method']
            );

            $_SESSION['order_success'] = [
                'id_pesanan' => $orderId,
                'kode_pesanan' => $kodePesanan,
                'total_harga' => $totalHarga,
                'metode_pembayaran' => $paymentMethod,
                'snap_token' => $snapToken,
                'redirect_url' => $redirectUrl,
                'expired_at' => $expiredAt
            ];

            header('Location: pembayaran.php?berhasil=1');
            exit;

        } catch (Throwable $exception) {

            $db->rollback();

            $error = $exception->getMessage();
        }
    }
}

$checkoutItems = $_SESSION['checkout_items'] ?? [];
$totalCheckout = 0;
foreach ($checkoutItems as $item) {
    $totalCheckout += (float) $item['subtotal'];
}

if (!$checkoutItems && !$successData && $error === '') {
    $error = 'Belum ada produk untuk checkout. Silakan kembali ke katalog.';
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran | E-commerce ATK</title>
    <link rel="stylesheet" href="../asset/css/pembayaran.css?v=1">
    <link rel="stylesheet" href="../asset/css/theme.css?v=<?= filemtime(__DIR__ . '/../asset/css/theme.css') ?>">
</head>

<body>
    <main class="payment-page">
        <header class="payment-header">
           <a href="#"
                class="back-link"
                onclick="
                    event.preventDefault();

                    const modal = window.parent.document.getElementById('paymentModal');
                    const frame = window.parent.document.getElementById('paymentFrame');

                    if (modal) modal.classList.remove('show');
                    if (frame) frame.src = 'about:blank';

                    return false;
                ">
                    ← Kembali ke katalog
            </a>
            <h1>Checkout &amp; Pembayaran</h1>
            <p>Periksa pesanan, isi alamat penerima, lalu pilih metode pembayaran.</p>
        </header>

        <?php if ($error !== ''): ?>
            <div class="notice notice-error"><?= e($error) ?></div>
        <?php endif; ?>

        
        <?php if ($successData): ?>

    <section class="success-card">

        <div class="success-icon">✓</div>

        <h2>Pesanan berhasil dibuat</h2>

        <p>
            Kode pesanan:
            <strong><?= e($successData['kode_pesanan']) ?></strong>
        </p>

        <p>
            Total pembayaran:
            <strong><?= rupiah($successData['total_harga']) ?></strong>
        </p>

        <p>Status: Menunggu pembayaran</p>

        <p class="muted">
            Silakan lanjutkan pembayaran melalui Midtrans.
            Pesanan akan diproses setelah pembayaran terkonfirmasi.
        </p>

        <button
            type="button"
            class="primary-button"
            id="startPaymentButton">
            Bayar Sekarang
        </button>

        <a href="javascript:void(0)"
            class="secondary-button"
            onclick="
                window.parent.postMessage(
                    { type: 'closeCheckoutModal' },
                    window.location.origin
                );
                return false;
            ">
            Kembali ke katalog
        </a>

        <p id="paymentFeedback" class="muted"></p>

    </section>

    <script
        src="<?= e($midtransSnapJsUrl) ?>"
        data-client-key="<?= e($midtransClientKey) ?>">
    </script>

    <script>
        const paymentButton = document.getElementById('startPaymentButton');
        const paymentFeedback = document.getElementById('paymentFeedback');

        paymentButton.addEventListener('click', function () {

            paymentButton.disabled = true;
            paymentButton.textContent = 'Membuka pembayaran...';

            window.snap.pay(
                <?= json_encode($successData['snap_token']) ?>,
                {
                    onSuccess: function (result) {
                        paymentFeedback.textContent =
                            'Pembayaran selesai. Menunggu konfirmasi dari server.';

                        window.parent.postMessage(
                            { type: 'orderCreated' },
                            window.location.origin
                        );

                        paymentButton.disabled = false;
                        paymentButton.textContent = 'Buka pembayaran kembali';
                    },

                    onPending: function (result) {
                        paymentFeedback.textContent =
                            'Pembayaran belum selesai. Silakan ikuti instruksi Midtrans.';

                        paymentButton.disabled = false;
                        paymentButton.textContent = 'Lanjutkan pembayaran';
                    },

                    onError: function (result) {
                        paymentFeedback.textContent =
                            'Terjadi kendala pembayaran. Silakan coba kembali.';

                        paymentButton.disabled = false;
                        paymentButton.textContent = 'Coba bayar kembali';
                    },

                    onClose: function () {
                        paymentFeedback.textContent =
                            'Halaman pembayaran ditutup. Pesanan masih menunggu pembayaran.';

                        paymentButton.disabled = false;
                        paymentButton.textContent = 'Lanjutkan pembayaran';
                    }
                }
            );
        });

        window.parent.postMessage(
            { type: 'orderCreated' },
            window.location.origin
        );
    </script>


        <?php elseif ($checkoutItems): ?>
            <form id="orderForm" method="post" action="pembayaran.php">
                <input type="hidden" name="action" value="place_order">

                <div class="checkout-layout">
                    <section class="panel products-panel">
                        <div class="panel-heading">
                            <span class="step-number">1</span>
                            <div>
                                <h2>Produk yang dipesan</h2>
                                <p>Jumlah produk sudah ditetapkan dari keranjang.</p>
                            </div>
                        </div>

                        <div class="ordered-products">
                            <?php foreach ($checkoutItems as $item): ?>
                                <?php
                                $imagePath = !empty($item['gambar'])
                                    ? '../asset/gambar/produk/' . rawurlencode($item['gambar'])
                                    : '../asset/gambar/bahan/profile.png';
                                ?>
                                <article class="ordered-item">
                                    <img
                                        src="<?= e($imagePath) ?>"
                                        alt="<?= e($item['nama_barang']) ?>"
                                        onerror="this.src='../asset/gambar/bahan/profile.png'"
                                    >
                                    <div class="ordered-item-info">
                                        <h3><?= e($item['nama_barang']) ?></h3>
                                        <p><?= rupiah($item['harga']) ?> / produk</p>
                                        <span>Jumlah: <strong><?= (int) $item['jumlah'] ?></strong></span>
                                    </div>
                                    <strong class="item-subtotal"><?= rupiah($item['subtotal']) ?></strong>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <aside class="summary-panel panel">
                        <div class="panel-heading">
                            <span class="step-number">2</span>
                            <div>
                                <h2>Ringkasan harga</h2>
                                <p>Total dihitung otomatis.</p>
                            </div>
                        </div>
                        <div class="summary-row">
                            <span>Total produk</span>
                            <strong><?= count($checkoutItems) ?> jenis</strong>
                        </div>
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <strong><?= rupiah($totalCheckout) ?></strong>
                        </div>
                        <div class="summary-total">
                            <span>Total pembayaran</span>
                            <strong><?= rupiah($totalCheckout) ?></strong>
                        </div>
                    </aside>

                    <section class="panel address-panel">
                        <div class="panel-heading">
                            <span class="step-number">3</span>
                            <div>
                                <h2>Alamat penerima</h2>
                                <p>Isi nama dan alamat tujuan pengiriman.</p>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="nama_penerima">Nama penerima</label>
                            <input type="text" id="nama_penerima" name="nama_penerima" value="<?= e($receiverName) ?>"
                                placeholder="Nama lengkap penerima" maxlength="100" required>
                        </div>
                        <div class="form-group">
                            <label for="alamat_penerima">Alamat lengkap</label>
                           <textarea
                                id="alamat_penerima"
                                name="alamat_penerima"
                                placeholder="Jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota, kode pos"
                                rows="4"
                                maxlength="255"
                                required
                                ><?= e($receiverAddress) ?>
                            </textarea>
                        </div>
                        <button type="button" class="secondary-button" id="saveAddressButton">Simpan alamat</button>
                        <p class="field-feedback" id="addressFeedback"></p>
                    </section>

                    <section class="panel method-panel">
                        <div class="panel-heading">
                            <span class="step-number">4</span>
                            <div>
                                <h2>Metode pembayaran</h2>
                                <p>Pilih metode pembayaran yang tersedia.</p>
                            </div>
                        </div>

                        <label class="method-option">
                            <input type="radio" name="metode_pembayaran" value="bank_transfer"
                                <?= $paymentMethod === 'bank_transfer' ? 'checked' : '' ?>>
                            <span class="method-icon">🏦</span>
                            <span>
                                <strong>Transfer Bank</strong>
                                <small>Pembayaran melalui Virtual Account bank.</small>
                            </span>
                        </label>
                        <label class="method-option">
                            <input type="radio" name="metode_pembayaran" value="qris" <?= $paymentMethod === 'qris' ? 'checked' : '' ?>>
                            <span class="method-icon">▦</span>
                            <span>
                                <strong>QRIS</strong>
                                <small>Pembayaran menggunakan aplikasi yang mendukung QRIS.</small>
                            </span>
                        </label>

                        <div class="payment-note">
                            <strong>Informasi</strong>
                            <p>Instruksi rekening atau gambar QRIS dapat ditambahkan setelah informasi pembayaran toko
                                tersedia.</p>
                        </div>
                    </section>
                </div>

                <div class="checkout-bottom">
                    <div>
                        <span>Total yang harus dibayar</span>
                        <strong><?= rupiah($totalCheckout) ?></strong>
                    </div>
                    <button type="submit" class="primary-button" id="payButton">Buat pesanan</button>
                </div>
            </form>
        <?php else: ?>
            <section class="empty-checkout">
                <div class="empty-icon">🛒</div>
                <h2>Belum ada produk untuk checkout</h2>
                <p>Tambahkan produk ke keranjang terlebih dahulu.</p>
                <a href="#" class="primary-button" data-close-checkout>
                    Kembali ke katalog
                </a>
            </section>
        <?php endif; ?>
    </main>
    <script src="../asset/js/pembayaran.js?v=1"></script>
</body>

</html>
