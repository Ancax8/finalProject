<?php
require_once __DIR__ . '/auth.php';
wajibLogin([1, 2]);
require_once __DIR__ . '/connect.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$idPesanan = filter_input(INPUT_GET, 'id_pesanan', FILTER_VALIDATE_INT);
if (!$idPesanan || $idPesanan <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID pesanan tidak valid.']);
    exit;
}

$stmt = $db->prepare("
    SELECT nama_barang, harga, jumlah, subtotal
    FROM detail_pesanan
    WHERE id_pesanan = ?
    ORDER BY id_detail_pesanan ASC
");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal menyiapkan data detail.']);
    exit;
}

$stmt->bind_param('i', $idPesanan);
$stmt->execute();
$result = $stmt->get_result();
$items = [];

while ($row = $result->fetch_assoc()) {
    $items[] = [
        'nama_barang' => (string) $row['nama_barang'],
        'harga' => (float) $row['harga'],
        'jumlah' => (int) $row['jumlah'],
        'subtotal' => (float) $row['subtotal']
    ];
}
$stmt->close();

echo json_encode(['success' => true, 'items' => $items], JSON_INVALID_UTF8_SUBSTITUTE);
