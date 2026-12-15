<?php
require_once __DIR__ . '/auth.php';
wajibLogin([2]);
?>
<?php
// Koneksi database yang sama dengan Dashboard Super Admin.
require_once __DIR__ . '/connect.php';

// Batas karakter mengikuti definisi kolom database yang sedang dipakai.
$batasNamaProdukAdmin = 255;
$batasDeskripsiProdukAdmin = null;
try {
    $metadataProdukAdmin = $db->query("
        SELECT COLUMN_NAME, CHARACTER_MAXIMUM_LENGTH
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'barang'
          AND COLUMN_NAME IN ('barang', 'deskripsi')
    ");
    if ($metadataProdukAdmin) {
        while ($kolomProdukAdmin = $metadataProdukAdmin->fetch_assoc()) {
            if ($kolomProdukAdmin['COLUMN_NAME'] === 'barang' && $kolomProdukAdmin['CHARACTER_MAXIMUM_LENGTH'] !== null) {
                $batasNamaProdukAdmin = (int) $kolomProdukAdmin['CHARACTER_MAXIMUM_LENGTH'];
            }
            if ($kolomProdukAdmin['COLUMN_NAME'] === 'deskripsi' && $kolomProdukAdmin['CHARACTER_MAXIMUM_LENGTH'] !== null) {
                $batasDeskripsiProdukAdmin = (int) $kolomProdukAdmin['CHARACTER_MAXIMUM_LENGTH'];
            }
        }
        $metadataProdukAdmin->free();
    }
} catch (Throwable $e) {
    // Jika metadata tidak bisa dibaca, validasi nama tetap memakai batas aman.
}

function adminHitungKarakterProduk(string $nilai): int
{
    return function_exists('mb_strlen') ? mb_strlen($nilai, 'UTF-8') : preg_match_all('/./us', $nilai, $abaikan);
}

if (empty($_SESSION['csrf_admin_produk'])) {
    $_SESSION['csrf_admin_produk'] = bin2hex(random_bytes(32));
}
$csrfAdminProduk = $_SESSION['csrf_admin_produk'];

// ==========================================
// PROSES TAMBAH KATEGORI
// ==========================================

if (isset($_POST['tambah_kategori'])) {
    $namaKategori = trim($_POST['nama_kategori'] ?? '');
    $deskripsiKategori = trim($_POST['deskripsi_kategori'] ?? '');

    if ($namaKategori === '' || mb_strlen($namaKategori) > 100) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Nama kategori wajib diisi (maksimal 100 karakter)."
        ];
    } else {
        $cekKategori = null;
        $query = null;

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

                $query = $db->prepare("
                    INSERT INTO kategori (nama_kategori, deskripsi, status)
                    VALUES (?, ?, 'aktif')
                ");

                if (!$query) {
                    throw new RuntimeException('Query kategori gagal diproses.');
                }

                $query->bind_param("ss", $namaKategori, $deskripsiKategori);
                if (!$query->execute()) {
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

            if ($query instanceof mysqli_stmt) {
                $query->close();
            }
        }
    }

    header("Location: dashboardAdmin.php");
    exit;
}


// ==========================================
// PROSES NONAKTIFKAN / AKTIFKAN KATEGORI
// ==========================================

if (isset($_POST['ubah_status_kategori'])) {
    $idKategori = (int) ($_POST['id_kategori'] ?? 0);
    $statusBaru = $_POST['status_baru'] ?? '';

    if ($idKategori <= 0 || !in_array($statusBaru, ['aktif', 'nonaktif'], true)) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Permintaan kategori tidak valid!"
        ];
    } else {
        $query = $db->prepare("
            UPDATE kategori
            SET status = ?
            WHERE id_kategori = ?
        ");

        if ($query) {
            $query->bind_param("si", $statusBaru, $idKategori);

            if ($query->execute() && $query->affected_rows >= 0) {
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

            $query->close();
        }
    }

    header("Location: dashboardAdmin.php");
    exit;
}
// ==========================================
// PROSES TAMBAH PRODUK - ADMIN
// ==========================================

if (isset($_POST['tambah'])) {

    $nama = trim($_POST['nama_barang'] ?? '');
    $stok = (int) ($_POST['stok_barang'] ?? 0);
    $harga = (float) ($_POST['harga_barang'] ?? 0);
    $kategori = (int) ($_POST['kategori'] ?? 0);
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    $gambar = $_FILES['gambar'] ?? null;
    $folder = __DIR__ . "/asset/gambar/produk/";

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
        adminHitungKarakterProduk($nama) > $batasNamaProdukAdmin ||
        ($batasDeskripsiProdukAdmin !== null && adminHitungKarakterProduk($deskripsi) > $batasDeskripsiProdukAdmin)
    ) {
        $kolomTerlaluPanjang = adminHitungKarakterProduk($nama) > $batasNamaProdukAdmin ? 'Nama barang' : 'Deskripsi';
        $batasKolom = $kolomTerlaluPanjang === 'Nama barang' ? $batasNamaProdukAdmin : $batasDeskripsiProdukAdmin;
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => $kolomTerlaluPanjang . " melebihi batas maksimal " . $batasKolom . " karakter!"
        ];

    } else {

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

                if (!is_dir($folder)) {
                    mkdir($folder, 0775, true);
                }

                $namaGambar = uniqid('produk_', true) . '.' . $ekstensi;

                if (
                    move_uploaded_file(
                        $gambar['tmp_name'],
                        $folder . $namaGambar
                    )
                ) {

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

    header("Location: dashboardAdmin.php");
    exit;
}

// ==========================================
// PROSES EDIT PRODUK - ADMIN
// ==========================================

if (isset($_POST['edit_produk'])) {
    $idBarang = filter_var($_POST['edit_id_barang'] ?? null, FILTER_VALIDATE_INT);
    $nama = trim(is_string($_POST['edit_barang'] ?? null) ? $_POST['edit_barang'] : '');
    $stok = filter_var($_POST['edit_jumlah'] ?? null, FILTER_VALIDATE_INT);
    $harga = filter_var($_POST['edit_harga'] ?? null, FILTER_VALIDATE_FLOAT);
    $kategori = filter_var($_POST['edit_id_kategori'] ?? null, FILTER_VALIDATE_INT);
    $deskripsi = trim(is_string($_POST['edit_deskripsi'] ?? null) ? $_POST['edit_deskripsi'] : '');
    $token = (string) ($_POST['csrf_token'] ?? '');
    $gambarFile = $_FILES['edit_gambar'] ?? null;
    $folder = __DIR__ . "/asset/gambar/produk/";
    $gambarBaru = null;
    $pesanGagal = "Produk gagal diperbarui!";
    $cekProduk = null;
    $cekKategori = null;
    $stmt = null;

    if (!hash_equals((string) ($_SESSION['csrf_admin_produk'] ?? ''), $token)) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Token keamanan tidak valid!"
        ];
    } elseif (
        $idBarang === false || $idBarang <= 0 ||
        $nama === '' ||
        adminHitungKarakterProduk($nama) > $batasNamaProdukAdmin ||
        ($batasDeskripsiProdukAdmin !== null && adminHitungKarakterProduk($deskripsi) > $batasDeskripsiProdukAdmin) ||
        $stok === false || $stok < 0 ||
        $harga === false || $harga < 0 ||
        $kategori === false || $kategori <= 0
    ) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Periksa kembali data produk."
        ];
    } else {
        try {
            $cekProduk = $db->prepare("SELECT id_kategori FROM barang WHERE id_barang = ? LIMIT 1");
            if (!$cekProduk) {
                throw new RuntimeException('Produk gagal diperiksa.');
            }
            $cekProduk->bind_param("i", $idBarang);
            if (!$cekProduk->execute()) {
                throw new RuntimeException('Produk gagal diperiksa.');
            }
            $produkSaatIni = $cekProduk->get_result()->fetch_assoc();
            $cekProduk->close();
            $cekProduk = null;

            if (!$produkSaatIni) {
                $pesanGagal = "Produk tidak ditemukan!";
                throw new RuntimeException($pesanGagal);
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
                    $pesanGagal = "Kategori tidak ditemukan atau tidak aktif!";
                    throw new RuntimeException($pesanGagal);
                }
                $cekKategori->close();
                $cekKategori = null;
            }

            if ($gambarFile && $gambarFile['error'] !== UPLOAD_ERR_NO_FILE) {
                $ekstensi = strtolower(pathinfo($gambarFile['name'] ?? '', PATHINFO_EXTENSION));
                $ekstensiDiizinkan = ['jpg', 'jpeg', 'png', 'webp'];
                $infoGambar = $gambarFile['error'] === UPLOAD_ERR_OK
                    ? @getimagesize($gambarFile['tmp_name'])
                    : false;

                if (
                    $gambarFile['error'] !== UPLOAD_ERR_OK ||
                    !in_array($ekstensi, $ekstensiDiizinkan, true) ||
                    $gambarFile['size'] > 2 * 1024 * 1024 ||
                    $infoGambar === false
                ) {
                    $pesanGagal = "Format gambar tidak valid atau ukuran melebihi 2 MB.";
                    throw new RuntimeException($pesanGagal);
                }

                if (!is_dir($folder) && !mkdir($folder, 0775, true) && !is_dir($folder)) {
                    $pesanGagal = "Folder gambar produk tidak dapat disiapkan.";
                    throw new RuntimeException($pesanGagal);
                }

                $gambarBaru = uniqid('produk_', true) . '.' . $ekstensi;
                if (!move_uploaded_file($gambarFile['tmp_name'], $folder . $gambarBaru)) {
                    $gambarBaru = null;
                    $pesanGagal = "Upload gambar gagal!";
                    throw new RuntimeException($pesanGagal);
                }
            }

            if ($gambarBaru !== null) {
                $stmt = $db->prepare("UPDATE barang SET barang = ?, jumlah = ?, harga = ?, id_kategori = ?, deskripsi = ?, gambar = ? WHERE id_barang = ?");
                if (!$stmt) {
                    throw new RuntimeException('Produk gagal diperbarui.');
                }
                $stmt->bind_param("sidissi", $nama, $stok, $harga, $kategori, $deskripsi, $gambarBaru, $idBarang);
            } else {
                $stmt = $db->prepare("UPDATE barang SET barang = ?, jumlah = ?, harga = ?, id_kategori = ?, deskripsi = ? WHERE id_barang = ?");
                if (!$stmt) {
                    throw new RuntimeException('Produk gagal diperbarui.');
                }
                $stmt->bind_param("sidisi", $nama, $stok, $harga, $kategori, $deskripsi, $idBarang);
            }

            if (!$stmt->execute()) {
                throw new RuntimeException('Produk gagal diperbarui.');
            }

            $_SESSION['toast'] = [
                "icon" => "success",
                "title" => "Produk berhasil diperbarui!"
            ];
        } catch (Throwable $e) {
            if ($gambarBaru !== null && is_file($folder . $gambarBaru)) {
                unlink($folder . $gambarBaru);
            }
            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => $pesanGagal
            ];
        } finally {
            if ($cekProduk instanceof mysqli_stmt) {
                $cekProduk->close();
            }
            if ($cekKategori instanceof mysqli_stmt) {
                $cekKategori->close();
            }
            if ($stmt instanceof mysqli_stmt) {
                $stmt->close();
            }
        }
    }

    header("Location: dashboardAdmin.php");
    exit;
}

// ==========================================
// PROSES NONAKTIFKAN / AKTIFKAN PRODUK - ADMIN
// ==========================================

if (isset($_POST['ubah_status_barang'])) {
    $idRoleSaatIni = (int) ($_SESSION['id_role'] ?? 0);
    $token = (string) ($_POST['csrf_token'] ?? '');
    $idBarang = (int) ($_POST['id_barang'] ?? 0);
    $statusBaru = trim((string) ($_POST['status_baru'] ?? ''));

    if (!in_array($idRoleSaatIni, [1, 2], true)) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Akses ditolak!",
            "text" => "Anda tidak memiliki izin untuk mengubah status produk."
        ];
    } elseif (!hash_equals($_SESSION['csrf_admin_produk'], $token)) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Token keamanan tidak valid!",
            "text" => "Silakan muat ulang halaman dan coba lagi."
        ];
    } elseif ($idBarang <= 0 || !in_array($statusBaru, ['aktif', 'nonaktif'], true)) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Data status produk tidak valid!"
        ];
    } else {
        $cekProduk = $db->prepare("
            SELECT id_barang
            FROM barang
            WHERE id_barang = ?
            LIMIT 1
        ");

        if ($cekProduk) {
            $cekProduk->bind_param("i", $idBarang);
            $cekProduk->execute();
            $produkAda = $cekProduk->get_result()->num_rows > 0;
            $cekProduk->close();

            if (!$produkAda) {
                $_SESSION['toast'] = [
                    "icon" => "error",
                    "title" => "Produk tidak ditemukan!"
                ];
            } else {
                $stmtStatus = $db->prepare("
                    UPDATE barang
                    SET status = ?
                    WHERE id_barang = ?
                ");

                if ($stmtStatus) {
                    $stmtStatus->bind_param("si", $statusBaru, $idBarang);

                    if ($stmtStatus->execute()) {
                        $_SESSION['toast'] = [
                            "icon" => "success",
                            "title" => $statusBaru === 'aktif'
                                ? "Produk berhasil diaktifkan!"
                                : "Produk berhasil dinonaktifkan!"
                        ];
                    } else {
                        $_SESSION['toast'] = [
                            "icon" => "error",
                            "title" => "Status produk gagal diperbarui!"
                        ];
                    }

                    $stmtStatus->close();
                } else {
                    $_SESSION['toast'] = [
                        "icon" => "error",
                        "title" => "Query perubahan status gagal diproses!"
                    ];
                }
            }
        } else {
            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => "Gagal memeriksa data produk!"
            ];
        }
    }

    session_write_close();
    header("Location: dashboardAdmin.php");
    exit;
}

// ==========================================
// PROSES HAPUS PRODUK PERMANEN - ADMIN
// ==========================================

if (isset($_POST['hapus_barang'])) {
    $idRoleSaatIni = (int) ($_SESSION['id_role'] ?? 0);
    $token = (string) ($_POST['csrf_token'] ?? '');
    $idBarang = (int) ($_POST['id_barang'] ?? 0);

    if (!in_array($idRoleSaatIni, [1, 2], true)) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Akses ditolak!",
            "text" => "Anda tidak memiliki izin untuk menghapus produk."
        ];
    } elseif (!hash_equals($_SESSION['csrf_admin_produk'], $token)) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Token keamanan tidak valid!",
            "text" => "Silakan muat ulang halaman dan coba lagi."
        ];
    } elseif ($idBarang <= 0) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "ID produk tidak valid!"
        ];
    } else {
        $cekProduk = $db->prepare("
            SELECT id_barang, gambar
            FROM barang
            WHERE id_barang = ?
            LIMIT 1
        ");

        if ($cekProduk) {
            $cekProduk->bind_param("i", $idBarang);
            $cekProduk->execute();
            $produkData = $cekProduk->get_result()->fetch_assoc();
            $cekProduk->close();

            if (!$produkData) {
                $_SESSION['toast'] = [
                    "icon" => "error",
                    "title" => "Produk tidak ditemukan!"
                ];
            } else {
                // Hapus produk dari tabel barang; riwayat transaksi tetap tersimpan
                // melalui snapshot di detail_pesanan (id_barang menjadi NULL via ON DELETE SET NULL).
                try {
                    $hapusProduk = $db->prepare("
                        DELETE FROM barang
                        WHERE id_barang = ?
                    ");

                    if ($hapusProduk) {
                        $hapusProduk->bind_param("i", $idBarang);

                        if ($hapusProduk->execute() && $hapusProduk->affected_rows > 0) {
                            // Hapus file gambar hanya setelah DELETE database berhasil
                            // dan dipastikan tidak digunakan oleh produk lain.
                            $namaGambar = basename(trim((string) ($produkData['gambar'] ?? '')));

                            if ($namaGambar !== '') {
                                $cekGambarLain = $db->prepare("
                                    SELECT COUNT(*) AS total
                                    FROM barang
                                    WHERE gambar = ?
                                ");

                                if ($cekGambarLain) {
                                    $cekGambarLain->bind_param("s", $namaGambar);
                                    $cekGambarLain->execute();
                                    $totalPakai = (int) ($cekGambarLain->get_result()->fetch_assoc()['total'] ?? 0);
                                    $cekGambarLain->close();

                                    if ($totalPakai === 0) {
                                        $pathGambar = __DIR__ . "/asset/gambar/produk/" . $namaGambar;
                                        if (is_file($pathGambar)) {
                                            @unlink($pathGambar);
                                        }
                                    }
                                }
                            }

                            $_SESSION['toast'] = [
                                "icon" => "success",
                                "title" => "Produk berhasil dihapus!",
                                "text" => "Data produk dihapus permanen, sedangkan riwayat transaksi tetap tersimpan."
                            ];
                        } else {
                            $_SESSION['toast'] = [
                                "icon" => "error",
                                "title" => "Produk gagal dihapus!"
                            ];
                        }

                        $hapusProduk->close();
                    } else {
                        $_SESSION['toast'] = [
                            "icon" => "error",
                            "title" => "Query hapus produk gagal diproses!"
                        ];
                    }
                } catch (\Throwable $e) {
                    error_log("Hapus produk error: " . $e->getMessage());
                    $_SESSION['toast'] = [
                        "icon" => "error",
                        "title" => "Produk gagal dihapus!",
                        "text" => ((int) $e->getCode() === 1451)
                            ? "Foreign key detail_pesanan masih memblokir penghapusan. Pastikan relasi id_barang sudah diubah menjadi ON DELETE SET NULL."
                            : "Terjadi kesalahan saat menghapus produk."
                    ];
                }
            }
        } else {
            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => "Gagal memeriksa data produk!"
            ];
        }
    }

    session_write_close();
    header("Location: dashboardAdmin.php");
    exit;
}

// Pesanan berstatus Diproses sudah dibayar dan menunggu pengiriman oleh Admin.
$dataTransaksi = $db->query("
    SELECT COUNT(*) AS total
    FROM pesanan
    WHERE status_pesanan = 'diproses'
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
// Ambil semua kategori untuk pengelolaan Admin.
$dataKategoriKelola = $db->query("
    SELECT id_kategori, nama_kategori, deskripsi, status
    FROM kategori
    ORDER BY nama_kategori ASC
");

if (!$dataKategoriKelola) {
    die('Gagal mengambil daftar kategori: ' .
        htmlspecialchars($db->error, ENT_QUOTES, 'UTF-8'));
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

$toastMessage = $_SESSION['toast'] ?? null;
unset($_SESSION['toast']);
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
    <link rel="stylesheet" href="asset/css/theme.css?v=<?= filemtime(__DIR__ . '/asset/css/theme.css') ?>">
</head>

<body>

<?php
require_once __DIR__ . '/auth.php';
wajibLogin([2]);
?>
<?php
// Koneksi database yang sama dengan Dashboard Super Admin.
require_once __DIR__ . '/connect.php';

if (empty($_SESSION['csrf_admin_produk'])) {
    $_SESSION['csrf_admin_produk'] = bin2hex(random_bytes(32));
}
$csrfAdminProduk = $_SESSION['csrf_admin_produk'];

// ==========================================
// PROSES TAMBAH KATEGORI
// ==========================================

if (isset($_POST['tambah_kategori'])) {
    $namaKategori = trim($_POST['nama_kategori'] ?? '');
    $deskripsiKategori = trim($_POST['deskripsi_kategori'] ?? '');

    if ($namaKategori === '' || mb_strlen($namaKategori) > 100) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Nama kategori wajib diisi (maksimal 100 karakter)."
        ];
    } else {
        $cekKategori = null;
        $query = null;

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

                $query = $db->prepare("
                    INSERT INTO kategori (nama_kategori, deskripsi, status)
                    VALUES (?, ?, 'aktif')
                ");

                if (!$query) {
                    throw new RuntimeException('Query kategori gagal diproses.');
                }

                $query->bind_param("ss", $namaKategori, $deskripsiKategori);
                if (!$query->execute()) {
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

            if ($query instanceof mysqli_stmt) {
                $query->close();
            }
        }
    }

    header("Location: dashboardAdmin.php");
    exit;
}


// ==========================================
// PROSES NONAKTIFKAN / AKTIFKAN KATEGORI
// ==========================================

if (isset($_POST['ubah_status_kategori'])) {
    $idKategori = (int) ($_POST['id_kategori'] ?? 0);
    $statusBaru = $_POST['status_baru'] ?? '';

    if ($idKategori <= 0 || !in_array($statusBaru, ['aktif', 'nonaktif'], true)) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Permintaan kategori tidak valid!"
        ];
    } else {
        $query = $db->prepare("
            UPDATE kategori
            SET status = ?
            WHERE id_kategori = ?
        ");

        if ($query) {
            $query->bind_param("si", $statusBaru, $idKategori);

            if ($query->execute() && $query->affected_rows >= 0) {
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

            $query->close();
        }
    }

    header("Location: dashboardAdmin.php");
    exit;
}
// ==========================================
// PROSES TAMBAH PRODUK - ADMIN
// ==========================================

if (isset($_POST['tambah'])) {

    $nama = trim($_POST['nama_barang'] ?? '');
    $stok = (int) ($_POST['stok_barang'] ?? 0);
    $harga = (float) ($_POST['harga_barang'] ?? 0);
    $kategori = (int) ($_POST['kategori'] ?? 0);
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    $gambar = $_FILES['gambar'] ?? null;
    $folder = __DIR__ . "/asset/gambar/produk/";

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

    } else {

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

                if (!is_dir($folder)) {
                    mkdir($folder, 0775, true);
                }

                $namaGambar = uniqid('produk_', true) . '.' . $ekstensi;

                if (
                    move_uploaded_file(
                        $gambar['tmp_name'],
                        $folder . $namaGambar
                    )
                ) {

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

                        if ($query->execute()) {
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

    header("Location: dashboardAdmin.php");
    exit;
}

// ==========================================
// PROSES EDIT PRODUK - ADMIN
// ==========================================

if (isset($_POST['edit_produk'])) {
    $idBarang = filter_var($_POST['edit_id_barang'] ?? null, FILTER_VALIDATE_INT);
    $nama = trim(is_string($_POST['edit_barang'] ?? null) ? $_POST['edit_barang'] : '');
    $stok = filter_var($_POST['edit_jumlah'] ?? null, FILTER_VALIDATE_INT);
    $harga = filter_var($_POST['edit_harga'] ?? null, FILTER_VALIDATE_FLOAT);
    $kategori = filter_var($_POST['edit_id_kategori'] ?? null, FILTER_VALIDATE_INT);
    $deskripsi = trim(is_string($_POST['edit_deskripsi'] ?? null) ? $_POST['edit_deskripsi'] : '');
    $token = (string) ($_POST['csrf_token'] ?? '');
    $gambarFile = $_FILES['edit_gambar'] ?? null;
    $folder = __DIR__ . "/asset/gambar/produk/";
    $gambarBaru = null;
    $pesanGagal = "Produk gagal diperbarui!";
    $cekProduk = null;
    $cekKategori = null;
    $stmt = null;

    if (!hash_equals((string) ($_SESSION['csrf_admin_produk'] ?? ''), $token)) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Token keamanan tidak valid!"
        ];
    } elseif (
        $idBarang === false || $idBarang <= 0 ||
        $nama === '' ||
        $stok === false || $stok < 0 ||
        $harga === false || $harga < 0 ||
        $kategori === false || $kategori <= 0
    ) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Periksa kembali data produk."
        ];
    } else {
        try {
            $cekProduk = $db->prepare("SELECT id_kategori FROM barang WHERE id_barang = ? LIMIT 1");
            if (!$cekProduk) {
                throw new RuntimeException('Produk gagal diperiksa.');
            }
            $cekProduk->bind_param("i", $idBarang);
            if (!$cekProduk->execute()) {
                throw new RuntimeException('Produk gagal diperiksa.');
            }
            $produkSaatIni = $cekProduk->get_result()->fetch_assoc();
            $cekProduk->close();
            $cekProduk = null;

            if (!$produkSaatIni) {
                $pesanGagal = "Produk tidak ditemukan!";
                throw new RuntimeException($pesanGagal);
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
                    $pesanGagal = "Kategori tidak ditemukan atau tidak aktif!";
                    throw new RuntimeException($pesanGagal);
                }
                $cekKategori->close();
                $cekKategori = null;
            }

            if ($gambarFile && $gambarFile['error'] !== UPLOAD_ERR_NO_FILE) {
                $ekstensi = strtolower(pathinfo($gambarFile['name'] ?? '', PATHINFO_EXTENSION));
                $ekstensiDiizinkan = ['jpg', 'jpeg', 'png', 'webp'];
                $infoGambar = $gambarFile['error'] === UPLOAD_ERR_OK
                    ? @getimagesize($gambarFile['tmp_name'])
                    : false;

                if (
                    $gambarFile['error'] !== UPLOAD_ERR_OK ||
                    !in_array($ekstensi, $ekstensiDiizinkan, true) ||
                    $gambarFile['size'] > 2 * 1024 * 1024 ||
                    $infoGambar === false
                ) {
                    $pesanGagal = "Format gambar tidak valid atau ukuran melebihi 2 MB.";
                    throw new RuntimeException($pesanGagal);
                }

                if (!is_dir($folder) && !mkdir($folder, 0775, true) && !is_dir($folder)) {
                    $pesanGagal = "Folder gambar produk tidak dapat disiapkan.";
                    throw new RuntimeException($pesanGagal);
                }

                $gambarBaru = uniqid('produk_', true) . '.' . $ekstensi;
                if (!move_uploaded_file($gambarFile['tmp_name'], $folder . $gambarBaru)) {
                    $gambarBaru = null;
                    $pesanGagal = "Upload gambar gagal!";
                    throw new RuntimeException($pesanGagal);
                }
            }

            if ($gambarBaru !== null) {
                $stmt = $db->prepare("UPDATE barang SET barang = ?, jumlah = ?, harga = ?, id_kategori = ?, deskripsi = ?, gambar = ? WHERE id_barang = ?");
                if (!$stmt) {
                    throw new RuntimeException('Produk gagal diperbarui.');
                }
                $stmt->bind_param("sidissi", $nama, $stok, $harga, $kategori, $deskripsi, $gambarBaru, $idBarang);
            } else {
                $stmt = $db->prepare("UPDATE barang SET barang = ?, jumlah = ?, harga = ?, id_kategori = ?, deskripsi = ? WHERE id_barang = ?");
                if (!$stmt) {
                    throw new RuntimeException('Produk gagal diperbarui.');
                }
                $stmt->bind_param("sidisi", $nama, $stok, $harga, $kategori, $deskripsi, $idBarang);
            }

            if (!$stmt->execute()) {
                throw new RuntimeException('Produk gagal diperbarui.');
            }

            $_SESSION['toast'] = [
                "icon" => "success",
                "title" => "Produk berhasil diperbarui!"
            ];
        } catch (Throwable $e) {
            if ($gambarBaru !== null && is_file($folder . $gambarBaru)) {
                unlink($folder . $gambarBaru);
            }
            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => $pesanGagal
            ];
        } finally {
            if ($cekProduk instanceof mysqli_stmt) {
                $cekProduk->close();
            }
            if ($cekKategori instanceof mysqli_stmt) {
                $cekKategori->close();
            }
            if ($stmt instanceof mysqli_stmt) {
                $stmt->close();
            }
        }
    }

    header("Location: dashboardAdmin.php");
    exit;
}

// ==========================================
// PROSES NONAKTIFKAN / AKTIFKAN PRODUK - ADMIN
// ==========================================

if (isset($_POST['ubah_status_barang'])) {
    $idRoleSaatIni = (int) ($_SESSION['id_role'] ?? 0);
    $token = (string) ($_POST['csrf_token'] ?? '');
    $idBarang = (int) ($_POST['id_barang'] ?? 0);
    $statusBaru = trim((string) ($_POST['status_baru'] ?? ''));

    if (!in_array($idRoleSaatIni, [1, 2], true)) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Akses ditolak!",
            "text" => "Anda tidak memiliki izin untuk mengubah status produk."
        ];
    } elseif (!hash_equals($_SESSION['csrf_admin_produk'], $token)) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Token keamanan tidak valid!",
            "text" => "Silakan muat ulang halaman dan coba lagi."
        ];
    } elseif ($idBarang <= 0 || !in_array($statusBaru, ['aktif', 'nonaktif'], true)) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Data status produk tidak valid!"
        ];
    } else {
        $cekProduk = $db->prepare("
            SELECT id_barang
            FROM barang
            WHERE id_barang = ?
            LIMIT 1
        ");

        if ($cekProduk) {
            $cekProduk->bind_param("i", $idBarang);
            $cekProduk->execute();
            $produkAda = $cekProduk->get_result()->num_rows > 0;
            $cekProduk->close();

            if (!$produkAda) {
                $_SESSION['toast'] = [
                    "icon" => "error",
                    "title" => "Produk tidak ditemukan!"
                ];
            } else {
                $stmtStatus = $db->prepare("
                    UPDATE barang
                    SET status = ?
                    WHERE id_barang = ?
                ");

                if ($stmtStatus) {
                    $stmtStatus->bind_param("si", $statusBaru, $idBarang);

                    if ($stmtStatus->execute()) {
                        $_SESSION['toast'] = [
                            "icon" => "success",
                            "title" => $statusBaru === 'aktif'
                                ? "Produk berhasil diaktifkan!"
                                : "Produk berhasil dinonaktifkan!"
                        ];
                    } else {
                        $_SESSION['toast'] = [
                            "icon" => "error",
                            "title" => "Status produk gagal diperbarui!"
                        ];
                    }

                    $stmtStatus->close();
                } else {
                    $_SESSION['toast'] = [
                        "icon" => "error",
                        "title" => "Query perubahan status gagal diproses!"
                    ];
                }
            }
        } else {
            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => "Gagal memeriksa data produk!"
            ];
        }
    }

    session_write_close();
    header("Location: dashboardAdmin.php");
    exit;
}

// ==========================================
// PROSES HAPUS PRODUK PERMANEN - ADMIN
// ==========================================

if (isset($_POST['hapus_barang'])) {
    $idRoleSaatIni = (int) ($_SESSION['id_role'] ?? 0);
    $token = (string) ($_POST['csrf_token'] ?? '');
    $idBarang = (int) ($_POST['id_barang'] ?? 0);

    if (!in_array($idRoleSaatIni, [1, 2], true)) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Akses ditolak!",
            "text" => "Anda tidak memiliki izin untuk menghapus produk."
        ];
    } elseif (!hash_equals($_SESSION['csrf_admin_produk'], $token)) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Token keamanan tidak valid!",
            "text" => "Silakan muat ulang halaman dan coba lagi."
        ];
    } elseif ($idBarang <= 0) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "ID produk tidak valid!"
        ];
    } else {
        $cekProduk = $db->prepare("
            SELECT id_barang, gambar
            FROM barang
            WHERE id_barang = ?
            LIMIT 1
        ");

        if ($cekProduk) {
            $cekProduk->bind_param("i", $idBarang);
            $cekProduk->execute();
            $produkData = $cekProduk->get_result()->fetch_assoc();
            $cekProduk->close();

            if (!$produkData) {
                $_SESSION['toast'] = [
                    "icon" => "error",
                    "title" => "Produk tidak ditemukan!"
                ];
            } else {
                // Hapus produk dari tabel barang; riwayat transaksi tetap tersimpan
                // melalui snapshot di detail_pesanan (id_barang menjadi NULL via ON DELETE SET NULL).
                try {
                    $hapusProduk = $db->prepare("
                        DELETE FROM barang
                        WHERE id_barang = ?
                    ");

                    if ($hapusProduk) {
                        $hapusProduk->bind_param("i", $idBarang);

                        if ($hapusProduk->execute() && $hapusProduk->affected_rows > 0) {
                            // Hapus file gambar hanya setelah DELETE database berhasil
                            // dan dipastikan tidak digunakan oleh produk lain.
                            $namaGambar = basename(trim((string) ($produkData['gambar'] ?? '')));

                            if ($namaGambar !== '') {
                                $cekGambarLain = $db->prepare("
                                    SELECT COUNT(*) AS total
                                    FROM barang
                                    WHERE gambar = ?
                                ");

                                if ($cekGambarLain) {
                                    $cekGambarLain->bind_param("s", $namaGambar);
                                    $cekGambarLain->execute();
                                    $totalPakai = (int) ($cekGambarLain->get_result()->fetch_assoc()['total'] ?? 0);
                                    $cekGambarLain->close();

                                    if ($totalPakai === 0) {
                                        $pathGambar = __DIR__ . "/asset/gambar/produk/" . $namaGambar;
                                        if (is_file($pathGambar)) {
                                            @unlink($pathGambar);
                                        }
                                    }
                                }
                            }

                            $_SESSION['toast'] = [
                                "icon" => "success",
                                "title" => "Produk berhasil dihapus!",
                                "text" => "Data produk dihapus permanen, sedangkan riwayat transaksi tetap tersimpan."
                            ];
                        } else {
                            $_SESSION['toast'] = [
                                "icon" => "error",
                                "title" => "Produk gagal dihapus!"
                            ];
                        }

                        $hapusProduk->close();
                    } else {
                        $_SESSION['toast'] = [
                            "icon" => "error",
                            "title" => "Query hapus produk gagal diproses!"
                        ];
                    }
                } catch (\Throwable $e) {
                    error_log("Hapus produk error: " . $e->getMessage());
                    $_SESSION['toast'] = [
                        "icon" => "error",
                        "title" => "Produk gagal dihapus!",
                        "text" => ((int) $e->getCode() === 1451)
                            ? "Foreign key detail_pesanan masih memblokir penghapusan. Pastikan relasi id_barang sudah diubah menjadi ON DELETE SET NULL."
                            : "Terjadi kesalahan saat menghapus produk."
                    ];
                }
            }
        } else {
            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => "Gagal memeriksa data produk!"
            ];
        }
    }

    session_write_close();
    header("Location: dashboardAdmin.php");
    exit;
}

// Pesanan berstatus Diproses sudah dibayar dan menunggu pengiriman oleh Admin.
$dataTransaksi = $db->query("
    SELECT COUNT(*) AS total
    FROM pesanan
    WHERE status_pesanan = 'diproses'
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
// Ambil semua kategori untuk pengelolaan Admin.
$dataKategoriKelola = $db->query("
    SELECT id_kategori, nama_kategori, deskripsi, status
    FROM kategori
    ORDER BY nama_kategori ASC
");

if (!$dataKategoriKelola) {
    die('Gagal mengambil daftar kategori: ' .
        htmlspecialchars($db->error, ENT_QUOTES, 'UTF-8'));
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

$toastMessage = $_SESSION['toast'] ?? null;
unset($_SESSION['toast']);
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
    <link rel="stylesheet" href="asset/css/theme.css?v=<?= filemtime(__DIR__ . '/asset/css/theme.css') ?>">
</head>

<body>


    <!-- NAVBAR BERSAMA -->
    <?php
    $navbarRole = 'admin';
    include_once __DIR__ . '/layout/navbar.php';
    ?>

    <!-- =================================
     LAYOUT DASHBOARD ADMIN
    ================================= -->

    <div class="admin-layout">

        <!-- SIDEBAR ADMIN -->
        <aside class="admin-sidebar" id="adminSidebar" aria-hidden="true">

            <!-- HEADER SIDEBAR -->
            <div class="sidebar-header">

                <div class="sidebar-store">
                    <i class="ph ph-storefront"></i>
                    <span>Buana Supply</span>
                </div>

                <button type="button" class="sidebar-close" id="sidebarClose" aria-label="Tutup sidebar">
                    <i class="ph ph-x"></i>
                </button>

            </div>

            <!-- MENU SIDEBAR -->
            <nav class="sidebar-menu">

                <a href="dashboardAdmin.php" class="sidebar-link active">
                    <i class="ph ph-squares-four"></i>
                    <span>Dashboard</span>
                </a>

                <a href="pages/profile.php" class="sidebar-link">
                    <i class="ph ph-user-circle"></i>
                    <span>Profil</span>
                </a>

                <a href="pages/kelolaBanner.php" class="sidebar-link">
                    <i class="ph ph-images"></i>
                    <span>Kelola Banner</span>
                </a>

                <a href="kelolaTransaksi.php" class="sidebar-link">
                    <i class="ph ph-receipt"></i>
                    <span>Kelola Pesanan</span>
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

            <!-- FOOTER SIDEBAR -->
            <div class="sidebar-footer">
                <h4>About Us</h4>
                <p>Universitas Buana Perjuangan Karawang, Jalan Ronggo Waluyo Sirnabaya, Jl. HS.Ronggo Waluyo No.184, Puseurjaya, Karawang</p>
                <p>085775850769</p>
                <p>buanasupplaymail@gmail.com</p>
            </div>

        </aside>

        <!-- overlay -->
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <!-- main dash -->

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

                        <p>Pembayaran berhasil dan menunggu pengiriman</p>

                        <!-- <a href="kelolaTransaksi.php">Kelola transaksi</a> -->
                    </div>

                </section>
                <!-- ================================= -->
                <!-- KELOLA KATEGORI -->
                <!-- ================================= -->

                <section class="admin-categories">

                    <div class="category-heading">
                        <div>
                            <h2>Kelola Kategori</h2>
                            <p>Tambahkan dan atur kategori produk toko.</p>
                        </div>
                    </div>

                    <!-- FORM TAMBAH KATEGORI -->
                    <form method="POST" action="dashboardAdmin.php" class="category-form">

                        <div class="category-form-group">
                            <label for="nama_kategori">Nama Kategori</label>
                            <input type="text" id="nama_kategori" name="nama_kategori" maxlength="100"
                                placeholder="Contoh: Peralatan Sekolah" required>
                        </div>

                        <div class="category-form-group">
                            <label for="deskripsi_kategori">Deskripsi</label>
                            <textarea id="deskripsi_kategori" name="deskripsi_kategori"
                                placeholder="Deskripsi kategori (opsional)"></textarea>
                        </div>

                        <button type="submit" name="tambah_kategori" class="category-add-btn">
                            <i class="ph ph-plus"></i>
                            Tambah Kategori
                        </button>

                    </form>

                    <!-- DAFTAR KATEGORI -->
                    <div class="category-table-wrapper">

                        <table class="category-table">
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
                                <?php if ($dataKategoriKelola->num_rows > 0): ?>

                                    <?php $nomorKategori = 1; ?>

                                    <?php while ($kategoriItem = $dataKategoriKelola->fetch_assoc()): ?>

                                        <tr>
                                            <td><?= $nomorKategori++ ?></td>

                                            <td>
                                                <?= htmlspecialchars($kategoriItem['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($kategoriItem['deskripsi'] ?? '-', ENT_QUOTES, 'UTF-8') ?: '-' ?>
                                            </td>

                                            <td>
                                                <span
                                                    class="category-status <?= $kategoriItem['status'] === 'aktif' ? 'active' : 'inactive' ?>">
                                                    <?= ucfirst($kategoriItem['status']) ?>
                                                </span>
                                            </td>

                                            <td>
                                                <form method="POST" action="dashboardAdmin.php"
                                                    onsubmit="return confirm('Yakin ingin <?= $kategoriItem['status'] === 'aktif' ? 'menonaktifkan' : 'mengaktifkan kembali' ?> kategori ini?');">

                                                    <input type="hidden" name="id_kategori"
                                                        value="<?= (int) $kategoriItem['id_kategori'] ?>">

                                                    <input type="hidden" name="status_baru"
                                                        value="<?= $kategoriItem['status'] === 'aktif' ? 'nonaktif' : 'aktif' ?>">

                                                    <button type="submit" name="ubah_status_kategori"
                                                        class="category-action-btn <?= $kategoriItem['status'] === 'aktif' ? 'deactivate' : 'activate' ?>">

                                                        <?= $kategoriItem['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>

                                                    </button>

                                                </form>
                                            </td>
                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="5" class="category-empty">
                                            Belum ada kategori.
                                        </td>
                                    </tr>

                                <?php endif; ?>
                            </tbody>
                        </table>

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

                                <article class="admin-product-card <?= $statusProduk === 'nonaktif' ? 'is-inactive' : '' ?>"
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

                                        <span
                                            class="product-status-badge <?= $statusProduk === 'aktif' ? 'active' : 'inactive' ?>">
                                            <?= $statusProduk === 'aktif' ? 'Aktif' : 'Nonaktif' ?>
                                        </span>
                                    </div>

                                    <div class="product-actions">
                                        <button type="button" class="edit-product-btn" data-id="<?= (int) $item['id_barang'] ?>"
                                            data-nama="<?= htmlspecialchars($namaProduk, ENT_QUOTES, 'UTF-8') ?>"
                                            data-stok="<?= $stokProduk ?>"
                                            data-harga="<?= htmlspecialchars((string) ($item['harga'] ?? 0), ENT_QUOTES, 'UTF-8') ?>"
                                            data-kategori="<?= (int) ($item['id_kategori'] ?? 0) ?>"
                                            data-nama-kategori="<?= htmlspecialchars($namaKategori, ENT_QUOTES, 'UTF-8') ?>"
                                            data-deskripsi="<?= htmlspecialchars((string) ($item['deskripsi'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                            data-gambar="<?= htmlspecialchars(basename($gambarProduk), ENT_QUOTES, 'UTF-8') ?>"
                                            title="Edit produk">
                                            <i class="ph ph-pencil-simple"></i>
                                            Edit
                                        </button>

                                        <form method="POST" action="dashboardAdmin.php"
                                            class="product-action-form product-status-form"
                                            data-product-name="<?= htmlspecialchars($namaProduk, ENT_QUOTES, 'UTF-8') ?>"
                                            data-next-status="<?= $statusProduk === 'aktif' ? 'nonaktif' : 'aktif' ?>">
                                            <input type="hidden" name="csrf_token"
                                                value="<?= htmlspecialchars($csrfAdminProduk, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="id_barang" value="<?= (int) $item['id_barang'] ?>">
                                            <input type="hidden" name="status_baru"
                                                value="<?= $statusProduk === 'aktif' ? 'nonaktif' : 'aktif' ?>">
                                            <input type="hidden" name="ubah_status_barang" value="1">

                                            <button type="submit"
                                                class="status-product-btn <?= $statusProduk === 'aktif' ? 'deactivate' : 'activate' ?>">
                                                <i class="ph <?= $statusProduk === 'aktif' ? 'ph-eye-slash' : 'ph-eye' ?>"></i>
                                                <?= $statusProduk === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
                                            </button>
                                        </form>

                                        <form method="POST" action="dashboardAdmin.php"
                                            class="product-action-form product-delete-form"
                                            data-product-name="<?= htmlspecialchars($namaProduk, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="csrf_token"
                                                value="<?= htmlspecialchars($csrfAdminProduk, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="id_barang" value="<?= (int) $item['id_barang'] ?>">
                                            <input type="hidden" name="hapus_barang" value="1">

                                            <button type="submit" class="remove-product-btn">
                                                <i class="ph ph-trash"></i>
                                                Hapus
                                            </button>
                                        </form>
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

    <!-- MODAL TAMBAH PRODUK -->
    <div class="modal-produk" id="modalTambahProduk">

        <div class="modal-produk-content">

            <div class="modal-produk-header">
                <div>
                    <h2 id="judulModalProduk">Tambah Produk</h2>
                    <p id="deskripsiModalProduk">Masukkan informasi produk baru ke dalam katalog.</p>
                </div>

                <button type="button" id="closeModalProduk" class="close-modal-produk">
                    &times;
                </button>
            </div>

            <form id="formProdukAdmin" action="dashboardAdmin.php" method="POST" enctype="multipart/form-data">

                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($csrfAdminProduk, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" id="edit_id_barang" name="edit_id_barang" value="">

                <div class="form-group">
                    <label for="nama_barang">Nama Barang</label>
                    <input type="text" id="nama_barang" name="nama_barang"
                        data-maxlength="<?= (int) $batasNamaProdukAdmin ?>"
                        placeholder="Masukkan nama barang" required>
                    <small id="hitungNamaBarangAdmin">0/<?= (int) $batasNamaProdukAdmin ?> karakter</small>
                </div>

                <div class="form-group">
                    <label for="gambar">Gambar Produk</label>
                    <input type="file" id="gambar" name="gambar" accept=".jpg,.jpeg,.png,.webp" required>
                    <div id="gambarProdukSaatIni" hidden style="margin-top:8px;">
                        <img id="previewGambarProduk" src="" alt="Gambar produk saat ini"
                            style="width:72px;height:72px;object-fit:cover;border-radius:8px;">
                        <span id="namaGambarProdukSaatIni" style="margin-left:8px;"></span>
                    </div>
                    <small id="bantuanGambarProduk">Format JPG, JPEG, PNG, atau WEBP.</small>
                </div>

                <div class="form-group">
                    <label for="stok_barang">Jumlah Stok</label>
                    <input type="number" id="stok_barang" name="stok_barang" min="0" required>
                </div>

                <div class="form-group">
                    <label for="harga_barang">Harga Barang</label>
                    <input type="number" id="harga_barang" name="harga_barang" min="0" required>
                </div>

                <div class="form-group">
                    <label for="kategori">Kategori Barang</label>
                    <select id="kategori" name="kategori" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php
                        $dataKategori = $db->query("
                        SELECT id_kategori, nama_kategori
                        FROM kategori
                        WHERE status = 'aktif'
                        ORDER BY nama_kategori ASC
                    ");

                        while ($kategori = $dataKategori->fetch_assoc()):
                            ?>
                            <option value="<?= (int) $kategori['id_kategori'] ?>">
                                <?= htmlspecialchars($kategori['nama_kategori']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi Produk</label>
                    <textarea id="deskripsi" name="deskripsi"
                        <?php if ($batasDeskripsiProdukAdmin !== null): ?>data-maxlength="<?= (int) $batasDeskripsiProdukAdmin ?>"<?php endif; ?>
                        placeholder="Masukkan deskripsi produk" required></textarea>
                    <?php if ($batasDeskripsiProdukAdmin !== null): ?>
                        <small id="hitungDeskripsiProdukAdmin">0/<?= (int) $batasDeskripsiProdukAdmin ?> karakter</small>
                    <?php endif; ?>
                </div>

                <button type="submit" id="tombolSimpanProduk" name="tambah" class="btn-simpan">
                    <i class="ph ph-floppy-disk"></i>
                    Simpan Produk
                </button>

            </form>
        </div>
    </div>


    <script src="node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="asset/js/navbar.js"></script>
    <script src="asset/js/dashboardAdmin.js"></script>

    <?php if ($toastMessage !== null): ?>
        <script>
            Swal.fire({
                toast: true,
                position: 'top',
                icon: <?= json_encode($toastMessage['icon'] ?? 'info') ?>,
                title: <?= json_encode($toastMessage['title'] ?? '') ?>,
                <?php if (!empty($toastMessage['text'])): ?>
                        text: <?= json_encode($toastMessage['text']) ?>,
                <?php endif; ?>
                    showConfirmButton: false,
                timer: 3500,
                timerProgressBar: true
            });
        </script>
    <?php endif; ?>

</body>

</html>
