<?php

require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/auth.php';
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
                $otpBaru = authService()->generateOtp();
                $otpHashBaru = authService()->hashCredential($otpBaru);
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
            if (authService()->verifyCredential($otp, (string) $pending['otp_hash'])) {

                // Simpan user setelah OTP valid
                $insertUser = $db->prepare(
                    "INSERT INTO users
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
    <link rel="stylesheet" href="asset/css/login.css?v=<?= filemtime(__DIR__ . '/asset/css/login.css') ?>">
</head>

<body class="auth-page">

<div class="auth-layout">
    <aside class="auth-brand" aria-label="Buana Supply">
    <a class="auth-brand__identity" href="form.php" aria-label="Buana Supply, beranda autentikasi">
        <span class="auth-brand__logo"><img src="asset/gambar/bahan/logo.jpeg" alt=""></span>
        <span class="auth-brand__name"><strong>Buana Supply</strong><small>Perlengkapan kantor & ATK</small></span>
    </a>

    <div class="auth-brand__message">
        <span class="auth-brand__eyebrow">Belanja kebutuhan kerja</span>
        <h1>Lengkapi Kebutuhan ATK Anda dengan Mudah</h1>
        <p>Temukan perlengkapan belajar dan bekerja dalam satu tempat.</p>
    </div>

    <div class="auth-brand__stilllife" aria-hidden="true">
        <svg viewBox="0 0 520 330" role="presentation" xmlns="http://www.w3.org/2000/svg">
            <ellipse cx="265" cy="287" rx="205" ry="22" fill="#0D203B" opacity=".54"/>
            <path d="M95 230 338 230 381 268 137 268Z" fill="#E8DFCE"/>
            <path d="M137 268h244v13H137z" fill="#C7BBA7"/>
            <path d="m112 72 115-18 32 178-114 20z" fill="#F5F1E8"/>
            <path d="m123 88 90-14 22 132-88 14z" fill="#FFF"/>
            <path d="m144 117 52-9M148 141l56-9M152 165l48-8" stroke="#D8D1C5" stroke-width="5" stroke-linecap="round"/>
            <path d="m305 62 18-7 69 161-19 8z" fill="#C76B3D"/>
            <path d="m305 62 18-7-8-19-18 7z" fill="#E3C7A8"/>
            <path d="m366 224 19-8 18 34-20 8z" fill="#172B4D"/>
            <path d="m257 158 19-3 18 93-20 4z" fill="#D2A84A"/>
            <path d="m257 158 19-3-4-17-19 3z" fill="#E8DFCE"/>
            <path d="M198 236h115v29H198z" fill="#172B4D"/>
            <path d="M210 229h92v13h-92z" fill="#C76B3D"/>
            <path d="M213 244h84v4h-84z" fill="#F5F1E8" opacity=".78"/>
            <path d="M218 253h74v4h-74z" fill="#F5F1E8" opacity=".45"/>
            <circle cx="407" cy="109" r="35" fill="#C76B3D" opacity=".18"/>
            <path d="M397 88h20v43h-20z" fill="#C76B3D"/>
            <path d="m397 88 10-12 10 12z" fill="#E8DFCE"/>
            <path d="m402 127 5 12 5-12z" fill="#172B4D"/>
        </svg>
    </div>

    <div class="auth-brand__footer"><span class="auth-brand__rule"></span><span>E-commerce ATK Buana Supply</span></div>
</aside>
    <section class="auth-content">
        <main class="auth-card otp-container">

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

</main>
    </section>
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
