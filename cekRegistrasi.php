<?php

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'valid' => false,
        'message' => 'Metode permintaan tidak diizinkan.'
    ]);
    exit;
}

require_once __DIR__ . '/connect.php';

// Baca input JSON atau form-urlencoded
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!is_array($data)) {
    $data = $_POST;
}

$type = trim((string) ($data['type'] ?? ''));
$value = trim((string) ($data['value'] ?? ''));

if ($type === 'username') {
    if ($value === '') {
        echo json_encode([
            'valid' => false,
            'message' => 'Username tidak boleh kosong.'
        ]);
        exit;
    }

    if (strlen($value) < 3) {
        echo json_encode([
            'valid' => false,
            'message' => 'Username minimal 3 karakter.'
        ]);
        exit;
    }

    if (strlen($value) > 50) {
        echo json_encode([
            'valid' => false,
            'message' => 'Username maksimal 50 karakter.'
        ]);
        exit;
    }

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $value)) {
        echo json_encode([
            'valid' => false,
            'message' => 'Username hanya boleh berisi huruf, angka, dan underscore (_).'
        ]);
        exit;
    }

    // Cek di tabel users
    $cekUser = $db->prepare("SELECT id_user FROM users WHERE username = ? LIMIT 1");
    if (!$cekUser) {
        http_response_code(500);
        echo json_encode([
            'valid' => false,
            'message' => 'Gagal memeriksa ketersediaan username.'
        ]);
        exit;
    }

    $cekUser->bind_param("s", $value);
    $cekUser->execute();
    $adaUser = $cekUser->get_result()->num_rows > 0;
    $cekUser->close();

    if ($adaUser) {
        echo json_encode([
            'valid' => false,
            'message' => 'Username sudah digunakan.'
        ]);
        exit;
    }

    // Cek di tabel registrasi_pending yang masih aktif
    $waktuSekarang = date('Y-m-d H:i:s');
    $cekPending = $db->prepare(
        "SELECT id_pending FROM registrasi_pending
         WHERE username = ? AND otp_expires_at >= ?
         LIMIT 1"
    );
    if (!$cekPending) {
        http_response_code(500);
        echo json_encode([
            'valid' => false,
            'message' => 'Gagal memeriksa ketersediaan username.'
        ]);
        exit;
    }

    $cekPending->bind_param("ss", $value, $waktuSekarang);
    $cekPending->execute();
    $adaPending = $cekPending->get_result()->num_rows > 0;
    $cekPending->close();

    if ($adaPending) {
        echo json_encode([
            'valid' => false,
            'message' => 'Username sudah digunakan.'
        ]);
        exit;
    }

    echo json_encode([
        'valid' => true,
        'message' => 'Username tersedia.'
    ]);
    exit;
}

if ($type === 'email') {
    $email = strtolower($value);

    if ($email === '') {
        echo json_encode([
            'valid' => false,
            'message' => 'Email tidak boleh kosong.'
        ]);
        exit;
    }

    if (strlen($email) > 100) {
        echo json_encode([
            'valid' => false,
            'message' => 'Email maksimal 100 karakter.'
        ]);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode([
            'valid' => false,
            'message' => 'Format email tidak valid.'
        ]);
        exit;
    }

    // Cek di tabel users
    $cekUser = $db->prepare("SELECT id_user FROM users WHERE email = ? LIMIT 1");
    if (!$cekUser) {
        http_response_code(500);
        echo json_encode([
            'valid' => false,
            'message' => 'Gagal memeriksa ketersediaan email.'
        ]);
        exit;
    }

    $cekUser->bind_param("s", $email);
    $cekUser->execute();
    $adaUser = $cekUser->get_result()->num_rows > 0;
    $cekUser->close();

    if ($adaUser) {
        echo json_encode([
            'valid' => false,
            'message' => 'Email sudah digunakan.'
        ]);
        exit;
    }

    // Cek di tabel registrasi_pending yang masih aktif
    $waktuSekarang = date('Y-m-d H:i:s');
    $cekPending = $db->prepare(
        "SELECT id_pending FROM registrasi_pending
         WHERE email = ? AND otp_expires_at >= ?
         LIMIT 1"
    );
    if (!$cekPending) {
        http_response_code(500);
        echo json_encode([
            'valid' => false,
            'message' => 'Gagal memeriksa ketersediaan email.'
        ]);
        exit;
    }

    $cekPending->bind_param("ss", $email, $waktuSekarang);
    $cekPending->execute();
    $adaPending = $cekPending->get_result()->num_rows > 0;
    $cekPending->close();

    if ($adaPending) {
        echo json_encode([
            'valid' => false,
            'message' => 'Email sudah digunakan.'
        ]);
        exit;
    }

    echo json_encode([
        'valid' => true,
        'message' => 'Email tersedia.'
    ]);
    exit;
}

http_response_code(400);
echo json_encode([
    'valid' => false,
    'message' => 'Jenis pemeriksaan tidak dikenali.'
]);
exit;
