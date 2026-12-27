<?php

require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: newPassword.php");
    exit;
}

// Pastikan pengguna sudah melalui verifikasi OTP
if (
    empty($_SESSION['reset_otp_verified']) ||
    $_SESSION['reset_otp_verified'] !== true ||
    empty($_SESSION['reset_verified_user_id']) ||
    empty($_SESSION['reset_verified_token'])
) {
    $_SESSION['toast'] = [
        "icon" => "error",
        "title" => "Akses Ditolak!",
        "text" => "Silakan lakukan verifikasi OTP terlebih dahulu."
    ];
    session_write_close();
    header("Location: lupaPassword.php");
    exit;
}

$tokenCsrf = (string) ($_POST['csrf_token'] ?? '');
$resetTokenPost = (string) ($_POST['reset_token'] ?? '');

if (
    empty($_SESSION['csrf_reset_password']) ||
    !hash_equals($_SESSION['csrf_reset_password'], $tokenCsrf) ||
    !hash_equals((string) $_SESSION['reset_verified_token'], $resetTokenPost)
) {
    $_SESSION['toast'] = [
        "icon" => "error",
        "title" => "Permintaan Tidak Valid!",
        "text" => "Token keamanan tidak sesuai. Silakan ulangi verifikasi OTP."
    ];
    session_write_close();
    header("Location: newPassword.php");
    exit;
}

$idUser = (int) $_SESSION['reset_verified_user_id'];
$newPassword = (string) ($_POST['new_password'] ?? '');
$confirmPassword = (string) ($_POST['confirm_password'] ?? '');

// Validasi password di sisi server
if ($newPassword === '' || $confirmPassword === '') {
    $_SESSION['toast'] = [
        "icon" => "error",
        "title" => "Data Belum Lengkap!",
        "text" => "Password baru dan konfirmasi password wajib diisi."
    ];
    session_write_close();
    header("Location: newPassword.php");
    exit;
}

if (strlen($newPassword) < 8) {
    $_SESSION['toast'] = [
        "icon" => "error",
        "title" => "Password Terlalu Pendek!",
        "text" => "Password baru harus memiliki minimal 8 karakter."
    ];
    session_write_close();
    header("Location: newPassword.php");
    exit;
}

if ($newPassword !== $confirmPassword) {
    $_SESSION['toast'] = [
        "icon" => "error",
        "title" => "Password Tidak Cocok!",
        "text" => "Konfirmasi password baru harus sama dengan password baru."
    ];
    session_write_close();
    header("Location: newPassword.php");
    exit;
}

// Pastikan pengguna aktif dan token reset memang sudah terverifikasi (used_at terisi)
$stmtCek = $db->prepare("
    SELECT u.id_user, u.status, t.id_reset, t.used_at
    FROM users u
    INNER JOIN password_reset_tokens t
        ON u.id_user = t.id_user
    WHERE u.id_user = ?
    LIMIT 1
");

if (!$stmtCek) {
    error_log("Cek reset user prepare error: " . $db->error);
    $_SESSION['toast'] = [
        "icon" => "error",
        "title" => "Terjadi Kesalahan!",
        "text" => "Sistem tidak dapat memproses pembaruan password."
    ];
    session_write_close();
    header("Location: newPassword.php");
    exit;
}

$stmtCek->bind_param("i", $idUser);
$stmtCek->execute();
$data = $stmtCek->get_result()->fetch_assoc();
$stmtCek->close();

if (!$data || (int) $data['status'] !== 1 || $data['used_at'] === null) {
    unset(
        $_SESSION['reset_email'],
        $_SESSION['reset_user_id'],
        $_SESSION['reset_otp_verified'],
        $_SESSION['reset_verified_user_id'],
        $_SESSION['reset_verified_token'],
        $_SESSION['reset_last_resend_ts']
    );
    $_SESSION['toast'] = [
        "icon" => "error",
        "title" => "Sesi Reset Tidak Valid!",
        "text" => "Silakan ajukan permintaan reset password kembali."
    ];
    session_write_close();
    header("Location: lupaPassword.php");
    exit;
}

$passwordHashBaru = authService()->hashCredential($newPassword);

try {
    $db->begin_transaction();

    // Perbarui password pada tabel users
    $stmtUpdate = $db->prepare("
        UPDATE users
        SET password = ?
        WHERE id_user = ?
    ");

    if (!$stmtUpdate) {
        throw new \RuntimeException("Gagal menyiapkan pembaruan password.");
    }

    $stmtUpdate->bind_param("si", $passwordHashBaru, $idUser);

    if (!$stmtUpdate->execute()) {
        $stmtUpdate->close();
        throw new \RuntimeException("Gagal memperbarui password pengguna.");
    }
    $stmtUpdate->close();

    // Hapus token reset agar OTP dan token dinyatakan tidak berlaku lagi
    $stmtHapusToken = $db->prepare("
        DELETE FROM password_reset_tokens
        WHERE id_user = ?
    ");

    if (!$stmtHapusToken) {
        throw new \RuntimeException("Gagal membersihkan token reset password.");
    }

    $stmtHapusToken->bind_param("i", $idUser);
    $stmtHapusToken->execute();
    $stmtHapusToken->close();

    $db->commit();
} catch (\Throwable $e) {
    $db->rollback();
    error_log("Proses new password error: " . $e->getMessage());

    $_SESSION['toast'] = [
        "icon" => "error",
        "title" => "Gagal Memperbarui Password!",
        "text" => "Terjadi kesalahan saat menyimpan password baru."
    ];
    session_write_close();
    header("Location: newPassword.php");
    exit;
}

// Bersihkan seluruh session reset password
unset(
    $_SESSION['reset_email'],
    $_SESSION['reset_user_id'],
    $_SESSION['reset_otp_verified'],
    $_SESSION['reset_verified_user_id'],
    $_SESSION['reset_verified_token'],
    $_SESSION['reset_last_resend_ts'],
    $_SESSION['csrf_reset_password']
);

session_regenerate_id(true);
$_SESSION['active_form'] = 'login';
$_SESSION['toast'] = [
    "icon" => "success",
    "title" => "Password Berhasil Diperbarui!",
    "text" => "Silakan login menggunakan password baru Anda."
];

session_write_close();
header("Location: form.php");
exit;
