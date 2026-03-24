<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'config.php';

function hasColumn(PDO $conn, string $table, string $column): bool
{
    try {
        $stmt = $conn->prepare("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
              AND COLUMN_NAME = ?
        ");
        $stmt->execute([$table, $column]);
        return (int)$stmt->fetchColumn() > 0;
    } catch (Exception $e) {
        return false;
    }
}

try {
    $posHasVoidReason = hasColumn($conn, 'pos_orders', 'void_reason');
    $cashHasVoidReason = hasColumn($conn, 'cash_transactions', 'void_reason');

    $branch_id = $_GET['branch_id'] ?? null;
    $start_date = $_GET['start_date'] ?? date('Y-m-d');
    $end_date = $_GET['end_date'] ?? date('Y-m-d');
    $search = trim($_GET['search'] ?? '');

    $params = [];

    $posSql = "
        SELECT
            o.id,
            o.id AS source_id,
            'pos' AS source_type,
            o.invoice_no,
            o.created_at,
            o.customer_name,
            o.transaction_type,
            o.total_amount,
            o.status,
            " . ($posHasVoidReason ? "o.void_reason" : "NULL") . " AS void_reason,
            o.payment_method_id,
            pm.name AS payment_method_name,
            b.branch_name
        FROM pos_orders o
        LEFT JOIN pos_payment_methods pm ON o.payment_method_id = pm.id
        LEFT JOIN branches b ON o.branch_id = b.branch_id
        WHERE 1=1
    ";

    if ($start_date && $end_date) {
        $posSql .= " AND DATE(o.created_at) BETWEEN :pos_start AND :pos_end";
        $params[':pos_start'] = $start_date;
        $params[':pos_end'] = $end_date;
    }

    if ($branch_id && !in_array((string)$branch_id, ['all', 'null', 'undefined', '0', ''], true)) {
        $posSql .= " AND o.branch_id = :pos_branch_id";
        $params[':pos_branch_id'] = $branch_id;
    }

    if ($search !== '') {
        $posSql .= " AND (o.invoice_no LIKE :pos_search OR o.customer_name LIKE :pos_search)";
        $params[':pos_search'] = "%{$search}%";
    }

    $expenseSql = "
        SELECT
            c.cash_id AS id,
            c.cash_id AS source_id,
            'expense_entry' AS source_type,
            c.transaction_number AS invoice_no,
            c.created_at,
            'Expense Entry' AS customer_name,
            c.transaction_type,
            c.total_amount,
            c.status,
            " . ($cashHasVoidReason ? "c.void_reason" : "NULL") . " AS void_reason,
            NULL AS payment_method_id,
            a.coa_name AS payment_method_name,
            b.branch_name
        FROM cash_transactions c
        LEFT JOIN coa_accounts a ON c.cash_account_id = a.coa_id
        LEFT JOIN branches b ON c.branch_id = b.branch_id
        WHERE c.transaction_type = 'out'
          AND c.description LIKE 'Expense Entry%'
    ";

    if ($start_date && $end_date) {
        $expenseSql .= " AND DATE(c.created_at) BETWEEN :exp_start AND :exp_end";
        $params[':exp_start'] = $start_date;
        $params[':exp_end'] = $end_date;
    }

    if ($branch_id && !in_array((string)$branch_id, ['all', 'null', 'undefined', '0', ''], true)) {
        $expenseSql .= " AND c.branch_id = :exp_branch_id";
        $params[':exp_branch_id'] = $branch_id;
    }

    if ($search !== '') {
        $expenseSql .= " AND (c.transaction_number LIKE :exp_search OR c.description LIKE :exp_search)";
        $params[':exp_search'] = "%{$search}%";
    }

    $sql = "
        SELECT *
        FROM (
            {$posSql}
            UNION ALL
            {$expenseSql}
        ) history_rows
        ORDER BY created_at DESC, source_id DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'data' => $rows
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
