<?php

require_once __DIR__ . '/connect.php';

if (empty($_SESSION['reset_email'])) {
    $_SESSION['toast'] = [
        "icon" => "error",
        "title" => "Sesi Tidak Ditemukan!",
        "text" => "Silakan masukkan email Anda terlebih dahulu."
    ];
    session_write_close();
    header("Location: lupaPassword.php");
    exit;
}

if (empty($_SESSION['csrf_reset_password'])) {
    $_SESSION['csrf_reset_password'] = bin2hex(random_bytes(32));
}

$csrfReset = $_SESSION['csrf_reset_password'];
$resetEmail = (string) $_SESSION['reset_email'];
$toast = $_SESSION['toast'] ?? null;
$resetError = $_SESSION['reset_otp_error'] ?? null;
$resetSuccess = $_SESSION['reset_otp_success'] ?? null;

unset($_SESSION['toast'], $_SESSION['reset_otp_error'], $_SESSION['reset_otp_success']);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi OTP Reset Password - Buana Supply</title>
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

        .email {
            font-weight: bold;
            color: var(--color-primary);
            font-size: 15px;
            word-break: break-word;
        }

        input[name="otp"] {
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

        input[name="otp"]:focus {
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

        .resend-button {
            background: var(--color-primary);
        }

        .resend-button:hover {
            background: var(--color-primary-dark);
        }

        .error {
            background: #fee2e2;
            color: #b91c1c;
            padding: 12px;
            border-radius: 8px;
            margin-top: 15px;
            font-size: 14px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
            padding: 12px;
            border-radius: 8px;
            margin-top: 15px;
            font-size: 14px;
        }

        .back-links {
            margin-top: 18px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .back-link {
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

    <main class="otp-container">

        <div class="otp-logo-wrap">
            <img src="asset/gambar/bahan/logo.jpeg" alt="Logo Buana Supply" width="58" height="58">
        </div>

        <h2>Verifikasi OTP Reset Password</h2>

        <p>Permintaan reset password diajukan untuk email:</p>

        <p class="email"><?= htmlspecialchars($resetEmail, ENT_QUOTES, 'UTF-8') ?></p>

        <p>Masukkan kode OTP 6 digit yang Anda terima. Kode berlaku selama 5 menit.</p>

        <?php if ($resetError !== null): ?>
            <div class="error">
                <?= htmlspecialchars($resetError, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($resetSuccess !== null): ?>
            <div class="success">
                <?= htmlspecialchars($resetSuccess, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="prosesVerifikasiReset.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfReset, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="verify_otp">

            <input
                type="text"
                name="otp"
                maxlength="6"
                inputmode="numeric"
                pattern="[0-9]{6}"
                placeholder="000000"
                autocomplete="one-time-code"
                required
                autofocus
            >

            <button type="submit">
                Verifikasi OTP
            </button>
        </form>

        <form method="POST" action="prosesVerifikasiReset.php" style="margin-top: 12px;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfReset, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="resend_otp">

            <button type="submit" class="resend-button">
                Kirim Ulang OTP
            </button>
        </form>

        <div class="back-links">
            <a href="lupaPassword.php" class="back-link">Gunakan email lain</a>
            <a href="form.php" class="back-link">Kembali ke halaman Login</a>
        </div>

    </main>

    <script src="node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <?php if ($toast !== null): ?>
        <script>
            Swal.fire({
                toast: false,
                position: 'center',
                icon: <?= json_encode($toast['icon'] ?? 'info') ?>,
                title: <?= json_encode($toast['title'] ?? '') ?>,
                text: <?= json_encode($toast['text'] ?? '') ?>,
                showConfirmButton: false,
                showCloseButton: true,
                timer: 3000,
                timerProgressBar: true
            });
        </script>
    <?php endif; ?>

</body>

</html>
