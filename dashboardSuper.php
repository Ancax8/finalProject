<?php
require_once __DIR__ . '/auth.php';
wajibLogin([1]);
?>

<?php
ob_start();

include "connect.php";

// Ambil batas karakter langsung dari definisi kolom agar validasi form
// mengikuti skema database yang sedang digunakan.
$batasNamaProduk = 255;
$batasDeskripsiProduk = null;
try {
    $metadataProduk = $db->query("
        SELECT COLUMN_NAME, CHARACTER_MAXIMUM_LENGTH
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'barang'
          AND COLUMN_NAME IN ('barang', 'deskripsi')
    ");
    if ($metadataProduk) {
        while ($kolomProduk = $metadataProduk->fetch_assoc()) {
            if ($kolomProduk['COLUMN_NAME'] === 'barang' && $kolomProduk['CHARACTER_MAXIMUM_LENGTH'] !== null) {
                $batasNamaProduk = (int) $kolomProduk['CHARACTER_MAXIMUM_LENGTH'];
            }
            if ($kolomProduk['COLUMN_NAME'] === 'deskripsi' && $kolomProduk['CHARACTER_MAXIMUM_LENGTH'] !== null) {
                $batasDeskripsiProduk = (int) $kolomProduk['CHARACTER_MAXIMUM_LENGTH'];
            }
        }
        $metadataProduk->free();
    }
} catch (Throwable $e) {
    // Validasi sisi server tetap berjalan dengan batas nama default jika metadata tidak tersedia.
}

function hitungKarakterProduk(string $nilai): int
{
    return function_exists('mb_strlen') ? mb_strlen($nilai, 'UTF-8') : preg_match_all('/./us', $nilai, $abaikan);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_hapus_pengguna'])) {
    $_SESSION['csrf_hapus_pengguna'] = bin2hex(random_bytes(32));
}

// ==========================================
// PROSES TAMBAH KATEGORI
// ==========================================

if (isset($_POST['tambah_kategori'])) {
    $namaKategori = trim($_POST['nama_kategori'] ?? '');
    $deskripsiKategori = trim($_POST['deskripsi_kategori'] ?? '');

    if ($namaKategori === '' || mb_strlen($namaKategori) > 100) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Nama kategori wajib diisi (maksimal 100 karakter)!"
        ];
    } else {
        $cekKategori = null;
        $stmt = null;

        try {
            $cekKategori = $db->prepare("
                SELECT id_kategori
                FROM kategori
                WHERE LOWER(TRIM(nama_kategori)) = LOWER(?)
                LIMIT 1
            ");

            if (!$cekKategori) {
                throw new RuntimeException('Query kategori gagal diproses.');
            }

            $cekKategori->bind_param("s", $namaKategori);
            if (!$cekKategori->execute() || !$cekKategori->store_result()) {
                throw new RuntimeException('Pengecekan kategori gagal diproses.');
            }

            if ($cekKategori->num_rows > 0) {
                $_SESSION['toast'] = [
                    "icon" => "error",
                    "title" => "Kategori sudah tersedia."
                ];
            } else {
                $cekKategori->close();
                $cekKategori = null;

                $stmt = $db->prepare("
                    INSERT INTO kategori (nama_kategori, deskripsi, status)
                    VALUES (?, ?, 'aktif')
                ");

                if (!$stmt) {
                    throw new RuntimeException('Query kategori gagal diproses.');
                }

                $stmt->bind_param("ss", $namaKategori, $deskripsiKategori);
                if (!$stmt->execute()) {
                    throw new RuntimeException('Kategori gagal ditambahkan.');
                }

                $_SESSION['toast'] = [
                    "icon" => "success",
                    "title" => "Kategori berhasil ditambahkan."
                ];
            }
        } catch (mysqli_sql_exception $e) {
            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => (int) $e->getCode() === 1062
                    ? "Kategori sudah tersedia."
                    : "Kategori gagal ditambahkan!"
            ];
        } catch (Throwable $e) {
            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => "Kategori gagal ditambahkan!"
            ];
        } finally {
            if ($cekKategori instanceof mysqli_stmt) {
                $cekKategori->close();
            }

            if ($stmt instanceof mysqli_stmt) {
                $stmt->close();
            }
        }
    }

    header("Location: dashboardSuper.php");
    exit;
}


// ==========================================
// PROSES AKTIFKAN / NONAKTIFKAN KATEGORI
// ==========================================

if (isset($_POST['ubah_status_kategori'])) {
    $idKategori = (int) ($_POST['id_kategori'] ?? 0);
    $statusBaru = $_POST['status_baru'] ?? '';

    if (
        $idKategori <= 0 ||
        !in_array($statusBaru, ['aktif', 'nonaktif'], true)
    ) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Permintaan kategori tidak valid!"
        ];
    } else {
        $stmt = $db->prepare("
            UPDATE kategori
            SET status = ?
            WHERE id_kategori = ?
        ");

        if ($stmt) {
            $stmt->bind_param("si", $statusBaru, $idKategori);

            if ($stmt->execute()) {
                $_SESSION['toast'] = [
                    "icon" => "success",
                    "title" => $statusBaru === 'aktif'
                        ? "Kategori berhasil diaktifkan!"
                        : "Kategori berhasil dinonaktifkan!"
                ];
            } else {
                $_SESSION['toast'] = [
                    "icon" => "error",
                    "title" => "Status kategori gagal diperbarui!"
                ];
            }

            $stmt->close();
        }
    }

    header("Location: dashboardSuper.php");
    exit;
}

// ==========================================
// PROSES PERUBAHAN STATUS PESANAN
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_status'])) {
    $idPesanan = (int) ($_POST['id_pesanan'] ?? 0);
    $statusBaru = is_string($_POST['status_pesanan'] ?? null) ? $_POST['status_pesanan'] : '';
    $transisiDiizinkan = ['diproses' => 'dikirim', 'dikirim' => 'selesai'];
    $berhasil = false;

    try {
        if ($idPesanan <= 0) throw new RuntimeException('Invalid order ID.');
        $db->begin_transaction();
        $stmtStatus = $db->prepare('SELECT p.status_pesanan, pb.status_pembayaran FROM pesanan p INNER JOIN pembayaran pb ON pb.id_pesanan = p.id_pesanan WHERE p.id_pesanan = ? FOR UPDATE');
        $stmtStatus->bind_param('i', $idPesanan);
        $stmtStatus->execute();
        $pesananSaatIni = $stmtStatus->get_result()->fetch_assoc();
        $stmtStatus->close();

        $statusSaatIni = (string) ($pesananSaatIni['status_pesanan'] ?? '');
        if (
            !$pesananSaatIni ||
            $pesananSaatIni['status_pembayaran'] !== 'berhasil' ||
            ($transisiDiizinkan[$statusSaatIni] ?? null) !== $statusBaru
        ) {
            throw new RuntimeException('Invalid order transition.');
        }

        $stmtStatus = $db->prepare('UPDATE pesanan SET status_pesanan = ? WHERE id_pesanan = ? AND status_pesanan = ?');
        $stmtStatus->bind_param('sis', $statusBaru, $idPesanan, $statusSaatIni);
        $stmtStatus->execute();
        $updated = $stmtStatus->affected_rows === 1;
        $stmtStatus->close();
        if (!$updated) throw new RuntimeException('Order status update failed.');
        $db->commit();
        $berhasil = true;
    } catch (Throwable $e) {
        try { $db->rollback(); } catch (Throwable $ignored) {}
    }

    $_SESSION['toast'] = $berhasil
        ? ["icon" => "success", "title" => "Status pesanan berhasil diperbarui!"]
        : ["icon" => "error", "title" => "Transisi status tidak valid atau gagal disimpan!"];

    header("Location: dashboardSuper.php?fitur=transaksi#panel-transaksi");
    exit;
}


// ==========================================
// PROSES GANTI ROLE PENGGUNA
// ==========================================

if (isset($_POST['ganti_role'])) {

    $idUser = (int) ($_POST['id_user'] ?? 0);
    $idRoleBaru = (int) ($_POST['id_role_baru'] ?? 0);
    $idUserLogin = (int) ($_SESSION['user_id'] ?? 0);

    if ($idUser <= 0 || $idRoleBaru <= 0 || $idUser === $idUserLogin) {

        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Data tidak valid atau akun sendiri tidak dapat diubah!"
        ];

    } else {

        // Periksa akun yang akan diubah
        $cekUser = $db->prepare("
            SELECT users.id_user, roles.role_name
            FROM users
            INNER JOIN roles ON users.id_role = roles.id_role
            WHERE users.id_user = ?
        ");

        $cekUser->bind_param("i", $idUser);
        $cekUser->execute();
        $userTarget = $cekUser->get_result()->fetch_assoc();
        $cekUser->close();

        // Periksa role tujuan
        $cekRole = $db->prepare("
            SELECT id_role, role_name
            FROM roles
            WHERE id_role = ?
        ");

        $cekRole->bind_param("i", $idRoleBaru);
        $cekRole->execute();
        $roleTujuan = $cekRole->get_result()->fetch_assoc();
        $cekRole->close();

        if (!$userTarget || !$roleTujuan) {

            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => "Pengguna atau role tidak ditemukan!"
            ];

        } elseif (strtolower($userTarget['role_name']) === 'super admin') {

            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => "Role akun Super Admin dilindungi!"
            ];

        } elseif (strtolower($roleTujuan['role_name']) === 'super admin') {

            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => "Tidak dapat memberikan role Super Admin melalui fitur ini!"
            ];

        } else {

            $stmt = $db->prepare("
                UPDATE users
                SET id_role = ?
                WHERE id_user = ?
            ");

            $stmt->bind_param("ii", $idRoleBaru, $idUser);

            if ($stmt->execute()) {
                $_SESSION['toast'] = [
                    "icon" => "success",
                    "title" => "Role pengguna berhasil diperbarui!"
                ];
            } else {
                $_SESSION['toast'] = [
                    "icon" => "error",
                    "title" => "Gagal memperbarui role pengguna!"
                ];
            }

            $stmt->close();
        }
    }

    header("Location: dashboardSuper.php");
    exit;
}


// ==========================================
// PROSES HAPUS PENGGUNA
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_pengguna'])) {
    $idUser = filter_var($_POST['id_user'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $idUserLogin = (int) ($_SESSION['user_id'] ?? 0);
    $csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
    $pesanHapus = null;

    if (!hash_equals((string) ($_SESSION['csrf_hapus_pengguna'] ?? ''), $csrfToken)) {
        $pesanHapus = ["icon" => "error", "title" => "Permintaan tidak valid. Muat ulang halaman dan coba lagi."];
    } elseif ($idUser === false || (int) $idUser === $idUserLogin) {
        $pesanHapus = ["icon" => "error", "title" => "ID tidak valid atau akun sendiri tidak dapat dihapus!"];
    } else {
        // Pastikan role Super Admin masih berlaku di database, bukan hanya dari session.
        $actor = $db->prepare("SELECT r.role_name FROM users u INNER JOIN roles r ON r.id_role = u.id_role WHERE u.id_user = ? AND u.status = 1 LIMIT 1");
        $actorId = $idUserLogin;
        $isSuperAdmin = false;
        if ($actor) {
            $actor->bind_param('i', $actorId);
            $actor->execute();
            $roleActor = $actor->get_result()->fetch_assoc();
            $actor->close();
            $isSuperAdmin = strtolower((string) ($roleActor['role_name'] ?? '')) === 'super admin';
        }

        if (!$isSuperAdmin) {
            http_response_code(403);
            exit('Akses ditolak.');
        }

        $imageToRemove = null;
        $imageIsShared = true;
        try {
            $db->begin_transaction();
            $cekUser = $db->prepare("SELECT u.id_user, u.id_role, u.fullname, u.email, u.username, u.gambar, u.status, r.role_name FROM users u INNER JOIN roles r ON r.id_role = u.id_role WHERE u.id_user = ? FOR UPDATE");
            if (!$cekUser) {
                throw new RuntimeException('Gagal memproses akun.');
            }
            $idTarget = (int) $idUser;
            $cekUser->bind_param('i', $idTarget);
            if (!$cekUser->execute()) {
                throw new RuntimeException('Gagal memproses akun.');
            }
            $userTarget = $cekUser->get_result()->fetch_assoc();
            $cekUser->close();

            if (!$userTarget) {
                throw new DomainException('Pengguna tidak ditemukan!');
            }
            if (strtolower((string) $userTarget['role_name']) === 'super admin') {
                throw new DomainException('Akun Super Admin tidak dapat dihapus melalui fitur ini!');
            }
            if ((int) $userTarget['status'] !== 1) {
                throw new DomainException('Akun ini sudah dihapus atau dinonaktifkan.');
            }

            // Hanya file pada direktori foto akun yang diizinkan, bukan path dari request.
            $gambarLama = trim((string) ($userTarget['gambar'] ?? ''));
            if ($gambarLama !== '') {
                $folderRelatif = null;
                $namaFile = null;
                if (preg_match('~^asset/gambar/profile/([A-Za-z0-9_.-]+)$~', $gambarLama, $cocok)) {
                    $folderRelatif = 'asset/gambar/profile';
                    $namaFile = $cocok[1];
                } elseif (preg_match('~^([A-Za-z0-9_.-]+)$~', $gambarLama, $cocok)) {
                    $folderRelatif = 'asset/gambar/user';
                    $namaFile = $cocok[1];
                }

                if ($folderRelatif !== null && $namaFile !== null) {
                    $folderAman = realpath(__DIR__ . DIRECTORY_SEPARATOR . $folderRelatif);
                    $fileAman = $folderAman === false ? false : realpath($folderAman . DIRECTORY_SEPARATOR . $namaFile);
                    if ($fileAman !== false && is_file($fileAman) && dirname($fileAman) === $folderAman) {
                        $imageToRemove = $fileAman;
                    }
                }

                $cekGambar = $db->prepare('SELECT COUNT(*) AS jumlah FROM users WHERE gambar = ? AND id_user <> ?');
                if (!$cekGambar) {
                    throw new RuntimeException('Gagal memeriksa file akun.');
                }
                $cekGambar->bind_param('si', $gambarLama, $idTarget);
                $cekGambar->execute();
                $imageIsShared = (int) ($cekGambar->get_result()->fetch_assoc()['jumlah'] ?? 0) > 0;
                $cekGambar->close();
            }

            // Hapus data privat akun saja. Riwayat pesanan dan keuangan tetap utuh.
            foreach ([['favorit', 'id_pengguna'], ['keranjang', 'id_pengguna'], ['remember_tokens', 'id_user'], ['password_reset_tokens', 'id_user']] as [$table, $column]) {
                $hapusData = $db->prepare("DELETE FROM `$table` WHERE `$column` = ?");
                if (!$hapusData) {
                    throw new RuntimeException('Gagal membersihkan data akun.');
                }
                $hapusData->bind_param('i', $idTarget);
                if (!$hapusData->execute()) {
                    $hapusData->close();
                    throw new RuntimeException('Gagal membersihkan data akun.');
                }
                $hapusData->close();
            }

            // Lepaskan hanya relasi pemilik agar pesanan dan data keuangan tetap utuh.
            $lepaskanPesanan = $db->prepare('UPDATE pesanan SET id_pengguna = NULL WHERE id_pengguna = ?');
            if (!$lepaskanPesanan) {
                throw new RuntimeException('Gagal mempertahankan riwayat pesanan.');
            }
            $lepaskanPesanan->bind_param('i', $idTarget);
            if (!$lepaskanPesanan->execute()) {
                $lepaskanPesanan->close();
                throw new RuntimeException('Gagal mempertahankan riwayat pesanan.');
            }
            $lepaskanPesanan->close();

            // Pembayaran.id_verifikator memakai ON DELETE SET NULL; data pembayarannya tetap.
            $hapusUser = $db->prepare('DELETE FROM users WHERE id_user = ? AND status = 1');
            if (!$hapusUser) {
                throw new RuntimeException('Gagal menghapus akun.');
            }
            $hapusUser->bind_param('i', $idTarget);
            if (!$hapusUser->execute() || $hapusUser->affected_rows !== 1) {
                $hapusUser->close();
                throw new RuntimeException('Gagal menghapus akun.');
            }
            $hapusUser->close();

            $db->commit();
            $fotoBersih = true;
            if ($imageToRemove !== null && !$imageIsShared && is_file($imageToRemove) && !@unlink($imageToRemove)) {
                $fotoBersih = false;
                error_log('Foto profil akun yang dihapus gagal dibersihkan.');
            }
            $pesanHapus = $fotoBersih
                ? ["icon" => "success", "title" => "Akun dihapus. Riwayat pesanan dan keuangan tetap tersimpan."]
                : ["icon" => "warning", "title" => "Akun dihapus, tetapi foto profil gagal dibersihkan."];
        } catch (DomainException $e) {
            try { $db->rollback(); } catch (Throwable $ignored) {}
            $pesanHapus = ["icon" => "error", "title" => $e->getMessage()];
        } catch (Throwable $e) {
            try { $db->rollback(); } catch (Throwable $ignored) {}
            error_log('Penghapusan akun gagal diproses.');
            $pesanHapus = ["icon" => "error", "title" => "Akun gagal dihapus. Tidak ada perubahan yang disimpan."];
        }
    }

    $_SESSION['toast'] = $pesanHapus ?? ["icon" => "error", "title" => "Akun gagal dihapus."];
    header("Location: dashboardSuper.php?fitur=pengguna#panel-pengguna");
    exit;
}


// ==========================================
// PROSES HAPUS ROLE
// ==========================================

if (isset($_POST['hapus_role'])) {

    $idRole = (int) ($_POST['id_role'] ?? 0);

    // Cari role User sebagai tujuan pemindahan
    $hasilUser = $db->query("
        SELECT id_role
        FROM roles
        WHERE LOWER(role_name) = 'user'
        LIMIT 1
    ");

    $roleUser = $hasilUser ? $hasilUser->fetch_assoc() : null;

    // Cari role yang akan dihapus
    $cekRole = $db->prepare("
        SELECT id_role, role_name
        FROM roles
        WHERE id_role = ?
    ");

    $cekRole->bind_param("i", $idRole);
    $cekRole->execute();
    $roleTarget = $cekRole->get_result()->fetch_assoc();
    $cekRole->close();

    if (!$roleTarget || !$roleUser) {

        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Role tidak ditemukan!"
        ];

    } elseif (
        strtolower($roleTarget['role_name']) === 'user' ||
        strtolower($roleTarget['role_name']) === 'super admin'
    ) {

        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Role User dan Super Admin tidak dapat dihapus!"
        ];

    } elseif ((int) $roleUser['id_role'] === $idRole) {

        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Role tujuan pemindahan tidak valid!"
        ];

    } else {

        try {

            $db->begin_transaction();

            // Pindahkan semua akun ke role User
            $pindahkan = $db->prepare("
                UPDATE users
                SET id_role = ?
                WHERE id_role = ?
            ");

            $idRoleUser = (int) $roleUser['id_role'];

            $pindahkan->bind_param("ii", $idRoleUser, $idRole);
            $pindahkan->execute();
            $pindahkan->close();

            // Hapus role setelah tidak digunakan
            $hapus = $db->prepare("
                DELETE FROM roles
                WHERE id_role = ?
            ");

            $hapus->bind_param("i", $idRole);
            $hapus->execute();

            if ($hapus->affected_rows > 0) {

                $db->commit();

                $_SESSION['toast'] = [
                    "icon" => "success",
                    "title" => "Role berhasil dihapus. Penggunanya dipindahkan ke User!"
                ];

            } else {

                $db->rollback();

                $_SESSION['toast'] = [
                    "icon" => "error",
                    "title" => "Role gagal dihapus!"
                ];
            }

            $hapus->close();

        } catch (Throwable $e) {

            $db->rollback();

            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => "Penghapusan role gagal diproses!"
            ];
        }
    }

    header("Location: dashboardSuper.php");
    exit;
}


// ==========================================
// PROSES TAMBAH USER
// ==========================================

if (isset($_POST['tambah_user'])) {

    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $id_role = (int) ($_POST['id_role'] ?? 0);

    $gambar = null;
    $folder = __DIR__ . "/asset/gambar/user/";

    // --------------------------------------
    // VALIDASI DATA WAJIB
    // --------------------------------------

    if (
        $fullname === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        $username === '' ||
        $password === '' ||
        $id_role <= 0
    ) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Data user tidak valid!"
        ];

        header("Location: dashboardSuper.php");
        exit;
    }

    // --------------------------------------
    // VALIDASI ROLE
    // --------------------------------------

    $cekRole = $db->prepare("
        SELECT id_role
        FROM roles
        WHERE id_role = ?
    ");

    $cekRole->bind_param("i", $id_role);
    $cekRole->execute();
    $cekRole->store_result();

    $roleValid = $cekRole->num_rows > 0;
    $cekRole->close();

    if (!$roleValid) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Role pengguna tidak ditemukan!"
        ];

        header("Location: dashboardSuper.php");
        exit;
    }

    // --------------------------------------
    // CEK EMAIL DAN USERNAME
    // --------------------------------------

    $cekUser = $db->prepare("
        SELECT email, username
        FROM users
        WHERE email = ? OR username = ?
    ");

    $cekUser->bind_param("ss", $email, $username);
    $cekUser->execute();
    $cekUser->store_result();

    $userSudahAda = $cekUser->num_rows > 0;
    $cekUser->close();

    if ($userSudahAda) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Email atau username sudah digunakan!"
        ];

        header("Location: dashboardSuper.php");
        exit;
    }

    // --------------------------------------
    // PERSIAPAN FOLDER GAMBAR
    // --------------------------------------

    if (!is_dir($folder)) {
        mkdir($folder, 0775, true);
    }

    // --------------------------------------
    // UPLOAD GAMBAR PROFIL (OPSIONAL)
    // --------------------------------------

    if (
        isset($_FILES['gambar']) &&
        $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        $file = $_FILES['gambar'];

        $ekstensi = strtolower(
            pathinfo($file['name'], PATHINFO_EXTENSION)
        );

        $ekstensiValid = ['jpg', 'jpeg', 'png', 'webp'];

        if (
            $file['error'] !== UPLOAD_ERR_OK ||
            !in_array($ekstensi, $ekstensiValid, true) ||
            $file['size'] > 2 * 1024 * 1024 ||
            getimagesize($file['tmp_name']) === false
        ) {
            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => "Gambar tidak valid! Maksimal 2 MB."
            ];

            header("Location: dashboardSuper.php");
            exit;
        }

        $namaGambar = uniqid('user_', true) . '.' . $ekstensi;

        if (
            move_uploaded_file(
                $file['tmp_name'],
                $folder . $namaGambar
            )
        ) {
            $gambar = $namaGambar;
        } else {
            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => "Gambar gagal disimpan!"
            ];

            header("Location: dashboardSuper.php");
            exit;
        }
    }

    // --------------------------------------
    // HASH PASSWORD
    // --------------------------------------

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // --------------------------------------
    // SIMPAN USER KE DATABASE
    // --------------------------------------

    $stmt = $db->prepare("
        INSERT INTO users
        (id_role, fullname, email, username, password, gambar)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    if (!$stmt) {

        if ($gambar !== null && file_exists($folder . $gambar)) {
            unlink($folder . $gambar);
        }

        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Query tambah user gagal diproses!"
        ];

        header("Location: dashboardSuper.php");
        exit;
    }

    $stmt->bind_param(
        "isssss",
        $id_role,
        $fullname,
        $email,
        $username,
        $passwordHash,
        $gambar
    );

    if ($stmt->execute()) {

        $_SESSION['toast'] = [
            "icon" => "success",
            "title" => "User berhasil ditambahkan!"
        ];

    } else {

        if ($gambar !== null && file_exists($folder . $gambar)) {
            unlink($folder . $gambar);
        }

        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "User gagal ditambahkan!"
        ];
    }

    $stmt->close();

    header("Location: dashboardSuper.php");
    exit;
}


// ==========================================
// PROSES TAMBAH PRODUK
// ==========================================

if (isset($_POST['tambah'])) {

    // Ambil data dari form
    $nama = trim($_POST['nama_barang'] ?? '');
    $stok = (int) ($_POST['stok_barang'] ?? 0);
    $harga = (float) ($_POST['harga_barang'] ?? 0);
    $kategori = (int) ($_POST['kategori'] ?? 0);
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    $gambar = $_FILES['gambar'] ?? null;

    $folder = __DIR__ . "/asset/gambar/produk/";

    // Validasi data
    if (
        $nama === '' ||
        $kategori <= 0 ||
        $stok < 0 ||
        $harga < 0 ||
        !$gambar ||
        $gambar['error'] !== UPLOAD_ERR_OK
    ) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Lengkapi data produk terlebih dahulu!"
        ];

    } elseif (
        hitungKarakterProduk($nama) > $batasNamaProduk ||
        ($batasDeskripsiProduk !== null && hitungKarakterProduk($deskripsi) > $batasDeskripsiProduk)
    ) {
        $kolomTerlaluPanjang = hitungKarakterProduk($nama) > $batasNamaProduk ? 'Nama barang' : 'Deskripsi';
        $batasKolom = $kolomTerlaluPanjang === 'Nama barang' ? $batasNamaProduk : $batasDeskripsiProduk;
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => $kolomTerlaluPanjang . " melebihi batas maksimal " . $batasKolom . " karakter!"
        ];

    } else {

        // Pastikan kategori tersedia dan aktif
        $cekKategori = $db->prepare("
            SELECT id_kategori
            FROM kategori
            WHERE id_kategori = ?
            AND status = 'aktif'
        ");

        $cekKategori->bind_param("i", $kategori);
        $cekKategori->execute();
        $hasilKategori = $cekKategori->get_result();

        if ($hasilKategori->num_rows === 0) {

            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => "Kategori tidak ditemukan atau tidak aktif!"
            ];

        } else {

            // Validasi gambar
            $ekstensi = strtolower(
                pathinfo($gambar['name'], PATHINFO_EXTENSION)
            );

            $ekstensiDiizinkan = ['jpg', 'jpeg', 'png', 'webp'];

            $infoGambar = getimagesize($gambar['tmp_name']);

            if (
                !in_array($ekstensi, $ekstensiDiizinkan, true) ||
                $gambar['size'] > 2 * 1024 * 1024 ||
                $infoGambar === false
            ) {
                $_SESSION['toast'] = [
                    "icon" => "error",
                    "title" => "Format atau ukuran gambar tidak valid!"
                ];

            } else {

                // Buat folder jika belum tersedia
                if (!is_dir($folder)) {
                    mkdir($folder, 0775, true);
                }

                // Buat nama gambar unik
                $namaGambar = uniqid('produk_', true) . '.' . $ekstensi;

                if (
                    move_uploaded_file(
                        $gambar['tmp_name'],
                        $folder . $namaGambar
                    )
                ) {

                    // Simpan produk sesuai struktur database
                    $query = $db->prepare("
                        INSERT INTO barang
                        (
                            barang,
                            gambar,
                            jumlah,
                            harga,
                            id_kategori,
                            deskripsi
                        )
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");

                    if ($query) {

                        $query->bind_param(
                            "ssidis",
                            $nama,
                            $namaGambar,
                            $stok,
                            $harga,
                            $kategori,
                            $deskripsi
                        );

                        try {
                            $berhasilSimpanProduk = $query->execute();
                        } catch (mysqli_sql_exception $e) {
                            $berhasilSimpanProduk = false;
                        }

                        if ($berhasilSimpanProduk) {

                            $_SESSION['toast'] = [
                                "icon" => "success",
                                "title" => "Produk berhasil ditambahkan!"
                            ];

                        } else {

                            unlink($folder . $namaGambar);

                            $_SESSION['toast'] = [
                                "icon" => "error",
                                "title" => "Produk gagal ditambahkan!"
                            ];
                        }

                        $query->close();

                    } else {

                        unlink($folder . $namaGambar);

                        $_SESSION['toast'] = [
                            "icon" => "error",
                            "title" => "Query produk gagal diproses!"
                        ];
                    }

                } else {

                    $_SESSION['toast'] = [
                        "icon" => "error",
                        "title" => "Upload gambar gagal!"
                    ];
                }
            }
        }

        $cekKategori->close();
    }

    header("Location: dashboardSuper.php");
    exit;
}

// ==========================================
// PROSES EDIT PRODUK
// ==========================================

if (isset($_POST['edit_produk'])) {
    $id = filter_var($_POST['edit_id_barang'] ?? null, FILTER_VALIDATE_INT);
    $nama = trim(is_string($_POST['edit_barang'] ?? null) ? $_POST['edit_barang'] : '');
    $stok = filter_var($_POST['edit_jumlah'] ?? null, FILTER_VALIDATE_INT);
    $harga = filter_var($_POST['edit_harga'] ?? null, FILTER_VALIDATE_FLOAT);
    $kategori = filter_var($_POST['edit_id_kategori'] ?? null, FILTER_VALIDATE_INT);
    $deskripsi = trim(is_string($_POST['edit_deskripsi'] ?? null) ? $_POST['edit_deskripsi'] : '');
    $gambarFile = $_FILES['edit_gambar'] ?? null;

    $folder = __DIR__ . "/asset/gambar/produk/";
    $gambarBaru = null;
    $stmt = null;
    $cekProduk = null;
    $cekKategori = null;

    if (
        $id === false || $id <= 0 ||
        $nama === '' ||
        hitungKarakterProduk($nama) > $batasNamaProduk ||
        ($batasDeskripsiProduk !== null && hitungKarakterProduk($deskripsi) > $batasDeskripsiProduk) ||
        $kategori === false || $kategori <= 0 ||
        $stok === false || $stok < 0 ||
        $harga === false || $harga < 0
    ) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Data produk tidak valid!"
        ];
        header("Location: dashboardSuper.php");
        exit;
    }

    try {
    $cekProduk = $db->prepare("SELECT id_kategori FROM barang WHERE id_barang = ? LIMIT 1");
    if (!$cekProduk) {
        throw new RuntimeException('Produk gagal diperiksa.');
    }
    $cekProduk->bind_param("i", $id);
    if (!$cekProduk->execute()) {
        throw new RuntimeException('Produk gagal diperiksa.');
    }
    $produkSaatIni = $cekProduk->get_result()->fetch_assoc();
    $cekProduk->close();
    $cekProduk = null;

    if (!$produkSaatIni) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Produk tidak ditemukan!"
        ];
        header("Location: dashboardSuper.php");
        exit;
    }

    if ($kategori !== (int) $produkSaatIni['id_kategori']) {
        $cekKategori = $db->prepare("SELECT id_kategori FROM kategori WHERE id_kategori = ? AND status = 'aktif'");
        if (!$cekKategori) {
            throw new RuntimeException('Kategori gagal diperiksa.');
        }
        $cekKategori->bind_param("i", $kategori);
        if (!$cekKategori->execute() || $cekKategori->get_result()->num_rows === 0) {
            $cekKategori->close();
            $cekKategori = null;
            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => "Kategori tidak ditemukan atau tidak aktif!"
            ];
            header("Location: dashboardSuper.php");
            exit;
        }
        $cekKategori->close();
        $cekKategori = null;
    }

    // Upload gambar baru jika dipilih
    if (
        $gambarFile &&
        $gambarFile['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        $file = $gambarFile;
        $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $valid = ['jpg', 'jpeg', 'png', 'webp'];

        if (
            $file['error'] !== UPLOAD_ERR_OK ||
            !in_array($ekstensi, $valid, true) ||
            $file['size'] > 2 * 1024 * 1024 ||
            @getimagesize($file['tmp_name']) === false
        ) {
            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => "Gambar tidak valid! Maksimal 2 MB."
            ];
            header("Location: dashboardSuper.php");
            exit;
        }

        if (!is_dir($folder)) {
            mkdir($folder, 0775, true);
        }

        $gambarBaru = uniqid('produk_', true) . '.' . $ekstensi;

        if (!move_uploaded_file($file['tmp_name'], $folder . $gambarBaru)) {
            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => "Upload gambar gagal!"
            ];
            header("Location: dashboardSuper.php");
            exit;
        }
    }

    if ($gambarBaru !== null) {
        $stmt = $db->prepare("
            UPDATE barang
            SET barang = ?, jumlah = ?, harga = ?,
                id_kategori = ?, deskripsi = ?, gambar = ?
            WHERE id_barang = ?
        ");

        $stmt->bind_param(
            "sidissi",
            $nama,
            $stok,
            $harga,
            $kategori,
            $deskripsi,
            $gambarBaru,
            $id
        );
    } else {
        $stmt = $db->prepare("
            UPDATE barang
            SET barang = ?, jumlah = ?, harga = ?,
                id_kategori = ?, deskripsi = ?
            WHERE id_barang = ?
        ");

        $stmt->bind_param(
            "sidisi",
            $nama,
            $stok,
            $harga,
            $kategori,
            $deskripsi,
            $id
        );
    }

    if ($stmt && $stmt->execute()) {
        $_SESSION['toast'] = [
            "icon" => "success",
            "title" => "Produk berhasil diperbarui!"
        ];
    } else {
        if ($gambarBaru !== null && file_exists($folder . $gambarBaru)) {
            unlink($folder . $gambarBaru);
        }

        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Produk gagal diperbarui!"
        ];
    }

    if ($stmt) {
        $stmt->close();
    }
    } catch (Throwable $e) {
        if ($cekProduk instanceof mysqli_stmt) {
            $cekProduk->close();
        }
        if ($cekKategori instanceof mysqli_stmt) {
            $cekKategori->close();
        }
        if ($stmt instanceof mysqli_stmt) {
            $stmt->close();
        }
        if ($gambarBaru !== null && is_file($folder . $gambarBaru)) {
            unlink($folder . $gambarBaru);
        }
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Produk gagal diperbarui!"
        ];
    }

    header("Location: dashboardSuper.php");
    exit;
}


// ==========================================
// PROSES NONAKTIFKAN PRODUK
// ==========================================

if (isset($_POST['nonaktifkan_barang'])) {
    $id = (int) ($_POST['id_barang'] ?? 0);

    $stmt = $db->prepare("
        UPDATE barang SET status = 'nonaktif'
        WHERE id_barang = ?
    ");

    $stmt->bind_param("i", $id);
    $berhasil = $stmt->execute();

    $_SESSION['toast'] = [
        "icon" => $berhasil ? "success" : "error",
        "title" => $berhasil
            ? "Produk berhasil dinonaktifkan!"
            : "Produk gagal dinonaktifkan!"
    ];

    $stmt->close();

    header("Location: dashboardSuper.php");
    exit;
}


// ==========================================
// PROSES AKTIFKAN KEMBALI PRODUK
// ==========================================

if (isset($_POST['aktifkan_barang'])) {
    $id = (int) ($_POST['id_barang'] ?? 0);

    $stmt = $db->prepare("
        UPDATE barang SET status = 'aktif'
        WHERE id_barang = ?
    ");

    $stmt->bind_param("i", $id);
    $berhasil = $stmt->execute();

    $_SESSION['toast'] = [
        "icon" => $berhasil ? "success" : "error",
        "title" => $berhasil
            ? "Produk berhasil diaktifkan!"
            : "Produk gagal diaktifkan!"
    ];

    $stmt->close();

    header("Location: dashboardSuper.php");
    exit;
}


// ==========================================
// AMBIL NOTIFIKASI
// ==========================================

$toastMessage = $_SESSION['toast'] ?? null;
unset($_SESSION['toast']);


// ==========================================
// AMBIL DATA PRODUK
// ==========================================

$dataProduk = $db->query("
    SELECT
        barang.*,
        kategori.nama_kategori
    FROM barang
    LEFT JOIN kategori
        ON barang.id_kategori = kategori.id_kategori
    ORDER BY barang.id_barang DESC
");

$dataKategori = $db->query("
    SELECT id_kategori, nama_kategori
    FROM kategori
    WHERE status = 'aktif'
    ORDER BY nama_kategori ASC
");
// ==========================================
// AMBIL SELURUH KATEGORI UNTUK KELOLA KATEGORI
// ==========================================

$dataKategoriKelola = $db->query("
    SELECT
        id_kategori,
        nama_kategori,
        deskripsi,
        status
    FROM kategori
    ORDER BY nama_kategori ASC
");

if (!$dataKategoriKelola) {
    die("Query kategori gagal: " . $db->error);
}

$dataPengguna = $db->query("
    SELECT
        users.id_user,
        users.fullname,
        users.email,
        users.username,
        users.id_role,
        roles.role_name
    FROM users
    INNER JOIN roles
        ON users.id_role = roles.id_role
    WHERE users.status = 1
    ORDER BY roles.id_role ASC, users.fullname ASC
");



// ==========================================
// AMBIL SELURUH DATA PENGGUNA
// ==========================================

$dataPengguna = $db->query("
    SELECT
        users.id_user,
        users.fullname,
        users.email,
        users.username,
        users.id_role,
        roles.role_name
    FROM users
    INNER JOIN roles
        ON users.id_role = roles.id_role
    WHERE users.status = 1
    ORDER BY users.id_role ASC, users.fullname ASC
");

if (!$dataPengguna) {
    die("Query pengguna gagal: " . $db->error);
}



// ==========================================
// AMBIL SEMUA ROLE
// ==========================================

$dataRoleKelola = $db->query("
    SELECT
        roles.id_role,
        roles.role_name,
        COUNT(CASE WHEN users.status = 1 THEN users.id_user END) AS jumlah_pengguna
    FROM roles
    LEFT JOIN users ON users.id_role = roles.id_role
    GROUP BY roles.id_role, roles.role_name
    ORDER BY roles.id_role ASC
");

$daftarRole = [];

if ($dataRoleKelola) {
    while ($role = $dataRoleKelola->fetch_assoc()) {
        $daftarRole[] = $role;
    }
}

// ==========================================
// DATA RINGKAS DASHBOARD SUPER ADMIN
// ==========================================
$ringkasBarang = $db->query("SELECT COUNT(*) AS total FROM barang")->fetch_assoc()['total'] ?? 0;
$ringkasPengguna = $db->query("SELECT COUNT(*) AS total FROM users WHERE status = 1")->fetch_assoc()['total'] ?? 0;
$ringkasPesanan = 0;
$cekTabelPesanan = $db->query("SHOW TABLES LIKE 'pesanan'");
if ($cekTabelPesanan && $cekTabelPesanan->num_rows > 0) {
    $hasilPesanan = $db->query("SELECT COUNT(*) AS total FROM pesanan");
    if ($hasilPesanan)
        $ringkasPesanan = (int) $hasilPesanan->fetch_assoc()['total'];
}


// ==========================================
// DATA KELOLA TRANSAKSI SUPER ADMIN
// ==========================================
$dataPesananSuper = false;
$jumlahPesananMenunggu = 0;
$errorTransaksi = '';

if ($cekTabelPesanan && $cekTabelPesanan->num_rows > 0) {
    $dataPesananSuper = $db->query("
        SELECT
            pesanan.id_pesanan,
            pesanan.id_pengguna,
            pesanan.kode_pesanan,
            pesanan.tanggal_pesanan,
            pesanan.total_harga,
            pesanan.status_pesanan,
            pembayaran.metode_pembayaran,
            pembayaran.status_pembayaran,
            pembayaran.nama_pengirim,
            pembayaran.bank_pengirim
        FROM pesanan
        LEFT JOIN pembayaran ON pesanan.id_pesanan = pembayaran.id_pesanan
        ORDER BY pesanan.tanggal_pesanan DESC
    ");

    if (!$dataPesananSuper) {
        $errorTransaksi = 'Gagal mengambil data transaksi: ' . $db->error;
    }

    $hasilMenunggu = $db->query("SELECT COUNT(*) AS total FROM pesanan WHERE status_pesanan = 'diproses'");
    if ($hasilMenunggu) {
        $jumlahPesananMenunggu = (int) ($hasilMenunggu->fetch_assoc()['total'] ?? 0);
    }
} else {
    $errorTransaksi = 'Tabel pesanan belum ditemukan di database.';
}

if (!function_exists('formatRupiahTransaksi')) {
    function formatRupiahTransaksi($angka)
    {
        return 'Rp ' . number_format((float) $angka, 0, ',', '.');
    }
}
if (!function_exists('labelStatusTransaksi')) {
    function labelStatusTransaksi($status)
    {
        return ucwords(str_replace('_', ' ', (string) $status));
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Super Admin</title>

    <link rel="stylesheet" href="asset/css/dashboardSuper.css">
    <style>
        /* Panel transaksi mengikuti area konten dashboard Super Admin */
        .super-transaction-wrap {
            display: grid;
            gap: 20px;
        }

        .super-transaction-stat {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 16px;
        }

        .super-transaction-stat-card,
        .super-transaction-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 20px;
        }

        .super-transaction-stat-card span,
        .super-transaction-muted {
            color: #737b89;
        }

        .super-transaction-stat-card h3 {
            margin: 10px 0 4px;
            font-size: 30px;
        }

        .super-transaction-list-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
        }

        .super-transaction-list-head h2 {
            margin: 0;
        }

        .super-transaction-card {
            margin-bottom: 16px;
        }

        .super-transaction-card-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 14px;
            padding-bottom: 14px;
            border-bottom: 1px solid #edf0f3;
        }

        .super-transaction-card-head strong {
            display: block;
            margin-bottom: 5px;
        }

        .super-transaction-status {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            background: #fff4d6;
            color: #946200;
            font-size: 13px;
        }

        .super-transaction-info {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px 20px;
            padding: 14px 0;
        }

        .super-transaction-info p {
            margin: 0;
        }

        .super-transaction-detail {
            background: #f8fafc;
            border-radius: 8px;
            padding: 12px;
            margin: 4px 0 16px;
        }

        .super-transaction-detail summary {
            cursor: pointer;
            font-weight: 600;
        }

        .super-transaction-detail-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 9px 0;
            border-bottom: 1px solid #e8edf2;
        }

        .super-transaction-detail-row:last-child {
            border-bottom: 0;
        }

        .super-transaction-form {
            display: flex;
            align-items: end;
            flex-wrap: wrap;
            gap: 10px;
        }

        .super-transaction-form label {
            display: block;
            width: 100%;
            font-weight: 600;
        }

        .super-transaction-form select {
            min-width: 230px;
            padding: 11px 12px;
            border: 1px solid #d8dde5;
            border-radius: 9px;
            background: #fff;
        }

        .super-transaction-form button {
            border: 0;
            border-radius: 9px;
            padding: 11px 18px;
            background: #3159c9;
            color: #fff;
            cursor: pointer;
        }

        .super-transaction-empty {
            padding: 28px;
            text-align: center;
            color: #737b89;
            background: #fff;
            border: 1px dashed #d5dbe3;
            border-radius: 12px;
        }

        .super-transaction-error {
            padding: 14px;
            color: #a12626;
            background: #fff0f0;
            border-radius: 9px;
        }

        @media(max-width:650px) {
            .super-transaction-info {
                grid-template-columns: 1fr;
            }

            .super-transaction-card-head {
                flex-direction: column;
            }

            .super-transaction-form select {
                width: 100%;
            }
        }
    </style>
    <link rel="stylesheet" href="asset/css/theme.css?v=<?= filemtime(__DIR__ . '/asset/css/theme.css') ?>">
</head>

<body>

    <!-- NAVBAR KHUSUS SUPER ADMIN -->
    <header class="super-navbar">

        <!-- FOTO PROFIL + DROPDOWN -->
        <div class="super-profile-area">
            <div class="super-profile-dropdown">
                <details class="profile-dropdown">
                    <summary class="profile-trigger">
                        <img src="<?= htmlspecialchars($_SESSION['gambar'] ?? 'asset/gambar/bahan/profile.png') ?>"
                            alt="Foto Profil" id="superProfile">
                    </summary>

                    <div class="profile-dropdown-menu">

                        <a href="pages/profile.php">
                            <i class="ph ph-user-circle"></i>
                            <span>Profil Saya</span>
                        </a>

                        <a href="logout.php" class="logout-link">
                            <i class="ph ph-sign-out"></i>
                            <span>Logout</span>
                        </a>

                    </div>
                </details>
            </div>

            <span class="super-greeting">
                Halo,
                <?= htmlspecialchars($_SESSION['nama'] ?? $_SESSION['fullname'] ?? 'Super Admin', ENT_QUOTES, 'UTF-8') ?>!
            </span>
        </div>

        <!-- TOMBOL MENU -->
        <button type="button" class="super-sidebar-toggle" id="superMenuToggle" aria-label="Buka menu fitur"
            aria-controls="superMenu" aria-expanded="false">
            <i class="ph ph-list"></i>
        </button>

    </header>

    <!-- SIDEBAR FITUR SUPER ADMIN -->
    <aside class="super-sidebar" id="superMenu" aria-label="Navigasi fitur Super Admin" aria-hidden="true" inert>
        <div class="super-sidebar-header">
            <div class="super-sidebar-store">
                <i class="ph ph-storefront" aria-hidden="true"></i>
                <span>Buana Supply</span>
            </div>
            <button type="button" class="super-sidebar-close" id="superSidebarClose" aria-label="Tutup sidebar">
                <i class="ph ph-x" aria-hidden="true"></i>
            </button>
        </div>

        <!-- Menu fitur dan tujuan masing-masing tetap dipertahankan. -->
        <nav class="super-sidebar-menu" aria-label="Fitur Super Admin">
            <button type="button" class="super-sidebar-item" data-target="dashboard"><i
                    class="ph ph-house"></i><span>Dashboard</span></button>
            <button type="button" class="super-sidebar-item active" data-target="barang">
                <i class="ph ph-package"></i>
                <span>CRUD Barang</span>
            </button>

            <button type="button" class="super-sidebar-item" data-target="pengguna">
                <i class="ph ph-users"></i>
                <span>Kelola Role/Pengguna</span>
            </button>

            <button type="button" class="super-sidebar-item" data-target="laporan">
                <i class="ph ph-chart-bar"></i>
                <span>Laporan Penjualan</span>
            </button>
            <button type="button" class="super-sidebar-item" data-target="transaksi">
                <i class="ph ph-receipt"></i>
                <span>Kelola Transaksi</span>
            </button>
        </nav>

        <div class="super-sidebar-footer">
            <h4>About Us</h4>
            <p>Universitas Buana Perjuangan Karawang, Jalan Ronggo Waluyo Sirnabaya, Jl. HS.Ronggo Waluyo No.184, Puseurjaya, Karawang</p>
            <p>085775850769</p>
            <p>buanasupplaymail@gmail.com</p>
        </div>
    </aside>
    <div class="super-sidebar-overlay" id="superSidebarOverlay" aria-hidden="true"></div>


    <!-- ==================================
         DASHBOARD
    ================================== -->

    <main class="dashboard">

        <div class="dashboard-header">
            <div>
                <h1>Dashboard Super Admin</h1>
                <p>Kelola produk E-commerce ATK</p>
            </div>
        </div>

        <section class="super-dashboard-welcome" id="superDashboardWelcome">
            <h2>Selamat datang di Dashboard Super Admin</h2>
            <p>Pilih salah satu kartu fitur di bawah atau gunakan menu sidebar untuk mengelola E-commerce ATK.</p>
        </section>

        <!-- KARTU NAVIGASI FITUR: KLIK UNTUK MENGGANTI KONTEN DI AREA YANG SAMA -->
        <nav class="super-feature-nav" aria-label="Pilih fitur Super Admin">
            <button type="button" class="super-feature-tab active" data-target="barang" aria-selected="true">
                <i class="ph ph-package"></i><span>CRUD Barang</span>
            </button>
            <button type="button" class="super-feature-tab" data-target="pengguna" aria-selected="false">
                <i class="ph ph-users"></i><span>Kelola Role/Pengguna</span>
            </button>
            <button type="button" class="super-feature-tab" data-target="laporan" aria-selected="false">
                <i class="ph ph-chart-bar"></i><span>Laporan Penjualan</span>
            </button>
            <button type="button" class="super-feature-tab" data-target="transaksi" aria-selected="false">
                <i class="ph ph-receipt"></i><span>Kelola Transaksi</span>
            </button>
        </nav>

        <!-- AREA KONTEN TETAP: HANYA ISINYA YANG BERGANTI, BUKAN MODAL OVERLAY -->
        <div class="super-feature-content" id="superFeatureContent">


            <!-- PANEL CRUD BARANG -->
            <section class="super-feature-panel active" id="panel-barang" data-panel="barang">

                <!-- ==========================================
                    BAGIAN 1: KELOLA KATEGORI
                ========================================== -->
                <section class="super-category-section">

                    <div class="super-category-heading">
                        <div>
                            <h2>Kelola Kategori</h2>
                            <p>Tambah, nonaktifkan, dan aktifkan kembali kategori produk.</p>
                        </div>
                    </div>

                    <!-- FORM TAMBAH KATEGORI -->
                    <form method="POST" action="dashboardSuper.php" class="super-category-form">

                        <div class="super-category-field">
                            <label for="superNamaKategori">Nama Kategori</label>
                            <input type="text" id="superNamaKategori" name="nama_kategori" maxlength="100"
                                placeholder="Contoh: Perlengkapan Komputer" required>
                        </div>

                        <div class="super-category-field">
                            <label for="superDeskripsiKategori">Deskripsi</label>
                            <textarea id="superDeskripsiKategori" name="deskripsi_kategori"
                                placeholder="Deskripsi kategori (opsional)"></textarea>
                        </div>

                        <button type="submit" name="tambah_kategori" class="super-category-add">
                            <i class="ph ph-plus"></i>
                            Tambah Kategori
                        </button>

                    </form>

                    <!-- TABEL KATEGORI -->
                    <div class="super-category-table-wrap">
                        <table class="super-category-table">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Nama Kategori</th>
                                    <th>Deskripsi</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if ($dataKategoriKelola && $dataKategoriKelola->num_rows > 0): ?>

                                    <?php $noKategori = 1; ?>

                                    <?php while ($kategoriItem = $dataKategoriKelola->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= $noKategori++ ?></td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $kategoriItem['nama_kategori'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $kategoriItem['deskripsi'] ?? '-',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?: '-' ?>
                                            </td>

                                            <td>
                                                <span
                                                    class="super-category-status <?= $kategoriItem['status'] === 'aktif' ? 'active' : 'inactive' ?>">
                                                    <?= ucfirst($kategoriItem['status']) ?>
                                                </span>
                                            </td>

                                            <td>
                                                <form method="POST" action="dashboardSuper.php"
                                                    onsubmit="return confirm('Yakin ingin <?= $kategoriItem['status'] === 'aktif' ? 'menonaktifkan' : 'mengaktifkan kembali' ?> kategori ini?');">
                                                    <input type="hidden" name="id_kategori"
                                                        value="<?= (int) $kategoriItem['id_kategori'] ?>">

                                                    <input type="hidden" name="status_baru"
                                                        value="<?= $kategoriItem['status'] === 'aktif' ? 'nonaktif' : 'aktif' ?>">

                                                    <button type="submit" name="ubah_status_kategori"
                                                        class="super-category-action <?= $kategoriItem['status'] === 'aktif' ? 'deactivate' : 'activate' ?>">
                                                        <?= $kategoriItem['status'] === 'aktif'
                                                            ? 'Nonaktifkan'
                                                            : 'Aktifkan' ?>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>

                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="super-category-empty">
                                            Belum ada kategori.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                </section>


                <!-- ==========================================
                    BAGIAN 2: DAFTAR BARANG
                ========================================== -->
                <section class="produk-section">

                    <!-- HEADER PRODUK -->
                    <div class="produk-toolbar">
                        <div>
                            <h2>Daftar Barang</h2>
                            <p>Kelola data produk yang tersedia di toko.</p>
                        </div>
                    </div>

                    <!-- PENCARIAN DAN SATU TOMBOL TAMBAH BARANG -->
                    <div class="produk-actions">

                        <label class="search-produk" for="searchProduk">
                            <i class="ph ph-magnifying-glass"></i>
                            <input type="search" id="searchProduk" placeholder="Cari nama barang..." autocomplete="off">
                        </label>

                        <button type="button" class="btn-add" onclick="switchModalContent('produk')">
                            <i class="ph ph-plus"></i>
                            Tambah Barang
                        </button>

                    </div>

                    <!-- TABEL PRODUK -->
                    <div class="table-container">
                        <table class="table-produk" id="tableProduk">

                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Gambar</th>
                                    <th>Nama Barang</th>
                                    <th>Stok</th>
                                    <th>Harga</th>
                                    <th>Kategori</th>
                                    <th>Deskripsi</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody id="bodyProduk">

                                <?php if ($dataProduk && $dataProduk->num_rows > 0): ?>

                                    <?php while ($row = $dataProduk->fetch_assoc()): ?>
                                        <tr class="baris-produk">

                                            <td><?= (int) $row['id_barang'] ?></td>

                                            <td>
                                                <img src="asset/gambar/produk/<?= rawurlencode($row['gambar'] ?? '') ?>"
                                                    alt="Produk" class="gambar-produk">
                                            </td>

                                            <td class="nama-produk">
                                                <?= htmlspecialchars($row['barang'] ?? '') ?>
                                            </td>

                                            <td><?= (int) $row['jumlah'] ?></td>

                                            <td>
                                                Rp <?= number_format((float) $row['harga'], 0, ',', '.') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($row['nama_kategori'] ?? '-') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($row['deskripsi'] ?? '-') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($row['status'] ?? '') ?>
                                            </td>

                                            <td>
                                                <button type="button" class="btn-edit" onclick="bukaEditBarang(this)"
                                                    data-id="<?= (int) $row['id_barang'] ?>"
                                                    data-nama="<?= htmlspecialchars($row['barang'] ?? '', ENT_QUOTES) ?>"
                                                    data-stok="<?= (int) $row['jumlah'] ?>"
                                                    data-harga="<?= (float) $row['harga'] ?>"
                                                    data-kategori="<?= (int) ($row['id_kategori'] ?? 0) ?>"
                                                    data-nama-kategori="<?= htmlspecialchars($row['nama_kategori'] ?? '-', ENT_QUOTES, 'UTF-8') ?>"
                                                    data-deskripsi="<?= htmlspecialchars($row['deskripsi'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                    data-gambar="<?= htmlspecialchars(basename((string) ($row['gambar'] ?? '')), ENT_QUOTES, 'UTF-8') ?>">
                                                    Edit
                                                </button>

                                                <?php if ($row['status'] === 'aktif'): ?>
                                                    <form method="POST" class="form-aksi">
                                                        <input type="hidden" name="id_barang"
                                                            value="<?= (int) $row['id_barang'] ?>">

                                                        <button type="submit" name="nonaktifkan_barang" class="btn-nonaktif"
                                                            onclick="return confirm('Nonaktifkan produk ini?')">
                                                            Nonaktifkan
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <form method="POST" class="form-aksi">
                                                        <input type="hidden" name="id_barang"
                                                            value="<?= (int) $row['id_barang'] ?>">

                                                        <button type="submit" name="aktifkan_barang" class="btn-aktif"
                                                            onclick="return confirm('Aktifkan kembali produk ini?')">
                                                            Aktifkan
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>

                                        </tr>
                                    <?php endwhile; ?>

                                <?php else: ?>
                                    <tr>
                                        <td colspan="9" style="text-align:center; padding:25px;">
                                            Belum ada produk.
                                        </td>
                                    </tr>
                                <?php endif; ?>

                            </tbody>
                        </table>
                    </div>

                </section>

            </section>


            <!-- PANEL KELOLA ROLE/PENGGUNA -->
            <section class="super-feature-panel" id="panel-pengguna" data-panel="pengguna" hidden>

                <!-- HEADER -->
                <section class="super-content-card">
                    <div>
                        <h2>Kelola Role/Pengguna</h2>
                        <p>Kelola akun pengguna dan hak akses aplikasi.</p>
                    </div>

                    <button type="button" class="btn-add" onclick="switchModalContent('user')">
                        <i class="ph ph-user-plus"></i>
                        Tambah Pengguna
                    </button>
                </section>


                <!-- DAFTAR PENGGUNA -->
                <section class="produk-section">


                    <div class="produk-toolbar">
                        <div>
                            <h2>Daftar Pengguna</h2>
                            <p>Daftar seluruh akun pengguna berdasarkan role.</p>
                        </div>

                        <div class="produk-actions">
                            <label class="search-produk" for="searchPengguna">
                                <i class="ph ph-magnifying-glass"></i>
                                <input type="search" id="searchPengguna"
                                    placeholder="Cari nama, email, username, atau role..." autocomplete="off">
                            </label>
                        </div>
                    </div>


                    <div class="table-container">

                        <table class="table-produk">

                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Pengguna</th>
                                    <th>Email</th>
                                    <th>Username</th>
                                    <th>Role</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if ($dataPengguna && $dataPengguna->num_rows > 0): ?>

                                    <?php $no = 1; ?>

                                    <?php while ($user = $dataPengguna->fetch_assoc()): ?>

                                        <?php
                                        $isAkunSendiri =
                                            (int) $user['id_user'] === (int) ($_SESSION['user_id'] ?? 0);

                                        $isSuperAdmin =
                                            strtolower($user['role_name']) === 'super admin';
                                        ?>

                                        <tr class="baris-pengguna">
                                            <td><?= $no++ ?></td>

                                            <td>
                                                <?= htmlspecialchars($user['fullname']) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($user['email']) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($user['username']) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($user['role_name']) ?>
                                            </td>

                                            <td>
                                                <?php if (!$isAkunSendiri && !$isSuperAdmin): ?>

                                                    <div class="aksi-pengguna">

                                                        <!-- GANTI ROLE -->
                                                        <form method="POST" class="form-ganti-role">

                                                            <input type="hidden" name="id_user"
                                                                value="<?= (int) $user['id_user'] ?>">

                                                            <select name="id_role_baru" required>
                                                                <?php foreach ($daftarRole as $role): ?>

                                                                    <?php if (strtolower($role['role_name']) !== 'super admin'): ?>

                                                                        <option value="<?= (int) $role['id_role'] ?>" <?= (int) $role['id_role'] === (int) $user['id_role'] ? 'selected' : '' ?>>
                                                                            <?= htmlspecialchars($role['role_name']) ?>

                                                                        </option>

                                                                    <?php endif; ?>

                                                                <?php endforeach; ?>
                                                            </select>

                                                            <button type="submit" name="ganti_role" class="btn-role">
                                                                Simpan
                                                            </button>

                                                        </form>


                                                        <!-- HAPUS PENGGUNA -->
                                                        <form method="POST" onsubmit="return konfirmasiHapusPengguna(event)"
                                                            data-fullname="<?= htmlspecialchars($user['fullname'], ENT_QUOTES, 'UTF-8') ?>"
                                                            data-username="<?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') ?>"
                                                            data-email="<?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?>">

                                                            <input type="hidden" name="id_user"
                                                                value="<?= (int) $user['id_user'] ?>">
                                                            <input type="hidden" name="csrf_token"
                                                                value="<?= htmlspecialchars($_SESSION['csrf_hapus_pengguna'], ENT_QUOTES, 'UTF-8') ?>">

                                                            <button type="submit" name="hapus_pengguna" class="btn-hapus-user">
                                                                <i class="ph ph-trash"></i>
                                                                Hapus
                                                            </button>

                                                        </form>

                                                    </div>

                                                <?php elseif ($isAkunSendiri): ?>

                                                    <span class="label-akun-sendiri">Akun Anda</span>

                                                <?php else: ?>

                                                    <span class="label-akun-sendiri">Dilindungi</span>

                                                <?php endif; ?>
                                            </td>
                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="6" class="empty-data">
                                            Belum ada pengguna terdaftar.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>
                        </table>

                    </div>
                </section>


                <!-- DAFTAR ROLE -->
                <section class="produk-section">

                    <div class="produk-toolbar">
                        <div>
                            <h2>Manajemen Role</h2>
                            <p>Hapus role untuk memindahkan seluruh penggunanya ke User.</p>
                        </div>
                    </div>

                    <div class="table-container">

                        <table class="table-produk" id="tablePengguna">

                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Role</th>
                                    <th>Jumlah Pengguna</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (!empty($daftarRole)): ?>

                                    <?php $noRole = 1; ?>

                                    <?php foreach ($daftarRole as $role): ?>

                                        <?php
                                        $roleDilindungi = in_array(
                                            strtolower($role['role_name']),
                                            ['user', 'super admin'],
                                            true
                                        );
                                        ?>

                                        <tr>
                                            <td><?= $noRole++ ?></td>

                                            <td>
                                                <?= htmlspecialchars($role['role_name']) ?>
                                            </td>

                                            <td>
                                                <?= (int) $role['jumlah_pengguna'] ?> pengguna
                                            </td>

                                            <td>

                                                <?php if (!$roleDilindungi): ?>

                                                    <form method="POST"
                                                        onsubmit="return konfirmasiHapusRole(event, <?= htmlspecialchars(json_encode($role['role_name']), ENT_QUOTES) ?>)">

                                                        <input type="hidden" name="id_role" value="<?= (int) $role['id_role'] ?>">

                                                        <button type="submit" name="hapus_role" class="btn-hapus-user">
                                                            <i class="ph ph-trash"></i>
                                                            Hapus Role
                                                        </button>

                                                    </form>

                                                <?php else: ?>

                                                    <span class="label-akun-sendiri">Dilindungi</span>

                                                <?php endif; ?>

                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="4">Belum ada data role.</td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>
                        </table>

                    </div>
                </section>

            </section>


            <!-- PANEL LAPORAN PENJUALAN -->
            <section class="super-feature-panel" id="panel-laporan" data-panel="laporan" hidden>

                <?php include __DIR__ . '/features/laporan.php'; ?>

            </section>

            <!-- PANEL KELOLA TRANSAKSI: TETAP DI DASHBOARD SUPER ADMIN -->
            <section class="super-feature-panel" id="panel-transaksi" data-panel="transaksi" hidden>
                <div class="super-transaction-wrap">
                    <section class="super-transaction-stat">
                        <article class="super-transaction-stat-card">
                            <span>Perlu Dikirim</span>
                            <h3><?= (int) $jumlahPesananMenunggu ?></h3>
                            <p class="super-transaction-muted">Pembayaran berhasil dan menunggu pengiriman</p>
                        </article>
                        <article class="super-transaction-stat-card">
                            <span>Total Transaksi</span>
                            <h3><?= (int) $ringkasPesanan ?></h3>
                            <p class="super-transaction-muted">Seluruh pesanan pelanggan</p>
                        </article>
                    </section>

                    <section class="produk-section">
                        <div class="super-transaction-list-head">
                            <div>
                                <h2>Daftar Pesanan</h2>
                                <p class="super-transaction-muted">Kelola pesanan dan pantau status pembayaran
                                    pelanggan.</p>
                            </div>
                            <span
                                class="super-transaction-muted"><?= $dataPesananSuper ? (int) $dataPesananSuper->num_rows : 0 ?>
                                Transaksi</span>
                        </div>

                        <?php if ($errorTransaksi !== ''): ?>
                            <div class="super-transaction-error"><?= htmlspecialchars($errorTransaksi) ?></div>
                        <?php elseif ($dataPesananSuper && $dataPesananSuper->num_rows > 0): ?>
                            <?php while ($pesananSuper = $dataPesananSuper->fetch_assoc()): ?>
                                <article class="super-transaction-card">
                                    <div class="super-transaction-card-head">
                                        <div>
                                            <strong><?= htmlspecialchars($pesananSuper['kode_pesanan'] ?? '-') ?></strong>
                                            <small
                                                class="super-transaction-muted"><?= htmlspecialchars($pesananSuper['tanggal_pesanan'] ?? '-') ?></small>
                                        </div>
                                        <span
                                            class="super-transaction-status"><?= htmlspecialchars(labelStatusTransaksi($pesananSuper['status_pesanan'] ?? '-')) ?></span>
                                    </div>

                                    <div class="super-transaction-info">
                                        <p>ID Pengguna: <strong><?= $pesananSuper['id_pengguna'] !== null ? (int) $pesananSuper['id_pengguna'] : 'Akun dihapus' ?></strong></p>
                                        <p>Total:
                                            <strong><?= formatRupiahTransaksi($pesananSuper['total_harga'] ?? 0) ?></strong>
                                        </p>
                                        <p>Metode pembayaran:
                                            <strong><?= htmlspecialchars($pesananSuper['metode_pembayaran'] ?? '-') ?></strong>
                                        </p>
                                        <p>Status pembayaran:
                                            <strong><?= htmlspecialchars(labelStatusTransaksi($pesananSuper['status_pembayaran'] ?? 'belum_ada')) ?></strong>
                                        </p>
                                        <?php if (!empty($pesananSuper['nama_pengirim'])): ?>
                                            <p>Nama pengirim:
                                                <strong><?= htmlspecialchars($pesananSuper['nama_pengirim']) ?></strong>
                                            </p>
                                        <?php endif; ?>
                                        <?php if (!empty($pesananSuper['bank_pengirim'])): ?>
                                            <p>Bank pengirim:
                                                <strong><?= htmlspecialchars($pesananSuper['bank_pengirim']) ?></strong>
                                            </p>
                                        <?php endif; ?>
                                    </div>

                                    <details class="super-transaction-detail">
                                        <summary>Lihat Detail Barang</summary>
                                        <?php
                                        $stmtDetailSuper = $db->prepare("SELECT nama_barang, harga, jumlah, subtotal FROM detail_pesanan WHERE id_pesanan = ?");
                                        $detailSuper = false;
                                        if ($stmtDetailSuper) {
                                            $idDetailSuper = (int) $pesananSuper['id_pesanan'];
                                            $stmtDetailSuper->bind_param("i", $idDetailSuper);
                                            $stmtDetailSuper->execute();
                                            $detailSuper = $stmtDetailSuper->get_result();
                                        }
                                        ?>
                                        <?php if ($detailSuper && $detailSuper->num_rows > 0): ?>
                                            <?php while ($barangSuper = $detailSuper->fetch_assoc()): ?>
                                                <div class="super-transaction-detail-row">
                                                    <span><?= htmlspecialchars($barangSuper['nama_barang']) ?> ×
                                                        <?= (int) $barangSuper['jumlah'] ?></span>
                                                    <strong><?= formatRupiahTransaksi($barangSuper['subtotal']) ?></strong>
                                                </div>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <p class="super-transaction-muted">Detail barang tidak ditemukan.</p>
                                        <?php endif; ?>
                                        <?php if ($stmtDetailSuper)
                                            $stmtDetailSuper->close(); ?>
                                    </details>

                                    <?php
                                    $statusTransisiSuper = [
                                        'diproses' => 'dikirim',
                                        'dikirim' => 'selesai'
                                    ][$pesananSuper['status_pesanan'] ?? ''] ?? null;
                                    ?>
                                    <?php if ($statusTransisiSuper !== null): ?>
                                    <form method="POST" action="dashboardSuper.php?fitur=transaksi#panel-transaksi"
                                        class="super-transaction-form">
                                        <input type="hidden" name="id_pesanan" value="<?= (int) $pesananSuper['id_pesanan'] ?>">
                                        <input type="hidden" name="status_pesanan" value="<?= htmlspecialchars($statusTransisiSuper) ?>">
                                        <button type="submit" name="ubah_status">Tandai <?= htmlspecialchars(labelStatusTransaksi($statusTransisiSuper)) ?></button>
                                    </form>
                                    <?php endif; ?>
                                </article>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="super-transaction-empty">Belum ada pesanan dari pelanggan.</div>
                        <?php endif; ?>
                    </section>
                </div>
            </section>


        </div><!-- /super-feature-content -->

        <!-- ==================================
         MODAL BERSAMA PRODUK DAN USER
    ================================== -->

        <div class="modal" id="modalForm">

            <div class="modal-content">

                <button type="button" class="close-modal" onclick="closeModal('modalForm')">

                    &times;

                </button>


                <!-- KONTEN ADD PRODUK -->

                <div id="kontenAddProduk">
                    <?php include "features/addProduk.php"; ?>
                </div>


                <!-- KONTEN ADD USER -->

                <div id="kontenAddUser" style="display: none;">
                    <?php include "features/addUser.php"; ?>
                </div>

            </div>

        </div>

        <footer>
            &copy; <?= date('Y') ?> E-commerce ATK. All rights reserved.
        </footer>

        <!-- JAVASCRIPT -->

        <script src="https://unpkg.com/@phosphor-icons/web"></script>

        <script src="node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>

        <script src="asset/js/dashboardSuper.js"></script>

        <script src="asset/js/navbar.js"></script>

        <script>
            // ==========================================
            // KONFIRMASI HAPUS PENGGUNA
            // ==========================================

            function konfirmasiHapusPengguna(event) {
                event.preventDefault();

                const form = event.currentTarget;
                const nama = form.dataset.fullname || '-';
                const username = form.dataset.username || '-';
                const email = form.dataset.email || '-';

                Swal.fire({
                    title: 'Hapus akun secara permanen?',
                    text: `Nama: ${nama}\nUsername: ${username}\nEmail: ${email}\n\nAkun akan dinonaktifkan, data pribadi dan foto profil dibersihkan. Riwayat pesanan, pembayaran, dan laporan keuangan tetap disimpan.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, Hapus Permanen',
                    cancelButtonText: 'Batal',
                    customClass: { htmlContainer: 'swal-delete-user-confirmation' }
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });

                return false;
            }


            // ==========================================
            // KONFIRMASI HAPUS ROLE
            // ==========================================

            function konfirmasiHapusRole(event, namaRole) {
                event.preventDefault();

                const form = event.currentTarget;

                Swal.fire({
                    title: 'Hapus role ' + namaRole + '?',
                    text: 'Semua pengguna dengan role ini akan otomatis dipindahkan ke User.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, hapus role',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });

                return false;
            }
        </script>

        <!-- TOAST -->
        <?php if ($toastMessage !== null): ?>
            <script>
                Swal.fire({
                    toast: true,
                    position: 'top',
                    icon: <?= json_encode($toastMessage['icon']) ?>,
                    title: <?= json_encode($toastMessage['title']) ?>,
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            </script>
        <?php endif; ?>

</body>

</html>

<?php ob_end_flush(); ?>
