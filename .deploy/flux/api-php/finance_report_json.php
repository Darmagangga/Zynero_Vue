<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

// ?type=pl  → Profit & Loss
// ?type=bs  → Balance Sheet
$type      = $_GET['type']       ?? 'pl';
$startDate = $_GET['start_date'] ?? (date('Y') . '-01-01');
$endDate   = $_GET['end_date']   ?? date('Y-m-d');

// ──────────────────────────────────────────────────────────────────
// Helper: ambil saldo akun dari Journal + Cash (UNION)
//  Mengembalikan: [ coa_id => net_activity ]
//  net_activity = Credit - Debit  (positif = Credit balance)
// ──────────────────────────────────────────────────────────────────
function getBalances(PDO $conn, string $start, string $end, array $coaIds): array
{
    if (empty($coaIds)) return [];

    $placeholders = implode(',', array_fill(0, count($coaIds), '?'));

    $sql = "
        SELECT coa_id, SUM(credit) - SUM(debit) AS net_activity
        FROM (
            -- A. Journal Lines
            SELECT l.coa_id, l.debit, l.credit
            FROM journal_entry_lines l
            JOIN journal_entries j ON l.journal_id = j.journal_id
            WHERE j.journal_date BETWEEN ? AND ? AND j.status = 'posted'

            UNION ALL

            -- B. Cash Transactions – sisi Kas/Bank (header)
            SELECT c.cash_account_id AS coa_id,
                   IF(c.transaction_type = 'in',  c.total_amount, 0) AS debit,
                   IF(c.transaction_type = 'out', c.total_amount, 0) AS credit
            FROM cash_transactions c
            WHERE c.transaction_date BETWEEN ? AND ? AND c.status = 'posted'

            UNION ALL

            -- C. Cash Transactions – sisi lawan (detail)
            SELECT d.coa_id,
                   IF(c.transaction_type = 'out', d.amount, 0) AS debit,
                   IF(c.transaction_type = 'in',  d.amount, 0) AS credit
            FROM cash_transaction_details d
            JOIN cash_transactions c ON d.cash_id = c.cash_id
            WHERE c.transaction_date BETWEEN ? AND ? AND c.status = 'posted'

            UNION ALL

            -- D. POS Revenue (subtotal item)
            SELECT i.coa_id,
                   0            AS debit,
                   i.subtotal   AS credit
            FROM pos_order_items i
            JOIN pos_orders o ON i.order_id = o.id
            WHERE o.created_at BETWEEN ? AND ?

        ) AS unified
        WHERE coa_id IN ($placeholders)
        GROUP BY coa_id
    ";

    $params = [
        $start,
        $end,  // Journal
        $start,
        $end,  // Cash header
        $start,
        $end,  // Cash detail
        $start . ' 00:00:00',
        $end . ' 23:59:59',  // POS
        ...$coaIds
    ];

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $map = [];
    foreach ($rows as $r) {
        $map[(int)$r['coa_id']] = (float)$r['net_activity'];
    }
    return $map;
}

// ──────────────────────────────────────────────────────────────────
// Helper Kumulatif: Same as above but uses <= end_date (Balance Sheet)
// ──────────────────────────────────────────────────────────────────
function getCumulativeBalances(PDO $conn, string $asOf, array $coaIds): array
{
    if (empty($coaIds)) return [];

    $placeholders = implode(',', array_fill(0, count($coaIds), '?'));

    $sql = "
        SELECT coa_id, SUM(debit) - SUM(credit) AS net_debit
        FROM (
            -- A. Journal Lines (kumulatif s.d. asOf)
            SELECT l.coa_id, l.debit, l.credit
            FROM journal_entry_lines l
            JOIN journal_entries j ON l.journal_id = j.journal_id
            WHERE j.journal_date <= ? AND j.status = 'posted'

            UNION ALL

            -- B. Cash header
            SELECT c.cash_account_id AS coa_id,
                   IF(c.transaction_type = 'in',  c.total_amount, 0) AS debit,
                   IF(c.transaction_type = 'out', c.total_amount, 0) AS credit
            FROM cash_transactions c
            WHERE c.transaction_date <= ? AND c.status = 'posted'

            UNION ALL

            -- C. Cash detail
            SELECT d.coa_id,
                   IF(c.transaction_type = 'out', d.amount, 0) AS debit,
                   IF(c.transaction_type = 'in',  d.amount, 0) AS credit
            FROM cash_transaction_details d
            JOIN cash_transactions c ON d.cash_id = c.cash_id
            WHERE c.transaction_date <= ? AND c.status = 'posted'

            UNION ALL

            -- D. POS (aset sisi kas)
            SELECT o.coa_id,
                   o.total_amount AS debit,
                   0              AS credit
            FROM pos_orders o
            WHERE o.created_at <= ?

        ) AS unified
        WHERE coa_id IN ($placeholders)
        GROUP BY coa_id
    ";

    $params = [$asOf, $asOf, $asOf, $asOf . ' 23:59:59', ...$coaIds];

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $map = [];
    foreach ($rows as $r) {
        $map[(int)$r['coa_id']] = (float)$r['net_debit'];
    }
    return $map;
}

try {

    // ══════════════════════════════════════════════════════════════
    // PROFIT & LOSS
    // ══════════════════════════════════════════════════════════════
    if ($type === 'pl') {

        // 1. Ambil akun Revenue & Expense
        $stmt = $conn->prepare("
            SELECT coa_id, coa_code, coa_name, account_class, normal_balance
            FROM coa_accounts
            WHERE account_class IN ('REVENUE', 'EXPENSE')
            ORDER BY coa_code ASC
        ");
        $stmt->execute();
        $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($accounts)) {
            sendResponse(['revenue' => [], 'expense' => [], 'net_profit' => 0]);
            exit;
        }

        $coaIds  = array_column($accounts, 'coa_id');
        $balMap  = getBalances($conn, $startDate, $endDate, $coaIds);

        // 2. Struktur laporan
        $revenue = [];
        $expense = [];
        $totalRevenue = 0;
        $totalExpense = 0;

        foreach ($accounts as $acc) {
            // net_activity = Credit - Debit
            // Revenue: Credit positif → langsung pakai
            // Expense: Debit positif → negate
            $amount = $balMap[(int)$acc['coa_id']] ?? 0;
            if ($acc['account_class'] === 'EXPENSE') {
                $amount = -$amount;
            }
            if ($amount == 0) continue;

            $item = array_merge($acc, ['amount' => $amount]);
            if ($acc['account_class'] === 'REVENUE') {
                $revenue[] = $item;
                $totalRevenue += $amount;
            } else {
                $expense[] = $item;
                $totalExpense += $amount;
            }
        }

        sendResponse([
            'period'        => ['start' => $startDate, 'end' => $endDate],
            'revenue'       => $revenue,
            'expense'       => $expense,
            'total_revenue' => $totalRevenue,
            'total_expense' => $totalExpense,
            'net_profit'    => $totalRevenue - $totalExpense,
        ]);

        // ══════════════════════════════════════════════════════════════
        // BALANCE SHEET (NERACA)
        // ══════════════════════════════════════════════════════════════
    } elseif ($type === 'bs') {

        // 1. Ambil akun Aset, Kewajiban, Ekuitas
        $stmt = $conn->prepare("
            SELECT coa_id, coa_code, coa_name, account_class, normal_balance
            FROM coa_accounts
            WHERE account_class IN ('ASSET', 'LIABILITY', 'EQUITY')
            ORDER BY coa_code ASC
        ");
        $stmt->execute();
        $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($accounts)) {
            sendResponse([
                'assets' => [],
                'liabilities' => [],
                'equity' => [],
                'total_assets' => 0,
                'total_liabilities' => 0,
                'total_equity' => 0
            ]);
            exit;
        }

        $coaIds = array_column($accounts, 'coa_id');
        $balMap = getCumulativeBalances($conn, $endDate, $coaIds);

        // 2. Hitung Net Income (Laba Berjalan) untuk masuk Ekuitas
        //    Pakai seluruh histori s.d. endDate
        $plStmt = $conn->prepare("
            SELECT coa_id, SUM(credit) - SUM(debit) AS net_activity
            FROM (
                SELECT l.coa_id, l.debit, l.credit
                FROM journal_entry_lines l
                JOIN journal_entries j ON l.journal_id = j.journal_id
                WHERE j.journal_date <= ? AND j.status = 'posted'

                UNION ALL

                SELECT d.coa_id,
                       IF(c.transaction_type = 'out', d.amount, 0) AS debit,
                       IF(c.transaction_type = 'in',  d.amount, 0) AS credit
                FROM cash_transaction_details d
                JOIN cash_transactions c ON d.cash_id = c.cash_id
                WHERE c.transaction_date <= ? AND c.status = 'posted'

                UNION ALL

                SELECT i.coa_id, 0 AS debit, i.subtotal AS credit
                FROM pos_order_items i
                JOIN pos_orders o ON i.order_id = o.id
                WHERE o.created_at <= ?

            ) AS unified
            JOIN coa_accounts a ON unified.coa_id = a.coa_id
            WHERE a.account_class IN ('REVENUE', 'EXPENSE')
            GROUP BY coa_id
        ");
        $plStmt->execute([$endDate, $endDate, $endDate . ' 23:59:59']);
        $plRows = $plStmt->fetchAll(PDO::FETCH_ASSOC);

        // Hitung net income
        $currentEarnings = 0;

        // Ambil info account_class untuk setiap coa_id income rows
        if (!empty($plRows)) {
            $plCoaIds = array_column($plRows, 'coa_id');
            $plPh = implode(',', array_fill(0, count($plCoaIds), '?'));
            $clsStmt = $conn->prepare("SELECT coa_id, account_class FROM coa_accounts WHERE coa_id IN ($plPh)");
            $clsStmt->execute($plCoaIds);
            $clsMap = [];
            foreach ($clsStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $clsMap[(int)$r['coa_id']] = $r['account_class'];
            }
            foreach ($plRows as $r) {
                $cls = $clsMap[(int)$r['coa_id']] ?? '';
                $netActivity = (float)$r['net_activity'];
                if ($cls === 'REVENUE') {
                    $currentEarnings += $netActivity;       // Credit = positif
                } elseif ($cls === 'EXPENSE') {
                    $currentEarnings -= $netActivity;       // Debit = pengurang, activity = Credit-Debit → negatif
                }
            }
        }

        // 3. Struktur Laporan
        $assets = [];
        $liabilities = [];
        $equity = [];
        $totalAssets = 0;
        $totalLiabilities = 0;
        $totalEquity = 0;

        foreach ($accounts as $acc) {
            // net_debit = Debit - Credit  (Aset: Debit normal → positif OK)
            $ndDebit = $balMap[(int)$acc['coa_id']] ?? 0;

            if ($acc['account_class'] === 'ASSET') {
                $amount = $ndDebit; // Debit normal
                if ($amount == 0) continue;
                $assets[] = array_merge($acc, ['amount' => $amount]);
                $totalAssets += $amount;
            } else {
                // Liability/Equity: Credit normal → amount = -(net_debit)
                $amount = -$ndDebit;
                if ($amount == 0) continue;
                $item = array_merge($acc, ['amount' => $amount]);
                if ($acc['account_class'] === 'LIABILITY') {
                    $liabilities[] = $item;
                    $totalLiabilities += $amount;
                } else {
                    $equity[] = $item;
                    $totalEquity += $amount;
                }
            }
        }

        // Tambahkan Laba Tahun Berjalan ke Ekuitas
        if ($currentEarnings != 0) {
            $equity[] = [
                'coa_code' => '9999-System',
                'coa_name' => 'Current Earnings (Laba Tahun Berjalan)',
                'amount'   => $currentEarnings,
            ];
            $totalEquity += $currentEarnings;
        }

        sendResponse([
            'as_of'            => $endDate,
            'assets'           => $assets,
            'liabilities'      => $liabilities,
            'equity'           => $equity,
            'total_assets'     => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'total_equity'     => $totalEquity,
            'is_balanced'      => abs($totalAssets - ($totalLiabilities + $totalEquity)) < 0.01,
        ]);
    } else {
        http_response_code(400);
        sendResponse(['error' => 'Parameter type tidak valid. Gunakan: pl atau bs']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    sendResponse(['error' => $e->getMessage()]);
}
