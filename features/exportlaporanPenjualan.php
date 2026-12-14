<?php

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

require_once __DIR__ . '/../auth.php';
wajibLogin([1]);

require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../vendor/autoload.php';

// ==========================================
// AMBIL DAN VALIDASI FILTER TANGGAL
// ==========================================

$tanggalMulai = $_GET['tanggal_mulai'] ?? '';
$tanggalAkhir = $_GET['tanggal_akhir'] ?? '';

function validasiTanggalExport($tanggal)
{
    if ($tanggal === '') {
        return true;
    }

    $format = DateTime::createFromFormat('!Y-m-d', $tanggal);

    return $format && $format->format('Y-m-d') === $tanggal;
}

if (
    !validasiTanggalExport($tanggalMulai) ||
    !validasiTanggalExport($tanggalAkhir)
) {
    exit('Format tanggal tidak valid.');
}

if (
    $tanggalMulai !== '' &&
    $tanggalAkhir !== '' &&
    $tanggalMulai > $tanggalAkhir
) {
    exit('Tanggal mulai tidak boleh melebihi tanggal akhir.');
}

// ==========================================
// KONDISI FILTER TANGGAL
// ==========================================

$filterTanggal = "
    AND (? = '' OR p.tanggal_pesanan >= ?)
    AND (? = '' OR p.tanggal_pesanan < DATE_ADD(?, INTERVAL 1 DAY))
";

// ==========================================
// AMBIL RINGKASAN PENJUALAN
// ==========================================

$sqlRingkasan = "
    SELECT
        COUNT(*) AS total_transaksi,
        COALESCE(SUM(p.total_harga), 0) AS total_penjualan
    FROM pesanan p
    INNER JOIN pembayaran pb ON pb.id_pesanan = p.id_pesanan
    WHERE pb.status_pembayaran = 'berhasil'
    $filterTanggal
";

$stmtRingkasan = $db->prepare($sqlRingkasan);

if (!$stmtRingkasan) {
    exit('Gagal menyiapkan ringkasan: ' . $db->error);
}

$stmtRingkasan->bind_param(
    'ssss',
    $tanggalMulai,
    $tanggalMulai,
    $tanggalAkhir,
    $tanggalAkhir
);

if (!$stmtRingkasan->execute()) {
    exit('Gagal mengambil ringkasan: ' . $stmtRingkasan->error);
}

$dataRingkasan = $stmtRingkasan->get_result()->fetch_assoc();

$totalTransaksi = (int) $dataRingkasan['total_transaksi'];
$totalPenjualan = (float) $dataRingkasan['total_penjualan'];

$stmtRingkasan->close();

// ==========================================
// AMBIL TOTAL BARANG TERJUAL
// ==========================================

$sqlBarang = "
    SELECT COALESCE(SUM(dp.jumlah), 0) AS barang_terjual
    FROM detail_pesanan dp
    INNER JOIN pesanan p
        ON dp.id_pesanan = p.id_pesanan
    INNER JOIN pembayaran pb
        ON pb.id_pesanan = p.id_pesanan
    WHERE pb.status_pembayaran = 'berhasil'
    $filterTanggal
";

$stmtBarang = $db->prepare($sqlBarang);

if (!$stmtBarang) {
    exit('Gagal menyiapkan data barang: ' . $db->error);
}

$stmtBarang->bind_param(
    'ssss',
    $tanggalMulai,
    $tanggalMulai,
    $tanggalAkhir,
    $tanggalAkhir
);

if (!$stmtBarang->execute()) {
    exit('Gagal mengambil data barang: ' . $stmtBarang->error);
}

$dataBarang = $stmtBarang->get_result()->fetch_assoc();

$barangTerjual = (int) $dataBarang['barang_terjual'];

$stmtBarang->close();

// ==========================================
// AMBIL RIWAYAT PENJUALAN
// ==========================================

$sqlRiwayat = "
    SELECT
        p.id_pesanan,
        p.kode_pesanan,
        p.tanggal_pesanan,
        p.total_harga,
        p.status_pesanan,
        COALESCE(u.fullname, 'Akun dihapus') AS fullname
    FROM pesanan p
    LEFT JOIN users u
        ON p.id_pengguna = u.id_user
    INNER JOIN pembayaran pb
        ON pb.id_pesanan = p.id_pesanan
    WHERE pb.status_pembayaran = 'berhasil'
    $filterTanggal
    ORDER BY p.tanggal_pesanan DESC, p.id_pesanan DESC
";

$stmtRiwayat = $db->prepare($sqlRiwayat);

if (!$stmtRiwayat) {
    exit('Gagal menyiapkan riwayat: ' . $db->error);
}

$stmtRiwayat->bind_param(
    'ssss',
    $tanggalMulai,
    $tanggalMulai,
    $tanggalAkhir,
    $tanggalAkhir
);

if (!$stmtRiwayat->execute()) {
    exit('Gagal mengambil riwayat: ' . $stmtRiwayat->error);
}

$result = $stmtRiwayat->get_result();

// ==========================================
// MEMBUAT FILE EXCEL
// ==========================================

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

$sheet->setTitle('Laporan Penjualan');

// Judul laporan
$sheet->setCellValue('A1', 'LAPORAN PENJUALAN E-COMMERCE ATK');
$sheet->mergeCells('A1:F1');

// Periode laporan
$periode = 'Semua Tanggal';

if ($tanggalMulai !== '' || $tanggalAkhir !== '') {
    $periode =
        ($tanggalMulai !== '' ? $tanggalMulai : 'Awal') .
        ' sampai ' .
        ($tanggalAkhir !== '' ? $tanggalAkhir : 'Sekarang');
}

$sheet->setCellValue('A2', 'Periode: ' . $periode);
$sheet->mergeCells('A2:F2');

// Ringkasan laporan
$sheet->setCellValue('A4', 'Total Transaksi');
$sheet->setCellValue('B4', $totalTransaksi);

$sheet->setCellValue('C4', 'Total Penjualan');
$sheet->setCellValue('D4', $totalPenjualan);

$sheet->setCellValue('E4', 'Barang Terjual');
$sheet->setCellValue('F4', $barangTerjual);

// Format nominal rupiah
$sheet->getStyle('D4')
    ->getNumberFormat()
    ->setFormatCode('"Rp" #,##0');

// Header tabel
$header = [
    'No.',
    'Kode Pesanan',
    'Tanggal',
    'Pelanggan',
    'Total Penjualan (Rp)',
    'Status'
];

$sheet->fromArray($header, null, 'A7');

// Isi tabel
$nomor = 1;
$baris = 8;

while ($row = $result->fetch_assoc()) {

    $sheet->setCellValue('A' . $baris, $nomor++);

    $sheet->setCellValue(
        'B' . $baris,
        $row['kode_pesanan']
    );

    $sheet->setCellValue(
        'C' . $baris,
        date('d/m/Y H:i', strtotime($row['tanggal_pesanan']))
    );

    $sheet->setCellValue(
        'D' . $baris,
        $row['fullname']
    );

    $sheet->setCellValue(
        'E' . $baris,
        (float) $row['total_harga']
    );

    $sheet->setCellValue(
        'F' . $baris,
        $row['status_pesanan']
    );

    $baris++;
}

$stmtRiwayat->close();

// ==========================================
// STYLING EXCEL
// ==========================================

// Judul
$sheet->getStyle('A1:F1')->applyFromArray([
    'font' => [
        'bold' => true,
        'size' => 16,
        'color' => ['rgb' => 'FFFFFF']
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '247B87']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ]
]);

$sheet->getRowDimension(1)->setRowHeight(30);

// Periode
$sheet->getStyle('A2')->applyFromArray([
    'font' => [
        'italic' => true,
        'size' => 11
    ]
]);

// Ringkasan
$sheet->getStyle('A4:F4')->applyFromArray([
    'font' => [
        'bold' => true
    ],
    'alignment' => [
        'vertical' => Alignment::VERTICAL_CENTER
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => 'D9E1E5']
        ]
    ]
]);

// Header tabel
$sheet->getStyle('A7:F7')->applyFromArray([
    'font' => [
        'bold' => true,
        'color' => ['rgb' => 'FFFFFF']
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '247B87']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => 'D9E1E5']
        ]
    ]
]);

// Border isi tabel
if ($baris > 8) {
    $sheet->getStyle('A8:F' . ($baris - 1))
        ->getBorders()
        ->getAllBorders()
        ->setBorderStyle(Border::BORDER_THIN);

    $sheet->getStyle('E8:E' . ($baris - 1))
        ->getNumberFormat()
        ->setFormatCode('"Rp" #,##0');
}

// Lebar kolom otomatis
foreach (range('A', 'F') as $kolom) {
    $sheet->getColumnDimension($kolom)->setAutoSize(true);
}

// Freeze header
$sheet->freezePane('A8');

// ==========================================
// DOWNLOAD EXCEL
// ==========================================

$namaFile = 'Laporan_Penjualan_' .
    ($tanggalMulai !== '' ? $tanggalMulai : 'semua') .
    '_sampai_' .
    ($tanggalAkhir !== '' ? $tanggalAkhir : 'sekarang') .
    '.xlsx';

// Bersihkan output buffer
while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

header(
    'Content-Disposition: attachment; filename="' . $namaFile . '"'
);

header('Cache-Control: max-age=0');
header('Pragma: public');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');

$spreadsheet->disconnectWorksheets();

exit;
