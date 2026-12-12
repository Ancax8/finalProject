
<?php
require_once __DIR__ . '/../auth.php';
wajibLogin([4]);

require_once __DIR__ . '/../connect.php';

header('Content-Type: application/json; charset=utf-8');

$userId = (int) ($_SESSION['user_id'] ?? 0);

/*
|--------------------------------------------------------------------------
| FUNGSI RESPONSE JSON
|--------------------------------------------------------------------------
*/
function kirimJson($status, $pesan, $data = [])
{
    echo json_encode([
        'status' => $status,
        'pesan' => $pesan,
        'data' => $data
    ]);
    exit;
}

// Pastikan pengguna sudah login
if ($userId <= 0) {
    kirimJson(false, 'Sesi pengguna tidak ditemukan.');
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method === 'GET') {
    // GET hanya untuk membaca daftar favorit.
    $action = $_GET['action'] ?? '';
    if ($action !== 'list') {
        http_response_code(405);
        header('Allow: GET, POST');
        kirimJson(false, 'Aksi ini harus menggunakan metode POST.');
    }
} elseif ($method === 'POST') {
    // POST digunakan untuk menambah atau menghapus favorit.
    $action = $_POST['action'] ?? '';
    if ($action !== 'toggle') {
        http_response_code(405);
        header('Allow: GET, POST');
        kirimJson(false, 'Aksi POST tidak valid.');
    }
} else {
    http_response_code(405);
    header('Allow: GET, POST');
    kirimJson(false, 'Metode request tidak diizinkan.');
}

/*
|--------------------------------------------------------------------------
| FUNGSI MENGAMBIL DAFTAR FAVORIT
|--------------------------------------------------------------------------
*/
function ambilFavorit($db, $userId)
{
    $sql = "
        SELECT
            barang.id_barang,
            barang.barang,
            barang.gambar,
            barang.harga,
            kategori.nama_kategori
        FROM favorit
        INNER JOIN barang
            ON favorit.id_barang = barang.id_barang
        LEFT JOIN kategori
            ON barang.id_kategori = kategori.id_kategori
        WHERE favorit.id_pengguna = ?
          AND barang.status = 'aktif'
        ORDER BY favorit.created_at DESC
    ";

    $stmt = $db->prepare($sql);

    if (!$stmt) {
        kirimJson(false, 'Gagal menyiapkan data favorit: ' . $db->error);
    }

    $stmt->bind_param('i', $userId);
    $stmt->execute();

    $result = $stmt->get_result();
    $daftarFavorit = [];

    while ($item = $result->fetch_assoc()) {
        $daftarFavorit[] = [
            'id_barang' => (int) $item['id_barang'],
            'nama' => $item['barang'],
            'gambar' => $item['gambar'],
            'kategori' => $item['nama_kategori'] ?? 'Tanpa Kategori',
            'harga' => (float) $item['harga']
        ];
    }

    $stmt->close();

    return $daftarFavorit;
}

/*
|--------------------------------------------------------------------------
| MENGAMBIL DAFTAR FAVORIT
|--------------------------------------------------------------------------
*/
if ($action === 'list') {
    $dataFavorit = ambilFavorit($db, $userId);

    kirimJson(
        true,
        'Data favorit berhasil diambil.',
        $dataFavorit
    );
}

/*
|--------------------------------------------------------------------------
| MENAMBAHKAN / MENGHAPUS FAVORIT
|--------------------------------------------------------------------------
*/
if ($action === 'toggle') {

    $idBarang = (int) ($_POST['id_barang'] ?? 0);

    if ($idBarang <= 0) {
        kirimJson(false, 'Produk tidak valid.');
    }

    // Pastikan produk masih aktif
    $cekProduk = $db->prepare("
        SELECT id_barang
        FROM barang
        WHERE id_barang = ?
          AND status = 'aktif'
    ");

    if (!$cekProduk) {
        kirimJson(false, 'Gagal memeriksa produk: ' . $db->error);
    }

    $cekProduk->bind_param('i', $idBarang);
    $cekProduk->execute();

    $produkAda = $cekProduk->get_result()->num_rows > 0;
    $cekProduk->close();

    if (!$produkAda) {
        kirimJson(false, 'Produk tidak ditemukan atau sudah tidak aktif.');
    }

    // Periksa apakah produk sudah menjadi favorit
    $cekFavorit = $db->prepare("
        SELECT id_favorit
        FROM favorit
        WHERE id_pengguna = ?
          AND id_barang = ?
        LIMIT 1
    ");

    if (!$cekFavorit) {
        kirimJson(false, 'Gagal memeriksa favorit: ' . $db->error);
    }

    $cekFavorit->bind_param('ii', $userId, $idBarang);
    $cekFavorit->execute();

    $favoritAda = $cekFavorit->get_result()->num_rows > 0;
    $cekFavorit->close();

    if ($favoritAda) {

        // Hapus produk dari favorit
        $stmt = $db->prepare("
            DELETE FROM favorit
            WHERE id_pengguna = ?
              AND id_barang = ?
        ");

        if (!$stmt) {
            kirimJson(false, 'Gagal menyiapkan penghapusan: ' . $db->error);
        }

        $stmt->bind_param('ii', $userId, $idBarang);
        $berhasil = $stmt->execute();
        $stmt->close();

        if (!$berhasil) {
            kirimJson(false, 'Gagal menghapus favorit.');
        }

        $pesan = 'Produk dihapus dari favorit.';

    } else {

        // Tambahkan produk ke favorit
        $stmt = $db->prepare("
            INSERT INTO favorit (id_pengguna, id_barang)
            VALUES (?, ?)
        ");

        if (!$stmt) {
            kirimJson(false, 'Gagal menyiapkan penambahan: ' . $db->error);
        }

        $stmt->bind_param('ii', $userId, $idBarang);
        $berhasil = $stmt->execute();
        $stmt->close();

        if (!$berhasil) {
            kirimJson(false, 'Gagal menambahkan favorit.');
        }

        $pesan = 'Produk berhasil ditambahkan ke favorit.';
    }

    // Ambil ulang daftar favorit setelah perubahan
    $dataFavorit = ambilFavorit($db, $userId);

    kirimJson(true, $pesan, [
        'favorit' => $dataFavorit,
        'aktif' => !$favoritAda
    ]);
}

/*
|--------------------------------------------------------------------------
| AKSI TIDAK DIKENALI
|--------------------------------------------------------------------------
*/
kirimJson(false, 'Aksi tidak dikenali.');