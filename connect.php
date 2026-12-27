<?php
// Memulai session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Catat error di server tanpa menampilkannya kepada pengunjung.
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/classes/Database.php';
// Membaca file .env yang berada di folder yang sama.
$fileEnv = __DIR__ . '/.env';

if (is_file($fileEnv) && is_readable($fileEnv)) {
    $barisEnv = file($fileEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($barisEnv as $baris) {
        $baris = trim($baris);

        // Abaikan komentar.
        if ($baris === '' || str_starts_with($baris, '#')) {
            continue;
        }

        // Pisahkan nama variabel dan nilainya.
        $posisiSamaDengan = strpos($baris, '=');

        if ($posisiSamaDengan === false) {
            continue;
        }

        $nama = trim(substr($baris, 0, $posisiSamaDengan));
        $nilai = trim(substr($baris, $posisiSamaDengan + 1));

        if ($nama === '') {
            continue;
        }

        // Hilangkan tanda kutip pembungkus jika ada.
        if (
            strlen($nilai) >= 2 &&
            (($nilai[0] === '"' && substr($nilai, -1) === '"') ||
             ($nilai[0] === "'" && substr($nilai, -1) === "'"))
        ) {
            $nilai = substr($nilai, 1, -1);
        }

        // Jangan menimpa environment variable yang sudah tersedia.
        if (getenv($nama) === false) {
            putenv($nama . '=' . $nilai);
        }

        if (!isset($_ENV[$nama])) {
            $_ENV[$nama] = $nilai;
        }

        if (!isset($_SERVER[$nama])) {
            $_SERVER[$nama] = $nilai;
        }
    }
}
/** Ambil konfigurasi dari environment Apache, lalu $_SERVER/$_ENV. */
function ambilEnvDatabase(string $nama): string
{
    $nilai = getenv($nama);

    if ($nilai === false || trim((string) $nilai) === '') {
        $nilai = $_SERVER[$nama] ?? '';
    }

    if (trim((string) $nilai) === '') {
        $nilai = $_ENV[$nama] ?? '';
    }

    return trim((string) $nilai);
}

$appEnvironment = strtolower(ambilEnvDatabase('APP_ENV'));
$databaseKeys = ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'];
$databaseValues = [];

foreach ($databaseKeys as $databaseKey) {
    $databaseValues[$databaseKey] = ambilEnvDatabase($databaseKey);
}

$hasDatabaseEnvironment = count(array_filter(
    $databaseValues,
    static fn(string $value): bool => $value !== ''
)) > 0;
$isProduction = in_array($appEnvironment, ['production', 'prod'], true);

// Jika mulai mengatur koneksi melalui environment, wajib isi seluruh nilai.
// Fallback lokal hanya dipakai saat tidak ada environment produksi/config DB.
if ($isProduction || $hasDatabaseEnvironment) {
    // Password kosong valid untuk akun root default pada Laragon lokal.
    $requiredDatabaseKeys = $isProduction
        ? $databaseKeys
        : ['DB_HOST', 'DB_NAME', 'DB_USER'];
    $missingDatabaseKeys = array_keys(array_filter(
        array_intersect_key($databaseValues, array_flip($requiredDatabaseKeys)),
        static fn(string $value): bool => $value === ''
    ));

    if ($missingDatabaseKeys !== []) {
        error_log('Konfigurasi database tidak lengkap: ' . implode(', ', $missingDatabaseKeys));
        http_response_code(500);
        exit('Konfigurasi database belum lengkap. Hubungi administrator situs.');
    }

    $servername = $databaseValues['DB_HOST'];
    $dbname = $databaseValues['DB_NAME'];
    $username = $databaseValues['DB_USER'];
    $password = $databaseValues['DB_PASSWORD'];
} else {
    // Default development untuk Laragon.
    $servername = 'localhost';
    $username = 'root';
    $password = '';
    $dbname = 'finalproject';
}

try {
    $database = new Database($servername, $username, $password, $dbname);
    $db = $database->getConnection();
} catch (mysqli_sql_exception $exception) {

    // Simpan penyebab asli kegagalan ke PHP error log.
    error_log(
        '[DATABASE CONNECTION ERROR] ' .
        $exception->getMessage()
    );

    http_response_code(500);

    // Jangan tampilkan detail database kepada pengunjung.
    exit('Database belum dapat dihubungi. Periksa konfigurasi hosting.');
}
