<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

// ─── List Journals ────────────────────────────────────────
if ($method === 'GET') {
    $id = $_GET['id'] ?? null;
    if ($id) {
        $stmt = $conn->prepare("SELECT j.*, b.branch_name FROM journal_entries j LEFT JOIN branches b ON j.branch_id = b.branch_id WHERE j.journal_id = ? AND COALESCE(j.source_module, 'MANUAL') = 'MANUAL'");
        $stmt->execute([$id]);
        $journal = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$journal) {
            http_response_code(404);
            sendResponse(['error' => 'Journal not found']);
            exit;
        }

        $linesStmt = $conn->prepare("SELECT l.*, c.coa_name, c.coa_code FROM journal_entry_lines l LEFT JOIN coa_accounts c ON l.coa_id = c.coa_id WHERE l.journal_id = ? ORDER BY l.line_order ASC, l.line_id ASC");
        $linesStmt->execute([$journal['journal_id']]);
        $journal['lines'] = $linesStmt->fetchAll(PDO::FETCH_ASSOC);

        sendResponse($journal);
        exit;
    }

    $page      = max(1, (int)($_GET['page']  ?? 1));
    $limit     = max(1, (int)($_GET['limit'] ?? 10));
    $offset    = ($page - 1) * $limit;
    $search    = isset($_GET['search'])    && $_GET['search']    !== '' ? '%' . $_GET['search'] . '%' : null;
    $startDate = isset($_GET['startDate']) && $_GET['startDate'] !== '' ? $_GET['startDate'] : null;
    $endDate   = isset($_GET['endDate'])   && $_GET['endDate']   !== '' ? $_GET['endDate']   : null;
    $branchId  = isset($_GET['branch_id']) && !in_array($_GET['branch_id'], ['0', 'all', 'null', 'undefined', '']) ? $_GET['branch_id'] : null;
    $statusParam = trim((string)($_GET['statuses'] ?? ''));
    $allowedStatuses = ['draft', 'posted', 'pending', 'void'];
    $statuses = $statusParam !== ''
        ? array_values(array_intersect($allowedStatuses, array_filter(array_map('trim', explode(',', $statusParam)))))
        : [];
    $sortKey   = in_array($_GET['sortKey'] ?? '', ['journal_number', 'journal_date', 'description', 'total_debit', 'total_credit', 'status'])
        ? $_GET['sortKey'] : 'journal_date';
    $sortOrder = ($_GET['sortOrder'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

    $where  = ["COALESCE(j.source_module, 'MANUAL') = 'MANUAL'"];
    $params = [];
    $countParams = [];

    if ($search) {
        $where[]       = '(j.journal_number LIKE ? OR j.description LIKE ?)';
        $params[]      = $search;
        $params[]      = $search;
        $countParams[] = $search;
        $countParams[] = $search;
    }
    if ($startDate) {
        $where[]       = 'j.journal_date >= ?';
        $params[]      = $startDate;
        $countParams[] = $startDate;
    }
    if ($endDate) {
        $where[]       = 'j.journal_date <= ?';
        $params[]      = $endDate;
        $countParams[] = $endDate;
    }
    if ($branchId) {
        $where[]       = 'j.branch_id = ?';
        $params[]      = $branchId;
        $countParams[] = $branchId;
    }
    if ($statusParam !== '' && empty($statuses)) {
        $where[] = '1 = 0';
    } elseif (!empty($statuses)) {
        $statusPlaceholders = implode(',', array_fill(0, count($statuses), '?'));
        $where[] = "j.status IN ($statusPlaceholders)";
        foreach ($statuses as $status) {
            $params[] = $status;
            $countParams[] = $status;
        }
    }

    $whereClause = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $sql = "SELECT j.*, b.branch_name,
                (SELECT COUNT(*) FROM journal_entry_lines WHERE journal_id = j.journal_id) as line_count
            FROM journal_entries j
            LEFT JOIN branches b ON j.branch_id = b.branch_id
            {$whereClause}
            ORDER BY j.{$sortKey} {$sortOrder}, j.journal_id DESC
            LIMIT {$limit} OFFSET {$offset}";

    $countSql = "SELECT COUNT(*) as total FROM journal_entries j {$whereClause}";

    try {
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $countStmt = $conn->prepare($countSql);
        $countStmt->execute($countParams);
        $total = (int)$countStmt->fetchColumn();

        sendResponse(['data' => $rows, 'total' => $total, 'page' => $page, 'limit' => $limit, 'totalPages' => (int)ceil($total / $limit)]);
    } catch (PDOException $e) {
        http_response_code(500);
        sendResponse(['error' => 'Database error: ' . $e->getMessage(), 'sql' => $sql, 'params' => $params]);
    }
}

// ─── Create Journal ───────────────────────────────────────
elseif ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);
    $action = $_GET['action'] ?? 'create';

    // ── Update ──
    if ($action === 'update' || !empty($body['journal_id'])) {
        if (empty($body['journal_id'])) {
            http_response_code(400);
            sendResponse(['error' => 'journal_id is required']);
            exit;
        }
        require_once 'period_lock.php';
        $lockNew = checkPeriodLock($conn, $body['journal_date'] ?? date('Y-m-d'));
        if ($lockNew) {
            http_response_code(400);
            sendResponse(['error' => $lockNew]);
            exit;
        }

        // Old date lock check
        $old = $conn->prepare('SELECT journal_date FROM journal_entries WHERE journal_id = ?');
        $old->execute([$body['journal_id']]);
        $oldRow = $old->fetch(PDO::FETCH_ASSOC);
        if ($oldRow) {
            $lockOld = checkPeriodLock($conn, $oldRow['journal_date']);
            if ($lockOld) {
                http_response_code(400);
                sendResponse(['error' => $lockOld]);
                exit;
            }
        }

        $lines       = $body['lines'] ?? [];
        $totalDebit  = array_reduce($lines, function ($s, $l) {
            return $s + (float)($l['debit']  ?? 0);
        }, 0);
        $totalCredit = array_reduce($lines, function ($s, $l) {
            return $s + (float)($l['credit'] ?? 0);
        }, 0);

        $conn->beginTransaction();
        try {
            $conn->prepare("UPDATE journal_entries SET journal_date=?, description=?, status=?, updated_at=NOW(), total_debit=?, total_credit=? WHERE journal_id=?")
                ->execute([
                    $body['journal_date'],
                    $body['description'] ?? '',
                    $body['status'] ?? 'draft',
                    $totalDebit,
                    $totalCredit,
                    $body['journal_id']
                ]);

            $conn->prepare('DELETE FROM journal_entry_lines WHERE journal_id = ?')->execute([$body['journal_id']]);

            foreach ($lines as $i => $line) {
                if (empty($line['coa_id'])) continue;
                $conn->prepare("INSERT INTO journal_entry_lines (journal_id,coa_id,description,debit,credit,line_order) VALUES (?,?,?,?,?,?)")
                    ->execute([
                        $body['journal_id'],
                        $line['coa_id'],
                        $line['description'] ?? '',
                        (float)($line['debit'] ?? 0),
                        (float)($line['credit'] ?? 0),
                        $i + 1
                    ]);
            }
            $conn->commit();
            sendResponse(['success' => true, 'message' => 'Journal updated successfully']);
        } catch (Exception $e) {
            $conn->rollBack();
            http_response_code(500);
            sendResponse(['error' => $e->getMessage()]);
        }
        exit;
    }

    // ── Create ──
    if (empty($body['journal_date'])) {
        http_response_code(400);
        sendResponse(['error' => 'journal_date is required']);
        exit;
    }
    $lines = $body['lines'] ?? [];
    if (count($lines) < 2) {
        http_response_code(400);
        sendResponse(['error' => 'At least 2 journal lines are required']);
        exit;
    }

    require_once 'period_lock.php';
    $lockErr = checkPeriodLock($conn, $body['journal_date']);
    if ($lockErr) {
        http_response_code(400);
        sendResponse(['error' => $lockErr]);
        exit;
    }

    $totalDebit  = array_reduce($lines, function ($s, $l) {
        return $s + (float)($l['debit']  ?? 0);
    }, 0);
    $totalCredit = array_reduce($lines, function ($s, $l) {
        return $s + (float)($l['credit'] ?? 0);
    }, 0);

    if (abs($totalDebit - $totalCredit) > 0.01) {
        http_response_code(400);
        sendResponse(['error' => "Debit ($totalDebit) and Credit ($totalCredit) must be equal"]);
        exit;
    }

    $conn->beginTransaction();
    try {
        // Generate journal number
        $last = $conn->prepare("SELECT journal_number FROM journal_entries WHERE tenant_id=1 ORDER BY journal_id DESC LIMIT 1");
        $last->execute();
        $lastRow = $last->fetchColumn();
        $nextNum = $lastRow ? (int)str_replace('JE-', '', $lastRow) + 1 : 1;
        $journalNumber = 'JE-' . str_pad($nextNum, 5, '0', STR_PAD_LEFT);

        $ins = $conn->prepare("INSERT INTO journal_entries (tenant_id,branch_id,source_module,journal_number,journal_date,description,total_debit,total_credit,status,created_by) VALUES (1,?,'MANUAL',?,?,?,?,?,?,1)");
        $ins->execute([
            $body['branch_id'] ?? 1,
            $journalNumber,
            $body['journal_date'],
            $body['description'] ?? '',
            $totalDebit,
            $totalCredit,
            $body['status'] ?? 'draft'
        ]);
        $journalId = $conn->lastInsertId();

        foreach ($lines as $i => $line) {
            if (empty($line['coa_id'])) continue;
            $conn->prepare("INSERT INTO journal_entry_lines (journal_id,coa_id,description,debit,credit,line_order) VALUES (?,?,?,?,?,?)")
                ->execute([
                    $journalId,
                    $line['coa_id'],
                    $line['description'] ?? '',
                    (float)($line['debit'] ?? 0),
                    (float)($line['credit'] ?? 0),
                    $i + 1
                ]);
        }

        $conn->commit();
        sendResponse([
            'success' => true,
            'message' => 'Adjustment journal created successfully',
            'id' => (int)$journalId,
            'journal_number' => $journalNumber
        ]);
    } catch (Exception $e) {
        $conn->rollBack();
        http_response_code(500);
        sendResponse(['error' => $e->getMessage()]);
    }
}

// ─── Void Journal ─────────────────────────────────────────
elseif ($method === 'DELETE') {
    $body = json_decode(file_get_contents('php://input'), true);
    $id   = $body['journal_id'] ?? ($_GET['id'] ?? null);

    if (!$id) {
        http_response_code(400);
        sendResponse(['error' => 'Journal ID is required']);
        exit;
    }

    require_once 'period_lock.php';
    $txn = $conn->prepare("SELECT journal_date FROM journal_entries WHERE journal_id = ? AND COALESCE(source_module, 'MANUAL') = 'MANUAL'");
    $txn->execute([$id]);
    $row = $txn->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        http_response_code(404);
        sendResponse(['error' => 'Adjustment journal not found']);
        exit;
    }

    $lockErr = checkPeriodLock($conn, $row['journal_date']);
    if ($lockErr) {
        http_response_code(400);
        sendResponse(['error' => $lockErr]);
        exit;
    }

    $conn->beginTransaction();
    try {
        $void = $conn->prepare("UPDATE journal_entries SET status = 'void', total_debit = 0, total_credit = 0, updated_at = NOW() WHERE journal_id = ? AND COALESCE(source_module, 'MANUAL') = 'MANUAL'");
        $void->execute([$id]);
        if ($void->rowCount() === 0) {
            $conn->rollBack();
            http_response_code(404);
            sendResponse(['error' => 'Adjustment journal not found']);
            exit;
        }

        $conn->prepare("UPDATE journal_entry_lines SET debit = 0, credit = 0 WHERE journal_id = ?")->execute([$id]);
        $conn->commit();
        sendResponse(['success' => true, 'message' => 'Adjustment journal voided successfully']);
    } catch (Exception $e) {
        $conn->rollBack();
        http_response_code(500);
        sendResponse(['error' => $e->getMessage()]);
    }
}
