<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$id) {
    http_response_code(400);
    sendResponse(['error' => 'ID is required']);
    exit;
}

try {
    // 1. Get Header
    $stmt = $conn->prepare(
        "SELECT c.cash_id, c.transaction_number, c.transaction_date, c.cash_account_id,
                c.transaction_type, c.description, c.total_amount, c.status,
                a.coa_name as cash_account_name
         FROM cash_transactions
         c
         LEFT JOIN coa_accounts a ON c.cash_account_id = a.coa_id
         WHERE c.cash_id = ?"
    );
    $stmt->execute([$id]);
    $header = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$header) {
        http_response_code(404);
        sendResponse(['error' => 'Transaction not found']);
        exit;
    }

    // Format with ISO-like separator so existing frontend split('T')[0] remains safe.
    $header['transaction_date'] = date('Y-m-d\TH:i:s', strtotime($header['transaction_date']));

    // 2. Get Details / Lines
    $stmt2 = $conn->prepare(
        "SELECT d.detail_id, d.coa_id, d.description, d.amount, a.coa_name
         FROM cash_transaction_details
         d
         LEFT JOIN coa_accounts a ON d.coa_id = a.coa_id
         WHERE d.cash_id = ?
         ORDER BY d.detail_id ASC"
    );
    $stmt2->execute([$id]);
    $lines = $stmt2->fetchAll(PDO::FETCH_ASSOC);

    // Tambahkan _id untuk v-for key di Vue
    $lines = array_map(function ($l) {
        $l['_id'] = $l['detail_id'];
        return $l;
    }, $lines);

    $header['lines'] = $lines;

    sendResponse($header);
} catch (PDOException $e) {
    http_response_code(500);
    sendResponse(['error' => $e->getMessage()]);
}
