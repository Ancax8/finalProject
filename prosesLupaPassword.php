<?php

require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/config/mail.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: lupaPassword.php");
    exit;
}

$token = (string) ($_POST['csrf_token'] ?? '');
if (
    empty($_SESSION['csrf_reset_password']) ||
    !hash_equals($_SESSION['csrf_reset_password'], $token)
) {
    $_SESSION['toast'] = [
        "icon" => "error",
        "title" => "Permintaan Tidak Valid!",
        "text" => "Token keamanan tidak sesuai. Silakan coba lagi."
    ];
    session_write_close();
    header("Location: lupaPassword.php");
    exit;
}

$email = strtolower(trim((string) ($_POST['email'] ?? '')));

if ($email === '' || strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['old_reset_email'] = $email;
    $_SESSION['toast'] = [
        "icon" => "error",
        "title" => "Email Tidak Valid!",
        "text" => "Silakan masukkan alamat email dengan format yang benar."
    ];
    session_write_close();
    header("Location: lupaPassword.php");
    exit;
}

// Cari pengguna berdasarkan email (prepared statement)
$stmtUser = $db->prepare("
    SELECT id_user, fullname, email, status
    FROM users
    WHERE email = ?
    LIMIT 1
");

if (!$stmtUser) {
    error_log("Proses lupa password prepare error: " . $db->error);
    $_SESSION['toast'] = [
        "icon" => "error",
        "title" => "Terjadi Kesalahan!",
        "text" => "Sistem tidak dapat memproses permintaan saat ini."
    ];
    session_write_close();
    header("Location: lupaPassword.php");
    exit;
}

$stmtUser->bind_param("s", $email);
$stmtUser->execute();
$user = $stmtUser->get_result()->fetch_assoc();
$stmtUser->close();

// Bersihkan state verifikasi sebelumnya
unset(
    $_SESSION['reset_user_id'],
    $_SESSION['reset_otp_verified'],
    $_SESSION['reset_verified_user_id'],
    $_SESSION['reset_verified_token']
);

// Selalu tampilkan pesan netral agar tidak membocorkan apakah email terdaftar atau tidak
$pesanNetral = [
    "icon" => "success",
    "title" => "Permintaan Diproses",
    "text" => "Jika email terdaftar dan aktif, kode OTP 6 digit telah dikirim ke email Anda."
];

// Konsisten dengan kebijakan login: akun harus ditemukan dan berstatus aktif (status === 1)
if ($user && (int) $user['status'] === 1) {
    $idUser = (int) $user['id_user'];

    // Periksa jeda anti-spam pengiriman ulang (60 detik)
    $stmtCekToken = $db->prepare("
        SELECT last_sent_at, used_at
        FROM password_reset_tokens
        WHERE id_user = ?
        LIMIT 1
    ");

    $masihCooldown = false;
    if ($stmtCekToken) {
        $stmtCekToken->bind_param("i", $idUser);
        $stmtCekToken->execute();
        $tokenLama = $stmtCekToken->get_result()->fetch_assoc();
        $stmtCekToken->close();

        if ($tokenLama && $tokenLama['used_at'] === null) {
            $waktuTerakhir = strtotime((string) $tokenLama['last_sent_at']);
            if ($waktuTerakhir !== false && (time() - $waktuTerakhir) < 60) {
                $masihCooldown = true;
            }
        }
    }

    if ($masihCooldown) {
        $_SESSION['reset_email'] = $email;
        $_SESSION['reset_user_id'] = $idUser;
        $_SESSION['reset_otp_verified'] = false;
        $_SESSION['toast'] = [
            "icon" => "info",
            "title" => "OTP Baru Saja Dikirim",
            "text" => "Silakan periksa email Anda atau tunggu beberapa detik sebelum meminta OTP baru."
        ];
        session_write_close();
        header("Location: verifikasiResetPassword.php");
        exit;
    }

    // Buat OTP 6 digit dan simpan dalam bentuk hash
    $otp = authService()->generateOtp();
    $otpHash = authService()->hashCredential($otp);
    $expiresAt = date('Y-m-d H:i:s', time() + 300); // Berlaku 5 menit
    $lastSentAt = date('Y-m-d H:i:s');

    $stmtSimpan = $db->prepare("
        INSERT INTO password_reset_tokens
            (id_user, otp_hash, expires_at, last_sent_at, attempts, used_at)
        VALUES
            (?, ?, ?, ?, 0, NULL)
        ON DUPLICATE KEY UPDATE
            otp_hash = VALUES(otp_hash),
            expires_at = VALUES(expires_at),
            last_sent_at = VALUES(last_sent_at),
            attempts = 0,
            used_at = NULL,
            created_at = CURRENT_TIMESTAMP
    ");

    if (!$stmtSimpan) {
        error_log("Simpan token reset prepare error: " . $db->error);
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Terjadi Kesalahan!",
            "text" => "Gagal memproses permintaan reset password."
        ];
        session_write_close();
        header("Location: lupaPassword.php");
        exit;
    }

    $stmtSimpan->bind_param("isss", $idUser, $otpHash, $expiresAt, $lastSentAt);

    if (!$stmtSimpan->execute()) {
        error_log("Simpan token reset execute error: " . $stmtSimpan->error);
        $stmtSimpan->close();
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Terjadi Kesalahan!",
            "text" => "Gagal menyimpan permintaan reset password."
        ];
        session_write_close();
        header("Location: lupaPassword.php");
        exit;
    }
    $stmtSimpan->close();

    // Kirim OTP melalui PHPMailer
    $mailTerkirim = kirimOTPResetPassword(
        (string) $user['email'],
        (string) $user['fullname'],
        $otp
    );

    if (!$mailTerkirim) {
        // Hapus token jika email gagal dikirim
        $stmtHapus = $db->prepare("DELETE FROM password_reset_tokens WHERE id_user = ?");
        if ($stmtHapus) {
            $stmtHapus->bind_param("i", $idUser);
            $stmtHapus->execute();
            $stmtHapus->close();
        }

        $_SESSION['old_reset_email'] = $email;
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Gagal Mengirim Email!",
            "text" => "Sistem gagal mengirim kode OTP. Silakan coba kembali beberapa saat."
        ];
        session_write_close();
        header("Location: lupaPassword.php");
        exit;
    }

    $_SESSION['reset_user_id'] = $idUser;
}

// Untuk email aktif maupun email tidak ditemukan/nonaktif, arahkan ke halaman verifikasi
// dengan pesan netral agar tidak membocorkan status email.
$_SESSION['reset_email'] = $email;
$_SESSION['reset_otp_verified'] = false;
$_SESSION['reset_last_resend_ts'] = time();
$_SESSION['toast'] = $pesanNetral;

session_write_close();
header("Location: verifikasiResetPassword.php");
exit;
