<?php

require_once __DIR__ . '/connect.php';

// Lindungi halaman: tidak boleh dibuka langsung tanpa berhasil memverifikasi OTP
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

if (empty($_SESSION['csrf_reset_password'])) {
    $_SESSION['csrf_reset_password'] = bin2hex(random_bytes(32));
}

$csrfReset = $_SESSION['csrf_reset_password'];
$resetToken = (string) $_SESSION['reset_verified_token'];
$toast = $_SESSION['toast'] ?? null;

unset($_SESSION['toast']);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Password Baru - Buana Supply</title>
    <link rel="stylesheet" href="asset/css/theme.css?v=<?= filemtime(__DIR__ . '/asset/css/theme.css') ?>">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px;
            font-family: Arial, sans-serif;
            background-color: var(--color-bg-page);
            background-image:
                radial-gradient(circle at 10% 15%, rgba(11, 37, 89, 0.06) 0%, transparent 40%),
                radial-gradient(circle at 90% 85%, rgba(255, 107, 0, 0.07) 0%, transparent 40%);
            color: var(--color-text);
        }

        .new-password-container {
            width: 100%;
            max-width: 460px;
            padding: 38px 34px;
            background-color: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 18px;
            box-shadow: var(--shadow-card);
        }

        .logo-wrap {
            width: 70px;
            height: 70px;
            margin: 0 auto 18px;
            border-radius: 50%;
            background-color: var(--color-surface);
            border: 3px solid var(--color-accent);
            padding: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            box-shadow: var(--shadow-soft);
        }

        .logo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 50%;
            display: block;
        }

        .form-header {
            margin-bottom: 28px;
            text-align: center;
        }

        .form-header h2 {
            font-size: 26px;
            color: var(--color-primary);
            margin-bottom: 8px;
        }

        .form-header p {
            color: var(--color-text-muted);
            font-size: 14px;
            line-height: 1.6;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 20px;
        }

        .form-group label {
            font-size: 14px;
            font-weight: 600;
            color: var(--color-text-secondary);
        }

        .pass_box {
            position: relative;
            width: 100%;
        }

        .pass_box input {
            width: 100%;
            padding: 14px 48px 14px 15px;
            border: 1px solid var(--color-border);
            border-radius: 10px;
            outline: none;
            background-color: var(--color-surface-muted);
            color: var(--color-text);
            font-size: 15px;
            transition: border-color 0.2s, background-color 0.2s, box-shadow 0.2s;
        }

        .pass_box input::-ms-reveal,
        .pass_box input::-ms-clear {
            display: none;
        }

        .pass_box input:focus {
            border-color: var(--color-primary);
            background-color: var(--color-surface);
            box-shadow: 0 0 0 3px var(--color-focus-ring);
        }

        .pass_box img {
            position: absolute;
            width: 21px;
            height: 21px;
            object-fit: contain;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            z-index: 2;
            user-select: none;
        }

        .error-message {
            color: var(--color-danger);
            font-size: 12px;
            min-height: 16px;
        }

        .new-password-container button {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            background-color: var(--color-primary);
            color: var(--color-text-on-primary);
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: var(--shadow-soft);
            transition: background-color 0.2s;
        }

        .new-password-container button:hover {
            background-color: var(--color-primary-dark);
        }

        .back-login {
            margin-top: 22px;
            text-align: center;
            font-size: 14px;
        }

        .back-login a {
            color: var(--color-accent-text);
            font-weight: 600;
            text-decoration: none;
        }

        .back-login a:hover {
            color: var(--color-accent-hover);
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            .new-password-container {
                padding: 28px 20px;
            }

            .form-header h2 {
                font-size: 24px;
            }
        }
    </style>
</head>

<body>

    <main class="new-password-container">

        <div class="logo-wrap">
            <img src="asset/gambar/bahan/logo.jpeg" alt="Logo Buana Supply" width="58" height="58">
        </div>

        <form id="newPasswordForm" method="POST" action="prosesNewPassword.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfReset, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="reset_token" value="<?= htmlspecialchars($resetToken, ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-header">
                <h2>Buat Password Baru</h2>
                <p>Silakan masukkan password baru Anda dan konfirmasi password tersebut.</p>
            </div>

            <!-- Password Baru -->
            <div class="form-group">
                <label for="newPwd">Password Baru</label>

                <div class="pass_box">
                    <input
                        type="password"
                        id="newPwd"
                        name="new_password"
                        placeholder="Masukkan password baru (min. 8 karakter)"
                        required
                        autofocus
                    >

                    <img
                        src="asset/gambar/bahan/closeEye.png"
                        alt="Tampilkan password"
                        id="eyeNewPwd"
                    >
                </div>

                <span class="error-message" id="errorPassword"></span>
            </div>

            <!-- Konfirmasi Password -->
            <div class="form-group">
                <label for="confirmPwd">Konfirmasi Password Baru</label>

                <div class="pass_box">
                    <input
                        type="password"
                        id="confirmPwd"
                        name="confirm_password"
                        placeholder="Ulangi password baru"
                        required
                    >

                    <img
                        src="asset/gambar/bahan/closeEye.png"
                        alt="Tampilkan password"
                        id="eyeConfirmPwd"
                    >
                </div>

                <span class="error-message" id="errorConfirm"></span>
            </div>

            <button type="submit">
                Simpan Password
            </button>

            <p class="back-login">
                <a href="form.php">Kembali ke halaman Login</a>
            </p>

        </form>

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

    <script>
        // Mengambil elemen HTML
        const newPwd = document.getElementById("newPwd");
        const confirmPwd = document.getElementById("confirmPwd");

        const eyeNewPwd = document.getElementById("eyeNewPwd");
        const eyeConfirmPwd = document.getElementById("eyeConfirmPwd");

        const errorPassword = document.getElementById("errorPassword");
        const errorConfirm = document.getElementById("errorConfirm");

        const newPasswordForm = document.getElementById("newPasswordForm");

        // Fungsi Show / Hide Password
        function togglePassword(input, eye) {
            if (!input || !eye) return;

            if (input.type === "password") {
                input.type = "text";
                eye.src = "asset/gambar/bahan/openEye.png";
                eye.alt = "Sembunyikan password";
            } else {
                input.type = "password";
                eye.src = "asset/gambar/bahan/closeEye.png";
                eye.alt = "Tampilkan password";
            }
        }

        eyeNewPwd.onclick = function () {
            togglePassword(newPwd, eyeNewPwd);
        };

        eyeConfirmPwd.onclick = function () {
            togglePassword(confirmPwd, eyeConfirmPwd);
        };

        // Validasi Password
        function cekPassword() {
            if (newPwd.value.length < 8) {
                errorPassword.textContent = "Password minimal 8 karakter.";
            } else {
                errorPassword.textContent = "";
            }

            cekKonfirmasi();
        }

        // Validasi Konfirmasi Password
        function cekKonfirmasi() {
            if (confirmPwd.value === "") {
                errorConfirm.textContent = "";
                return;
            }

            if (confirmPwd.value !== newPwd.value) {
                errorConfirm.textContent = "Konfirmasi password tidak sesuai.";
            } else {
                errorConfirm.textContent = "";
            }
        }

        // Event Listener
        newPwd.addEventListener("input", cekPassword);
        confirmPwd.addEventListener("input", cekKonfirmasi);

        // Validasi ketika tombol Simpan ditekan
        newPasswordForm.addEventListener("submit", function (event) {
            if (newPwd.value.length < 8 || newPwd.value !== confirmPwd.value) {
                event.preventDefault();
                cekPassword();
                cekKonfirmasi();
            }
        });
    </script>

</body>
</html>
