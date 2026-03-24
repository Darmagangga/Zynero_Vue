<?php
require_once 'config.php';

$coaId     = $_GET['coa_id']     ?? null;
$startDate = $_GET['start_date'] ?? (date('Y') . '-01-01');
$endDate   = $_GET['end_date']   ?? date('Y-m-d');

if (!$coaId) {
    sendResponse(['opening_balance' => 0, 'transactions' => [], 'ending_balance' => 0]);
    exit;
}

try {
    // 1. Account info
    $accStmt = $conn->prepare('SELECT normal_balance, coa_name, coa_code FROM coa_accounts WHERE coa_id = ?');
    $accStmt->execute([$coaId]);
    $account = $accStmt->fetch(PDO::FETCH_ASSOC);
    if (!$account) {
        http_response_code(404);
        sendResponse(['error' => 'Account not found']);
        exit;
    }

    // 2. Helper: UNION query for three sources
    $buildUnion = function (string $dateConditionJ, string $dateConditionC, array $jParams, array $cParams) use ($coaId): array {
        $sql = "
            SELECT j.journal_date as date, j.journal_number as ref_number,
                   COALESCE(l.description, j.description) as description,
                   j.description as header_desc, l.debit, l.credit, j.created_at
            FROM journal_entry_lines l
            JOIN journal_entries j ON l.journal_id = j.journal_id
            WHERE l.coa_id = ? AND {$dateConditionJ} AND j.status = 'posted'

            UNION ALL

            SELECT c.transaction_date as date, c.transaction_number as ref_number,
                   c.description, c.description as header_desc,
                   IF(c.transaction_type = 'in', c.total_amount, 0) as debit,
                   IF(c.transaction_type = 'out', c.total_amount, 0) as credit,
                   c.created_at
            FROM cash_transactions c
            WHERE c.cash_account_id = ? AND {$dateConditionC} AND c.status = 'posted'

            UNION ALL

            SELECT c.transaction_date as date, c.transaction_number as ref_number,
                   COALESCE(d.description, c.description) as description,
                   c.description as header_desc,
                   IF(c.transaction_type = 'out', d.amount, 0) as debit,
                   IF(c.transaction_type = 'in',  d.amount, 0) as credit,
                   c.created_at
            FROM cash_transaction_details d
            JOIN cash_transactions c ON d.cash_id = c.cash_id
            WHERE d.coa_id = ? AND {$dateConditionC} AND c.status = 'posted'
        ";
        $params = array_merge([$coaId], $jParams, [$coaId], $cParams, [$coaId], $cParams);
        return ['sql' => $sql, 'params' => $params];
    };

    // 3. Opening balance (before startDate)
    $op = $buildUnion(
        'j.journal_date < ?',
        'c.transaction_date < ?',
        [$startDate],
        [$startDate]
    );
    $opStmt = $conn->prepare("SELECT SUM(u.debit) as total_debit, SUM(u.credit) as total_credit FROM ({$op['sql']}) as u");
    $opStmt->execute($op['params']);
    $opRow = $opStmt->fetch(PDO::FETCH_ASSOC);
    $openingBal = (float)($opRow['total_debit'] ?? 0) - (float)($opRow['total_credit'] ?? 0);

    // 4. Transactions in range
    $tx = $buildUnion(
        'j.journal_date BETWEEN ? AND ?',
        'c.transaction_date BETWEEN ? AND ?',
        [$startDate, $endDate],
        [$startDate, $endDate]
    );
    $txStmt = $conn->prepare("SELECT * FROM ({$tx['sql']}) as u ORDER BY u.date ASC, u.created_at ASC");
    $txStmt->execute($tx['params']);
    $rawTxns = $txStmt->fetchAll(PDO::FETCH_ASSOC);

    $transactions = array_map(function ($t) {
        return [
            'journal_date'   => $t['date'],
            'journal_number' => $t['ref_number'],
            'description'    => $t['description'],
            'header_desc'    => $t['header_desc'],
            'debit'          => (float)$t['debit'],
            'credit'         => (float)$t['credit'],
        ];
    }, $rawTxns);

    sendResponse([
        'account'         => $account,
        'opening_balance' => $openingBal,
        'transactions'    => $transactions,
    ]);
} catch (Exception $e) {
    http_response_code(500);
    sendResponse(['error' => $e->getMessage()]);
}
