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
// Ambil produk katalog yang dipilih sebagai banner
$dataBannerProduk = $db->query("
    SELECT id_barang, barang, gambar, harga
    FROM barang
    WHERE banner_barang = 1
      AND status = 'aktif'
    ORDER BY id_barang DESC
");

if (!$dataBannerProduk) {
    die('Gagal mengambil banner produk: ' . $db->error);
}

// Ambil banner custom yang diunggah dari halaman Kelola Banner
$dataBannerCustom = $db->query("
    SELECT id_banner, judul, deskripsi, gambar, link_tujuan
    FROM banner
    WHERE status = 'aktif'
    ORDER BY urutan ASC, id_banner DESC
");

if (!$dataBannerCustom) {
    die('Gagal mengambil banner custom. Pastikan tabel banner sudah dibuat: ' . $db->error);
}

// Hitung seluruh slide aktif (produk + banner custom)
$totalSlideBanner = $dataBannerProduk->num_rows + $dataBannerCustom->num_rows;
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

    <style>
        /* Banner carousel: reset gaya .banner lama agar tidak ikut membesarkan area */
        .main-content>section.banner {
            display: block !important;
            position: relative;
            width: 100%;
            height: auto !important;
            min-height: 0 !important;
            margin: 0 0 22px !important;
            padding: 0 !important;
            overflow: visible;
            background: transparent !important;
            border: 0 !important;
            box-shadow: none !important;
        }

        #bannerCarousel {
            position: relative;
            display: block;
            width: 100%;
            height: clamp(190px, 25vw, 330px);
            overflow: hidden;
            border-radius: 16px;
            background: #e8edf5;
            isolation: isolate;
        }

        #bannerTrack {
            display: flex;
            width: 100%;
            height: 100%;
            transition: transform .6s ease-in-out;
            will-change: transform;
        }

        #bannerCarousel .banner-slide {
            position: relative;
            display: block;
            flex: 0 0 100%;
            width: 100%;
            min-width: 100%;
            height: 100%;
            min-height: 0;
            padding: 0;
            margin: 0;
            overflow: hidden;
            background: #e8edf5;
        }

        #bannerCarousel .banner-slide-link {
            position: absolute;
            inset: 0;
            display: block;
            width: 100%;
            height: 100%;
        }

        #bannerCarousel .banner-slide>img,
        #bannerCarousel .banner-slide-link>img {
            display: block;
            width: 100% !important;
            height: 100% !important;
            max-width: none !important;
            object-fit: cover;
            object-position: center;
            border: 0;
        }

        #bannerCarousel .banner-overlay {
            position: absolute;
            z-index: 2;
            right: 0;
            bottom: 0;
            left: 0;
            padding: 42px 28px 24px;
            color: #fff;
            background: linear-gradient(to bottom, transparent, rgba(0, 0, 0, .68));
            pointer-events: none;
        }

        #bannerCarousel .banner-overlay h2 {
            margin: 0 0 6px;
            color: #fff;
            font-size: clamp(19px, 2.2vw, 29px);
            line-height: 1.2;
        }

        #bannerCarousel .banner-overlay p {
            margin: 0;
            color: #fff;
            font-size: 15px;
            line-height: 1.4;
        }

        #bannerCarousel .banner-nav {
            position: absolute;
            z-index: 5;
            top: 50%;
            display: grid;
            place-items: center;
            width: 42px;
            height: 42px;
            padding: 0;
            transform: translateY(-50%);
            border: 0;
            border-radius: 50%;
            color: #263f6d;
            background: rgba(255, 255, 255, .9);
            font-size: 20px;
            cursor: pointer;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .14);
        }

        #bannerCarousel .banner-prev {
            left: 14px;
        }

        #bannerCarousel .banner-next {
            right: 14px;
        }

        #bannerCarousel .banner-dots {
            position: absolute;
            z-index: 5;
            bottom: 13px;
            left: 50%;
            display: flex;
            gap: 8px;
            transform: translateX(-50%);
        }

        #bannerCarousel .banner-dot {
            width: 9px;
            height: 9px;
            padding: 0;
            border: 0;
            border-radius: 20px;
            background: rgba(255, 255, 255, .62);
            cursor: pointer;
        }

        #bannerCarousel .banner-dot.active {
            width: 23px;
            background: #fff;
        }

        .main-content>section.banner .banner-empty {
            display: grid;
            min-height: 190px;
            place-items: center;
            border-radius: 16px;
            color: #53627a;
            background: #e8edf5;
            font-size: 17px;
        }

        @media (max-width: 600px) {
            #bannerCarousel {
                height: 180px;
                border-radius: 12px;
            }

            #bannerCarousel .banner-overlay {
                padding: 30px 16px 18px;
            }

            #bannerCarousel .banner-nav {
                width: 34px;
                height: 34px;
            }
        }
    </style>
</head>

<body>

    <?php include "../layout/navbar.php"; ?>

    <!-- KONTEN UTAMA -->
    <main class="dashboard-container">

        <!-- AREA PRODUK -->
        <section class="main-content">

            <section class="banner" aria-label="Banner promosi">
                <?php if ($totalSlideBanner > 0): ?>
                    <div class="banner-carousel" id="bannerCarousel">
                        <div class="banner-track" id="bannerTrack">

                            <?php while ($banner = $dataBannerCustom->fetch_assoc()): ?>
                                <?php
                                $namaFileBanner = basename((string) $banner['gambar']);
                                $pathBannerRoot = __DIR__ . '/../asset/gambar/banner/' . $namaFileBanner;
                                $pathBannerPages = __DIR__ . '/asset/gambar/banner/' . $namaFileBanner;

                                // Cek lokasi upload yang umum dipakai pada struktur proyek ini.
                                if (is_file($pathBannerRoot)) {
                                    $gambarCustom = '../asset/gambar/banner/' . rawurlencode($namaFileBanner);
                                } elseif (is_file($pathBannerPages)) {
                                    $gambarCustom = 'asset/gambar/banner/' . rawurlencode($namaFileBanner);
                                } else {
                                    $gambarCustom = '';
                                }

                                $linkCustom = trim((string) ($banner['link_tujuan'] ?? ''));
                                $linkAman = $linkCustom !== '' && filter_var($linkCustom, FILTER_VALIDATE_URL);
                                ?>
                                <div class="banner-slide">
                                    <?php if ($linkAman): ?>
                                        <a class="banner-slide-link"
                                            href="<?= htmlspecialchars($linkCustom, ENT_QUOTES, 'UTF-8') ?>" target="_blank"
                                            rel="noopener noreferrer">
                                        <?php endif; ?>

                                        <?php if ($gambarCustom !== ''): ?>
                                            <img src="<?= htmlspecialchars($gambarCustom, ENT_QUOTES, 'UTF-8') ?>"
                                                alt="<?= htmlspecialchars($banner['judul'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?php else: ?>
                                            <div class="banner-empty">File foto banner tidak ditemukan</div>
                                        <?php endif; ?>

                                        <div class="banner-overlay">
                                            <h2><?= htmlspecialchars($banner['judul'], ENT_QUOTES, 'UTF-8') ?></h2>
                                            <?php if (!empty($banner['deskripsi'])): ?>
                                                <p><?= htmlspecialchars($banner['deskripsi'], ENT_QUOTES, 'UTF-8') ?></p>
                                            <?php endif; ?>
                                        </div>

                                        <?php if ($linkAman): ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endwhile; ?>

                            <?php while ($banner = $dataBannerProduk->fetch_assoc()): ?>
                                <?php
                                $gambarProdukBanner = !empty($banner['gambar'])
                                    ? '../asset/gambar/produk/' . rawurlencode($banner['gambar'])
                                    : '../asset/gambar/bahan/profile.png';
                                ?>
                                <div class="banner-slide">
                                    <img src="<?= htmlspecialchars($gambarProdukBanner, ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($banner['barang'], ENT_QUOTES, 'UTF-8') ?>">
                                    <div class="banner-overlay">
                                        <h2><?= htmlspecialchars($banner['barang'], ENT_QUOTES, 'UTF-8') ?></h2>
                                        <p>Rp <?= number_format((float) $banner['harga'], 0, ',', '.') ?></p>
                                    </div>
                                </div>
                            <?php endwhile; ?>

                        </div>

                        <?php if ($totalSlideBanner > 1): ?>
                            <button type="button" class="banner-nav banner-prev" id="bannerPrev"
                                aria-label="Banner sebelumnya">&#10094;</button>
                            <button type="button" class="banner-nav banner-next" id="bannerNext"
                                aria-label="Banner berikutnya">&#10095;</button>
                            <div class="banner-dots" id="bannerDots" aria-label="Navigasi banner"></div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="banner-empty">
                        Belum ada banner promosi
                    </div>
                <?php endif; ?>
            </section>

            <!-- KATEGORI -->
            <section class="categories">
                <h3>Kategori</h3>

                <div class="category-list">

                    <button class="category-btn active" data-category="Semua" data-id="Semua" data-en="All">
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

                        <div class="product-card" data-id="<?= (int) $item['id_barang'] ?>"
                            data-name="<?= htmlspecialchars(mb_strtolower($namaProduk), ENT_QUOTES, 'UTF-8') ?>"
                            data-category="<?= htmlspecialchars($kategoriProduk, ENT_QUOTES, 'UTF-8') ?>">

                            <!-- FAVORIT -->
                            <button class="favorite-btn" type="button" data-id="<?= (int) $item['id_barang'] ?>"
                                data-name="<?= htmlspecialchars($namaProduk, ENT_QUOTES, 'UTF-8') ?>"
                                data-category="<?= htmlspecialchars($kategoriProduk, ENT_QUOTES, 'UTF-8') ?>"
                                data-price="<?= $hargaProduk ?>"
                                data-image="<?= htmlspecialchars($gambarProduk, ENT_QUOTES, 'UTF-8') ?>">
                                ✰
                            </button>
                            <!-- GAMBAR PRODUK -->
                            <div class="product-image">
                                <img src="<?= htmlspecialchars($gambarProduk, ENT_QUOTES, 'UTF-8') ?>"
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

                                <button class="buy-btn" type="button" data-id="<?= (int) $item['id_barang'] ?>"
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
                    <input type="text" id="favoriteSearch" placeholder="⌕ Cari nama produk...">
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

            <iframe id="paymentFrame" name="paymentFrame" src="about:blank" title="Halaman Pembayaran">
            </iframe>

        </div>

    </div>

    <!-- JAVASCRIPT -->
    <script>
        (() => {
            const carousel = document.getElementById('bannerCarousel');
            if (!carousel) return;

            const track = document.getElementById('bannerTrack');
            const slides = Array.from(track.querySelectorAll('.banner-slide'));
            const dotsContainer = document.getElementById('bannerDots');
            const prevButton = document.getElementById('bannerPrev');
            const nextButton = document.getElementById('bannerNext');

            if (slides.length <= 1) return;

            let currentIndex = 0;
            let autoSlide;

            slides.forEach((_, index) => {
                const dot = document.createElement('button');
                dot.type = 'button';
                dot.className = 'banner-dot' + (index === 0 ? ' active' : '');
                dot.setAttribute('aria-label', 'Tampilkan banner ' + (index + 1));
                dot.addEventListener('click', () => goToSlide(index));
                dotsContainer.appendChild(dot);
            });

            const dots = Array.from(dotsContainer.querySelectorAll('.banner-dot'));

            function goToSlide(index) {
                currentIndex = (index + slides.length) % slides.length;
                track.style.transform = `translateX(-${currentIndex * 100}%)`;
                dots.forEach((dot, i) => dot.classList.toggle('active', i === currentIndex));
                restartAutoSlide();
            }

            function restartAutoSlide() {
                clearInterval(autoSlide);
                autoSlide = setInterval(() => {
                    currentIndex = (currentIndex + 1) % slides.length;
                    track.style.transform = `translateX(-${currentIndex * 100}%)`;
                    dots.forEach((dot, i) => dot.classList.toggle('active', i === currentIndex));
                }, 4500);
            }

            prevButton?.addEventListener('click', () => goToSlide(currentIndex - 1));
            nextButton?.addEventListener('click', () => goToSlide(currentIndex + 1));

            carousel.addEventListener('mouseenter', () => clearInterval(autoSlide));
            carousel.addEventListener('mouseleave', restartAutoSlide);
            restartAutoSlide();
        })();
    </script>

    <script src="../asset/js/dashboardUser.js"></script>
    <script src="../asset/js/navbar.js"></script>

</body>

</html>