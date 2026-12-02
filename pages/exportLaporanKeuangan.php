
<?php

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

require_once __DIR__ . '/../auth.php';
wajibLogin([3]);

require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../vendor/autoload.php';

// Ambil tanggal dari URL.
$tanggalAwal = $_GET['tanggal_awal'] ?? '';
$tanggalAkhir = $_GET['tanggal_akhir'] ?? '';

// Validasi tanggal.
$formatTanggal = '/^\d{4}-\d{2}-\d{2}$/';

if (
    !preg_match($formatTanggal, $tanggalAwal) ||
    !preg_match($formatTanggal, $tanggalAkhir)
) {
    exit('Format tanggal tidak valid.');
}

if (
    !checkdate(
        (int) substr($tanggalAwal, 5, 2),
        (int) substr($tanggalAwal, 8, 2),
        (int) substr($tanggalAwal, 0, 4)
    ) ||
    !checkdate(
        (int) substr($tanggalAkhir, 5, 2),
        (int) substr($tanggalAkhir, 8, 2),
        (int) substr($tanggalAkhir, 0, 4)
    )
) {
    exit('Tanggal tidak valid.');
}

if ($tanggalAwal > $tanggalAkhir) {
    exit('Tanggal awal tidak boleh melebihi tanggal akhir.');
}

// Ambil data transaksi.
$stmt = $db->prepare("
    SELECT
        id_transaksi,
        id_pesanan,
        jenis_transaksi,
        kategori,
        keterangan,
        jumlah,
        tanggal_transaksi
    FROM transaksi_keuangan
    WHERE tanggal_transaksi >= ?
      AND tanggal_transaksi < DATE_ADD(?, INTERVAL 1 DAY)
    ORDER BY tanggal_transaksi DESC, id_transaksi DESC
");

if (!$stmt) {
    exit('Gagal menyiapkan data export: ' . $db->error);
}

$stmt->bind_param('ss', $tanggalAwal, $tanggalAkhir);

if (!$stmt->execute()) {
    exit('Gagal mengambil data export: ' . $stmt->error);
}

$result = $stmt->get_result();

// Membuat workbook Excel.
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

$sheet->setTitle('Laporan Keuangan');

// Judul laporan.
$sheet->setCellValue('A1', 'LAPORAN KEUANGAN E-COMMERCE ATK');
$sheet->mergeCells('A1:H1');

$sheet->setCellValue(
    'A2',
    'Periode: ' . $tanggalAwal . ' sampai ' . $tanggalAkhir
);
$sheet->mergeCells('A2:H2');

// Header tabel.
$header = [
    'No.',
    'ID Transaksi',
    'Tanggal',
    'Jenis Transaksi',
    'Kategori',
    'Keterangan',
    'ID Pesanan',
    'Jumlah (Rp)'
];

$sheet->fromArray($header, null, 'A4');

// Isi data transaksi.
$nomor = 1;
$baris = 5;

while ($row = $result->fetch_assoc()) {
    $sheet->setCellValue('A' . $baris, $nomor++);
    $sheet->setCellValue('B' . $baris, $row['id_transaksi']);
    $sheet->setCellValue(
        'C' . $baris,
        date('d/m/Y H:i', strtotime($row['tanggal_transaksi']))
    );
    $sheet->setCellValue('D' . $baris, $row['jenis_transaksi']);
    $sheet->setCellValue('E' . $baris, $row['kategori']);
    $sheet->setCellValue('F' . $baris, $row['keterangan'] ?? '-');
    $sheet->setCellValue('G' . $baris, $row['id_pesanan'] ?? '-');
    $sheet->setCellValue('H' . $baris, (float) $row['jumlah']);

    $baris++;
}

$stmt->close();

// Styling judul.
$sheet->getStyle('A1:H1')->applyFromArray([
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

// Styling periode.
$sheet->getStyle('A2')->applyFromArray([
    'font' => [
        'italic' => true,
        'size' => 11
    ]
]);

// Styling header tabel.
$sheet->getStyle('A4:H4')->applyFromArray([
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

// Border seluruh isi tabel.
if ($baris > 5) {
    $sheet->getStyle('A5:H' . ($baris - 1))
        ->getBorders()
        ->getAllBorders()
        ->setBorderStyle(Border::BORDER_THIN);

    // Format nominal rupiah.
    $sheet->getStyle('H5:H' . ($baris - 1))
        ->getNumberFormat()
        ->setFormatCode('"Rp" #,##0');
}

// Rata tengah beberapa kolom.
$sheet->getStyle('A4:E' . max(4, $baris - 1))
    ->getAlignment()
    ->setVertical(Alignment::VERTICAL_CENTER);

// Lebar kolom otomatis.
foreach (range('A', 'H') as $kolom) {
    $sheet->getColumnDimension($kolom)->setAutoSize(true);
}

// Freeze header tabel.
$sheet->freezePane('A5');

// Nama file Excel.
$namaFile = 'Laporan_Keuangan_' .
    $tanggalAwal . '_sampai_' . $tanggalAkhir . '.xlsx';

// Bersihkan output buffer sebelum mengirim file.
while (ob_get_level() > 0) {
    ob_end_clean();
}

// Header download XLSX.
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $namaFile . '"');
header('Cache-Control: max-age=0');
header('Pragma: public');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');

$spreadsheet->disconnectWorksheets();

exit;
