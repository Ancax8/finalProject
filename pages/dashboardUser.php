<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../connect.php';

if (!isset($_SESSION['user_id'], $_SESSION['id_role'])) {
    rememberMeRestoreSession();
}

// Dashboard katalog dapat diakses oleh tamu maupun user yang sudah login.
// Role selain User diarahkan ke dashboard masing-masing.
if (isset($_SESSION['user_id'], $_SESSION['id_role'])) {
    $roleAktif = (int) $_SESSION['id_role'];
    if ($roleAktif !== 4) {
        header('Location: ../' . dashboardUrlForRole($roleAktif));
        exit;
    }
}

$isLoggedInUser = isset($_SESSION['user_id'], $_SESSION['id_role'])
    && (int) $_SESSION['id_role'] === 4;

function kategoriFilterUser(mysqli $db, $rawCategory)
{
    if ($rawCategory === null || $rawCategory === '' || $rawCategory === 'all') {
        return 0;
    }
    if (!is_string($rawCategory) || !ctype_digit($rawCategory) || (int) $rawCategory < 1) {
        return false;
    }

    $idKategori = (int) $rawCategory;
    $stmt = $db->prepare("SELECT id_kategori FROM kategori WHERE id_kategori = ? AND status = 'aktif' LIMIT 1");
    if (!$stmt) {
        throw new RuntimeException('Category validation failed.');
    }
    $stmt->bind_param('i', $idKategori);
    $stmt->execute();
    $valid = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    return $valid ? $idKategori : false;
}

function ambilProdukFilterUser(mysqli $db, int $idKategori, string $kataKunci, int $limit = 0): array
{
    $sql = "SELECT b.id_barang, b.id_kategori, b.barang, b.gambar, b.harga, b.jumlah,
                   k.nama_kategori
            FROM barang b
            LEFT JOIN kategori k ON k.id_kategori = b.id_kategori
            WHERE b.status = 'aktif'";
    if ($idKategori > 0) {
        $sql .= ' AND b.id_kategori = ?';
    }
    if ($kataKunci !== '') {
        $sql .= ' AND b.barang LIKE ?';
    }
    $sql .= ' ORDER BY b.id_barang DESC';
    if ($limit > 0) {
        $sql .= ' LIMIT ' . (int) $limit;
    }

    $stmt = $db->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('Product query preparation failed.');
    }

    if ($idKategori > 0 && $kataKunci !== '') {
        $pola = '%' . $kataKunci . '%';
        $stmt->bind_param('is', $idKategori, $pola);
    } elseif ($idKategori > 0) {
        $stmt->bind_param('i', $idKategori);
    } elseif ($kataKunci !== '') {
        $pola = '%' . $kataKunci . '%';
        $stmt->bind_param('s', $pola);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = [
            'id' => (int) $row['id_barang'],
            'category_id' => (int) ($row['id_kategori'] ?? 0),
            'nama' => (string) $row['barang'],
            'kategori' => (string) ($row['nama_kategori'] ?? 'Tanpa Kategori'),
            'gambar' => !empty($row['gambar'])
                ? '../asset/gambar/produk/' . rawurlencode(basename($row['gambar']))
                : '../asset/gambar/bahan/profile.png',
            'harga' => (float) $row['harga'],
            'stok' => (int) $row['jumlah'],
        ];
    }
    $stmt->close();
    return $products;
}

// Dropdown pencarian navbar mengikuti kategori aktif yang sama dengan katalog.
if (isset($_GET['search_products'])) {
    header('Content-Type: application/json; charset=utf-8');
    $rawKeyword = is_string($_GET['search_products']) ? trim($_GET['search_products']) : '';
    $keyword = function_exists('mb_substr') ? mb_substr($rawKeyword, 0, 100, 'UTF-8') : substr($rawKeyword, 0, 100);
    try {
        $categoryId = kategoriFilterUser($db, $_GET['category_id'] ?? 'all');
        if ($categoryId === false) {
            http_response_code(400);
            echo json_encode(['error' => 'Kategori tidak valid.']);
            exit;
        }
        $products = $keyword === '' ? [] : ambilProdukFilterUser($db, $categoryId, $keyword, 15);
        echo json_encode($products, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    } catch (Throwable $error) {
        http_response_code(500);
        echo json_encode(['error' => 'Pencarian produk gagal diproses.']);
    }
    exit;
}

// Katalog produk untuk filter kategori dan pencarian yang berjalan bersamaan.
if (isset($_GET['filter_products'])) {
    header('Content-Type: application/json; charset=utf-8');
    $rawKeyword = is_string($_GET['keyword'] ?? null) ? trim($_GET['keyword']) : '';
    $keyword = function_exists('mb_substr') ? mb_substr($rawKeyword, 0, 100, 'UTF-8') : substr($rawKeyword, 0, 100);
    try {
        $categoryId = kategoriFilterUser($db, $_GET['category_id'] ?? 'all');
        if ($categoryId === false) {
            http_response_code(400);
            echo json_encode(['error' => 'Kategori tidak valid.']);
            exit;
        }
        $products = ambilProdukFilterUser($db, $categoryId, $keyword);
        echo json_encode($products, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    } catch (Throwable $error) {
        http_response_code(500);
        echo json_encode(['error' => 'Daftar produk gagal dimuat.']);
    }
    exit;
}

// Detail produk diminta ulang berdasarkan ID agar modal selalu memakai data produk yang dipilih.
if (isset($_GET['detail_produk'])) {
    header('Content-Type: application/json; charset=utf-8');
    $idProduk = filter_input(INPUT_GET, 'detail_produk', FILTER_VALIDATE_INT);

    if (!$idProduk || $idProduk < 1) {
        http_response_code(400);
        echo json_encode(['error' => 'ID produk tidak valid.']);
        exit;
    }

    $stmtDetail = $db->prepare("SELECT id_barang, barang, gambar, harga, deskripsi, jumlah FROM barang WHERE id_barang = ? AND status = 'aktif' LIMIT 1");
    if (!$stmtDetail) {
        http_response_code(500);
        echo json_encode(['error' => 'Detail produk gagal dimuat.']);
        exit;
    }

    $stmtDetail->bind_param('i', $idProduk);
    $stmtDetail->execute();
    $hasilDetail = $stmtDetail->get_result()->fetch_assoc();
    $stmtDetail->close();

    if (!$hasilDetail) {
        http_response_code(404);
        echo json_encode(['error' => 'Produk tidak ditemukan.']);
        exit;
    }

    echo json_encode([
        'id' => (int) $hasilDetail['id_barang'],
        'nama' => (string) $hasilDetail['barang'],
        'gambar' => !empty($hasilDetail['gambar'])
            ? '../asset/gambar/produk/' . rawurlencode(basename($hasilDetail['gambar']))
            : '../asset/gambar/bahan/profile.png',
        'harga' => (float) $hasilDetail['harga'],
        'deskripsi' => (string) ($hasilDetail['deskripsi'] ?? ''),
        'stok' => (int) $hasilDetail['jumlah'],
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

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
    <link rel="stylesheet" href="../asset/css/navbar.css?v=5">
    <link rel="stylesheet" href="../asset/css/dashboardUser.css?v=7">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>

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
    <link rel="stylesheet" href="../asset/css/theme.css?v=<?= filemtime(__DIR__ . '/../asset/css/theme.css') ?>">
</head>

<body data-authenticated="<?= $isLoggedInUser ? 'true' : 'false' ?>">

    <?php $navbarRole = 'user'; include "../layout/navbar.php"; ?>

    <!-- SIDEBAR USER -->
    <aside class="user-sidebar" id="userSidebar" aria-hidden="true">

        <div class="user-sidebar-header">
            <div class="user-sidebar-brand">
                <i class="ph ph-storefront"></i>
                <span>Buana Supply</span>
            </div>

            <button type="button" class="user-sidebar-close"
                    id="userSidebarClose" aria-label="Tutup sidebar">
                <i class="ph ph-x" aria-hidden="true"></i>
            </button>
        </div>

        <nav class="user-sidebar-menu">
            <a href="<?= htmlspecialchars($prefixPath . 'pages/profile.php') ?>">
                <i class="ph ph-user-circle"></i>
                <span data-id="Profile" data-en="Profile">Profile</span>
            </a>

            <a href="<?= htmlspecialchars($prefixPath . 'pages/favorit.php') ?>">
                <i class="ph ph-heart"></i>
                <span data-id="Favorit" data-en="Favorites">Favorit</span>
            </a>

            <a href="<?= htmlspecialchars($prefixPath . 'pages/riwayatPesanan.php') ?>">
                <i class="ph ph-receipt"></i>
                <span data-id="Riwayat Pesanan" data-en="Order History">Riwayat Pesanan</span>

                <?php if ($jumlahBelumDibayar > 0): ?>
                    <span class="order-notification-count">
                        <?= $jumlahBelumDibayar > 99 ? '99+' : $jumlahBelumDibayar ?>
                    </span>
                <?php endif; ?>
            </a>

            <a href="#" id="userLanguageMenu">
                <i class="ph ph-globe"></i>
                <span data-id="Bahasa" data-en="Language">Bahasa</span>
            </a>

            <a href="#" id="userHelpMenu">
                <i class="ph ph-question"></i>
                <span data-id="Bantuan" data-en="Help">Bantuan</span>
            </a>
        </nav>

        <div class="user-sidebar-footer">
            <h4>About Us</h4>
            <p>Alamat Utama Kita</p>
            <p>Nomor Telepon</p>
            <p>Alamat Email Kita</p>
        </div>

    </aside>

    <div class="user-sidebar-overlay" id="userSidebarOverlay"></div>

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

                    <button class="category-btn active" data-category="Semua" data-category-id="all" data-id="Semua" data-en="All">
                        Semua
                    </button>

                    <?php while ($kategori = $dataKategori->fetch_assoc()): ?>

                        <button class="category-btn"
                            data-category="<?= htmlspecialchars($kategori['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>"
                            data-category-id="<?= (int) $kategori['id_kategori'] ?>"
                            data-id="<?= htmlspecialchars($kategori['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>"
                            data-en="<?= htmlspecialchars($kategori['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>">

                            <?= htmlspecialchars($kategori['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>

                        </button>

                    <?php endwhile; ?>

                </div>
            </section>

            <!-- DAFTAR PRODUK -->
            <div class="product-filter-status" id="productFilterStatus" role="status" hidden></div>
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
                            data-category="<?= htmlspecialchars($kategoriProduk, ENT_QUOTES, 'UTF-8') ?>"
                            data-category-id="<?= (int) ($item['id_kategori'] ?? 0) ?>"
                            data-product-name="<?= htmlspecialchars($namaProduk, ENT_QUOTES, 'UTF-8') ?>"
                            data-price="<?= $hargaProduk ?>" data-stock="<?= $stokProduk ?>"
                            data-image="<?= htmlspecialchars($gambarProduk, ENT_QUOTES, 'UTF-8') ?>">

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

        <!-- MODAL DETAIL PRODUK -->
        <div class="product-detail-overlay" id="productDetailModal" aria-hidden="true">
            <section class="product-detail-modal" role="dialog" aria-modal="true" aria-labelledby="productDetailName">
                <button class="product-detail-close" id="closeProductDetail" type="button" aria-label="Tutup detail produk">&times;</button>
                <div class="product-detail-image-wrap">
                    <img id="productDetailImage" src="" alt="">
                </div>
                <div class="product-detail-content">
                    <p class="product-detail-label">Detail Produk</p>
                    <h2 id="productDetailName"></h2>
                    <strong class="product-detail-price" id="productDetailPrice"></strong>
                    <p class="product-detail-stock" id="productDetailStock"></p>
                    <div class="product-detail-description" id="productDetailDescription"></div>
                </div>
            </section>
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

    <script src="../asset/js/dashboardUser.js?v=7"></script>
    <script src="../asset/js/navbar.js?v=7"></script>

</body>

</html>
