<?php
require_once 'config.php';
require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    sendResponse(['error' => 'Method not allowed']);
    exit;
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    sendResponse(['error' => 'No file uploaded or upload error']);
    exit;
}

$filePath = $_FILES['file']['tmp_name'];
$importedData = [];
$errors = [];
$rowNumber = 0;

// Fetch all active COAs to map code -> id
$stmt = $conn->prepare("SELECT coa_id, coa_code, coa_name FROM coa_accounts WHERE is_active = 1");
$stmt->execute();
$coaMap = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $coaMap[$row['coa_code']] = $row;
}

try {
    // Detect file type and load it
    $spreadsheet = IOFactory::load($filePath);
    $sheet = $spreadsheet->getActiveSheet();
    $rows = $sheet->toArray();

    // Check if it's our exported format (Header starts at Row 5, Data at Row 6)
    // We search more flexibly for 'KODE AKUN' in the first 10 rows
    $startRow = -1;
    for ($i = 0; $i < min(10, count($rows)); $i++) {
        foreach ($rows[$i] as $colIdx => $cellValue) {
            if (isset($cellValue) && trim(strtoupper($cellValue)) === 'KODE AKUN') {
                $startRow = $i + 1; // Data starts on the next row
                break 2;
            }
        }
    }

    if ($startRow === -1) {
        // If we can't find 'KODE AKUN', it might be a simple user-made file
        // Assume header is row 1, data starts at row 2
        $startRow = 1;
    }

    for ($i = $startRow; $i < count($rows); $i++) {
        $row = $rows[$i];
        if (!isset($row[0]) || empty(trim($row[0]))) continue;
        if (trim(strtoupper($row[0])) === 'TOTAL') break; // End of our export data

        $rowNumber++;
        $code = trim($row[0]);

        // Robust numeric parsing function
        $parseNum = function ($val) {
            if ($val === null || $val === '') return 0.0;
            if (is_numeric($val) && !is_string($val)) return (float)$val;

            $str = trim((string)$val);
            // Remove currency symbols, spaces, etc. keep only digits, dots, commas, and minus
            $str = preg_replace('/[^\d.,-]/', '', $str);

            if (strpos($str, ',') !== false && strpos($str, '.') !== false) {
                // Both dot and comma present. 
                // Determine format by which one is more to the right.
                if (strrpos($str, ',') > strrpos($str, '.')) {
                    // ID format: 1.234.567,89
                    $str = str_replace('.', '', $str);
                    $str = str_replace(',', '.', $str);
                } else {
                    // US format: 1,234,567.89
                    $str = str_replace(',', '', $str);
                }
            } elseif (strpos($str, ',') !== false) {
                // Only comma present.
                if (preg_match('/,\d{3}$/', $str)) {
                    $str = str_replace(',', '', $str); // Thousands
                } else {
                    $str = str_replace(',', '.', $str); // Decimal
                }
            } elseif (strpos($str, '.') !== false) {
                // Only dot present.
                // In Indonesian financial context, a single dot followed by 3 digits is usually thousands.
                if (preg_match('/\.\d{3}$/', $str) || substr_count($str, '.') > 1) {
                    $str = str_replace('.', '', $str); // Thousands
                }
            }

            return is_numeric($str) ? (float)$str : 0.0;
        };

        $debit = $parseNum($row[2] ?? 0);
        $credit = $parseNum($row[3] ?? 0);

        if (isset($coaMap[$code])) {
            $importedData[] = [
                'coa_id' => $coaMap[$code]['coa_id'],
                'coa_code' => $code,
                'coa_name' => $coaMap[$code]['coa_name'],
                'debit' => $debit,
                'credit' => $credit
            ];
        } else {
            $errors[] = "Baris " . ($i + 1) . ": Kode akun '$code' tidak ditemukan atau tidak aktif.";
        }
    }
} catch (Exception $e) {
    http_response_code(500);
    sendResponse(['error' => 'Gagal membaca file: ' . $e->getMessage()]);
    exit;
}

sendResponse([
    'success' => true,
    'data' => $importedData,
    'errors' => $errors
]);
