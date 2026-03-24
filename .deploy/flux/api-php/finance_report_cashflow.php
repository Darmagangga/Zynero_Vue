<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$startDate = $_GET['start_date'] ?? (date('Y') . '-01-01');
$endDate   = $_GET['end_date']   ?? date('Y-m-d');

try {
    // ──────────────────────────────────────────────────────────────
    // 1. Fetch Cash Details dengan info COA (kategori arus kas)
    //    Direct Method: grouping berdasarkan cashflow_category COA
    // ──────────────────────────────────────────────────────────────
    $stmt = $conn->prepare("
        SELECT
            d.amount,
            c.transaction_date,
            c.transaction_type,
            a.coa_name,
            a.cashflow_category
        FROM cash_transaction_details d
        JOIN cash_transactions c ON d.cash_id = c.cash_id
        JOIN coa_accounts a ON d.coa_id = a.coa_id
        WHERE c.transaction_date BETWEEN ? AND ?
          AND c.status = 'posted'
    ");
    $stmt->execute([$startDate, $endDate]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ──────────────────────────────────────────────────────────────
    // 2. Grouping ke OPERATING / INVESTING / FINANCING
    // ──────────────────────────────────────────────────────────────
    $operating = ['in' => 0, 'out' => 0, 'details' => []];
    $investing  = ['in' => 0, 'out' => 0, 'details' => []];
    $financing  = ['in' => 0, 'out' => 0, 'details' => []];

    foreach ($rows as $row) {
        $amount   = (float)$row['amount'];
        $category = $row['cashflow_category'] ?: 'OPERATING'; // Default Operating

        if ($category === 'INVESTING') {
            $target = &$investing;
        } elseif ($category === 'FINANCING') {
            $target = &$financing;
        } else {
            $target = &$operating;
        }

        if ($row['transaction_type'] === 'in') {
            $target['in'] += $amount;
        } else {
            $target['out'] += $amount;
        }
        unset($target);
    }

    $netOperating = $operating['in'] - $operating['out'];
    $netInvesting  = $investing['in']  - $investing['out'];
    $netFinancing  = $financing['in']  - $financing['out'];

    // ──────────────────────────────────────────────────────────────
    // 3. Opening Cash Balance (sebelum startDate)
    //    = Sum(cash_in) - Sum(cash_out) dari cash_transactions sebelum startDate
    // ──────────────────────────────────────────────────────────────
    $openingStmt = $conn->prepare("
        SELECT
            SUM(IF(transaction_type = 'in',  total_amount, 0)) as total_in,
            SUM(IF(transaction_type = 'out', total_amount, 0)) as total_out
        FROM cash_transactions
        WHERE transaction_date < ?
          AND status = 'posted'
    ");
    $openingStmt->execute([$startDate]);
    $opRow = $openingStmt->fetch(PDO::FETCH_ASSOC);
    $openingCash = (float)($opRow['total_in'] ?? 0) - (float)($opRow['total_out'] ?? 0);

    $netChange    = $netOperating + $netInvesting + $netFinancing;
    $endingCash   = $openingCash + $netChange;

    sendResponse([
        'period' => ['start' => $startDate, 'end' => $endDate],
        'operating' => [
            'in'  => $operating['in'],
            'out' => $operating['out'],
            'net' => $netOperating,
        ],
        'investing' => [
            'in'  => $investing['in'],
            'out' => $investing['out'],
            'net' => $netInvesting,
        ],
        'financing' => [
            'in'  => $financing['in'],
            'out' => $financing['out'],
            'net' => $netFinancing,
        ],
        'summary' => [
            'opening_balance' => $openingCash,
            'net_change'      => $netChange,
            'ending_balance'  => $endingCash,
        ],
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    sendResponse(['error' => $e->getMessage()]);
}
