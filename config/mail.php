
<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

function kirimOTP($emailTujuan, $namaPengguna, $kodeOTP)
{
    $mail = new PHPMailer(true);

    try {
        // Konfigurasi SMTP Gmail
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = getenv('MAIL_USERNAME');
        $mail->Password   = getenv('MAIL_APP_PASSWORD');
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->CharSet = 'UTF-8';

        // Pengirim dan penerima
        $mail->setFrom(
            getenv('MAIL_USERNAME'),
            'Buana Supply'
        );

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

    } catch (Exception $e) {
        error_log('Email OTP gagal: ' . $mail->ErrorInfo);
        return false;
    }
}
