
<?php
require_once __DIR__ . '/../auth.php';
wajibLogin([4]);

require_once __DIR__ . '/../connect.php';

// Ambil produk yang masih aktif
$dataProduk = $db->query("
    SELECT
        barang.id_barang,
        barang.barang,
        barang.gambar,
        barang.jumlah,
        barang.harga,
        barang.deskripsi,
        barang.status,
        barang.id_kategori,
        kategori.nama_kategori
    FROM barang
    LEFT JOIN kategori
        ON barang.id_kategori = kategori.id_kategori
    WHERE barang.status = 'aktif'
    ORDER BY barang.id_barang DESC
");

if (!$dataProduk) {
    die('Gagal mengambil data produk: ' . $db->error);
}

// Ambil kategori yang masih aktif
$dataKategori = $db->query("
    SELECT id_kategori, nama_kategori
    FROM kategori
    WHERE status = 'aktif'
    ORDER BY nama_kategori ASC
");

if (!$dataKategori) {
    die('Gagal mengambil data kategori: ' . $db->error);
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard User | E-commerce ATK</title>

    <!-- CSS Dashboard User -->
    <link rel="stylesheet" href="../asset/css/navbar.css?v=4">
    <link rel="stylesheet" href="../asset/css/dashboardUser.css?v=4">
</head>

<body>

    <?php include "../layout/navbar.php"; ?>

    <!-- KONTEN UTAMA -->
    <main class="dashboard-container">

        <!-- AREA PRODUK -->
        <section class="main-content">

            <!-- BANNER PRODUK -->
            <section class="banner">
                <h2>Banner Produk</h2>
            </section>

            <!-- KATEGORI -->
            <section class="categories">
                <h3>Kategori</h3>

                <div class="category-list">

                    <button class="category-btn active"
                        data-category="Semua"
                        data-id="Semua"
                        data-en="All">
                        Semua
                    </button>

                    <?php while ($kategori = $dataKategori->fetch_assoc()): ?>

                        <button class="category-btn"
                            data-category="<?= htmlspecialchars($kategori['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>"
                            data-id="<?= htmlspecialchars($kategori['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>"
                            data-en="<?= htmlspecialchars($kategori['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>">

                            <?= htmlspecialchars($kategori['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>

                        </button>

                    <?php endwhile; ?>

                </div>
            </section>

            <!-- DAFTAR PRODUK -->
            <div class="product-list">

                <?php if ($dataProduk->num_rows > 0): ?>

                    <?php while ($item = $dataProduk->fetch_assoc()): ?>

                        <?php
                        $namaProduk = $item['barang'] ?? '';
                        $kategoriProduk = $item['nama_kategori'] ?? 'Tanpa Kategori';
                        $hargaProduk = (float) ($item['harga'] ?? 0);
                        $stokProduk = (int) ($item['jumlah'] ?? 0);

                        $gambarProduk = !empty($item['gambar'])
                            ? '../asset/gambar/produk/' . rawurlencode($item['gambar'])
                            : '../asset/gambar/bahan/profile.png';
                        ?>

                        <div class="product-card"
                            data-id="<?= (int) $item['id_barang'] ?>"
                            data-name="<?= htmlspecialchars(mb_strtolower($namaProduk), ENT_QUOTES, 'UTF-8') ?>"
                            data-category="<?= htmlspecialchars($kategoriProduk, ENT_QUOTES, 'UTF-8') ?>">

                            <!-- FAVORIT -->
                            <button class="favorite-btn"
                                type="button"
                                data-id="<?= (int) $item['id_barang'] ?>"
                                data-name="<?= htmlspecialchars($namaProduk, ENT_QUOTES, 'UTF-8') ?>"
                                data-category="<?= htmlspecialchars($kategoriProduk, ENT_QUOTES, 'UTF-8') ?>"
                                data-price="<?= $hargaProduk ?>">
                                ☆
                            </button>

                            <!-- GAMBAR PRODUK -->
                            <div class="product-image">
                                <img
                                    src="<?= htmlspecialchars($gambarProduk, ENT_QUOTES, 'UTF-8') ?>"
                                    alt="<?= htmlspecialchars($namaProduk, ENT_QUOTES, 'UTF-8') ?>">
                            </div>

                            <!-- INFORMASI PRODUK -->
                            <div class="product-info">
                                <p><?= htmlspecialchars($kategoriProduk, ENT_QUOTES, 'UTF-8') ?></p>
                                <h4><?= htmlspecialchars($namaProduk, ENT_QUOTES, 'UTF-8') ?></h4>
                                <span>Rp <?= number_format($hargaProduk, 0, ',', '.') ?></span>
                                <small>Stok: <?= $stokProduk ?></small>
                            </div>

                            <!-- TOMBOL BELI -->
                            <?php if ($stokProduk > 0): ?>

                                <button class="buy-btn"
                                    type="button"
                                    data-id="<?= (int) $item['id_barang'] ?>"
                                    data-name="<?= htmlspecialchars($namaProduk, ENT_QUOTES, 'UTF-8') ?>"
                                    data-category="<?= htmlspecialchars($kategoriProduk, ENT_QUOTES, 'UTF-8') ?>"
                                    data-price="<?= $hargaProduk ?>">
                                    Beli
                                </button>

                            <?php else: ?>

                                <button class="buy-btn" type="button" disabled>
                                    Stok Habis
                                </button>

                            <?php endif; ?>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <p class="empty-product">Belum ada produk yang tersedia.</p>

                <?php endif; ?>

            </div>

            <!-- NAVIGASI HALAMAN -->
            <div class="pagination" id="productPagination"></div>

        </section>

        <!-- POPUP FAVORIT SAYA -->
        <div class="favorite-overlay" id="favoritePage">

            <div class="favorite-modal">

                <!-- HEADER -->
                <div class="favorite-header">
                    <h2>FAVORIT SAYA</h2>
                    <button type="button" id="closeFavorite">X</button>
                </div>

                <!-- PENCARIAN -->
                <div class="favorite-search">
                    <input
                        type="text"
                        id="favoriteSearch"
                        placeholder="⌕ Cari nama produk...">
                </div>

                <!-- DAFTAR PRODUK FAVORIT -->
                <div class="favorite-list" id="favoriteList"></div>

                <!-- FOOTER DAN PAGINATION -->
                <div class="favorite-footer">
                    <p id="favoriteInfo">Menampilkan 0 data</p>
                    <div class="favorite-pagination" id="favoritePagination"></div>
                </div>

            </div>

        </div>

    </main>

    <!-- BAR KERANJANG -->
    <section class="cart-bar">

        <button type="button" class="cart-button" id="openCart">
            🛒
        </button>

        <span id="cartCount">0 Produk</span>

        <p>Pop up Keranjang</p>

        <button class="cart-arrow" type="button">➜</button>

    </section>

    <!-- POPUP KERANJANG -->
    <div class="cart-popup" id="cartPopup">

        <div class="cart-popup-header">
            <h3>🛒 Keranjang Belanja</h3>
            <button type="button" id="closeCart">✕</button>
        </div>

        <div class="cart-items" id="cartItems"></div>

        <div class="cart-popup-footer">

            <p>
                Subtotal:
                <strong id="cartSubtotal">Rp 0</strong>
            </p>

            <button type="button" class="checkout-btn">
                Checkout
            </button>

        </div>

    </div>

    <!-- MODAL PEMBAYARAN -->
    <div class="payment-modal" id="paymentModal">

        <div class="payment-modal-content">

            <div class="payment-modal-header">
                <h3>Checkout Pembayaran</h3>

                <button type="button" id="closePaymentModal">
                    &times;
                </button>
            </div>

            <iframe
                id="paymentFrame"
                name="paymentFrame"
                src="about:blank"
                title="Halaman Pembayaran">
            </iframe>

        </div>

    </div>

    <!-- JAVASCRIPT -->
    <script src="../asset/js/dashboardUser.js"></script>
    <script src="../asset/js/navbar.js"></script>

</body>
</html>
