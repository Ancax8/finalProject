<?php

require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/config/mail.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: verifikasiResetPassword.php");
    exit;
}

if (empty($_SESSION['reset_email'])) {
    $_SESSION['toast'] = [
        "icon" => "error",
        "title" => "Sesi Tidak Ditemukan!",
        "text" => "Silakan ajukan permintaan reset password kembali."
    ];
    session_write_close();
    header("Location: lupaPassword.php");
    exit;
}

$tokenCsrf = (string) ($_POST['csrf_token'] ?? '');
if (
    empty($_SESSION['csrf_reset_password']) ||
    !hash_equals($_SESSION['csrf_reset_password'], $tokenCsrf)
) {
    $_SESSION['reset_otp_error'] = "Token keamanan tidak valid. Silakan coba lagi.";
    session_write_close();
    header("Location: verifikasiResetPassword.php");
    exit;
}

$action = trim((string) ($_POST['action'] ?? 'verify_otp'));
$idUser = isset($_SESSION['reset_user_id']) ? (int) $_SESSION['reset_user_id'] : 0;

// ==========================================
// PROSES KIRIM ULANG OTP
// ==========================================

if ($action === 'resend_otp') {

    // Jika sesi reset tidak terhubung ke user aktif, tetap terapkan cooldown & pesan netral
    if ($idUser <= 0) {
        $lastResendSession = (int) ($_SESSION['reset_last_resend_ts'] ?? 0);
        if ($lastResendSession > 0 && (time() - $lastResendSession) < 60) {
            $sisa = 60 - (time() - $lastResendSession);
            $_SESSION['reset_otp_error'] = "Silakan tunggu {$sisa} detik sebelum meminta OTP baru.";
        } else {
            $_SESSION['reset_last_resend_ts'] = time();
            $_SESSION['reset_otp_success'] = "Jika email terdaftar dan aktif, kode OTP baru telah dikirim.";
        }

        session_write_close();
        header("Location: verifikasiResetPassword.php");
        exit;
    }

    // Ambil data user & token reset saat ini
    $stmtData = $db->prepare("
        SELECT
            u.fullname,
            u.email,
            u.status,
            t.id_reset,
            t.last_sent_at,
            t.attempts,
            t.used_at
        FROM users u
        LEFT JOIN password_reset_tokens t
            ON u.id_user = t.id_user
        WHERE u.id_user = ?
        LIMIT 1
    ");

    if (!$stmtData) {
        error_log("Resend reset OTP prepare error: " . $db->error);
        $_SESSION['reset_otp_error'] = "Gagal memproses pengiriman ulang OTP.";
        session_write_close();
        header("Location: verifikasiResetPassword.php");
        exit;
    }

    $stmtData->bind_param("i", $idUser);
    $stmtData->execute();
    $data = $stmtData->get_result()->fetch_assoc();
    $stmtData->close();

    if (!$data || (int) $data['status'] !== 1) {
        unset($_SESSION['reset_user_id'], $_SESSION['reset_email'], $_SESSION['reset_otp_verified']);
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Sesi Berakhir",
            "text" => "Silakan ajukan permintaan reset password kembali."
        ];
        session_write_close();
        header("Location: lupaPassword.php");
        exit;
    }

    if (isset($data['attempts']) && (int) $data['attempts'] >= 5) {
        $stmtHapus = $db->prepare("DELETE FROM password_reset_tokens WHERE id_user = ?");
        if ($stmtHapus) {
            $stmtHapus->bind_param("i", $idUser);
            $stmtHapus->execute();
            $stmtHapus->close();
        }

        unset($_SESSION['reset_user_id'], $_SESSION['reset_email'], $_SESSION['reset_otp_verified']);
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Batas Percobaan Habis!",
            "text" => "Batas percobaan OTP telah habis. Silakan ajukan reset password baru."
        ];
        session_write_close();
        header("Location: lupaPassword.php");
        exit;
    }

    // Batasi pengiriman ulang OTP minimal 60 detik
    if (!empty($data['last_sent_at'])) {
        $waktuTerakhir = strtotime((string) $data['last_sent_at']);
        if ($waktuTerakhir !== false && (time() - $waktuTerakhir) < 60) {
            $sisa = 60 - (time() - $waktuTerakhir);
            $_SESSION['reset_otp_error'] = "Silakan tunggu {$sisa} detik sebelum meminta OTP baru.";
            session_write_close();
            header("Location: verifikasiResetPassword.php");
            exit;
        }
    }

    $otpBaru = authService()->generateOtp();
    $otpHashBaru = authService()->hashCredential($otpBaru);
    $expiresAtBaru = date('Y-m-d H:i:s', time() + 300);
    $lastSentAtBaru = date('Y-m-d H:i:s');

    $stmtUpdate = $db->prepare("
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

    if (!$stmtUpdate) {
        error_log("Resend update token prepare error: " . $db->error);
        $_SESSION['reset_otp_error'] = "Gagal memperbarui kode OTP.";
        session_write_close();
        header("Location: verifikasiResetPassword.php");
        exit;
    }

    $stmtUpdate->bind_param("isss", $idUser, $otpHashBaru, $expiresAtBaru, $lastSentAtBaru);
    $berhasilSimpan = $stmtUpdate->execute();
    $stmtUpdate->close();

    if (!$berhasilSimpan) {
        $_SESSION['reset_otp_error'] = "Gagal menyimpan kode OTP baru.";
        session_write_close();
        header("Location: verifikasiResetPassword.php");
        exit;
    }

    $mailTerkirim = kirimOTPResetPassword(
        (string) $data['email'],
        (string) $data['fullname'],
        $otpBaru
    );

    if ($mailTerkirim) {
        $_SESSION['reset_last_resend_ts'] = time();
        $_SESSION['reset_otp_success'] = "Jika email terdaftar dan aktif, kode OTP baru telah dikirim.";
    } else {
        $_SESSION['reset_otp_error'] = "Gagal mengirim OTP baru. Silakan coba kembali.";
    }

    session_write_close();
    header("Location: verifikasiResetPassword.php");
    exit;
}

// ==========================================
// PROSES VERIFIKASI OTP RESET PASSWORD
// ==========================================

$otp = trim((string) ($_POST['otp'] ?? ''));

if (!preg_match('/^[0-9]{6}$/', $otp)) {
    $_SESSION['reset_otp_error'] = "Masukkan kode OTP yang terdiri dari 6 digit angka.";
    session_write_close();
    header("Location: verifikasiResetPassword.php");
    exit;
}

if ($idUser <= 0) {
    $_SESSION['reset_otp_error'] = "Kode OTP salah atau sudah kedaluwarsa.";
    session_write_close();
    header("Location: verifikasiResetPassword.php");
    exit;
}

$stmtToken = $db->prepare("
    SELECT
        t.id_reset,
        t.id_user,
        t.otp_hash,
        t.expires_at,
        t.attempts,
        t.used_at,
        u.status
    FROM password_reset_tokens t
    INNER JOIN users u
        ON t.id_user = u.id_user
    WHERE t.id_user = ?
    LIMIT 1
");

if (!$stmtToken) {
    error_log("Verify reset token prepare error: " . $db->error);
    $_SESSION['reset_otp_error'] = "Sistem gagal memverifikasi OTP.";
    session_write_close();
    header("Location: verifikasiResetPassword.php");
    exit;
}

$stmtToken->bind_param("i", $idUser);
$stmtToken->execute();
$tokenData = $stmtToken->get_result()->fetch_assoc();
$stmtToken->close();

if (!$tokenData || (int) $tokenData['status'] !== 1 || $tokenData['used_at'] !== null) {
    unset(
        $_SESSION['reset_user_id'],
        $_SESSION['reset_email'],
        $_SESSION['reset_otp_verified'],
        $_SESSION['reset_verified_user_id'],
        $_SESSION['reset_verified_token']
    );
    $_SESSION['toast'] = [
        "icon" => "error",
        "title" => "Token Tidak Berlaku!",
        "text" => "Token reset tidak ditemukan atau sudah digunakan. Silakan ajukan ulang."
    ];
    session_write_close();
    header("Location: lupaPassword.php");
    exit;
}

// Periksa batas maksimal 5 kali percobaan
if ((int) $tokenData['attempts'] >= 5) {
    $stmtHapus = $db->prepare("DELETE FROM password_reset_tokens WHERE id_reset = ?");
    if ($stmtHapus) {
        $idReset = (int) $tokenData['id_reset'];
        $stmtHapus->bind_param("i", $idReset);
        $stmtHapus->execute();
        $stmtHapus->close();
    }

    unset(
        $_SESSION['reset_user_id'],
        $_SESSION['reset_email'],
        $_SESSION['reset_otp_verified'],
        $_SESSION['reset_verified_user_id'],
        $_SESSION['reset_verified_token']
    );
    $_SESSION['toast'] = [
        "icon" => "error",
        "title" => "Batas Percobaan Habis!",
        "text" => "Batas percobaan OTP (5 kali) telah habis. Silakan ajukan reset password baru."
    ];
    session_write_close();
    header("Location: lupaPassword.php");
    exit;
}

// Periksa masa berlaku OTP (5 menit)
if (strtotime((string) $tokenData['expires_at']) < time()) {
    $_SESSION['reset_otp_error'] = "Kode OTP sudah kedaluwarsa. Silakan klik Kirim Ulang OTP.";
    session_write_close();
    header("Location: verifikasiResetPassword.php");
    exit;
}

// Tambahkan jumlah percobaan sebelum verifikasi
$idReset = (int) $tokenData['id_reset'];
$stmtAttempt = $db->prepare("
    UPDATE password_reset_tokens
    SET attempts = attempts + 1
    WHERE id_reset = ?
");
if ($stmtAttempt) {
    $stmtAttempt->bind_param("i", $idReset);
    $stmtAttempt->execute();
    $stmtAttempt->close();
}

// Verifikasi OTP menggunakan password_verify()
if (!authService()->verifyCredential($otp, (string) $tokenData['otp_hash'])) {
    $percobaanSaatIni = (int) $tokenData['attempts'] + 1;

    if ($percobaanSaatIni >= 5) {
        $stmtHapus = $db->prepare("DELETE FROM password_reset_tokens WHERE id_reset = ?");
        if ($stmtHapus) {
            $stmtHapus->bind_param("i", $idReset);
            $stmtHapus->execute();
            $stmtHapus->close();
        }

        unset(
            $_SESSION['reset_user_id'],
            $_SESSION['reset_email'],
            $_SESSION['reset_otp_verified'],
            $_SESSION['reset_verified_user_id'],
            $_SESSION['reset_verified_token']
        );
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Batas Percobaan Habis!",
            "text" => "Kode OTP salah sebanyak 5 kali. Silakan ajukan reset password kembali."
        ];
        session_write_close();
        header("Location: lupaPassword.php");
        exit;
    }

    $sisaPercobaan = 5 - $percobaanSaatIni;
    $_SESSION['reset_otp_error'] = "Kode OTP salah. Sisa percobaan: {$sisaPercobaan} kali.";
    session_write_close();
    header("Location: verifikasiResetPassword.php");
    exit;
}

// OTP valid: tandai used_at agar OTP hanya dapat diverifikasi satu kali
$waktuDigunakan = date('Y-m-d H:i:s');
$stmtUsed = $db->prepare("
    UPDATE password_reset_tokens
    SET used_at = ?
    WHERE id_reset = ? AND used_at IS NULL
");
if (!$stmtUsed) {
    $_SESSION['reset_otp_error'] = "Gagal memproses verifikasi OTP.";
    session_write_close();
    header("Location: verifikasiResetPassword.php");
    exit;
}

$stmtUsed->bind_param("si", $waktuDigunakan, $idReset);
$stmtUsed->execute();
$terupdate = $stmtUsed->affected_rows > 0;
$stmtUsed->close();

if (!$terupdate) {
    $_SESSION['toast'] = [
        "icon" => "error",
        "title" => "OTP Sudah Digunakan!",
        "text" => "Silakan ajukan permintaan reset password baru."
    ];
    session_write_close();
    header("Location: lupaPassword.php");
    exit;
}

// Set sesi izin akses ke halaman newPassword.php
session_regenerate_id(true);
$_SESSION['reset_otp_verified'] = true;
$_SESSION['reset_verified_user_id'] = $idUser;
$_SESSION['reset_verified_token'] = bin2hex(random_bytes(16));

session_write_close();
header("Location: newPassword.php");
exit;
