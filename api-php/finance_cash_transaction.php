<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

function hasColumn(PDO $conn, string $table, string $column): bool {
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

function normalizeTransactionDateTime($value) {
    $raw = trim((string)$value);
    if ($raw === '') {
        return date('Y-m-d H:i:s');
    }

    $raw = str_replace('T', ' ', $raw);

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
        return $raw . ' 00:00:00';
    }

    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $raw)) {
        return $raw . ':00';
    }

    $timestamp = strtotime($raw);
    if ($timestamp === false) {
        return date('Y-m-d H:i:s');
    }

    return date('Y-m-d H:i:s', $timestamp);
}

// --- List Cash Transactions (with POS for revenue) ---
if ($method === 'GET') {
    $cashHasVoidReason = hasColumn($conn, 'cash_transactions', 'void_reason');
    $posHasVoidReason = hasColumn($conn, 'pos_orders', 'void_reason');

    $id = $_GET['id'] ?? null;
    if ($id) {
        $stmt = $conn->prepare("SELECT c.*, a.coa_name as cash_account_name, a.coa_code as cash_account_code 
                                FROM cash_transactions c 
                                LEFT JOIN coa_accounts a ON c.cash_account_id = a.coa_id 
                                WHERE c.cash_id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            http_response_code(404);
            sendResponse(['error' => 'Transaction not found']);
            exit;
        }

        $det = $conn->prepare("SELECT d.*, c.coa_name, c.coa_code 
                                FROM cash_transaction_details d 
                                LEFT JOIN coa_accounts c ON d.coa_id = c.coa_id 
                                WHERE d.cash_id = ?");
        $det->execute([$id]);
        $row['lines'] = $det->fetchAll(PDO::FETCH_ASSOC);

        sendResponse($row);
        exit;
    }

    $page      = max(1, (int)($_GET['page']  ?? 1));
    $limit     = max(1, (int)($_GET['limit'] ?? 10));
    $offset    = ($page - 1) * $limit;
    $search    = isset($_GET['search'])    && $_GET['search']    !== '' ? '%' . $_GET['search'] . '%' : null;
    $type      = isset($_GET['type'])      && $_GET['type']      !== '' ? $_GET['type']      : null;
    $startDate = isset($_GET['startDate']) && $_GET['startDate'] !== '' ? $_GET['startDate'] : null;
    $endDate   = isset($_GET['endDate'])   && $_GET['endDate']   !== '' ? $_GET['endDate']   : null;
    $branchId  = isset($_GET['branch_id']) && !in_array($_GET['branch_id'], ['0', 'all', 'null', 'undefined', '']) ? $_GET['branch_id'] : null;

    $includePOS = true; // Always include POS, we will filter by type in the union

    // Cash transactions query
    $cashWhere  = [];
    $cashParams = [];

    if ($search) {
        $cashWhere[] = '(c.transaction_number LIKE ? OR c.description LIKE ?)';
        $cashParams[] = $search;
        $cashParams[] = $search;
    }
    if ($type) {
        $cashWhere[] = 'c.transaction_type = ?';
        $cashParams[] = $type;
    }
    if ($startDate) {
        $cashWhere[] = 'DATE(c.transaction_date) >= ?';
        $cashParams[] = $startDate;
    }
    if ($endDate) {
        $cashWhere[] = 'DATE(c.transaction_date) <= ?';
        $cashParams[] = $endDate;
    }
    if ($branchId) {
        $cashWhere[] = 'c.branch_id = ?';
        $cashParams[] = $branchId;
    }

    $cashWC  = $cashWhere ? ' WHERE ' . implode(' AND ', $cashWhere) : '';
    $cashSql = "SELECT c.cash_id, c.transaction_number, c.transaction_date, c.transaction_type,
                       c.total_amount, c.description, c.status, " . ($cashHasVoidReason ? "c.void_reason" : "NULL") . " AS void_reason, c.branch_id,
                       a.coa_name as cash_account_name, a.coa_code as cash_account_code, b.branch_name,
                       0 as is_pos, NULL as pos_order_id
                FROM cash_transactions c
                LEFT JOIN coa_accounts a ON c.cash_account_id = a.coa_id
                LEFT JOIN branches b ON c.branch_id = b.branch_id
                {$cashWC}";

    // POS query (revenue page only)
    $posParams = [];
    $posSql    = '';
    if ($includePOS) {
        $posWhere = [];
        if ($search) {
            $posWhere[] = '(p.invoice_no LIKE ? OR p.customer_name LIKE ?)';
            $posParams[] = $search;
            $posParams[] = $search;
        }
        if ($startDate) {
            $posWhere[] = 'DATE(DATE_ADD(p.created_at, INTERVAL 8 HOUR)) >= ?';
            $posParams[] = $startDate;
        }
        if ($endDate) {
            $posWhere[] = 'DATE(DATE_ADD(p.created_at, INTERVAL 8 HOUR)) <= ?';
            $posParams[] = $endDate;
        }
        if ($branchId) {
            $posWhere[] = 'p.branch_id = ?';
            $posParams[] = $branchId;
        }
        if ($type) {
            $posWhere[] = 'p.transaction_type = ?';
            $posParams[] = $type;
        }
        $posWC  = $posWhere ? ' WHERE ' . implode(' AND ', $posWhere) : '';
        $posSql = " UNION ALL
                SELECT NULL as cash_id, p.invoice_no as transaction_number,
                       DATE(DATE_ADD(p.created_at, INTERVAL 8 HOUR)) as transaction_date,
                       p.transaction_type as transaction_type, p.total_amount,
                       CONCAT(IF(p.transaction_type='in', 'Penjualan POS - ', 'Pengeluaran POS - '), p.customer_name) as description,
                       p.status, " . ($posHasVoidReason ? "p.void_reason" : "NULL") . " AS void_reason, p.branch_id,
                       a.coa_name as cash_account_name, a.coa_code as cash_account_code, b.branch_name,
                       1 as is_pos, p.id as pos_order_id
                FROM pos_orders p
                LEFT JOIN coa_accounts a ON p.coa_id = a.coa_id
                LEFT JOIN branches b ON p.branch_id = b.branch_id
                {$posWC}";
    }

    $allParams   = array_merge($cashParams, $posParams);
    $combinedSql = "SELECT * FROM ({$cashSql}{$posSql}) combined ORDER BY transaction_date DESC, cash_id DESC, pos_order_id DESC LIMIT {$limit} OFFSET {$offset}";
    $countSql    = "SELECT COUNT(*) as total FROM ({$cashSql}{$posSql}) combined";

    try {
        $stmt = $conn->prepare($combinedSql);
        $stmt->execute($allParams);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $countStmt = $conn->prepare($countSql);
        $countStmt->execute($allParams);
        $total = (int)$countStmt->fetchColumn();

        sendResponse([
            'data'       => $rows,
            'total'      => $total,
            'page'       => $page,
            'limit'      => $limit,
            'totalPages' => (int)ceil($total / $limit)
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        sendResponse(['error' => 'Database error: ' . $e->getMessage()]);
    }
}



// ─── Create / Update Cash Transaction ────────────────────
elseif ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);
    $normalizedTransactionDate = normalizeTransactionDateTime($body['date'] ?? '');
    $lockDate = date('Y-m-d', strtotime($normalizedTransactionDate));

    if (empty($body['cash_coa_id']) || empty($body['lines'])) {
        http_response_code(400);
        sendResponse(['error' => 'Invalid input: cash_coa_id and lines are required']);
        exit;
    }

    // Period lock check
    require_once 'period_lock.php';
    $lockErr = checkPeriodLock($conn, $lockDate);
    if ($lockErr) {
        http_response_code(400);
        sendResponse(['error' => $lockErr]);
        exit;
    }

    $conn->beginTransaction();
    try {
        $isUpdate  = !empty($body['cash_id']);
        $cashId    = $body['cash_id'] ?? null;
        $totalAmount = array_reduce($body['lines'], function ($s, $l) {
            return $s + (float)($l['amount'] ?? 0);
        }, 0);
        $transactionNumber = '';

        if ($isUpdate) {
            // Check old date period lock
            $old = $conn->prepare('SELECT transaction_number, transaction_date FROM cash_transactions WHERE cash_id = ?');
            $old->execute([$cashId]);
            $oldRow = $old->fetch(PDO::FETCH_ASSOC);
            if ($oldRow) {
                $lockErr2 = checkPeriodLock($conn, $oldRow['transaction_date']);
                if ($lockErr2) {
                    $conn->rollBack();
                    http_response_code(400);
                    sendResponse(['error' => $lockErr2]);
                    exit;
                }
                $transactionNumber = $oldRow['transaction_number'];
            }
            // Update header
            $conn->prepare("UPDATE cash_transactions SET
                transaction_date=?, cash_account_id=?, transaction_type=?,
                description=?, total_amount=?, status=?
                WHERE cash_id=?")
                ->execute([
                    $normalizedTransactionDate,
                    $body['cash_coa_id'],
                    $body['type'],
                    $body['description'] ?? '',
                    $totalAmount,
                    $body['status'] ?? 'draft',
                    $cashId
                ]);
            // Clear old details
            $conn->prepare('DELETE FROM cash_transaction_details WHERE cash_id = ?')->execute([$cashId]);
        } else {
            // Generate number
            $prefix = ($body['type'] === 'in') ? 'CI' : 'CO';
            $dateStr = date('Ymd', strtotime($normalizedTransactionDate));
            $random  = str_pad(rand(0, 999), 3, '0', STR_PAD_LEFT);
            $transactionNumber = "{$prefix}/{$dateStr}/{$random}";

            // Insert header
            $ins = $conn->prepare("INSERT INTO cash_transactions
                (branch_id, transaction_number, transaction_date, cash_account_id,
                 transaction_type, description, total_amount, status)
                VALUES (?,?,?,?,?,?,?,?)");
            $ins->execute([
                $body['branch_id'] ?? 1,
                $transactionNumber,
                $normalizedTransactionDate,
                $body['cash_coa_id'],
                $body['type'],
                $body['description'] ?? '',
                $totalAmount,
                $body['status'] ?? 'draft'
            ]);
            $cashId = $conn->lastInsertId();
        }

        // Insert details
        foreach ($body['lines'] as $line) {
            $conn->prepare("INSERT INTO cash_transaction_details (cash_id, coa_id, description, amount)
                VALUES (?,?,?,?)")
                ->execute([$cashId, $line['coa_id'], $line['description'] ?? '', (float)$line['amount']]);
        }

        // Auto Journal if posted
        $conn->prepare('DELETE FROM journal_entries WHERE journal_number = ?')->execute([$transactionNumber]);

        if (($body['status'] ?? '') === 'posted') {
            $isCashIn = $body['type'] === 'in';
            $jDesc = $body['description'] ?? ($isCashIn ? 'Penerimaan Kas/Bank' : 'Pengeluaran Kas/Bank');

            $jh = $conn->prepare("INSERT INTO journal_entries
                (tenant_id, branch_id, source_module, journal_number, journal_date,
                 description, total_debit, total_credit, status, created_by)
                VALUES (1,?,'CASH',?,?,?,?,?,'posted',1)");
            $jh->execute([
                $body['branch_id'] ?? 1,
                $transactionNumber,
                $normalizedTransactionDate,
                $jDesc,
                $totalAmount,
                $totalAmount
            ]);
            $journalId = $conn->lastInsertId();

            $lineOrder = 1;
            // Cash account line
            $conn->prepare("INSERT INTO journal_entry_lines (journal_id, coa_id, description, debit, credit, line_order) VALUES (?,?,?,?,?,?)")
                ->execute([
                    $journalId,
                    $body['cash_coa_id'],
                    $jDesc,
                    $isCashIn ? $totalAmount : 0,
                    $isCashIn ? 0 : $totalAmount,
                    $lineOrder++
                ]);
            // Counter lines
            foreach ($body['lines'] as $line) {
                $conn->prepare("INSERT INTO journal_entry_lines (journal_id, coa_id, description, debit, credit, line_order) VALUES (?,?,?,?,?,?)")
                    ->execute([
                        $journalId,
                        $line['coa_id'],
                        $line['description'] ?? '',
                        $isCashIn ? 0 : (float)$line['amount'],
                        $isCashIn ? (float)$line['amount'] : 0,
                        $lineOrder++
                    ]);
            }
        }

        $conn->commit();
        sendResponse([
            'success' => true,
            'message' => $isUpdate ? 'Cash transaction updated' : 'Cash transaction saved',
            'id'      => (int)$cashId
        ]);
    } catch (Exception $e) {
        $conn->rollBack();
        http_response_code(500);
        sendResponse(['error' => $e->getMessage()]);
    }
}

// ─── Delete Cash Transaction ──────────────────────────────
elseif ($method === 'DELETE') {
    $body = json_decode(file_get_contents('php://input'), true);
    $id   = $body['cash_id'] ?? ($_GET['id'] ?? null);
    $reason = $body['reason'] ?? null;

    if (!$id || !$reason) {
        http_response_code(400);
        sendResponse(['error' => 'ID and Void Reason are required']);
        exit;
    }
    
    try {
        $conn->exec("ALTER TABLE cash_transactions ADD COLUMN void_reason TEXT NULL AFTER status");
    } catch (Exception $e) {
        // Ignored
    }

    require_once 'period_lock.php';
    $txn = $conn->prepare('SELECT transaction_date FROM cash_transactions WHERE cash_id = ?');
    $txn->execute([$id]);
    $row = $txn->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        http_response_code(404);
        sendResponse(['error' => 'Transaction not found']);
        exit;
    }

    $lockErr = checkPeriodLock($conn, $row['transaction_date']);
    if ($lockErr) {
        http_response_code(400);
        sendResponse(['error' => $lockErr]);
        exit;
    }

    $conn->beginTransaction();
    try {
        // Find transaction info
        $stmt = $conn->prepare('SELECT transaction_number FROM cash_transactions WHERE cash_id = ?');
        $stmt->execute([$id]);
        $txnData = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($txnData) {
            $txnNo = $txnData['transaction_number'];
            // Keep original amounts for audit/history, but mark the transaction and journal as void
            // so reports and business calculations can ignore them via status filtering.
            $conn->prepare("UPDATE cash_transactions SET status = 'void', void_reason = ? WHERE cash_id = ?")->execute([$reason, $id]);
            $conn->prepare("UPDATE journal_entries SET status = 'void' WHERE journal_number = ?")->execute([$txnNo]);
        }

        $conn->commit();
        sendResponse(['success' => true, 'message' => 'Transaction voided successfully']);
    } catch (Exception $e) {
        $conn->rollBack();
        http_response_code(500);
        sendResponse(['error' => $e->getMessage()]);
    }
}
