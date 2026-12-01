<?php
require_once __DIR__ . '/auth.php';
wajibLogin([2]);
?>
<?php
// Koneksi database yang sama dengan Dashboard Super Admin.
require_once __DIR__ . '/connect.php';
// Menghitung pesanan yang menunggu pembayaran atau verifikasi
$dataTransaksi = $db->query("
    SELECT COUNT(*) AS total
    FROM pesanan
    WHERE status_pesanan IN (
        'menunggu_pembayaran',
        'menunggu_verifikasi'
    )
");

$jumlahTransaksi = (int) $dataTransaksi->fetch_assoc()['total'];

$role = strtolower(trim($_SESSION['role_name'] ?? $_SESSION['role'] ?? 'admin'));
$isSuperAdmin = in_array($role, ['super admin', 'superadmin', '1'], true);
$namaAdmin = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Admin';

// Ambil seluruh produk (termasuk nonaktif) agar Admin dapat mengelolanya.
// Kolom dan relasi mengikuti query yang sudah digunakan Dashboard Super Admin.
$dataProduk = $db->query("
    SELECT
        barang.*,
        kategori.nama_kategori
    FROM barang
    LEFT JOIN kategori
        ON barang.id_kategori = kategori.id_kategori
    ORDER BY barang.id_barang DESC
");

if (!$dataProduk) {
    die('Gagal mengambil data produk: ' . htmlspecialchars($db->error, ENT_QUOTES, 'UTF-8'));
}

// Kategori aktif diambil dari database agar filter selalu mengikuti data terbaru.
$dataKategori = $db->query("
    SELECT id_kategori, nama_kategori
    FROM kategori
    WHERE status = 'aktif'
    ORDER BY nama_kategori ASC
");

if (!$dataKategori) {
    die('Gagal mengambil data kategori: ' . htmlspecialchars($db->error, ENT_QUOTES, 'UTF-8'));
}

// Statistik dihitung langsung dari tabel barang.
$hasilStatistik = $db->query("
    SELECT
        COUNT(*) AS total_produk,
        COALESCE(SUM(CASE WHEN jumlah > 0 AND jumlah <= 10 AND status = 'aktif' THEN 1 ELSE 0 END), 0) AS stok_menipis,
        COALESCE(SUM(CASE WHEN jumlah = 0 AND status = 'aktif' THEN 1 ELSE 0 END), 0) AS stok_habis
    FROM barang
");

if (!$hasilStatistik) {
    die('Gagal menghitung statistik produk: ' . htmlspecialchars($db->error, ENT_QUOTES, 'UTF-8'));
}

$statistik = $hasilStatistik->fetch_assoc();
$totalProduk = (int) ($statistik['total_produk'] ?? 0);
$stokMenipis = (int) ($statistik['stok_menipis'] ?? 0);
$stokHabis = (int) ($statistik['stok_habis'] ?? 0);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Admin - E-commerce ATK</title>

    <link rel="stylesheet" href="asset/css/dashboardAdmin.css">
    <link rel="stylesheet" href="asset/css/navbar.css">

    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>

<body>

    <!-- NAVBAR BERSAMA -->
    <?php
    $navbarRole = 'admin';
    include_once __DIR__ . '/layout/navbar.php';
    ?>

    <div class="admin-layout">

        <!-- SIDEBAR -->
        <aside class="admin-sidebar" id="adminSidebar">

            <div class="sidebar-header">
                <div class="sidebar-store">
                    <i class="ph ph-storefront"></i>
                    <span>Nama Toko</span>
                </div>

                <button type="button" class="sidebar-close" id="sidebarClose">
                    <i class="ph ph-x"></i>
                </button>
            </div>

            <nav class="sidebar-menu">

                <a href="dashboardAdmin.php" class="sidebar-link active">
                    <i class="ph ph-squares-four"></i>
                    <span>Dashboard</span>
                </a>

                <a href="pages/profile.php" class="sidebar-link">
                    <i class="ph ph-package-minus"></i>
                    <span>Profile</span>
                </a>
                <!-- KELOLA BANNER -->
                <a href="pages/kelolaBanner.php" class="sidebar-link">
                    <i class="ph ph-images"></i>
                    <span>Kelola Banner</span>
                </a>
                <a href="kelolaTransaksi.php" class="sidebar-link">
                    <i class="ph ph-receipt"></i>
                    <span>Kelola Transaksi</span>
                </a>

                <?php if ($isSuperAdmin): ?>
                    <div class="sidebar-divider"></div>

                    <a href="#" class="sidebar-link">
                        <i class="ph ph-users"></i>
                        <span>Kelola Akun Admin</span>
                    </a>

                    <a href="#" class="sidebar-link">
                        <i class="ph ph-chart-line-up"></i>
                        <span>Performa Penjualan</span>
                    </a>
                <?php endif; ?>

            </nav>

            <div class="sidebar-footer">
                <h4>About Us</h4>
                <p>Alamat Utama Kita</p>
                <p>Nomor Telepon</p>
                <p>Alamat Email Kita</p>
            </div>

        </aside>

        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <!-- KONTEN UTAMA -->
        <main class="admin-content">

            <div class="admin-heading">
                <div>
                    <h1>Dashboard Admin</h1>
                    <p>Selamat datang kembali, <?= htmlspecialchars($namaAdmin) ?>!</p>
                </div>
            </div>

            <!-- STATISTIK -->
            <section class="admin-statistics">

                <div class="stat-card">
                    <div class="stat-heading">
                        <span>Total Produk</span>
                        <i class="ph ph-package"></i>
                    </div>
                    <h2><?= number_format($totalProduk, 0, ',', '.') ?></h2>
                    <p>Produk terdaftar</p>
                </div>

                <div class="stat-card warning">
                    <div class="stat-heading">
                        <span>Stok Menipis</span>
                        <i class="ph ph-warning-circle"></i>
                    </div>
                    <h2><?= number_format($stokMenipis, 0, ',', '.') ?></h2>
                    <p>Produk dengan stok ≤ 10</p>
                </div>

                <div class="stat-card danger">
                    <div class="stat-heading">
                        <span>Stok Habis</span>
                        <i class="ph ph-package"></i>
                    </div>
                    <h2><?= number_format($stokHabis, 0, ',', '.') ?></h2>
                    <p>Produk dengan stok 0</p>
                </div>
                <div class="stat-card">
                <div class="stat-heading">
                    <span>Pesanan Masuk</span>
                    <i class="ph ph-receipt"></i>
                    </div>

                        <h2><?= $jumlahTransaksi ?></h2>

                    <p>Pesanan menunggu pembayaran atau verifikasi</p>

                    <!-- <a href="kelolaTransaksi.php">Kelola transaksi</a> -->
                </div>

            </section>

            <!-- KATALOG PRODUK -->
            <section class="admin-products">

                <div class="product-section-heading">
                    <div>
                        <h2>Daftar Produk</h2>
                        <p>Kelola produk yang tersedia di toko.</p>
                    </div>

                    <button class="add-product-btn" type="button" id="addProductBtn">
                        <i class="ph ph-plus"></i>
                        Tambah Produk Baru
                    </button>
                </div>

                <!-- FILTER KATEGORI -->
                <div class="product-filter" id="productFilter">
                    <button class="filter-btn active" type="button" data-category="Semua">
                        Semua
                    </button>

                    <?php while ($kategori = $dataKategori->fetch_assoc()): ?>
                        <button class="filter-btn" type="button"
                            data-category="<?= htmlspecialchars($kategori['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($kategori['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    <?php endwhile; ?>
                </div>

                <!-- PENCARIAN -->
                <div class="product-search">
                    <i class="ph ph-magnifying-glass"></i>
                    <input type="search" id="productSearch" placeholder="Cari nama produk...">
                </div>

                <!-- DAFTAR PRODUK -->
                <div class="product-grid" id="productGrid">

                    <?php if ($dataProduk->num_rows > 0): ?>
                        <?php while ($item = $dataProduk->fetch_assoc()): ?>
                            <?php
                            $namaProduk = $item['barang'] ?? '';
                            $namaKategori = $item['nama_kategori'] ?? '-';
                            $stokProduk = (int) ($item['jumlah'] ?? 0);
                            $gambarProduk = trim((string) ($item['gambar'] ?? ''));
                            $statusProduk = $item['status'] ?? 'aktif';
                            ?>

                            <article class="admin-product-card"
                                data-name="<?= htmlspecialchars(function_exists('mb_strtolower') ? mb_strtolower($namaProduk, 'UTF-8') : strtolower($namaProduk), ENT_QUOTES, 'UTF-8') ?>"
                                data-category="<?= htmlspecialchars($namaKategori, ENT_QUOTES, 'UTF-8') ?>"
                                data-status="<?= htmlspecialchars($statusProduk, ENT_QUOTES, 'UTF-8') ?>">

                                <div class="product-image">
                                    <?php if ($gambarProduk !== ''): ?>
                                        <img src="asset/gambar/produk/<?= rawurlencode(basename($gambarProduk)) ?>"
                                            alt="<?= htmlspecialchars($namaProduk, ENT_QUOTES, 'UTF-8') ?>"
                                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <?php else: ?>
                                        <img src="" alt="" style="display:none;">
                                    <?php endif; ?>

                                    <div class="image-placeholder" <?= $gambarProduk !== '' ? '' : 'style="display:flex;"' ?>>
                                        <i class="ph ph-image"></i>
                                        <span>Gambar Produk</span>
                                    </div>
                                </div>

                                <div class="product-info">
                                    <span class="product-category">
                                        <?= htmlspecialchars($namaKategori, ENT_QUOTES, 'UTF-8') ?>
                                    </span>

                                    <h3><?= htmlspecialchars($namaProduk, ENT_QUOTES, 'UTF-8') ?></h3>

                                    <p class="product-price">
                                        Rp <?= number_format((float) ($item['harga'] ?? 0), 0, ',', '.') ?>
                                    </p>

                                    <p
                                        class="product-stock <?= $stokProduk === 0 ? 'stock-empty' : ($stokProduk <= 10 ? 'stock-low' : '') ?>">
                                        Stok: <?= number_format($stokProduk, 0, ',', '.') ?>
                                    </p>
                                    <small>Status: <?= htmlspecialchars($statusProduk, ENT_QUOTES, 'UTF-8') ?></small>
                                </div>

                                <div class="product-actions">
                                    <button type="button" class="edit-product-btn" disabled
                                        title="Fitur edit akan diintegrasikan pada tahap berikutnya">
                                        <i class="ph ph-pencil-simple"></i>
                                        Edit
                                    </button>

                                    <button type="button" class="delete-product-btn" disabled
                                        title="Fitur status produk akan diintegrasikan pada tahap berikutnya">
                                        <i class="ph ph-eye-slash"></i>
                                        <?= $statusProduk === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
                                    </button>
                                </div>

                            </article>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="product-empty" style="display:block;">Belum ada produk di database.</p>
                    <?php endif; ?>

                </div>

                <div class="product-empty" id="productEmpty">
                    Produk tidak ditemukan.
                </div>

            </section>

        </main>

    </div>

    <script src="asset/js/navbar.js"></script>
    <script src="asset/js/dashboardAdmin.js"></script>

</body>

</html>