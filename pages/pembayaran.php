<?php
session_start();

require_once __DIR__ . '/../auth.php';
wajibLogin([4]);

require_once __DIR__ . '/../connect.php';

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
$paymentMethod = $_SESSION['checkout_payment_method'] ?? 'transfer_bank';

// Ambil data profil pengguna dari database
$userStmt = $db->prepare("
    SELECT fullname, alamat
    FROM Users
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
            UPDATE Users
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
    $method = $_POST['metode_pembayaran'] ?? 'transfer_bank';

    if (!in_array($method, ['transfer_bank', 'qris'], true)) {
        $error = 'Metode pembayaran tidak valid.';
    } else {
        $paymentMethod = $method;
        $_SESSION['checkout_payment_method'] = $paymentMethod;
        $success = 'Metode pembayaran berhasil dipilih.';
    }

    $checkoutItems = $_SESSION['checkout_items'] ?? [];
}

/* KONFIRMASI PESANAN DAN PEMBAYARAN */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'place_order') {
    $checkoutItems = $_SESSION['checkout_items'] ?? [];
    $receiverName = trim($_SESSION['checkout_receiver_name'] ?? '');
    $receiverAddress = trim($_SESSION['checkout_receiver_address'] ?? '');
    $paymentMethod = $_POST['metode_pembayaran'] ?? ($_SESSION['checkout_payment_method'] ?? 'transfer_bank');

    if (!$checkoutItems) {
        $error = 'Keranjang checkout kosong. Silakan ulangi dari halaman produk.';
    } elseif ($receiverName === '' || $receiverAddress === '') {
        $error = 'Simpan nama penerima dan alamat terlebih dahulu.';
    } elseif (!in_array($paymentMethod, ['transfer_bank', 'qris'], true)) {
        $error = 'Metode pembayaran tidak valid.';
    } else {
        $db->begin_transaction();

        try {
            // Validasi stok dan harga sekali lagi saat pesanan dibuat.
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
                $product = $productResult ? $productResult->fetch_assoc() : null;

                if (!$product) {
                    throw new Exception('Produk ' . $item['nama_barang'] . ' sudah tidak tersedia.');
                }
                if ($quantity <= 0 || $quantity > (int) $product['jumlah']) {
                    throw new Exception('Stok ' . $product['barang'] . ' tidak mencukupi.');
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

            $kodePesanan = 'ATK-' . date('YmdHis') . '-' . random_int(100, 999);
            $catatan = 'Nama penerima: ' . $receiverName . "\nAlamat: " . $receiverAddress;

            $orderStmt = $db->prepare("
                INSERT INTO pesanan
                    (id_pengguna, kode_pesanan, total_harga, status_pesanan, catatan)
                VALUES (?, ?, ?, 'menunggu_pembayaran', ?)
            ");
            if (!$orderStmt) {
                throw new Exception('Gagal menyiapkan pesanan: ' . $db->error);
            }

            $orderStmt->bind_param('isds', $userId, $kodePesanan, $totalHarga, $catatan);
            if (!$orderStmt->execute()) {
                throw new Exception('Gagal menyimpan pesanan: ' . $orderStmt->error);
            }
            $orderId = (int) $db->insert_id;
            $orderStmt->close();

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
                    throw new Exception('Gagal menyimpan detail pesanan: ' . $detailStmt->error);
                }
            }
            $detailStmt->close();

            $paymentStmt = $db->prepare("
                INSERT INTO pembayaran
                    (id_pesanan, metode_pembayaran, jumlah_bayar, status_pembayaran)
                VALUES (?, ?, ?, 'menunggu_pembayaran')
            ");
            if (!$paymentStmt) {
                throw new Exception('Gagal menyiapkan pembayaran: ' . $db->error);
            }
            $paymentStmt->bind_param('isd', $orderId, $paymentMethod, $totalHarga);
            if (!$paymentStmt->execute()) {
                throw new Exception('Gagal menyimpan pembayaran: ' . $paymentStmt->error);
            }
            $paymentStmt->close();

            $db->commit();

            unset(
                $_SESSION['checkout_items'],
                $_SESSION['checkout_total'],
                $_SESSION['checkout_receiver_name'],
                $_SESSION['checkout_receiver_address'],
                $_SESSION['checkout_payment_method']
            );

            $_SESSION['order_success'] = [
                'kode_pesanan' => $kodePesanan,
                'total_harga' => $totalHarga,
                'metode_pembayaran' => $paymentMethod
            ];

            header('Location: pembayaran.php?berhasil=1');
            exit;
        } catch (Throwable $exception) {
            $db->rollback();
            $error = $exception->getMessage();
        }
    }
}

if (isset($_GET['berhasil']) && !empty($_SESSION['order_success'])) {
    $successData = $_SESSION['order_success'];
} else {
    $successData = null;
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
                    Pesanan sudah tercatat. Tahap unggah bukti pembayaran
                    dapat dihubungkan pada proses berikutnya.
                </p>

                <a href="javascript:void(0)"
                    class="primary-button"
                    onclick="
                        window.parent.postMessage(
                            { type: 'closeCheckoutModal' },
                            window.location.origin
                        );
                        return false;
                    ">
                    Kembali ke katalog
                </a>
            </section>

            <script>
                // Beritahu dashboard bahwa pesanan berhasil dibuat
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
                                    <img src="<?= e($imagePath) ?>" alt="<?= e($item['nama_barang']) ?>"
                                        onerror="this.src='../asset/gambar/bahan/profile.png'"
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
                            <input type="radio" name="metode_pembayaran" value="transfer_bank"
                                <?= $paymentMethod === 'transfer_bank' ? 'checked' : '' ?>>
                            <span class="method-icon">🏦</span>
                            <span>
                                <strong>Transfer Bank</strong>
                                <small>Pembayaran melalui transfer bank manual.</small>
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