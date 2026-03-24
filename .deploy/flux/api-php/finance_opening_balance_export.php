<?php
require_once 'config.php';
require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

$branchId = $_GET['branch_id'] ?? 1;
if ($branchId < 1) $branchId = 1;

// Fetch current opening balance journal if exists
$sqlJ = "SELECT journal_id FROM journal_entries WHERE source_module = 'OPENING_BALANCE' AND branch_id = ? LIMIT 1";
$stmtJ = $conn->prepare($sqlJ);
$stmtJ->execute([$branchId]);
$existingJ = $stmtJ->fetch(PDO::FETCH_ASSOC);
$journalId = $existingJ ? $existingJ['journal_id'] : null;

// Fetch COA and balances
$sql = "
    SELECT 
        c.coa_code,
        c.coa_name,
        COALESCE(jl.debit, 0) as debit,
        COALESCE(jl.credit, 0) as credit
    FROM coa_accounts c
    LEFT JOIN (
        SELECT coa_id, debit, credit 
        FROM journal_entry_lines 
        WHERE journal_id = ?
    ) jl ON c.coa_id = jl.coa_id
    WHERE c.is_active = 1 AND c.is_postable = 1
    ORDER BY c.coa_code ASC
";

$stmt = $conn->prepare($sql);
$stmt->execute([$journalId]);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmtSettings = $conn->prepare("SELECT company_name FROM sys_settings WHERE setting_id = 1");
$stmtSettings->execute();
$settings = $stmtSettings->fetch(PDO::FETCH_ASSOC);
$companyName = strtoupper($settings['company_name'] ?? 'ZYNERO');

// Generate XLSX
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Opening Balance');

// Header setup
$sheet->setCellValue('A1', $companyName);
$sheet->setCellValue('A2', 'LAPORAN SALDO AWAL COA');
$sheet->setCellValue('A3', 'Branch ID: ' . $branchId . ' | Tanggal Export: ' . date('d-M-Y H:i'));
$sheet->mergeCells('A1:D1');
$sheet->mergeCells('A2:D2');
$sheet->mergeCells('A3:D3');

$headerMainStyle = [
    'font' => ['bold' => true, 'size' => 14],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
];
$sheet->getStyle('A1:A2')->applyFromArray($headerMainStyle);
$sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Table Header
$sheet->setCellValue('A5', 'KODE AKUN');
$sheet->setCellValue('B5', 'NAMA AKUN');
$sheet->setCellValue('C5', 'DEBIT (RP)');
$sheet->setCellValue('D5', 'KREDIT (RP)');

$tableHeaderStyle = [
    'font' => ['bold' => true],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EEEEEE']],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER]
];
$sheet->getStyle('A5:D5')->applyFromArray($tableHeaderStyle);

// Data process
$rowNum = 6;
$tD = 0;
$tC = 0;

foreach ($data as $row) {
    $sheet->setCellValue('A' . $rowNum, $row['coa_code']);
    $sheet->setCellValue('B' . $rowNum, $row['coa_name']);
    $sheet->setCellValue('C' . $rowNum, (float)$row['debit']);
    $sheet->setCellValue('D' . $rowNum, (float)$row['credit']);

    $tD += (float)$row['debit'];
    $tC += (float)$row['credit'];

    $sheet->getStyle('A' . $rowNum . ':D' . $rowNum)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    $sheet->getStyle('C' . $rowNum . ':D' . $rowNum)->getNumberFormat()->setFormatCode('#,##0');

    $rowNum++;
}

// Footer Total
$sheet->setCellValue('A' . $rowNum, 'TOTAL');
$sheet->mergeCells('A' . $rowNum . ':B' . $rowNum);
$sheet->setCellValue('C' . $rowNum, $tD);
$sheet->setCellValue('D' . $rowNum, $tC);

$footerStyle = [
    'font' => ['bold' => true],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DDDDDD']],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT]
];
$sheet->getStyle('A' . $rowNum . ':D' . $rowNum)->applyFromArray($footerStyle);
$sheet->getStyle('C' . $rowNum . ':D' . $rowNum)->getNumberFormat()->setFormatCode('#,##0');

// Adjust Column Widths
$sheet->getColumnDimension('A')->setWidth(15);
$sheet->getColumnDimension('B')->setAutoSize(true);
$sheet->getColumnDimension('C')->setWidth(20);
$sheet->getColumnDimension('D')->setWidth(20);

// Final Output
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="SaldoAwal_Branch_' . $branchId . '_' . date('Ymd') . '.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
