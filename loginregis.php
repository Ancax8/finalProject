<?php

require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/vendor/autoload.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// ==========================================
// PROSES REGISTER DENGAN OTP EMAIL
// ==========================================

if (isset($_POST['action']) && $_POST['action'] === 'create') {

    $mailBerhasil = false;
    $nama = trim($_POST['nma'] ?? '');
    $username = trim($_POST['nma3'] ?? '');
    $telephone = trim($_POST['tlp'] ?? '');
    $email = strtolower(trim($_POST['mail'] ?? ''));
    $password = $_POST['pw'] ?? '';
    $confirmPassword = $_POST['pwd2'] ?? '';

    $registerErrors = [];
    $panjangNama = function_exists('mb_strlen') ? mb_strlen($nama, 'UTF-8') : strlen($nama);

    // ==========================================
    // VALIDASI DATA PER KOLOM
    // ==========================================
    if ($nama === '') {
        $registerErrors['nma'] = 'Nama lengkap tidak boleh kosong.';
    } elseif ($panjangNama < 3) {
        $registerErrors['nma'] = 'Nama lengkap minimal 3 karakter.';
    } elseif ($panjangNama > 100) {
        $registerErrors['nma'] = 'Nama lengkap maksimal 100 karakter.';
    }

    if ($username === '') {
        $registerErrors['nma3'] = 'Username tidak boleh kosong.';
    } elseif (strlen($username) < 3) {
        $registerErrors['nma3'] = 'Username minimal 3 karakter.';
    } elseif (strlen($username) > 50) {
        $registerErrors['nma3'] = 'Username maksimal 50 karakter.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $registerErrors['nma3'] = 'Username hanya boleh berisi huruf, angka, dan underscore (_).';
    }

    if ($telephone === '') {
        $registerErrors['tlp'] = 'Nomor telepon tidak boleh kosong.';
    } elseif (!preg_match('/^[0-9]+$/', $telephone)) {
        $registerErrors['tlp'] = 'Nomor telepon hanya boleh berisi angka.';
    } elseif (strlen($telephone) < 10 || strlen($telephone) > 15) {
        $registerErrors['tlp'] = 'Nomor telepon harus terdiri dari 10 sampai 15 digit.';
    }

    if ($email === '') {
        $registerErrors['mail'] = 'Email tidak boleh kosong.';
    } elseif (strlen($email) > 100) {
        $registerErrors['mail'] = 'Email maksimal 100 karakter.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $registerErrors['mail'] = 'Format email tidak valid.';
    }

    if ($password === '') {
        $registerErrors['pw'] = 'Password tidak boleh kosong.';
    } elseif (strlen($password) < 8) {
        $registerErrors['pw'] = 'Password minimal 8 karakter.';
    }

    if ($confirmPassword === '') {
        $registerErrors['pwd2'] = 'Konfirmasi password tidak boleh kosong.';
    } elseif ($password !== $confirmPassword) {
        $registerErrors['pwd2'] = 'Konfirmasi password tidak sesuai.';
    }

    if (!empty($registerErrors)) {
        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Data Pendaftaran Tidak Valid!",
            "text" => reset($registerErrors)
        ];
    } else {

        // ==========================================
        // CEK USERNAME DAN EMAIL DI USERS
        // ==========================================

        $cekUser = $db->prepare(
            "SELECT username, email FROM users
             WHERE username = ? OR email = ?
             LIMIT 2"
        );

        $cekUser->bind_param("ss", $username, $email);
        $cekUser->execute();

        $hasilUser = $cekUser->get_result();
        while ($rowUser = $hasilUser->fetch_assoc()) {
            if (strcasecmp((string) $rowUser['username'], $username) === 0) {
                $registerErrors['nma3'] = 'Username sudah digunakan.';
            }
            if (strcasecmp((string) $rowUser['email'], $email) === 0) {
                $registerErrors['mail'] = 'Email sudah digunakan.';
            }
        }

        if (!empty($registerErrors)) {

            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => "Data Sudah Digunakan!",
                "text" => reset($registerErrors)
            ];

        } else {

            // ==========================================
            // BERSIHKAN PENDING KEDALUWARSA & CEK REGISTRASI_PENDING
            // ==========================================

            $waktuSekarang = date('Y-m-d H:i:s');
            $hapusExpired = $db->prepare(
                "DELETE FROM registrasi_pending
                 WHERE otp_expires_at < ?"
            );
            if ($hapusExpired) {
                $hapusExpired->bind_param("s", $waktuSekarang);
                $hapusExpired->execute();
                $hapusExpired->close();
            }

            $cekPending = $db->prepare(
                "SELECT username, email FROM registrasi_pending
                 WHERE username = ? OR email = ?
                 LIMIT 2"
            );

            $cekPending->bind_param("ss", $username, $email);
            $cekPending->execute();

            $hasilPending = $cekPending->get_result();
            while ($rowPendingCek = $hasilPending->fetch_assoc()) {
                if (strcasecmp((string) $rowPendingCek['username'], $username) === 0) {
                    $registerErrors['nma3'] = 'Username sudah digunakan.';
                }
                if (strcasecmp((string) $rowPendingCek['email'], $email) === 0) {
                    $registerErrors['mail'] = 'Email sudah digunakan.';
                }
            }

            if (!empty($registerErrors)) {

                $_SESSION['toast'] = [
                    "icon" => "error",
                    "title" => "Pendaftaran Sedang Diproses!",
                    "text" => "Username atau email sudah digunakan pada pendaftaran yang belum diverifikasi."
                ];

            } else {

                // ==========================================
                // BUAT OTP 6 DIGIT
                // ==========================================

                $otp = (string) random_int(100000, 999999);

                // Hash password dan OTP
                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $otpHash = password_hash(
                    $otp,
                    PASSWORD_DEFAULT
                );

                // OTP berlaku 5 menit
                $otpExpires = date(
                    'Y-m-d H:i:s',
                    time() + 300
                );

                $otpLastSent = date('Y-m-d H:i:s');

                // ==========================================
                // SIMPAN DATA SEMENTARA
                // ==========================================

                $insert = $db->prepare(
                    "INSERT INTO registrasi_pending
                    (
                        fullname,
                        telephone,
                        email,
                        username,
                        password,
                        otp_hash,
                        otp_expires_at,
                        otp_last_sent_at,
                        otp_attempts
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)"
                );

                $insert->bind_param(
                    "ssssssss",
                    $nama,
                    $telephone,
                    $email,
                    $username,
                    $passwordHash,
                    $otpHash,
                    $otpExpires,
                    $otpLastSent
                );

                if ($insert->execute()) {

                    $idPending = (int) $db->insert_id;

                    if ($idPending <= 0) {
                        $cariPending = $db->prepare(
                            "SELECT id_pending FROM registrasi_pending
                             WHERE email = ?
                             ORDER BY id_pending DESC
                             LIMIT 1"
                        );
                        if ($cariPending) {
                            $cariPending->bind_param("s", $email);
                            $cariPending->execute();
                            $rowPending = $cariPending->get_result()->fetch_assoc();
                            $idPending = (int) ($rowPending['id_pending'] ?? 0);
                            $cariPending->close();
                        }
                    }

                    // ==========================================
                    // KIRIM EMAIL OTP
                    // ==========================================

                    try {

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
                            throw new Exception(
                                'Konfigurasi email belum tersedia.'
                            );
                        }

                        $mail->setFrom(
                            $mail->Username,
                            'Buana Supply'
                        );

                        $mail->addAddress($email, $nama);

                        $mail->isHTML(true);
                        $mail->Subject = 'Kode Verifikasi E-commerce ATK';

                        $mail->Body = '
                            <div style="font-family:Arial,sans-serif;">
                                <h2>Verifikasi Email</h2>
                                <p>Halo ' .
                                htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') .
                                ',</p>
                                <p>Gunakan kode OTP berikut untuk
                                menyelesaikan pendaftaran akun kamu:</p>

                                <h1 style="letter-spacing:8px;color:#102B5C;">'
                                . $otp .
                                '</h1>

                                <p>Kode berlaku selama 5 menit.</p>
                                <p>Jangan berikan kode ini kepada siapa pun.</p>
                                <p>Salam,<br>Buana Supply</p>
                            </div>
                        ';

                        $mail->AltBody =
                            "Kode OTP kamu: $otp. Berlaku selama 5 menit.";

                        $mail->send();

                        $_SESSION['pending_id'] = $idPending;

                        $_SESSION['toast'] = [
                            "icon" => "success",
                            "title" => "Kode OTP Terkirim!",
                            "text" => "Silakan periksa email kamu untuk melakukan verifikasi."
                        ];

                        $mailBerhasil = true;

                    } catch (\Throwable $e) {

                        error_log("Gagal mengirim OTP: " . $e->getMessage());

                        // Simpan pesan error sementara untuk debugging
                        $pesanErrorEmail = $e->getMessage();

                        $mailBerhasil = false;
                    }

                    // ==========================================
                    // HAPUS DATA JIKA EMAIL GAGAL DIKIRIM
                    // ==========================================

                    if (!$mailBerhasil) {

                        $hapus = $db->prepare(
                            "DELETE FROM registrasi_pending
                             WHERE id_pending = ?"
                        );

                        $hapus->bind_param("i", $idPending);
                        $hapus->execute();
                        $hapus->close();

                        $_SESSION['toast'] = [
                            "icon" => "error",
                            "title" => "Email Gagal Dikirim!",
                            "text" => "Penyebab: " . ($pesanErrorEmail ?? "Kesalahan tidak diketahui.")
                        ];

                    }

                } else {

                    if ($insert->errno === 1062) {
                        $_SESSION['toast'] = [
                            "icon" => "error",
                            "title" => "Data Sudah Digunakan!",
                            "text" => "Username atau email sedang diproses atau sudah terdaftar."
                        ];
                    } else {
                        error_log(
                            "Register pending error: " . $insert->error
                        );

                        $_SESSION['toast'] = [
                            "icon" => "error",
                            "title" => "Pendaftaran Gagal!",
                            "text" => "Terjadi kesalahan saat menyimpan data."
                        ];
                    }
                }

                $insert->close();
            }

            $cekPending->close();
        }

        $cekUser->close();
    }

    // ==========================================
    // REDIRECT
    // ==========================================

    if ($mailBerhasil === true && !empty($_SESSION['pending_id'])) {
        unset($_SESSION['old_register'], $_SESSION['register_errors']);
        session_write_close();
        header("Location: verifikasiOTP.php");
        exit;
    }

    // Simpan hanya input non-sensitif agar pengguna tidak perlu mengisi ulang
    $_SESSION['old_register'] = [
        'nma' => $nama,
        'nma3' => $username,
        'tlp' => $telephone,
        'mail' => $email
    ];
    $_SESSION['register_errors'] = $registerErrors;
    $_SESSION['active_form'] = 'register';
    session_write_close();
    header("Location: form.php");
    exit;
}


// ==========================================
// PROSES LOGIN BERDASARKAN ROLE
// ==========================================

if (isset($_POST['action']) && $_POST['action'] === 'login') {

    $usernameOrEmail = trim($_POST['nama'] ?? '');
    $password = $_POST['pwd'] ?? '';

    // Cari akun berdasarkan username atau email
    $stmt = $db->prepare(
        "SELECT
        u.id_user,
        u.id_role,
        u.fullname,
        u.email,
        u.username,
        u.password,
        u.status,
        u.gambar,
        r.role_name
     FROM users u
     INNER JOIN roles r ON u.id_role = r.id_role
     WHERE u.username = ? OR u.email = ?
     LIMIT 1"
    );

    if (!$stmt) {
        error_log("Login prepare error: " . $db->error);

        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Terjadi Kesalahan!",
            "text" => "Sistem tidak dapat memproses login."
        ];

        header("Location: form.php");
        exit;
    }

    $stmt->bind_param("ss", $usernameOrEmail, $usernameOrEmail);
    $stmt->execute();

    $hasil = $stmt->get_result();
    $user = $hasil->fetch_assoc();

    // ==========================================
    // VALIDASI AKUN
    // ==========================================

    if (!$user) {

        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Login Gagal!",
            "text" => "Username atau password tidak sesuai."
        ];

    } elseif ((int) $user['status'] !== 1) {

        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Akun Tidak Aktif!",
            "text" => "Silakan hubungi administrator."
        ];

    } elseif (!password_verify($password, $user['password'])) {

        $_SESSION['toast'] = [
            "icon" => "error",
            "title" => "Login Gagal!",
            "text" => "Username atau password tidak sesuai."
        ];

    } else {

        // ==========================================
        // LOGIN BERHASIL
        // ==========================================

        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id_user'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nama'] = $user['fullname'];
        $_SESSION['id_role'] = $user['id_role'];
        $_SESSION['role_name'] = $user['role_name'];
        $_SESSION['gambar'] = $user['gambar'];
        // ==========================================
        // REDIRECT BERDASARKAN ROLE
        // ==========================================

        switch ((int) $user['id_role']) {

            case 1:
                $tujuan = "dashboardSuper.php";
                break;

            case 2:
                $tujuan = "dashboardAdmin.php";
                break;

            case 3:
                $tujuan = "dashboardAkuntan.php";
                break;

            case 4:
                $tujuan = "pages/dashboardUser.php";
                break;

            default:
                $tujuan = null;
                break;
        }

        if ($tujuan !== null) {

            $_SESSION['toast'] = [
                "icon" => "success",
                "title" => "Login Berhasil!",
                "text" => "Selamat datang, " . $user['fullname'] . "!"
            ];

            $_SESSION['redirect_after_toast'] = $tujuan;

        } else {

            $_SESSION['toast'] = [
                "icon" => "error",
                "title" => "Role Tidak Dikenali!",
                "text" => "Silakan hubungi administrator."
            ];
        }
    }

    $stmt->close();

    header("Location: form.php");
    exit;
}

?>