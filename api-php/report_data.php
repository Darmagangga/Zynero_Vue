<?php
require_once 'config.php';

$type      = $_GET['type']       ?? 'pl';         // pl | bs | cf
$startDate = $_GET['start_date'] ?? date('Y-01-01');
$endDate   = $_GET['end_date']   ?? date('Y-m-d');

require_once 'report_functions.php';

// ─── Dispatch ──────────────────────────────────────────
try {
    $result = match ($type) {
        'pl' => processProfitLoss($conn, $startDate, $endDate),
        'bs' => processBalanceSheet($conn, $endDate),
        'cf' => processCashFlow($conn, $startDate, $endDate),
        default => ['error' => 'Unknown report type']
    };
    sendResponse($result);
} catch (Exception $e) {
    http_response_code(500);
    sendResponse(['error' => $e->getMessage()]);
}
