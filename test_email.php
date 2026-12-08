
<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/vendor/autoload.php';

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = getenv('MAIL_USERNAME');
    $mail->Password   = getenv('MAIL_APP_PASSWORD');
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;
    $mail->CharSet    = 'UTF-8';

    $mail->setFrom($mail->Username, 'Buana Supply');
    $mail->addAddress($mail->Username);

    $mail->isHTML(true);
    $mail->Subject = 'Tes Email E-commerce ATK';
    $mail->Body = '
        <h2>Halo!</h2>
        <p>Email berhasil dikirim menggunakan PHPMailer.</p>
        <p>Konfigurasi SMTP Gmail sudah berjalan.</p>
    ';

    $mail->send();

    echo 'BERHASIL! Email tes sudah dikirim.';

} catch (Exception $e) {
    echo 'GAGAL: ' . htmlspecialchars($mail->ErrorInfo);
}
