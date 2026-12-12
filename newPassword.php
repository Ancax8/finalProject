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
        <main class="auth-card new-password-container">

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
    </section>
</div>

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
