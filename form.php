    <?php
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
    // echo $_SERVER['REQUEST_URI'];
    require_once __DIR__ . '/connect.php';
    require_once __DIR__ . '/auth.php';

    // Jika token perangkat memulihkan session saat halaman login dibuka, arahkan ke dashboard sesuai role.
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_SESSION['user_id'], $_SESSION['id_role'])) {
        if (rememberMeRestoreSession()) {
            $tujuanDashboard = dashboardUrlForRole((int) $_SESSION['id_role']);
            if ($tujuanDashboard !== null) {
                header('Location: ' . $tujuanDashboard);
                exit;
            }
        }
    }

    require_once __DIR__ . '/loginregis.php';
    // $toast = $_SESSION['toast'] ?? null;
    // unset($_SESSION['toast']);
    $requestedForm = $_GET['form'] ?? '';
    $activeForm = in_array($requestedForm, ['login', 'register'], true)
        ? $requestedForm
        : ($_SESSION['active_form'] ?? 'login');

    unset($_SESSION['active_form']);
    $toast = $_SESSION['toast'] ?? null;
    $redirectAfterToast = $_SESSION['redirect_after_toast'] ?? false;
    $oldRegister = $_SESSION['old_register'] ?? [];
    $registerErrors = $_SESSION['register_errors'] ?? [];

    unset($_SESSION['toast']);
    unset($_SESSION['redirect_after_toast']);
    unset($_SESSION['old_register'], $_SESSION['register_errors']);
    ?>


    <!DOCTYPE html>
    <html lang="id">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Buana Supply - Login & Registrasi</title>
        <link rel="stylesheet" href="asset/css/theme.css?v=<?= filemtime(__DIR__ . '/asset/css/theme.css') ?>">
        <link rel="stylesheet" href="asset/css/login.css?v=<?= filemtime(__DIR__ . '/asset/css/login.css') ?>">

    </head>

    <body class="auth-page">
        <main class="auth-container">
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

            <!-- PANEL KANAN -->
            <section class="auth-panel">

                <!-- LOGIN -->
                <div class="login <?= $activeForm === 'login' ? 'active' : '' ?>" id="login">
                    <form method="POST" action="form.php">

                        <div class="form-header">
                            <h2>Masuk ke akun Anda</h2>
                            <p>Masukkan username atau email dan password untuk melanjutkan.</p>
                        </div>

                        <div class="form-group">
                            <label for="username">Username atau email</label>
                            <input type="text" id="username" name="nama" placeholder="Masukkan username atau email" autocomplete="username" required>
                        </div>

                        <div class="form-group">
                            <label for="pwd">Password</label>

                            <div class="pass_box">
                                <input type="password" id="pwd" name="pwd" placeholder="Masukkan password" required>

                                <img src="asset/gambar/bahan/closeEye.png" alt="Tampilkan password" id="closeEye">
                            </div>
                        </div>
                        <div class="login-options">
                            <label class="remember-me">
                                <input type="checkbox" name="remember_me" id="remember_me">
                                <span>Ingat saya</span>
                            </label>

                            <div class="forgot-password">
                                <a href="lupaPassword.php">Lupa password?</a>
                            </div>
                        </div>
                        <button type="submit" name="action" value="login">
                            Masuk
                        </button>

                        <p class="form-switch">
                            Belum memiliki akun?
                            <a href="#" onclick="showForm('register', 'login'); return false;">
                                Daftar sekarang
                            </a>
                        </p>

                    </form>
                </div>

                <!-- REGISTER -->
                <div class="login <?= $activeForm === 'register' ? 'active' : '' ?>" id="register">
                    <form method="POST" action="form.php" id="registerForm" novalidate>

                        <div class="form-header">
                            <h2>Buat Akun Baru</h2>
                            <p>Daftarkan diri Anda untuk mulai berbelanja.</p>
                        </div>

                        <div class="form-group">
                            <label for="nma">Nama Lengkap</label>
                            <div class="input-status-wrap">
                                <input
                                    type="text"
                                    id="nma"
                                    name="nma"
                                    placeholder="Masukkan nama lengkap"
                                    maxlength="100"
                                    value="<?= htmlspecialchars((string) ($oldRegister['nma'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    data-server-error="<?= htmlspecialchars((string) ($registerErrors['nma'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                                <span class="input-status-icon" id="icon-nma" aria-hidden="true"></span>
                            </div>
                            <small class="validation-msg" id="msg-nma"></small>
                        </div>

                        <div class="form-group">
                            <label for="nma3">Username</label>
                            <div class="input-status-wrap">
                                <input
                                    type="text"
                                    id="nma3"
                                    name="nma3"
                                    placeholder="Buat username"
                                    maxlength="50"
                                    value="<?= htmlspecialchars((string) ($oldRegister['nma3'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    data-server-error="<?= htmlspecialchars((string) ($registerErrors['nma3'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                                <span class="input-status-icon" id="icon-nma3" aria-hidden="true"></span>
                            </div>
                            <small class="validation-msg" id="msg-nma3"></small>
                        </div>

                        <div class="form-group">
                            <label for="tlp">Nomor Telepon</label>
                            <div class="input-status-wrap">
                                <input
                                    type="tel"
                                    id="tlp"
                                    name="tlp"
                                    placeholder="Masukkan nomor telepon"
                                    maxlength="15"
                                    inputmode="numeric"
                                    value="<?= htmlspecialchars((string) ($oldRegister['tlp'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    data-server-error="<?= htmlspecialchars((string) ($registerErrors['tlp'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                                <span class="input-status-icon" id="icon-tlp" aria-hidden="true"></span>
                            </div>
                            <small class="validation-msg" id="msg-tlp"></small>
                        </div>

                        <div class="form-group">
                            <label for="mail">Email</label>
                            <div class="input-status-wrap">
                                <input
                                    type="email"
                                    id="mail"
                                    name="mail"
                                    placeholder="Masukkan email"
                                    maxlength="100"
                                    value="<?= htmlspecialchars((string) ($oldRegister['mail'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    data-server-error="<?= htmlspecialchars((string) ($registerErrors['mail'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                                <span class="input-status-icon" id="icon-mail" aria-hidden="true"></span>
                            </div>
                            <small class="validation-msg" id="msg-mail"></small>
                        </div>

                        <!-- PASSWORD -->
                        <div class="form-group">
                            <label for="pwd1">Password</label>
                            <div class="pass_box has-status">
                                <input
                                    type="password"
                                    id="pwd1"
                                    name="pw"
                                    placeholder="Buat password"
                                    data-server-error="<?= htmlspecialchars((string) ($registerErrors['pw'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                                <span class="input-status-icon" id="icon-pwd1" aria-hidden="true"></span>
                                <img src="asset/gambar/bahan/closeEye.png" alt="Tampilkan password" id="eyeRegister">
                            </div>
                            <small class="validation-msg" id="msg-pwd1"></small>
                        </div>

                        <!-- KONFIRMASI PASSWORD -->
                        <div class="form-group">
                            <label for="pwd2">Konfirmasi Password</label>
                            <div class="pass_box has-status">
                                <input
                                    type="password"
                                    id="pwd2"
                                    name="pwd2"
                                    placeholder="Ulangi password"
                                    data-server-error="<?= htmlspecialchars((string) ($registerErrors['pwd2'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                                <span class="input-status-icon" id="icon-pwd2" aria-hidden="true"></span>
                                <img src="asset/gambar/bahan/closeEye.png" alt="Tampilkan password" id="eyeConfirm">
                            </div>
                            <small class="validation-msg" id="msg-pwd2"></small>
                        </div>
                        <button type="submit" name="action" value="create">
                            Buat Akun
                        </button>

                        <p class="form-switch">
                            Sudah memiliki akun?
                            <a href="#" onclick="showForm('login', 'login'); return false;">
                                Masuk sekarang
                            </a>
                        </p>

                    </form>
                </div>

            </section>

        </main>
        <script src="node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>

        <!-- <script src="node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script> -->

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
                }).then(() => {
                    <?php if ($redirectAfterToast): ?>
                        window.location.href = <?= json_encode($redirectAfterToast) ?>;
                    <?php endif; ?>
                });
            </script>
        <?php endif; ?>

        <script src="asset/js/login.js?v=<?= filemtime(__DIR__ . '/asset/js/login.js') ?>"></script>
    </body>

    </html>
