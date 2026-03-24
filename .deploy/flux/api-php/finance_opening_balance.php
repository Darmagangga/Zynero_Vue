<?php
require_once 'config.php';
ini_set('display_errors', 1);
error_reporting(E_ALL);

$method = $_SERVER['REQUEST_METHOD'];

// Ensure user has access
// You should verify the session here if applicable

if ($method === 'GET') {
    $branchId = $_GET['branch_id'] ?? 1;
    if ($branchId < 1) $branchId = 1;

    // First, try to find an existing opening balance journal for this branch
    $sqlJ = "SELECT journal_id, journal_date FROM journal_entries WHERE source_module = 'OPENING_BALANCE' AND branch_id = ? LIMIT 1";
    $stmtJ = $conn->prepare($sqlJ);
    $stmtJ->execute([$branchId]);
    $existingJ = $stmtJ->fetch(PDO::FETCH_ASSOC);

    $journalId = $existingJ ? $existingJ['journal_id'] : null;
    $journalDate = $existingJ ? $existingJ['journal_date'] : date('Y-m-01'); // default to 1st of month

    // Load all active COAs, left join with their line if journalId exists
    $sql = "
        SELECT 
            c.coa_id,
            c.coa_code,
            c.coa_name,
            c.normal_balance,
            c.account_class,
            c.account_subclass,
            c.is_postable,
            COALESCE(jl.debit, 0) as debit,
            COALESCE(jl.credit, 0) as credit
        FROM coa_accounts c
        LEFT JOIN (
            SELECT coa_id, debit, credit 
            FROM journal_entry_lines 
            WHERE journal_id = ?
        ) jl ON c.coa_id = jl.coa_id
        WHERE c.is_active = 1
        ORDER BY c.coa_code ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$journalId]);
    $coas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    sendResponse([
        'journal_date' => $journalDate,
        'coas' => $coas
    ]);
} elseif ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);

    $branchId = $body['branch_id'] ?? 0;
    $journalDate = $body['journal_date'] ?? date('Y-m-d');
    $items = $body['items'] ?? [];

    $normalizedItems = [];
    $totalDebit = 0;
    $totalCredit = 0;

    foreach ($items as $i) {
        $rawDebit = (float)($i['debit'] ?? 0);
        $rawCredit = (float)($i['credit'] ?? 0);

        $debit = max($rawDebit, 0) + max(-$rawCredit, 0);
        $credit = max($rawCredit, 0) + max(-$rawDebit, 0);

        $normalizedItems[] = [
            'coa_id' => $i['coa_id'] ?? 0,
            'debit' => $debit,
            'credit' => $credit
        ];

        $totalDebit += $debit;
        $totalCredit += $credit;
    }

    // In accounting, opening balances should balance out!
    if (abs($totalDebit - $totalCredit) > 0.01) {
        http_response_code(400);
        sendResponse(['error' => 'Total Debit and Credit must be equal (Balanced).']);
        exit;
    }

    // Period lock check
    require_once 'period_lock.php';
    $lockErr = checkPeriodLock($conn, $journalDate);
    if ($lockErr) {
        http_response_code(400);
        sendResponse(['error' => $lockErr]);
        exit;
    }

    $conn->beginTransaction();

    try {
        if ($branchId < 1) $branchId = 1;

        // Delete existing opening balance lines first (Join needed because lines don't have branch_id)
        $sqlDelLines = "
            DELETE l FROM journal_entry_lines l
            INNER JOIN journal_entries j ON l.journal_id = j.journal_id
            WHERE j.source_module = 'OPENING_BALANCE' AND j.branch_id = ?
        ";
        $conn->prepare($sqlDelLines)->execute([$branchId]);

        // Then delete the header
        $conn->prepare("DELETE FROM journal_entries WHERE source_module = 'OPENING_BALANCE' AND branch_id = ?")->execute([$branchId]);

        // Only insert if there's actual balance to set
        if ($totalDebit > 0 || $totalCredit > 0) {
            $jNum = 'OB-' . date('Ymd') . '-' . mt_rand(1000, 9999);

            $stmtH = $conn->prepare("INSERT INTO journal_entries(tenant_id, branch_id, source_module, journal_number, journal_date, description, total_debit, total_credit, status, created_by) VALUES (1, ?, 'OPENING_BALANCE', ?, ?, 'Setup Saldo Awal', ?, ?, 'posted', ?)");
            $stmtH->execute([$branchId, $jNum, $journalDate, $totalDebit, $totalCredit, $body['created_by'] ?? 1]);

            $newJournalId = $conn->lastInsertId();

            $stmtL = $conn->prepare("INSERT INTO journal_entry_lines(journal_id, coa_id, description, debit, credit) VALUES (?, ?, 'Saldo Awal', ?, ?)");

            foreach ($normalizedItems as $idx => $item) {
                $d = (float)($item['debit'] ?? 0);
                $c = (float)($item['credit'] ?? 0);
                if ($d > 0 || $c > 0) {
                    $stmtL->execute([$newJournalId, $item['coa_id'], $d, $c]);
                }
            }
        }

        $conn->commit();
        sendResponse(['success' => true, 'message' => 'Saldo Awal COA berhasil disimpan.']);
    } catch (Exception $e) {
        $conn->rollBack();
        http_response_code(500);
        sendResponse(['error' => 'DB Error: ' . $e->getMessage()]);
    }
}
