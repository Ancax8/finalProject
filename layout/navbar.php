<?php
// Role navbar ditentukan oleh halaman yang memanggil file ini.
// Jika tidak ditentukan, navbar tetap menggunakan tampilan User.
$navbarRole = $navbarRole ?? 'user';

// Hitung pesanan yang masih menunggu pembayaran untuk user yang sedang login.
// File pemanggil harus sudah memuat connect.php sehingga variabel $db tersedia.
$jumlahBelumDibayar = 0;

if (
    $navbarRole === 'user' &&
    isset($db) && $db instanceof mysqli &&
    !empty($_SESSION['user_id'])
) {
    $idUserNavbar = (int) $_SESSION['user_id'];

    $stmtNotifNavbar = $db->prepare("\n        SELECT COUNT(*) AS total\n        FROM pesanan\n        WHERE id_pengguna = ?\n          AND status_pesanan = 'menunggu_pembayaran'\n    ");

    if ($stmtNotifNavbar) {
        $stmtNotifNavbar->bind_param('i', $idUserNavbar);
        $stmtNotifNavbar->execute();
        $hasilNotifNavbar = $stmtNotifNavbar->get_result()->fetch_assoc();
        $jumlahBelumDibayar = (int) ($hasilNotifNavbar['total'] ?? 0);
        $stmtNotifNavbar->close();
    }
}
$fotoProfil = !empty($_SESSION['gambar'])
    ? ltrim($_SESSION['gambar'], '/')
    : 'asset/gambar/bahan/profile.png';

// Sesuaikan path berdasarkan halaman yang memanggil navbar
$prefixPath = (
    basename(dirname($_SERVER['SCRIPT_NAME'])) === 'pages'
) ? '../' : '';

$fotoProfil = $prefixPath . $fotoProfil;
?>


<?php if (in_array($navbarRole, ['admin', 'akuntan'])): ?>

    <!-- NAVBAR ADMIN DAN AKUNTAN -->
    <div class="navbar admin-navbar" data-navbar-role="<?= htmlspecialchars($navbarRole) ?>">

        <!-- PROFIL DAN SAPAAN -->
        <div class="admin-profile" id="adminProfileDropdown">

            <details class="admin-profile-details">
                <summary class="admin-profile-trigger">
                    <img src="<?= htmlspecialchars($fotoProfil) ?>" alt="Foto Profil <?= htmlspecialchars($navbarRole) ?>">
                </summary>

                <div class="admin-profile-menu">
                    <a href="<?= $prefixPath ?>pages/profile.php">
                        <i class="ph ph-user-circle"></i>
                        <span>Profil Saya</span>
                    </a>

                    <a href="<?= $prefixPath ?>logout.php" class="logout-link">
                        <i class="ph ph-sign-out"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </details>

            <span class="admin-greeting">
                Halo,
                <?= htmlspecialchars(
                    $_SESSION['nama'] ?? $_SESSION['fullname'] ??
                    ($navbarRole === 'akuntan' ? 'Akuntan' : 'Admin')
                ) ?>!
            </span>

        </div>

        <!-- TOMBOL HAMBURGER -->
        <button type="button" class="admin-menu-toggle" id="<?= $navbarRole === 'akuntan' ? 'akuntanMenu' : 'adminMenu'; ?>"
            aria-label="Buka menu" aria-expanded="false">

            <i class="ph ph-list"></i>

        </button>

    </div>

<?php elseif ($navbarRole === 'guest'): ?>

    <!-- NAVBAR GUEST: struktur pencarian dan menu mengikuti navbar User -->
    <div class="navbar user-navbar guest-navbar" data-navbar-role="guest">

        <div class="guest-auth-area" aria-label="Akses akun">
            <a class="guest-auth-link guest-login" href="<?= htmlspecialchars($prefixPath . 'form.php?form=login', ENT_QUOTES, 'UTF-8') ?>">Login</a>
            <a class="guest-auth-link guest-register" href="<?= htmlspecialchars($prefixPath . 'form.php?form=register', ENT_QUOTES, 'UTF-8') ?>">Register</a>
        </div>

        <div class="pencarian" id="productSearchBox">
            <input type="search" name="pencarian" id="pencarian" placeholder="cari produk..." data-id="cari produk..."
                data-en="search products..." autocomplete="off" aria-label="Cari produk"
                aria-controls="productSearchResults" aria-expanded="false"
                data-search-endpoint="<?= htmlspecialchars($prefixPath . 'pages/dashboardUser.php', ENT_QUOTES, 'UTF-8') ?>">
            <img src="<?= htmlspecialchars($prefixPath . 'asset/gambar/bahan/pencarian.png', ENT_QUOTES, 'UTF-8') ?>" alt="" id="productSearchIcon">
            <div class="product-search-results" id="productSearchResults" role="listbox"
                aria-label="Hasil pencarian produk" hidden></div>
        </div>

        <div class="main">
            <ul id="main">
                <li>
                    <a href="#" id="languageMenu">
                        <i class="ph ph-globe"></i>
                        <span data-id="Bahasa" data-en="Language">Bahasa</span>
                    </a>
                </li>
                <li>
                    <a href="#" id="helpMenu">
                        <i class="ph ph-question"></i>
                        <span data-id="Bantuan" data-en="Help">Bantuan</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="icon-list" id="menu">
            <i class="ph ph-list"></i>
        </div>

    </div>

<?php else: ?>


    <!-- NAVBAR USER: PERTAHANKAN FUNGSI USER -->
    <div class="navbar user-navbar" data-navbar-role="user">

        <div class="profile" id="profileDropdown">

            <button type="button" class="profile-trigger" id="profileTrigger" aria-label="Buka menu profil"
                aria-expanded="false">

                <img src="<?= !empty($_SESSION['gambar'])
                    ? '../' . htmlspecialchars(ltrim($_SESSION['gambar'], '/'))
                    : '../asset/gambar/bahan/profile.png' ?>" alt="Foto Profil" id="profile">

            </button>

            <span class="greeting">
                Halo, <?= htmlspecialchars($_SESSION['nama'] ?? 'User') ?>!
            </span>

            <div class="profile-dropdown" id="profileMenuDropdown">

                <a href="../pages/profile.php">
                    <i class="ph ph-user-circle"></i>
                    <span>Profile</span>
                </a>

                <a href="../logout.php" class="logout-link">
                    <i class="ph ph-sign-out"></i>
                    <span>Logout</span>
                </a>

            </div>

        </div>

        <div class="pencarian" id="productSearchBox">
            <input type="search" name="pencarian" id="pencarian" placeholder="cari produk..." data-id="cari produk..."
                data-en="search products..." autocomplete="off" aria-label="Cari produk"
                aria-controls="productSearchResults" aria-expanded="false"
                data-search-endpoint="<?= htmlspecialchars($prefixPath . 'pages/dashboardUser.php', ENT_QUOTES, 'UTF-8') ?>">
            <img src="../asset/gambar/bahan/pencarian.png" alt="" id="productSearchIcon">
            <div class="product-search-results" id="productSearchResults" role="listbox"
                aria-label="Hasil pencarian produk" hidden></div>
        </div>

        <div class="main">
            <ul id="main">
                <li>
                    <a href="profile.php" id="profileMenu">
                        <i class="ph ph-user-circle"></i>
                        <span data-id="Profile" data-en="Profile">Profile</span>
                    </a>
                </li>

                <li>
                    <a href="#" id="favoritMenu">
                        <i class="ph ph-heart"></i>
                        <span data-id="Favorit" data-en="Favorites">Favorit</span>
                    </a>
                </li>

                <li>
                    <a href="<?= htmlspecialchars($prefixPath . 'pages/riwayatPesanan.php', ENT_QUOTES, 'UTF-8') ?>" class="menu-riwayat-pesanan">
                        <i class="ph ph-receipt"></i>
                        <span data-id="Riwayat Pesanan" data-en="Order History">Riwayat Pesanan</span>
                        <?php if ($jumlahBelumDibayar > 0): ?>
                            <span class="order-notification-count"
                                aria-label="<?= $jumlahBelumDibayar ?> pesanan belum dibayar">
                                <?= $jumlahBelumDibayar > 99 ? '99+' : $jumlahBelumDibayar ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>

                <li>
                    <a href="#" id="languageMenu">
                        <i class="ph ph-globe"></i>
                        <span data-id="Bahasa" data-en="Language">Bahasa</span>
                    </a>
                </li>

                <li>
                    <a href="#" id="helpMenu">
                        <i class="ph ph-question"></i>
                        <span data-id="Bantuan" data-en="Help">Bantuan</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="icon-list" id="menu">
            <i class="ph ph-list"></i>
            <?php if ($jumlahBelumDibayar > 0): ?>
                <span class="order-notification-dot" aria-label="Ada pesanan belum dibayar"></span>
            <?php endif; ?>
        </div>

    </div>

<?php endif; ?>
