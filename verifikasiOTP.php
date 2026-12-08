<?php

require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/vendor/autoload.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ambil dan bersihkan toast dari session agar tidak terbawa ke halaman lain
$toast = $_SESSION['toast'] ?? null;
unset($_SESSION['toast']);

// Pastikan ada pendaftaran yang menunggu verifikasi
if (empty($_SESSION['pending_id'])) {
    $_SESSION['active_form'] = 'register';
    $_SESSION['toast'] = [
        "icon" => "error",
        "title" => "Sesi Tidak Ditemukan!",
        "text" => "Silakan lakukan pendaftaran kembali."
    ];

    session_write_close();
    header("Location: form.php");
    exit;
}

$idPending = (int) $_SESSION['pending_id'];

// Ambil data pendaftaran sementara
$stmt = $db->prepare(
    "SELECT * FROM registrasi_pending
     WHERE id_pending = ?
     LIMIT 1"
);

$stmt->bind_param("i", $idPending);
$stmt->execute();

$hasil = $stmt->get_result();
$pending = $hasil->fetch_assoc();

$stmt->close();

if (!$pending) {
    unset($_SESSION['pending_id']);

    $_SESSION['active_form'] = 'register';
    $_SESSION['toast'] = [
        "icon" => "error",
        "title" => "Data Tidak Ditemukan!",
        "text" => "Silakan lakukan pendaftaran kembali."
    ];

    session_write_close();
    header("Location: form.php");
    exit;
}

// ==========================================
// PROSES VERIFIKASI DAN KIRIM ULANG OTP
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ==========================================
    // KIRIM ULANG OTP
    // ==========================================

    if (($_POST['action'] ?? '') === 'resend_otp') {

        // Periksa batas percobaan
        if ((int) $pending['otp_attempts'] >= 5) {

            $hapus = $db->prepare(
                "DELETE FROM registrasi_pending WHERE id_pending = ?"
            );

            $hapus->bind_param("i", $idPending);
            $hapus->execute();
            $hapus->close();

            unset($_SESSION['pending_id']);

            $_SESSION['active_form'] = 'register';
            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => "Batas Percobaan Habis!",
                "text" => "Batas percobaan OTP telah habis. Silakan daftar kembali."
            ];

            session_write_close();
            header("Location: form.php");
            exit;

        } else {

            // Periksa jeda pengiriman ulang 60 detik
            $waktuTerakhir = strtotime($pending['otp_last_sent_at']);

            if ($waktuTerakhir !== false && (time() - $waktuTerakhir) < 60) {

                $sisaWaktu = 60 - (time() - $waktuTerakhir);

                $error = "Silakan tunggu " . $sisaWaktu .
                         " detik sebelum meminta OTP baru.";

            } else {

                // Buat OTP baru
                $otpBaru = (string) random_int(100000, 999999);
                $otpHashBaru = password_hash($otpBaru, PASSWORD_DEFAULT);
                $otpExpiresBaru = date('Y-m-d H:i:s', time() + 300);
                $otpLastSentBaru = date('Y-m-d H:i:s');

                try {

                    // Kirim OTP baru melalui email
                    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

                    $mail->isSMTP();
                    $mail->Host = 'smtp.gmail.com';
                    $mail->SMTPAuth = true;
                    $mail->Username = getenv('MAIL_USERNAME');
                    $mail->Password = getenv('MAIL_APP_PASSWORD');
                    $mail->SMTPSecure =
                        \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port = 587;
                    $mail->CharSet = 'UTF-8';

                    if (!$mail->Username || !$mail->Password) {
                        throw new \Exception(
                            'Konfigurasi email belum tersedia.'
                        );
                    }

                    $mail->setFrom(
                        $mail->Username,
                        'Buana Supply'
                    );

                    $mail->addAddress(
                        $pending['email'],
                        $pending['fullname']
                    );

                    $mail->isHTML(true);
                    $mail->Subject = 'Kode OTP Baru - E-commerce ATK';

                    $mail->Body = '
                        <div style="font-family:Arial,sans-serif;">
                            <h2>Verifikasi Email</h2>
                            <p>Halo ' .
                            htmlspecialchars(
                                $pending['fullname'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) . ',</p>

                            <p>Berikut kode OTP baru untuk verifikasi akun:</p>

                            <h1 style="letter-spacing:8px;color:#102B5C;">'
                            . $otpBaru .
                            '</h1>

                            <p>Kode berlaku selama 5 menit.</p>
                            <p>Jangan berikan kode ini kepada siapa pun.</p>
                            <p>Salam,<br>Buana Supply</p>
                        </div>
                    ';

                    $mail->AltBody =
                        "Kode OTP baru kamu: $otpBaru. Berlaku selama 5 menit.";

                    $mail->send();

                    // Perbarui OTP setelah email berhasil dikirim (pakai waktu PHP yang sama)
                    $updateOtp = $db->prepare(
                        "UPDATE registrasi_pending
                         SET otp_hash = ?,
                             otp_expires_at = ?,
                             otp_last_sent_at = ?
                         WHERE id_pending = ?"
                    );

                    $updateOtp->bind_param(
                        "sssi",
                        $otpHashBaru,
                        $otpExpiresBaru,
                        $otpLastSentBaru,
                        $idPending
                    );

                    if (!$updateOtp->execute()) {
                        throw new \Exception(
                            "Gagal memperbarui OTP di database."
                        );
                    }

                    $updateOtp->close();

                    $success = "Kode OTP baru berhasil dikirim. Silakan periksa email kamu.";

                } catch (\Throwable $e) {

                    error_log(
                        "Resend OTP error: " . $e->getMessage()
                    );

                    $error = "Gagal mengirim OTP baru. Silakan coba kembali.";
                }
            }
        }

    } else {

        // ==========================================
        // VERIFIKASI OTP
        // ==========================================

        $otp = trim($_POST['otp'] ?? '');

        if (!preg_match('/^[0-9]{6}$/', $otp)) {

            $error = "Masukkan kode OTP yang terdiri dari 6 digit.";

        } elseif ((int) $pending['otp_attempts'] >= 5) {

            $error = "Batas percobaan OTP telah habis. Silakan daftar kembali.";

            $hapus = $db->prepare(
                "DELETE FROM registrasi_pending WHERE id_pending = ?"
            );

            $hapus->bind_param("i", $idPending);
            $hapus->execute();
            $hapus->close();

            unset($_SESSION['pending_id']);

        } elseif (strtotime($pending['otp_expires_at']) < time()) {

            $error = "Kode OTP sudah kedaluwarsa. Silakan kirim ulang OTP.";

        } else {

            // Tambahkan jumlah percobaan
            $updateAttempt = $db->prepare(
                "UPDATE registrasi_pending
                 SET otp_attempts = otp_attempts + 1
                 WHERE id_pending = ?"
            );

            $updateAttempt->bind_param("i", $idPending);
            $updateAttempt->execute();
            $updateAttempt->close();

            // Periksa OTP
            if (password_verify($otp, $pending['otp_hash'])) {

                // Simpan user setelah OTP valid
                $insertUser = $db->prepare(
                    "INSERT INTO Users
                    (
                        id_role,
                        fullname,
                        telephone,
                        email,
                        username,
                        password,
                        email_verified
                    )
                    VALUES (4, ?, ?, ?, ?, ?, 1)"
                );

                $insertUser->bind_param(
                    "sssss",
                    $pending['fullname'],
                    $pending['telephone'],
                    $pending['email'],
                    $pending['username'],
                    $pending['password']
                );

                if ($insertUser->execute()) {

                    $hapus = $db->prepare(
                        "DELETE FROM registrasi_pending
                         WHERE id_pending = ?"
                    );

                    $hapus->bind_param("i", $idPending);
                    $hapus->execute();
                    $hapus->close();

                    unset($_SESSION['pending_id']);

                    $_SESSION['active_form'] = 'login';

                    $_SESSION['toast'] = [
                        "icon" => "success",
                        "title" => "Email Berhasil Diverifikasi!",
                        "text" => "Akun berhasil dibuat. Silakan login."
                    ];

                    $insertUser->close();

                    session_write_close();
                    header("Location: form.php");
                    exit;

                } else {

                    if ($insertUser->errno === 1062) {
                        $error = "Username atau email sudah terdaftar.";
                    } else {
                        error_log(
                            "Insert user error: " . $insertUser->error
                        );
                        $error = "Gagal menyimpan akun. Silakan coba kembali.";
                    }
                }

                $insertUser->close();

            } else {

                $error = "Kode OTP salah. Silakan periksa kembali.";
            }
        }
    }

    // Ambil ulang data pending
    if (isset($_SESSION['pending_id'])) {

        $refresh = $db->prepare(
            "SELECT * FROM registrasi_pending
             WHERE id_pending = ?
             LIMIT 1"
        );

        $refresh->bind_param("i", $idPending);
        $refresh->execute();

        $pendingBaru = $refresh->get_result()->fetch_assoc();

        if ($pendingBaru) {
            $pending = $pendingBaru;
        }

        $refresh->close();
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Email - Buana Supply</title>
    <link rel="stylesheet" href="asset/css/theme.css?v=<?= filemtime(__DIR__ . '/asset/css/theme.css') ?>">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background-color: var(--color-bg-page);
            background-image:
                radial-gradient(circle at 10% 15%, rgba(11, 37, 89, 0.06) 0%, transparent 40%),
                radial-gradient(circle at 90% 85%, rgba(255, 107, 0, 0.07) 0%, transparent 40%);
            font-family: Arial, sans-serif;
            padding: 20px;
            color: var(--color-text);
        }

        .otp-container {
            width: 100%;
            max-width: 440px;
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            padding: 36px 32px;
            border-radius: 18px;
            box-shadow: var(--shadow-card);
            text-align: center;
        }

        .otp-logo-wrap {
            width: 70px;
            height: 70px;
            margin: 0 auto 16px;
            border-radius: 50%;
            background: var(--color-surface);
            border: 3px solid var(--color-accent);
            padding: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            box-shadow: var(--shadow-soft);
        }

        .otp-logo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 50%;
            display: block;
        }

        h2 {
            color: var(--color-primary);
            margin: 0 0 10px;
        }

        p {
            color: var(--color-text-muted);
            line-height: 1.6;
            margin: 6px 0;
            font-size: 14px;
        }

        input {
            width: 100%;
            padding: 15px;
            margin: 20px 0;
            border: 1px solid var(--color-border);
            border-radius: 10px;
            background: var(--color-surface-muted);
            color: var(--color-text);
            text-align: center;
            font-size: 24px;
            letter-spacing: 8px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s, background-color 0.2s;
        }

        input:focus {
            border-color: var(--color-primary);
            background: var(--color-surface);
            box-shadow: 0 0 0 3px var(--color-focus-ring);
        }

        button {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            background: var(--color-accent);
            color: var(--color-text-on-primary);
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        button:hover {
            background: var(--color-accent-hover);
        }

        .error {
            background: #fee2e2;
            color: #b91c1c;
            padding: 12px;
            border-radius: 8px;
            margin-top: 15px;
            font-size: 14px;
        }

        .email {
            font-weight: bold;
            color: var(--color-primary);
            font-size: 15px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
            padding: 12px;
            border-radius: 8px;
            margin-top: 15px;
            font-size: 14px;
        }

        .resend-button {
            background: var(--color-primary);
        }

        .resend-button:hover {
            background: var(--color-primary-dark);
        }

        .back-link {
            display: inline-block;
            margin-top: 18px;
            font-size: 13px;
            font-weight: 600;
            color: var(--color-primary);
            text-decoration: none;
        }

        .back-link:hover {
            color: var(--color-accent-hover);
            text-decoration: underline;
        }
    </style>
</head>

<body>

<div class="otp-container">

    <div class="otp-logo-wrap">
        <img src="asset/gambar/bahan/logo.jpeg" alt="Logo Buana Supply" width="58" height="58">
    </div>

    <h2>Verifikasi Email</h2>

    <p>
        Kami telah mengirimkan kode OTP ke:
    </p>

    <p class="email">
        <?= htmlspecialchars($pending['email']) ?>
    </p>

    <p>
        Masukkan kode OTP 6 digit yang kamu terima.
        Kode berlaku selama 5 menit.
    </p>

    <?php if (isset($error)): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>
    <?php if (isset($success)): ?>
        <div class="success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['pending_id'])): ?>

        <form method="POST">

            <input
                type="text"
                name="otp"
                maxlength="6"
                inputmode="numeric"
                pattern="[0-9]{6}"
                placeholder="000000"
                autocomplete="one-time-code"
                required
            >

            <button type="submit">
                Verifikasi Sekarang
            </button>

        </form>
        <form method="POST" style="margin-top: 12px;">
            <button
                type="submit"
                name="action"
                value="resend_otp"
                class="resend-button"
            >
                Kirim Ulang OTP
            </button>

        </form>
    <?php endif; ?>

    <a href="form.php" class="back-link">Kembali ke halaman Login / Registrasi</a>

</div>

<script src="node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
<?php if ($toast !== null): ?>
    <script>
        Swal.fire({
            toast: false,
            position: 'center',
            icon: <?= json_encode($toast['icon']) ?>,
            title: <?= json_encode($toast['title']) ?>,
            text: <?= json_encode($toast['text']) ?>,
            showConfirmButton: false,
            showCloseButton: true,
            timer: 2500,
            timerProgressBar: true
        });
    </script>
<?php endif; ?>

</body>
</html>
