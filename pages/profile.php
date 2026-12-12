<?php
require_once __DIR__ . '/../auth.php';
wajibLogin([1, 2, 3, 4]);

require_once __DIR__ . '/../connect.php';

// Pastikan pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../form.php");
    exit;
}

$idUser = (int) $_SESSION['user_id'];
$pesan = "";
$jenisPesan = "";

// Ambil data pengguna
$stmt = $db->prepare("
    SELECT
        u.id_user,
        u.fullname,
        u.telephone,
        u.email,
        u.username,
        u.gambar,
        u.alamat,
        u.created,
        u.id_role,
        r.role_name
    FROM users u
    LEFT JOIN roles r ON u.id_role = r.id_role
    WHERE u.id_user = ?
    LIMIT 1
");

$stmt->bind_param("i", $idUser);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header("Location: ../form.php");
    exit;
}

// ==========================================
// PROSES UPDATE PROFILE
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if ($nama === '' || $username === '') {
        $pesan = "Nama lengkap dan username wajib diisi.";
        $jenisPesan = "error";

    } elseif (strlen($nama) > 100 || strlen($username) > 50) {
        $pesan = "Nama maksimal 100 karakter dan username maksimal 50 karakter.";
        $jenisPesan = "error";

    } elseif ($telepon !== '' && !preg_match('/^[0-9]{10,15}$/', $telepon)) {
        $pesan = "Nomor telepon harus terdiri dari 10 sampai 15 digit.";
        $jenisPesan = "error";

    } elseif (strlen($alamat) > 255) {
        $pesan = "Alamat maksimal 255 karakter.";
        $jenisPesan = "error";

    } else {

        // Cek apakah username sudah digunakan pengguna lain
        $cek = $db->prepare("
            SELECT id_user
            FROM users
            WHERE username = ? AND id_user != ?
            LIMIT 1
        ");

        $cek->bind_param("si", $username, $idUser);
        $cek->execute();
        $usernameDipakai = $cek->get_result()->num_rows > 0;
        $cek->close();

        if ($usernameDipakai) {
            $pesan = "Username sudah digunakan pengguna lain.";
            $jenisPesan = "error";

        } else {

            $gambarLama = $user['gambar'] ?? null;
            $gambarBaru = $gambarLama;
            $fileBaru = null;

            // ==========================================
            // PROSES UPLOAD FOTO PROFIL
            // ==========================================

            if (
                isset($_FILES['gambar']) &&
                $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
                    $pesan = "Foto gagal diunggah. Silakan coba kembali.";
                    $jenisPesan = "error";

                } elseif ($_FILES['gambar']['size'] > 2 * 1024 * 1024) {
                    $pesan = "Ukuran foto maksimal 2 MB.";
                    $jenisPesan = "error";

                } else {

                    $folderUpload = __DIR__ . "/../asset/gambar/profile/";
                    if (!is_dir($folderUpload)) {
                        mkdir($folderUpload, 0755, true);
                    }

                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($_FILES['gambar']['tmp_name']);

                    $formatDiizinkan = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];

                    if (!isset($formatDiizinkan[$mime])) {
                        $pesan = "Format foto harus JPG, PNG, atau WEBP.";
                        $jenisPesan = "error";

                    } else {

                        $namaFile = bin2hex(random_bytes(16))
                            . '.'
                            . $formatDiizinkan[$mime];

                        $tujuanFile = $folderUpload . $namaFile;

                        if (
                            move_uploaded_file(
                                $_FILES['gambar']['tmp_name'],
                                $tujuanFile
                            )
                        ) {
                            $gambarBaru = "asset/gambar/profile/" . $namaFile;
                            $fileBaru = $tujuanFile;

                        } else {
                            $pesan = "Foto gagal disimpan ke server.";
                            $jenisPesan = "error";
                        }
                    }
                }
            }

            // ==========================================
            // SIMPAN PERUBAHAN KE DATABASE
            // ==========================================

            if ($jenisPesan !== "error") {

                $update = $db->prepare("
                    UPDATE users
                    SET fullname = ?,
                        username = ?,
                        telephone = ?,
                        alamat = ?,
                        gambar = ?
                    WHERE id_user = ?
                ");

                $update->bind_param(
                    "sssssi",
                    $nama,
                    $username,
                    $telepon,
                    $alamat,
                    $gambarBaru,
                    $idUser
                );

                if ($update->execute()) {

                    // Perbarui session
                    $_SESSION['nama'] = $nama;
                    $_SESSION['username'] = $username;
                    $_SESSION['gambar'] = $gambarBaru;

                    // Hapus foto lama jika foto baru berhasil disimpan
                    if (
                        $fileBaru !== null &&
                        !empty($gambarLama) &&
                        str_starts_with($gambarLama, "asset/gambar/profile/")
                    ) {
                        $fileLama = __DIR__ . "/../" . $gambarLama;

                        if (is_file($fileLama)) {
                            unlink($fileLama);
                        }
                    }

                    $pesan = "Profil berhasil diperbarui.";
                    $jenisPesan = "success";

                } else {

                    // Hapus file baru jika database gagal diperbarui
                    if ($fileBaru !== null && is_file($fileBaru)) {
                        unlink($fileBaru);
                    }

                    if ($update->errno === 1062) {
                        $pesan = "Username sudah digunakan.";
                    } else {
                        $pesan = "Terjadi kesalahan saat memperbarui profil.";
                        error_log("Update profile error: " . $update->error);
                    }

                    $jenisPesan = "error";
                }

                $update->close();
            }
        }
    }

    // Ambil ulang data terbaru jika penyimpanan berhasil
    if ($jenisPesan === "success") {
        $stmt = $db->prepare("
            SELECT
                u.*,
                r.role_name
            FROM users u
            LEFT JOIN roles r ON u.id_role = r.id_role
            WHERE u.id_user = ?
            LIMIT 1
        ");

        $stmt->bind_param("i", $idUser);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

// ==========================================
// FOTO PROFIL DAN DATA TAMPILAN
// ==========================================

$fotoProfil = !empty($user['gambar'])
    ? "../" . ltrim($user['gambar'], "/")
    : "../asset/gambar/bahan/profile.png";

$tanggalBergabung = !empty($user['created'])
    ? date("d-m-Y", strtotime($user['created']))
    : "-";

$role = (string) ($user['role_name'] ?? "Customer");

$roleId = (int) ($user['id_role'] ?? 0);

switch ($roleId) {
    case 1:
        $dashboardTujuan = "../dashboardSuper.php";
        break;

    case 2:
        $dashboardTujuan = "../dashboardAdmin.php";
        break;

    case 3:
        $dashboardTujuan = "../dashboardAkuntan.php";
        break;

    case 4:
        $dashboardTujuan = "dashboardUser.php";
        break;

    default:
        $dashboardTujuan = "dashboardUser.php";
        break;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Saya - E-commerce ATK</title>

    <link rel="stylesheet" href="../asset/css/profile.css">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="../asset/css/theme.css?v=<?= filemtime(__DIR__ . '/../asset/css/theme.css') ?>">
</head>

<body>

    <main class="profile-container">

        <header class="profile-header">
            <h2>INFORMASI PRIBADI</h2>

            <a href="<?= htmlspecialchars($dashboardTujuan) ?>" class="btn-close" title="Kembali ke Dashboard">
                <i class="ph ph-x"></i>
            </a>
        </header>

        <?php if ($pesan !== ""): ?>
            <div class="profile-alert <?= htmlspecialchars($jenisPesan) ?>">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <div class="profile-content">

            <!-- KOLOM KIRI -->
            <section class="profile-sidebar">

                <div class="avatar-section">
                    <div class="avatar-wrapper">
                        <img src="<?= htmlspecialchars($fotoProfil) ?>" alt="Foto Profil" id="profileAvatar">
                    </div>

                    <h3><?= htmlspecialchars($user['fullname']) ?></h3>

                    <span class="role-badge">
                        <?= htmlspecialchars($role ?? 'Customer', ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>

                <div class="sidebar-divider"></div>

                <div class="account-info">

                    <div class="account-item">
                        <i class="ph ph-at"></i>
                        <span><?= htmlspecialchars($user['email']) ?></span>
                    </div>

                    <div class="account-item">
                        <i class="ph ph-phone"></i>
                        <span><?= htmlspecialchars($user['telephone'] ?? '-') ?></span>
                    </div>

                    <div class="account-item">
                        <i class="ph ph-calendar-blank"></i>
                        <span><?= htmlspecialchars($tanggalBergabung) ?></span>
                    </div>

                </div>

            </section>

            <!-- KOLOM KANAN -->
            <section class="profile-form-section">

                <form id="profileForm" method="POST" action="profile.php" enctype="multipart/form-data">

                    <div class="form-group">
                        <label for="nama">Nama Lengkap</label>
                        <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($user['fullname']) ?>"
                            maxlength="100" required>
                    </div>

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username"
                            value="<?= htmlspecialchars($user['username']) ?>" maxlength="50" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" value="<?= htmlspecialchars($user['email']) ?>" readonly
                            class="input-readonly">
                    </div>

                    <div class="form-group">
                        <label for="telepon">No. Telepon</label>
                        <input type="tel" id="telepon" name="telepon"
                            value="<?= htmlspecialchars($user['telephone'] ?? '') ?>" maxlength="15">
                    </div>

                    <div class="form-group">
                        <label for="alamat">Alamat</label>
                        <textarea id="alamat" name="alamat" rows="4"
                            maxlength="255"><?= htmlspecialchars($user['alamat'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="gambar">Foto Profil</label>
                        <input type="file" id="gambar" name="gambar" accept="image/jpeg,image/png,image/webp">
                        <small>Format JPG, PNG, atau WEBP. Maksimal 2 MB.</small>
                    </div>

                    <div class="form-divider"></div>

                    <div class="form-actions">
                        <a href="<?= htmlspecialchars($dashboardTujuan) ?>" class="btn-cancel">
                            Batal
                        </a>

                        <button type="submit" class="btn-save">
                            <i class="ph ph-floppy-disk"></i>
                            Simpan
                        </button>
                    </div>

                </form>

            </section>

        </div>
    </main>

</body>

</html>
