<?php
require_once __DIR__ . '/../auth.php';
wajibLogin([1, 2]);

require_once __DIR__ . '/../connect.php';

function e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah($value): string {
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

$role = strtolower(trim((string) ($_SESSION['role_name'] ?? $_SESSION['role'] ?? '')));
$isAllowedRole = in_array($role, ['admin', 'super admin', 'superadmin', '1', '2'], true);
if (!$isAllowedRole) {
    http_response_code(403);
    exit('Akses ditolak.');
}

$uploadDir = __DIR__ . '/asset/gambar/banner/';
$uploadUrl = 'asset/gambar/banner/';
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
    exit('Folder upload banner gagal dibuat.');
}

if (empty($_SESSION['csrf_banner'])) {
    $_SESSION['csrf_banner'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';

function simpanGambarBanner(array $file, string $uploadDir): string {
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Pilih foto banner yang valid.');
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Ukuran foto maksimal 5 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Format foto harus JPG, PNG, atau WEBP.');
    }

    $namaFile = 'banner_' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $namaFile)) {
        throw new RuntimeException('Foto gagal diunggah ke server.');
    }

    return $namaFile;
}

function hapusFileBanner(string $filename, string $uploadDir): void {
    $filename = basename($filename);
    if ($filename !== '' && is_file($uploadDir . $filename)) {
        @unlink($uploadDir . $filename);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_banner'], $token)) {
        $error = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        $action = $_POST['action'] ?? '';

        try {
            if ($action === 'tambah_custom') {
                $judul = trim($_POST['judul'] ?? '');
                $deskripsi = trim($_POST['deskripsi'] ?? '');
                $link = trim($_POST['link_tujuan'] ?? '');
                $urutan = max(0, (int) ($_POST['urutan'] ?? 0));

                if ($judul === '') {
                    throw new RuntimeException('Judul banner wajib diisi.');
                }
                if ($link !== '' && !filter_var($link, FILTER_VALIDATE_URL)) {
                    throw new RuntimeException('Link tujuan harus berupa URL lengkap, misalnya https://contoh.com.');
                }

                $filename = simpanGambarBanner($_FILES['gambar'] ?? [], $uploadDir);
                $stmt = $db->prepare("INSERT INTO banner (judul, deskripsi, gambar, link_tujuan, status, urutan) VALUES (?, ?, ?, ?, 'aktif', ?)");
                if (!$stmt) {
                    hapusFileBanner($filename, $uploadDir);
                    throw new RuntimeException('Gagal menyiapkan penyimpanan banner: ' . $db->error);
                }
                $stmt->bind_param('ssssi', $judul, $deskripsi, $filename, $link, $urutan);
                if (!$stmt->execute()) {
                    hapusFileBanner($filename, $uploadDir);
                    throw new RuntimeException('Banner gagal disimpan: ' . $stmt->error);
                }
                $stmt->close();
                $success = 'Banner custom berhasil ditambahkan.';
            }

            elseif ($action === 'ubah_custom') {
                $id = (int) ($_POST['id_banner'] ?? 0);
                $judul = trim($_POST['judul'] ?? '');
                $deskripsi = trim($_POST['deskripsi'] ?? '');
                $link = trim($_POST['link_tujuan'] ?? '');
                $urutan = max(0, (int) ($_POST['urutan'] ?? 0));

                if ($id <= 0 || $judul === '') {
                    throw new RuntimeException('Data banner tidak valid atau judul belum diisi.');
                }
                if ($link !== '' && !filter_var($link, FILTER_VALIDATE_URL)) {
                    throw new RuntimeException('Link tujuan harus berupa URL lengkap.');
                }

                $stmt = $db->prepare("SELECT gambar FROM banner WHERE id_banner = ?");
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $existing = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$existing) {
                    throw new RuntimeException('Banner tidak ditemukan.');
                }

                $newFilename = null;
                if (isset($_FILES['gambar']) && ($_FILES['gambar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $newFilename = simpanGambarBanner($_FILES['gambar'], $uploadDir);
                }

                if ($newFilename !== null) {
                    $stmt = $db->prepare("UPDATE banner SET judul=?, deskripsi=?, gambar=?, link_tujuan=?, urutan=? WHERE id_banner=?");
                    $stmt->bind_param('ssssii', $judul, $deskripsi, $newFilename, $link, $urutan, $id);
                } else {
                    $stmt = $db->prepare("UPDATE banner SET judul=?, deskripsi=?, link_tujuan=?, urutan=? WHERE id_banner=?");
                    $stmt->bind_param('sssii', $judul, $deskripsi, $link, $urutan, $id);
                }

                if (!$stmt->execute()) {
                    if ($newFilename !== null) hapusFileBanner($newFilename, $uploadDir);
                    throw new RuntimeException('Perubahan banner gagal disimpan: ' . $stmt->error);
                }
                $stmt->close();

                if ($newFilename !== null) {
                    hapusFileBanner($existing['gambar'], $uploadDir);
                }
                $success = 'Banner berhasil diperbarui.';
            }

            elseif ($action === 'status_custom') {
                $id = (int) ($_POST['id_banner'] ?? 0);
                $status = ($_POST['status'] ?? '') === 'aktif' ? 'aktif' : 'nonaktif';
                $stmt = $db->prepare("UPDATE banner SET status=? WHERE id_banner=?");
                $stmt->bind_param('si', $status, $id);
                if (!$stmt->execute()) throw new RuntimeException('Status banner gagal diperbarui.');
                $stmt->close();
                $success = 'Status banner berhasil diperbarui.';
            }

            elseif ($action === 'hapus_custom') {
                $id = (int) ($_POST['id_banner'] ?? 0);
                $stmt = $db->prepare("SELECT gambar FROM banner WHERE id_banner=?");
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $existing = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$existing) throw new RuntimeException('Banner tidak ditemukan.');

                $stmt = $db->prepare("DELETE FROM banner WHERE id_banner=?");
                $stmt->bind_param('i', $id);
                if (!$stmt->execute()) throw new RuntimeException('Banner gagal dihapus.');
                $stmt->close();

                hapusFileBanner($existing['gambar'], $uploadDir);
                $success = 'Banner berhasil dihapus.';
            }

            elseif ($action === 'toggle_produk') {
                $id = (int) ($_POST['id_barang'] ?? 0);
                $nilai = (int) ($_POST['banner_barang'] ?? 0) === 1 ? 1 : 0;
                $stmt = $db->prepare("UPDATE barang SET banner_barang=? WHERE id_barang=?");
                if (!$stmt) {
                    throw new RuntimeException('Kolom banner_barang belum tersedia. Jalankan SQL setup terlebih dahulu.');
                }
                $stmt->bind_param('ii', $nilai, $id);
                if (!$stmt->execute()) throw new RuntimeException('Pilihan banner produk gagal diperbarui: ' . $stmt->error);
                $stmt->close();
                $success = $nilai ? 'Produk ditambahkan ke banner.' : 'Produk dihapus dari banner.';
            }

            else {
                throw new RuntimeException('Aksi tidak dikenali.');
            }
        } catch (Throwable $ex) {
            $error = $ex->getMessage();
        }
    }
}

$produkResult = $db->query("
    SELECT id_barang, barang, harga, jumlah, gambar, status, COALESCE(banner_barang, 0) AS banner_barang
    FROM barang
    ORDER BY id_barang DESC
");
if (!$produkResult) {
    $produkError = $db->error;
} else {
    $produkError = '';
}

$bannerResult = $db->query("SELECT * FROM banner ORDER BY urutan ASC, id_banner DESC");
if (!$bannerResult) {
    $bannerError = $db->error;
} else {
    $bannerError = '';
}

$totalProdukBanner = 0;
$countResult = $db->query("SELECT COUNT(*) AS total FROM barang WHERE banner_barang=1 AND status='aktif'");
if ($countResult) {
    $totalProdukBanner = (int) ($countResult->fetch_assoc()['total'] ?? 0);
}
$countCustomResult = $db->query("SELECT COUNT(*) AS total FROM banner WHERE status='aktif'");
$totalCustomBanner = $countCustomResult ? (int) ($countCustomResult->fetch_assoc()['total'] ?? 0) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Banner - E-commerce ATK</title>
    <link rel="stylesheet" href="../asset/css/kelolaBanner.css">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body>
<main class="banner-page">
    <a class="back-button" href="../dashboardAdmin.php"><i class="ph ph-arrow-left"></i> Kembali ke Dashboard</a>

    <header class="page-heading">
        <h1>Kelola Banner Produk</h1>
        <p>Atur banner promosi yang akan ditampilkan pada Dashboard User E-commerce ATK.</p>
    </header>

    <?php if ($error !== ''): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success !== ''): ?><div class="notice success"><?= e($success) ?></div><?php endif; ?>

    <section class="summary">
        <div><span>Banner produk aktif</span><strong><?= $totalProdukBanner ?> Produk</strong></div>
        <div><span>Banner custom aktif</span><strong><?= $totalCustomBanner ?> Banner</strong></div>
    </section>

    <section class="panel">
        <div class="section-heading">
            <div><h2>Tambah Banner Foto Custom</h2><p>Unggah gambar promosi tanpa harus membuat produk katalog.</p></div>
        </div>

        <form method="POST" enctype="multipart/form-data" class="banner-form" id="formTambahBanner">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_banner']) ?>">
            <input type="hidden" name="action" value="tambah_custom">

            <div class="form-grid">
                <label>Judul Banner
                    <input type="text" name="judul" maxlength="150" required placeholder="Contoh: Promo Kembali ke Sekolah">
                </label>
                <label>Link tujuan (opsional)
                    <input type="url" name="link_tujuan" placeholder="https://contoh.com">
                </label>
                <label class="full">Deskripsi (opsional)
                    <textarea name="deskripsi" rows="3" placeholder="Tulis keterangan singkat promosi..."></textarea>
                </label>
                <label>Urutan tampil
                    <input type="number" name="urutan" min="0" value="0">
                </label>
                <label>Foto Banner (JPG, PNG, WEBP; maks. 5 MB)
                    <input type="file" name="gambar" id="gambarBanner" accept="image/jpeg,image/png,image/webp" required>
                </label>
            </div>

            <div class="preview-wrap" id="previewWrap" hidden>
                <span>Preview foto</span>
                <img id="previewBanner" alt="Preview banner">
            </div>

            <button class="primary-button" type="submit"><i class="ph ph-upload-simple"></i> Simpan Banner Custom</button>
        </form>
    </section>

    <section class="panel">
        <div class="section-heading">
            <div><h2>Banner Foto Custom</h2><p>Banner yang diunggah langsung dari komputer.</p></div>
        </div>

        <?php if ($bannerError): ?>
            <div class="notice error">Gagal mengambil banner: <?= e($bannerError) ?>. Pastikan tabel banner sudah dibuat dengan SQL setup.</div>
        <?php elseif ($bannerResult && $bannerResult->num_rows > 0): ?>
            <div class="banner-grid">
            <?php while ($banner = $bannerResult->fetch_assoc()): ?>
                <article class="banner-card">
                    <img class="banner-thumb" src="<?= e($uploadUrl . rawurlencode($banner['gambar'])) ?>" alt="<?= e($banner['judul']) ?>">
                    <div class="banner-card-body">
                        <h3><?= e($banner['judul']) ?></h3>
                        <p><?= e($banner['deskripsi'] ?? '') ?></p>
                        <span class="status-pill <?= $banner['status'] === 'aktif' ? 'is-active' : 'is-off' ?>"><?= e(ucfirst($banner['status'])) ?></span>
                        <small>Urutan: <?= (int) $banner['urutan'] ?></small>

                        <details class="edit-details">
                            <summary><i class="ph ph-pencil-simple"></i> Edit banner</summary>
                            <form method="POST" enctype="multipart/form-data" class="edit-form">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_banner']) ?>">
                                <input type="hidden" name="action" value="ubah_custom">
                                <input type="hidden" name="id_banner" value="<?= (int) $banner['id_banner'] ?>">
                                <label>Judul<input name="judul" maxlength="150" required value="<?= e($banner['judul']) ?>"></label>
                                <label>Deskripsi<textarea name="deskripsi" rows="2"><?= e($banner['deskripsi'] ?? '') ?></textarea></label>
                                <label>Link tujuan<input type="url" name="link_tujuan" value="<?= e($banner['link_tujuan'] ?? '') ?>"></label>
                                <label>Urutan<input type="number" name="urutan" min="0" value="<?= (int) $banner['urutan'] ?>"></label>
                                <label>Ganti foto (opsional)<input type="file" name="gambar" accept="image/jpeg,image/png,image/webp"></label>
                                <button class="primary-button" type="submit">Simpan Perubahan</button>
                            </form>
                        </details>

                        <div class="card-actions">
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_banner']) ?>">
                                <input type="hidden" name="action" value="status_custom">
                                <input type="hidden" name="id_banner" value="<?= (int) $banner['id_banner'] ?>">
                                <input type="hidden" name="status" value="<?= $banner['status'] === 'aktif' ? 'nonaktif' : 'aktif' ?>">
                                <button class="secondary-button" type="submit"><?= $banner['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                            </form>
                            <form method="POST" onsubmit="return confirm('Yakin ingin menghapus banner ini?')">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_banner']) ?>">
                                <input type="hidden" name="action" value="hapus_custom">
                                <input type="hidden" name="id_banner" value="<?= (int) $banner['id_banner'] ?>">
                                <button class="danger-button" type="submit">Hapus</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p class="empty-state">Belum ada banner custom. Silakan unggah banner pertama.</p>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="section-heading">
            <div><h2>Pilih Banner dari Katalog</h2><p>Produk aktif yang dipilih akan ditampilkan sebagai banner produk.</p></div>
        </div>

        <?php if ($produkError): ?>
            <div class="notice error">Gagal mengambil produk: <?= e($produkError) ?></div>
        <?php elseif ($produkResult && $produkResult->num_rows > 0): ?>
            <div class="product-grid">
            <?php while ($produk = $produkResult->fetch_assoc()): ?>
                <?php
                    $isBanner = (int) $produk['banner_barang'] === 1;
                    $gambar = trim((string) ($produk['gambar'] ?? ''));
                    $gambarSrc = $gambar !== '' ? 'asset/gambar/produk/' . rawurlencode(basename($gambar)) : '';
                ?>
                <article class="product-card">
                    <div class="product-image">
                        <?php if ($gambarSrc): ?>
                            <img src="<?= e($gambarSrc) ?>" alt="<?= e($produk['barang']) ?>" onerror="this.style.display='none';">
                        <?php else: ?>
                            <div class="image-placeholder"><i class="ph ph-image"></i> Tidak ada foto</div>
                        <?php endif; ?>
                    </div>
                    <div class="product-body">
                        <h3><?= e($produk['barang']) ?></h3>
                        <p><?= rupiah($produk['harga']) ?></p>
                        <small>Stok: <?= (int) $produk['jumlah'] ?> · Status: <?= e($produk['status']) ?></small>
                        <span class="status-pill <?= $isBanner ? 'is-active' : 'is-off' ?>"><?= $isBanner ? 'Tampil di Banner' : 'Tidak di Banner' ?></span>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_banner']) ?>">
                            <input type="hidden" name="action" value="toggle_produk">
                            <input type="hidden" name="id_barang" value="<?= (int) $produk['id_barang'] ?>">
                            <input type="hidden" name="banner_barang" value="<?= $isBanner ? 0 : 1 ?>">
                            <button class="<?= $isBanner ? 'secondary-button' : 'primary-button' ?>" type="submit">
                                <?= $isBanner ? 'Hapus dari Banner' : '+ Jadikan Banner' ?>
                            </button>
                        </form>
                    </div>
                </article>
            <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p class="empty-state">Belum ada produk di katalog.</p>
        <?php endif; ?>
    </section>
</main>

<script>
const inputBanner = document.getElementById('gambarBanner');
const previewWrap = document.getElementById('previewWrap');
const previewBanner = document.getElementById('previewBanner');

inputBanner?.addEventListener('change', function () {
    const file = this.files && this.files[0];
    if (!file) {
        previewWrap.hidden = true;
        previewBanner.removeAttribute('src');
        return;
    }
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        alert('Format foto harus JPG, PNG, atau WEBP.');
        this.value = '';
        previewWrap.hidden = true;
        return;
    }
    if (file.size > 5 * 1024 * 1024) {
        alert('Ukuran foto maksimal 5 MB.');
        this.value = '';
        previewWrap.hidden = true;
        return;
    }
    previewBanner.src = URL.createObjectURL(file);
    previewWrap.hidden = false;
});
</script>
</body>
</html>
