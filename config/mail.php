<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Mengambil nilai environment variable dengan fallback $_SERVER dan $_ENV.
 */
function ambilEnvMail(string $nama): string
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

/**
 * Membuat instance PHPMailer yang sudah terkonfigurasi dengan SMTP proyek.
 */
function buatMailer(): PHPMailer
{
    $mailUsername = ambilEnvMail('MAIL_USERNAME');
    $mailPassword = ambilEnvMail('MAIL_APP_PASSWORD');

    if ($mailUsername === '' || $mailPassword === '') {
        throw new \RuntimeException('Konfigurasi email SMTP belum tersedia.');
    }

    $mail = new PHPMailer(true);

    // Konfigurasi SMTP Gmail
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = $mailUsername;
    $mail->Password   = $mailPassword;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;
    $mail->CharSet    = 'UTF-8';

    $mail->setFrom($mailUsername, 'Buana Supply');

    return $mail;
}

/**
 * Mengirim OTP verifikasi email registrasi (fungsi existing).
 */
function kirimOTP($emailTujuan, $namaPengguna, $kodeOTP)
{
    try {
        $mail = buatMailer();
        $mail->addAddress($emailTujuan, $namaPengguna);

        // Isi email
        $mail->isHTML(true);
        $mail->Subject = 'Kode Verifikasi Email - Buana Supply';

        $mail->Body = "
            <h2>Verifikasi Email Buana Supply</h2>
            <p>Halo, " . htmlspecialchars($namaPengguna, ENT_QUOTES, 'UTF-8') . ".</p>
            <p>Gunakan kode OTP berikut untuk memverifikasi akun:</p>
            <h1 style='letter-spacing:8px;'>"
            . htmlspecialchars($kodeOTP, ENT_QUOTES, 'UTF-8') .
            "</h1>
            <p>Kode ini berlaku selama 5 menit.</p>
            <p>Jangan bagikan kode ini kepada siapa pun.</p>
        ";

        $mail->AltBody = "Kode OTP Buana Supply: $kodeOTP. Berlaku selama 5 menit.";

        $mail->send();

        return true;
    } catch (\Throwable $e) {
        error_log('Email OTP gagal: ' . $e->getMessage());
        return false;
    }
}

/**
 * Mengirim OTP 6 digit untuk fitur Lupa Password / Reset Password.
 */
function kirimOTPResetPassword(string $emailTujuan, string $namaPengguna, string $kodeOTP): bool
{
    try {
        $mail = buatMailer();
        $mail->addAddress($emailTujuan, $namaPengguna);

        $namaAman = htmlspecialchars($namaPengguna, ENT_QUOTES, 'UTF-8');
        $otpAman = htmlspecialchars($kodeOTP, ENT_QUOTES, 'UTF-8');

        $mail->isHTML(true);
        $mail->Subject = 'Kode OTP Reset Password - Buana Supply';

        $mail->Body = '
            <div style="font-family:Arial,sans-serif;max-width:520px;margin:0 auto;padding:24px;border:1px solid #dce4f0;border-radius:12px;background:#ffffff;color:#0f172a;">
                <div style="border-bottom:3px solid #ff6b00;padding-bottom:12px;margin-bottom:20px;">
                    <h2 style="margin:0;color:#0b2559;">Buana Supply - Marketplace ATK</h2>
                    <p style="margin:4px 0 0;font-size:13px;color:#64748b;">Permintaan Reset Password</p>
                </div>
                <p style="font-size:14px;line-height:1.6;">Halo, <strong>' . $namaAman . '</strong>.</p>
                <p style="font-size:14px;line-height:1.6;">Kami menerima permintaan untuk mengatur ulang password akun Anda. Gunakan kode OTP 6 digit berikut:</p>
                <div style="margin:20px 0;padding:16px;text-align:center;background:#f4f7fb;border:1px dashed #0b2559;border-radius:10px;">
                    <span style="font-size:30px;font-weight:bold;letter-spacing:8px;color:#0b2559;">' . $otpAman . '</span>
                </div>
                <p style="font-size:13px;color:#334155;line-height:1.6;">Kode OTP ini berlaku selama <strong>5 menit</strong> dan hanya dapat digunakan satu kali.</p>
                <p style="font-size:13px;color:#dc2626;line-height:1.6;">Jangan pernah membagikan kode ini kepada siapa pun, termasuk pihak yang mengaku dari Buana Supply.</p>
                <p style="font-size:12px;color:#64748b;line-height:1.6;margin-top:20px;">Jika Anda tidak merasa mengajukan permintaan reset password, silakan abaikan email ini.</p>
                <hr style="border:none;border-top:1px solid #e2e8f0;margin:18px 0;">
                <p style="font-size:12px;color:#64748b;margin:0;">Salam hangat,<br><strong>Tim Buana Supply</strong></p>
            </div>
        ';

        $mail->AltBody = "Kode OTP Reset Password Buana Supply: $kodeOTP. Berlaku selama 5 menit. Jangan bagikan kode ini kepada siapa pun.";

        $mail->send();

        return true;
    } catch (\Throwable $e) {
        error_log('Email OTP Reset Password gagal: ' . $e->getMessage());
        return false;
    }
}
