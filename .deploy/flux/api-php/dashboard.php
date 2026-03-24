<?php
require_once 'config.php';

$today = new DateTime('now', new DateTimeZone('Asia/Makassar'));
$firstDayOfMonth = (new DateTime('first day of this month', new DateTimeZone('Asia/Makassar')))->format('Y-m-d');
$todayStr    = $today->format('Y-m-d');
$yesterdayStr = (new DateTime('yesterday', new DateTimeZone('Asia/Makassar')))->format('Y-m-d');

$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : $firstDayOfMonth;
$end_date   = isset($_GET['end_date'])   ? $_GET['end_date']   : $todayStr;

try {

    // ─────────────────────────────────────────
    // 1. Total Cash / Bank Balance (All‑time)
    // ─────────────────────────────────────────
    $stmtCash = $conn->prepare("
        SELECT SUM(balance) as total_cash
        FROM (
            SELECT SUM(l.debit - l.credit) as balance
            FROM journal_entry_lines l
            JOIN coa_accounts a ON l.coa_id = a.coa_id
            WHERE a.account_subclass IN ('KAS','BANK') OR a.coa_name LIKE '%KAS%' OR a.coa_name LIKE '%BANK%'
            UNION ALL
            SELECT SUM(CASE WHEN transaction_type = 'in' THEN total_amount ELSE -total_amount END) as balance
            FROM cash_transactions c
            JOIN coa_accounts a ON c.cash_account_id = a.coa_id
            WHERE a.account_subclass IN ('KAS','BANK') OR a.coa_name LIKE '%KAS%' OR a.coa_name LIKE '%BANK%'
            UNION ALL
            SELECT SUM(CASE WHEN h.transaction_type = 'in' THEN -d.amount ELSE d.amount END) as balance
            FROM cash_transaction_details d
            JOIN cash_transactions h ON d.cash_id = h.cash_id
            JOIN coa_accounts a ON d.coa_id = a.coa_id
            WHERE a.account_subclass IN ('KAS','BANK') OR a.coa_name LIKE '%KAS%' OR a.coa_name LIKE '%BANK%'
            UNION ALL
            SELECT SUM(total_amount) as balance
            FROM pos_orders WHERE status <> 'void'
        ) combined
    ");
    $stmtCash->execute();
    $totalCash = $stmtCash->fetchColumn() ?: 0;

    // ─────────────────────────────────────────
    // 2. Net Profit This Month
    // ─────────────────────────────────────────
    $stmtProfit = $conn->prepare("
        SELECT SUM(activity) as net_profit
        FROM (
            -- Revenue: Journal Lines pada akun REVENUE
            SELECT SUM(l.credit - l.debit) as activity
            FROM journal_entry_lines l
            JOIN coa_accounts a ON l.coa_id = a.coa_id
            WHERE a.account_class = 'REVENUE'
              AND l.journal_id IN (SELECT journal_id FROM journal_entries WHERE journal_date >= ? AND status = 'posted')
            UNION ALL
            -- Expense: Journal Lines pada akun EXPENSE (dikurangkan)
            SELECT SUM(l.credit - l.debit) as activity
            FROM journal_entry_lines l
            JOIN coa_accounts a ON l.coa_id = a.coa_id
            WHERE a.account_class = 'EXPENSE'
              AND l.journal_id IN (SELECT journal_id FROM journal_entries WHERE journal_date >= ? AND status = 'posted')
            UNION ALL
            -- Cash Transactions detail (Revenue/Expense yang belum dijurnal)
            SELECT SUM(CASE WHEN h.transaction_type = 'in' THEN d.amount ELSE -d.amount END) as activity
            FROM cash_transaction_details d
            JOIN cash_transactions h ON d.cash_id = h.cash_id
            JOIN coa_accounts a ON d.coa_id = a.coa_id
            WHERE h.transaction_date >= ?
              AND (a.account_class = 'REVENUE' OR a.account_class = 'EXPENSE')
              AND h.status = 'posted'
            -- CATATAN: POS tidak dihitung lagi di sini karena POS sudah otomatis
            -- membuat journal entry (source_module = 'POS'), sehingga sudah masuk via Journal Lines
        ) combined
    ");
    $stmtProfit->execute([$firstDayOfMonth, $firstDayOfMonth, $firstDayOfMonth]);
    $netProfit = $stmtProfit->fetchColumn() ?: 0;

    // ─────────────────────────────────────────
    // 3. Recent Activities (last 8, unified)
    // ─────────────────────────────────────────
    $stmtActivity = $conn->prepare("
        (SELECT 'Journal' as type,
                CAST(journal_number AS CHAR CHARACTER SET utf8mb4) as ref,
                CAST(description AS CHAR CHARACTER SET utf8mb4) as description,
                journal_date as date,
                total_debit as amount,
                'journal' as link
         FROM journal_entries
         ORDER BY journal_date DESC, created_at DESC LIMIT 5)
        UNION ALL
        (SELECT CASE WHEN transaction_type = 'in' THEN 'Cash In' ELSE 'Cash Out' END as type,
                CAST(transaction_number AS CHAR CHARACTER SET utf8mb4) as ref,
                CAST(description AS CHAR CHARACTER SET utf8mb4) as description,
                transaction_date as date,
                total_amount as amount,
                'cash' as link
         FROM cash_transactions
         ORDER BY transaction_date DESC, created_at DESC LIMIT 5)
        UNION ALL
        (SELECT 'POS Sale' as type,
                CAST(invoice_no AS CHAR CHARACTER SET utf8mb4) as ref,
                CAST(CONCAT('Sales to ', IFNULL(customer_name, 'General Customer')) AS CHAR CHARACTER SET utf8mb4) as description,
                DATE(created_at) as date,
                total_amount as amount,
                'pos' as link
         FROM pos_orders
         WHERE status <> 'void'
         ORDER BY created_at DESC LIMIT 5)
        ORDER BY date DESC LIMIT 8
    ");
    $stmtActivity->execute();
    $activities = $stmtActivity->fetchAll(PDO::FETCH_ASSOC);

    // ─────────────────────────────────────────
    // 4. Running‑balance trend chart
    // ─────────────────────────────────────────
    $stmtOpen = $conn->prepare("
        SELECT SUM(balance) as opening
        FROM (
            SELECT SUM(l.debit - l.credit) as balance
            FROM journal_entry_lines l
            JOIN journal_entries j ON l.journal_id = j.journal_id
            JOIN coa_accounts a ON l.coa_id = a.coa_id
            WHERE j.status = 'posted' AND j.journal_date < ?
              AND (a.account_subclass IN ('KAS','BANK') OR a.coa_name LIKE '%KAS%' OR a.coa_name LIKE '%BANK%')
            UNION ALL
            SELECT SUM(CASE WHEN transaction_type = 'in' THEN total_amount ELSE -total_amount END) as balance
            FROM cash_transactions
            WHERE status = 'posted' AND transaction_date < ?
            UNION ALL
            SELECT SUM(total_amount) as balance
            FROM pos_orders
            WHERE created_at < ? AND status <> 'void'
        ) combined
    ");
    $stmtOpen->execute([$start_date, $start_date, $start_date]);
    $runningBalance = (float)($stmtOpen->fetchColumn() ?: 0);

    $stmtTrans = $conn->prepare("
        SELECT txn_date, ref_number, amount, txn_time
        FROM (
            SELECT transaction_date as txn_date, created_at as txn_time,
                   CAST(transaction_number AS CHAR CHARACTER SET utf8mb4) as ref_number,
                   CASE WHEN transaction_type = 'in' THEN total_amount ELSE -total_amount END as amount
            FROM cash_transactions
            WHERE status = 'posted' AND transaction_date BETWEEN ? AND ?
            UNION ALL
            SELECT j.journal_date as txn_date, j.created_at as txn_time,
                   CAST(j.journal_number AS CHAR CHARACTER SET utf8mb4) as ref_number,
                   SUM(l.debit - l.credit) as amount
            FROM journal_entry_lines l
            JOIN journal_entries j ON l.journal_id = j.journal_id
            JOIN coa_accounts a ON l.coa_id = a.coa_id
            WHERE j.status = 'posted' AND j.journal_date BETWEEN ? AND ?
              AND (a.account_subclass IN ('KAS','BANK') OR a.coa_name LIKE '%KAS%' OR a.coa_name LIKE '%BANK%')
            GROUP BY j.journal_id, j.journal_date, j.created_at, j.journal_number
            UNION ALL
            SELECT DATE(created_at) as txn_date, created_at as txn_time,
                   CAST(invoice_no AS CHAR CHARACTER SET utf8mb4) as ref_number,
                   total_amount as amount
            FROM pos_orders
            WHERE created_at BETWEEN ? AND ? AND status <> 'void'
        ) combined
        ORDER BY txn_date ASC, txn_time ASC
    ");
    $stmtTrans->execute([
        $start_date,
        $end_date,
        $start_date,
        $end_date,
        $start_date . ' 00:00:00',
        $end_date . ' 23:59:59'
    ]);

    $trendData   = [];
    $trendLabels = [];
    while ($row = $stmtTrans->fetch(PDO::FETCH_ASSOC)) {
        $runningBalance += (float)$row['amount'];
        $trendData[]    = $runningBalance;
        $trendLabels[]  = $row['ref_number'] ?: 'N/A';
    }

    // ─────────────────────────────────────────
    // 5. Cash Flow Movement This Month
    // ─────────────────────────────────────────
    $stmtFlow = $conn->prepare("
        SELECT SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END) as total_in,
               SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END) as total_out
        FROM (
            SELECT transaction_type as type, total_amount as amount
            FROM cash_transactions
            WHERE status = 'posted' AND transaction_date >= ?
            UNION ALL
            SELECT CASE WHEN l.credit > l.debit THEN 'in' ELSE 'out' END as type,
                   ABS(l.credit - l.debit) as amount
            FROM journal_entry_lines l
            JOIN journal_entries j ON l.journal_id = j.journal_id
            JOIN coa_accounts a ON l.coa_id = a.coa_id
            WHERE j.status = 'posted' AND j.journal_date >= ?
              AND (a.account_subclass IN ('KAS','BANK') OR a.coa_name LIKE '%KAS%' OR a.coa_name LIKE '%BANK%')
            UNION ALL
            SELECT 'in' as type, total_amount as amount
            FROM pos_orders WHERE created_at >= ? AND status <> 'void'
        ) combined
    ");
    $stmtFlow->execute([$firstDayOfMonth, $firstDayOfMonth, $firstDayOfMonth]);
    $cashFlowRow = $stmtFlow->fetch(PDO::FETCH_ASSOC);
    $cashFlowIn  = (float)($cashFlowRow['total_in']  ?? 0);
    $cashFlowOut = (float)($cashFlowRow['total_out'] ?? 0);

    // ─────────────────────────────────────────
    // 6. Revenue & Expense Analytics (Today, Yesterday, Trend)
    // ─────────────────────────────────────────

    // Function to get Revenue and Expense for a specific date
    function getRevExpForDate($conn, $dateStr)
    {
        $stmt = $conn->prepare("
            SELECT SUM(revenue) as total_revenue, SUM(expense) as total_expense FROM (
                -- Revenue POS
                SELECT SUM(total_amount) as revenue, 0 as expense FROM pos_orders WHERE DATE(DATE_ADD(created_at, INTERVAL 8 HOUR)) = ? AND status <> 'void'
                UNION ALL
                -- Revenue Cash
                SELECT SUM(d.amount) as revenue, 0 as expense FROM cash_transaction_details d JOIN cash_transactions h ON d.cash_id = h.cash_id JOIN coa_accounts a ON d.coa_id = a.coa_id WHERE h.transaction_date = ? AND a.account_class = 'REVENUE' AND h.status = 'posted'
                UNION ALL
                -- Revenue Journal
                SELECT SUM(l.credit - l.debit) as revenue, 0 as expense FROM journal_entry_lines l JOIN journal_entries j ON l.journal_id = j.journal_id JOIN coa_accounts a ON l.coa_id = a.coa_id WHERE j.journal_date = ? AND a.account_class = 'REVENUE' AND j.status = 'posted'
                UNION ALL
                -- Expense Cash
                SELECT 0 as revenue, SUM(d.amount) as expense FROM cash_transaction_details d JOIN cash_transactions h ON d.cash_id = h.cash_id JOIN coa_accounts a ON d.coa_id = a.coa_id WHERE h.transaction_date = ? AND a.account_class = 'EXPENSE' AND h.status = 'posted'
                UNION ALL
                -- Expense Journal
                SELECT 0 as revenue, SUM(l.debit - l.credit) as expense FROM journal_entry_lines l JOIN journal_entries j ON l.journal_id = j.journal_id JOIN coa_accounts a ON l.coa_id = a.coa_id WHERE j.journal_date = ? AND a.account_class = 'EXPENSE' AND j.status = 'posted'
            ) combined
        ");
        $stmt->execute([$dateStr, $dateStr, $dateStr, $dateStr, $dateStr]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Function to get Revenue and Expense for selected range
    function getRevExpForRange($conn, $startDate, $endDate)
    {
        $stmt = $conn->prepare("
            SELECT SUM(revenue) as total_revenue, SUM(expense) as total_expense FROM (
                SELECT SUM(total_amount) as revenue, 0 as expense
                FROM pos_orders
                WHERE DATE(DATE_ADD(created_at, INTERVAL 8 HOUR)) BETWEEN ? AND ? AND status <> 'void'
                UNION ALL
                SELECT SUM(d.amount) as revenue, 0 as expense
                FROM cash_transaction_details d
                JOIN cash_transactions h ON d.cash_id = h.cash_id
                JOIN coa_accounts a ON d.coa_id = a.coa_id
                WHERE h.transaction_date BETWEEN ? AND ? AND a.account_class = 'REVENUE' AND h.status = 'posted'
                UNION ALL
                SELECT SUM(l.credit - l.debit) as revenue, 0 as expense
                FROM journal_entry_lines l
                JOIN journal_entries j ON l.journal_id = j.journal_id
                JOIN coa_accounts a ON l.coa_id = a.coa_id
                WHERE j.journal_date BETWEEN ? AND ? AND a.account_class = 'REVENUE' AND j.status = 'posted'
                UNION ALL
                SELECT 0 as revenue, SUM(d.amount) as expense
                FROM cash_transaction_details d
                JOIN cash_transactions h ON d.cash_id = h.cash_id
                JOIN coa_accounts a ON d.coa_id = a.coa_id
                WHERE h.transaction_date BETWEEN ? AND ? AND a.account_class = 'EXPENSE' AND h.status = 'posted'
                UNION ALL
                SELECT 0 as revenue, SUM(l.debit - l.credit) as expense
                FROM journal_entry_lines l
                JOIN journal_entries j ON l.journal_id = j.journal_id
                JOIN coa_accounts a ON l.coa_id = a.coa_id
                WHERE j.journal_date BETWEEN ? AND ? AND a.account_class = 'EXPENSE' AND j.status = 'posted'
            ) combined
        ");
        $stmt->execute([$startDate, $endDate, $startDate, $endDate, $startDate, $endDate, $startDate, $endDate, $startDate, $endDate]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    $todayStats = getRevExpForDate($conn, $todayStr);
    $yestStats = getRevExpForDate($conn, $yesterdayStr);
    $selectedRangeStats = getRevExpForRange($conn, $start_date, $end_date);

    $startDateObj = new DateTime($start_date);
    $endDateObj = new DateTime($end_date);
    $rangeDays = max(1, $startDateObj->diff($endDateObj)->days + 1);
    $previousEndObj = (clone $startDateObj)->modify('-1 day');
    $previousStartObj = (clone $previousEndObj)->modify('-' . ($rangeDays - 1) . ' days');
    $previousRangeStart = $previousStartObj->format('Y-m-d');
    $previousRangeEnd = $previousEndObj->format('Y-m-d');
    $previousRangeStats = getRevExpForRange($conn, $previousRangeStart, $previousRangeEnd);

    $revenueToday = (float)($todayStats['total_revenue'] ?? 0);
    $expenseToday = (float)($todayStats['total_expense'] ?? 0);
    $revenueYesterday = (float)($yestStats['total_revenue'] ?? 0);
    $expenseYesterday = (float)($yestStats['total_expense'] ?? 0);
    $revenueSelectedRange = (float)($selectedRangeStats['total_revenue'] ?? 0);
    $expenseSelectedRange = (float)($selectedRangeStats['total_expense'] ?? 0);
    $revenuePreviousRange = (float)($previousRangeStats['total_revenue'] ?? 0);
    $expensePreviousRange = (float)($previousRangeStats['total_expense'] ?? 0);

    // Trend: Perbandingan Biaya & Pendapatan
    $stmtRevExpTrend = $conn->prepare("
        SELECT the_date, SUM(revenue) as revenue, SUM(expense) as expense FROM (
            SELECT DATE(DATE_ADD(created_at, INTERVAL 8 HOUR)) as the_date, total_amount as revenue, 0 as expense FROM pos_orders WHERE DATE(DATE_ADD(created_at, INTERVAL 8 HOUR)) BETWEEN ? AND ? AND status <> 'void'
            UNION ALL
            SELECT DATE(h.transaction_date) as the_date, d.amount as revenue, 0 as expense FROM cash_transaction_details d JOIN cash_transactions h ON d.cash_id = h.cash_id JOIN coa_accounts a ON d.coa_id = a.coa_id WHERE DATE(h.transaction_date) BETWEEN ? AND ? AND a.account_class = 'REVENUE' AND h.status = 'posted'
            UNION ALL
            SELECT DATE(j.journal_date) as the_date, l.credit - l.debit as revenue, 0 as expense FROM journal_entry_lines l JOIN journal_entries j ON l.journal_id = j.journal_id JOIN coa_accounts a ON l.coa_id = a.coa_id WHERE DATE(j.journal_date) BETWEEN ? AND ? AND a.account_class = 'REVENUE' AND j.status = 'posted'
            UNION ALL
            SELECT DATE(h.transaction_date) as the_date, 0 as revenue, d.amount as expense FROM cash_transaction_details d JOIN cash_transactions h ON d.cash_id = h.cash_id JOIN coa_accounts a ON d.coa_id = a.coa_id WHERE DATE(h.transaction_date) BETWEEN ? AND ? AND a.account_class = 'EXPENSE' AND h.status = 'posted'
            UNION ALL
            SELECT DATE(j.journal_date) as the_date, 0 as revenue, l.debit - l.credit as expense FROM journal_entry_lines l JOIN journal_entries j ON l.journal_id = j.journal_id JOIN coa_accounts a ON l.coa_id = a.coa_id WHERE DATE(j.journal_date) BETWEEN ? AND ? AND a.account_class = 'EXPENSE' AND j.status = 'posted'
        ) combined GROUP BY the_date ORDER BY the_date ASC
    ");
    $stmtRevExpTrend->execute([$start_date, $end_date, $start_date, $end_date, $start_date, $end_date, $start_date, $end_date, $start_date, $end_date]);

    // Build complete date range mapped to 0 first
    $trendRevExpLabels = [];
    $trendRevData = [];
    $trendExpData = [];

    // Generate dates between start_date and end_date
    $currentDate = new DateTime($start_date);
    $endDateObj = new DateTime($end_date);
    $dateMapRev = [];
    $dateMapExp = [];

    while ($currentDate <= $endDateObj) {
        $dateStr = $currentDate->format('Y-m-d');
        $trendRevExpLabels[] = $dateStr;
        $dateMapRev[$dateStr] = 0.0;
        $dateMapExp[$dateStr] = 0.0;
        $currentDate->modify('+1 day');
    }

    while ($row = $stmtRevExpTrend->fetch(PDO::FETCH_ASSOC)) {
        $the_date = $row['the_date'];
        if (isset($dateMapRev[$the_date])) {
            $dateMapRev[$the_date] += (float)$row['revenue'];
            $dateMapExp[$the_date] += (float)$row['expense'];
        }
    }

    foreach ($trendRevExpLabels as $lbl) {
        $trendRevData[] = $dateMapRev[$lbl];
        $trendExpData[] = $dateMapExp[$lbl];
    }

    $stmtRecentSerials = $conn->prepare("
        SELECT
            s.id,
            s.order_id,
            s.order_item_id,
            s.product_id,
            s.serial_number,
            s.sequence_number,
            s.created_at,
            oi.product_name,
            o.invoice_no,
            o.customer_name
        FROM pos_order_item_serials s
        JOIN pos_order_items oi ON s.order_item_id = oi.id
        JOIN pos_orders o ON s.order_id = o.id
        WHERE o.status <> 'void'
        ORDER BY s.created_at DESC, s.id DESC
        LIMIT 8
    ");
    $stmtRecentSerials->execute();
    $recentSerialTickets = $stmtRecentSerials->fetchAll(PDO::FETCH_ASSOC);

    $stmtSerialProducts = $conn->prepare("
        SELECT
            id AS product_id,
            name AS product_name,
            COALESCE(ticket_prefix, '') AS ticket_prefix,
            GREATEST(COALESCE(ticket_start_no, 1), 1) AS ticket_start_no,
            ticket_last_no
        FROM pos_products
        WHERE is_serial = 1
    ");
    $stmtSerialProducts->execute();
    $serialProductStates = $stmtSerialProducts->fetchAll(PDO::FETCH_ASSOC);

    // ─────────────────────────────────────────
    // Output
    // ─────────────────────────────────────────
    sendResponse([
        "stats" => [
            "totalCash"     => (float)$totalCash,
            "netProfit"     => (float)$netProfit,
            "activityCount" => count($activities)
        ],
        "chartData"   => $trendData,
        "chartLabels" => $trendLabels,
        "chartRevExpLabels" => $trendRevExpLabels,
        "chartRevData" => $trendRevData,
        "chartExpData" => $trendExpData,
        "activities"  => $activities,
        "recentSerialTickets" => $recentSerialTickets,
        "serialProductStates" => $serialProductStates,
        "cashFlow"    => [
            "cashIn"  => $cashFlowIn,
            "cashOut" => $cashFlowOut,
            "netFlow" => $cashFlowIn - $cashFlowOut
        ],
        "analytics" => [
            "revenueToday" => $revenueToday,
            "expenseToday" => $expenseToday,
            "revenueYesterday" => $revenueYesterday,
            "expenseYesterday" => $expenseYesterday,
            "revenueSelectedRange" => $revenueSelectedRange,
            "expenseSelectedRange" => $expenseSelectedRange,
            "revenuePreviousRange" => $revenuePreviousRange,
            "expensePreviousRange" => $expensePreviousRange,
            "previousRangeStart" => $previousRangeStart,
            "previousRangeEnd" => $previousRangeEnd
        ]
    ]);
} catch (Exception $e) {
    sendResponse(["error" => $e->getMessage()]);
}
