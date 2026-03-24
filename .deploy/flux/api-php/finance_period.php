<?php
require_once 'config.php';

$method   = $_SERVER['REQUEST_METHOD'];
$tenantId = 1;

try {
    // ─── GET: load & auto-sync periods ───────────────────
    if ($method === 'GET') {
        $conn->beginTransaction();

        // 1. Detect active months from transactions
        $monthsStmt = $conn->query("
            SELECT DISTINCT DATE_FORMAT(d, '%Y-%m-01') as month_start
            FROM (
                SELECT journal_date    as d FROM journal_entries
                UNION ALL
                SELECT transaction_date as d FROM cash_transactions
                UNION ALL
                SELECT DATE(created_at) as d FROM pos_orders
            ) combined
            WHERE d IS NOT NULL
        ");
        $activeMonths = $monthsStmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Sync with periods table
        foreach ($activeMonths as $m) {
            $startDate  = $m['month_start'];
            $dt         = new DateTime($startDate);
            $endDate    = (clone $dt)->modify('last day of this month')->format('Y-m-d');
            $monthName  = $dt->format('M Y'); // e.g. "Feb 2026"

            $ex = $conn->prepare('SELECT period_id FROM accounting_periods WHERE start_date = ?');
            $ex->execute([$startDate]);
            if (!$ex->fetchColumn()) {
                $conn->prepare("INSERT INTO accounting_periods (tenant_id, period_name, start_date, end_date, is_locked, notes) VALUES (?,?,?,?,0,'Auto-generated')")
                    ->execute([$tenantId, $monthName, $startDate, $endDate]);
            }
        }

        $conn->commit();

        // 3. Return all periods
        $rows = $conn->prepare('SELECT * FROM accounting_periods WHERE tenant_id = ? ORDER BY start_date DESC');
        $rows->execute([$tenantId]);
        sendResponse($rows->fetchAll(PDO::FETCH_ASSOC));
    }

    // ─── PUT: toggle lock ────────────────────────────────
    elseif ($method === 'PUT') {
        $body = json_decode(file_get_contents('php://input'), true);

        $conn->beginTransaction();

        $conn->prepare("UPDATE accounting_periods
            SET is_locked = ?,
                locked_at = CASE WHEN ? = 1 THEN NOW() ELSE NULL END
            WHERE period_id = ?")
            ->execute([
                $body['is_locked'] ? 1 : 0,
                $body['is_locked'] ? 1 : 0,
                $body['id']
            ]);

        // Update global sys_settings lock_date
        $maxStmt = $conn->query('SELECT MAX(end_date) as max FROM accounting_periods WHERE is_locked = 1');
        $newLockDate = $maxStmt->fetchColumn() ?: null;

        $conn->prepare('UPDATE sys_settings SET lock_date = ? WHERE setting_id = 1')->execute([$newLockDate]);

        $conn->commit();
        sendResponse(['message' => $body['is_locked'] ? 'Period Locked' : 'Period Unlocked']);
    }
} catch (Exception $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    http_response_code(500);
    sendResponse(['error' => $e->getMessage()]);
}
