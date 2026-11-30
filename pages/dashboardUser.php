<?php
require_once __DIR__ . '/../auth.php';
wajibLogin([4]);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard User | Marketplace ATK</title>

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
                    <button class="category-btn active">Semua</button>
                    <button class="category-btn">Kategori</button>
                    <button class="category-btn">Kategori</button>
                    <button class="category-btn">Kategori</button>
                    <button class="category-btn">Kategori</button>

                    <button class="category-btn active" data-category="Semua" data-id="Semua" data-en="All">
                        Semua
                    </button>

                    <button class="category-btn" data-category="Alat Tulis" data-id="Alat Tulis" data-en="Stationery">
                        Alat Tulis
                    </button>

                    <button class="category-btn" data-category="Buku" data-id="Buku" data-en="Books">
                        Buku
                    </button>

                    <button class="category-btn" data-category="Surat-Menyurat" data-id="Surat-Menyurat"
                        data-en="Correspondence">
                        Surat-Menyurat
                    </button>

                    <button class="category-btn" data-category="Perlengkapan Kantor" data-id="Perlengkapan Kantor"
                        data-en="Office Supplies">
                        Perlengkapan Kantor
                    </button>

                </div>
            </section>

            <!-- KATALOG PRODUK -->

            <section class="product-catalog">
                <h3>Produk</h3>

                <div class="product-list">

                    <?php
                    // Data produk sementara untuk pengujian tampilan
                    $produk = [
                        ["Pulpen Gel 0.5 mm", "Alat Tulis", "3.000"],
                        ["Buku Tulis B5", "Buku", "7.000"],
                        ["Amplop Besar", "Surat-Menyurat", "1.000"],
                        ["Pensil 2B", "Alat Tulis", "2.500"],
                        ["Penghapus", "Alat Tulis", "2.000"],
                        ["Buku Gambar", "Buku", "8.000"],
                        ["Spidol Hitam", "Alat Tulis", "5.000"],
                        ["Map Plastik", "Perlengkapan Kantor", "3.500"],
                        ["Penggaris 30 cm", "Alat Tulis", "4.000"],
                        ["Kertas HVS A4", "Perlengkapan Kantor", "45.000"],
                        ["Sticky Notes", "Perlengkapan Kantor", "6.000"],
                        ["Buku Agenda", "Buku", "15.000"]
                    ];

                    foreach ($produk as $item) {
                        ?>

                        <div class="product-card">

                            <button class="favorite-btn" type="button" data-name="<?= htmlspecialchars($item[0]) ?>"
                                data-category="<?= htmlspecialchars($item[1]) ?>"
                                data-price="<?= htmlspecialchars($item[2]) ?>">
                                ☆
                            </button>

                            <div class="product-image">
                                Gambar Produk
                            </div>

                            <div class="product-info">
                                <h4><?= htmlspecialchars($item[0]) ?></h4>
                                <p><?= htmlspecialchars($item[1]) ?></p>
                                <span>Rp <?= htmlspecialchars($item[2]) ?></span>
                            </div>

                            <button class="buy-btn" type="button" data-name="<?= htmlspecialchars($item[0]) ?>"
                                data-category="<?= htmlspecialchars($item[1]) ?>"
                                data-price="<?= htmlspecialchars($item[2]) ?>">
                                Beli
                            </button>
                        </div>
                    <?php } ?>
                </div>

                <!-- NAVIGASI HALAMAN -->
                <div class="pagination" id="productPagination">
                </div>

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
                        <input type="text" id="favoriteSearch" placeholder="⌕ Cari nama produk...">
                    </div>

                    <!-- DAFTAR PRODUK FAVORIT -->
                    <div class="favorite-list" id="favoriteList">
                    </div>

                    <!-- FOOTER DAN PAGINATION -->
                    <div class="favorite-footer">

                        <p id="favoriteInfo">Menampilkan 0 data</p>

                        <div class="favorite-pagination" id="favoritePagination">
                        </div>

                    </div>

                </div>

            </div>
        </section>

    </main>

    <!-- BAR KERANJANG -->
    <section class="cart-bar">
        <button type="button" class="cart-button" id="openCart">
            🛒
        </button>

        <span id="cartCount">0 Produk</span>

        <p>Pop up Keranjang</p>

        <button class="cart-arrow">➜</button>
    </section>
    <div class="cart-popup" id="cartPopup">

        <div class="cart-popup-header">
            <h3>🛒 Keranjang Belanja</h3>

            <button type="button" id="closeCart">✕</button>
        </div>

        <div class="cart-items" id="cartItems">
        </div>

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
    <script src="../asset/js/dashboardUser.js"></script>
    <script src="../asset/js/navbar.js"></script>
</body>

</html>