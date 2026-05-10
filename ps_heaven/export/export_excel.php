<?php
require '../vendor/autoload.php';
require '../config/db.php';
session_start();

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Unauthorized");
}

$type = $_GET['type'] ?? 'transaksi';
$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

if ($type === 'transaksi') {
    $sheet->setTitle('Laporan Transaksi');
    
    // Header
    $headers = ['ID', 'Unit PS', 'Waktu Mulai', 'Waktu Selesai', 'Durasi (Min)', 'Total Harga', 'Kasir', 'Status'];
    $column = 'A';
    foreach ($headers as $h) {
        $sheet->setCellValue($column . '1', $h);
        $sheet->getStyle($column . '1')->getFont()->setBold(true);
        $sheet->getStyle($column . '1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF1E40AF');
        $sheet->getStyle($column . '1')->getFont()->getColor()->setARGB('FFFFFFFF');
        $sheet->getColumnDimension($column)->setAutoSize(true);
        $column++;
    }

    // Data
    $stmt = $pdo->prepare("SELECT t.*, u.nama as ps_nama, u.nomor_unit, us.nama_lengkap as kasir_nama 
                           FROM transactions t 
                           JOIN ps_units u ON t.ps_unit_id = u.id 
                           JOIN users us ON t.kasir_id = us.id 
                           WHERE DATE(t.mulai_waktu) BETWEEN ? AND ? 
                           ORDER BY t.mulai_waktu ASC");
    $stmt->execute([$dari, $sampai]);
    $data = $stmt->fetchAll();

    $row = 2;
    foreach ($data as $d) {
        $sheet->setCellValue('A' . $row, $d['id']);
        $sheet->setCellValue('B' . $row, $d['ps_nama'] . ' #' . $d['nomor_unit']);
        $sheet->setCellValue('C' . $row, $d['mulai_waktu']);
        $sheet->setCellValue('D' . $row, $d['selesai_waktu']);
        $sheet->setCellValue('E' . $row, $d['durasi_menit']);
        $sheet->setCellValue('F' . $row, $d['total_harga']);
        $sheet->setCellValue('G' . $row, $d['kasir_nama']);
        $sheet->setCellValue('H' . $row, $d['status']);
        $row++;
    }
}

$filename = "laporan-ps-heaven-" . date('Ymd-His') . ".xlsx";

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
?>
