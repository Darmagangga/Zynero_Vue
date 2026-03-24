<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

$action = $_GET['action'] ?? null;

ensurePosSerialSchema($conn);

// ─── GET PRODUCTS ────────────────────────────────────
if ($method === 'GET' && !$action) {
    $category = $_GET['category'] ?? null;
    $sql = "SELECT p.*, c.category_type 
            FROM pos_products p 
            LEFT JOIN category_product c ON p.category = c.kbnama
            WHERE p.is_active = 1";

    if ($category && $category !== 'All') {
        $sql .= " AND p.category = :cat";
    }
    $sql .= " ORDER BY p.name";

    $stmt = $conn->prepare($sql);
    if ($category && $category !== 'All') {
        $stmt->bindParam(':cat', $category);
    }
    $stmt->execute();
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

// ─── VOID POS TRANSACTION ────────────────────────────
if ($method === 'POST' && $action === 'void') {
    $body = json_decode(file_get_contents('php://input'), true);
    $id = $body['order_id'] ?? null;
    $reason = $body['reason'] ?? null;

    if (!$id || !$reason) {
        http_response_code(400);
        echo json_encode(['error' => 'Order ID and Void Reason are required']);
        exit;
    }

    try {
        $conn->exec("ALTER TABLE pos_orders ADD COLUMN void_reason TEXT NULL AFTER status");
    } catch (Exception $e) {}

    $conn->beginTransaction();
    try {
        $stmt = $conn->prepare('SELECT invoice_no FROM pos_orders WHERE id = ?');
        $stmt->execute([$id]);
        $inv = $stmt->fetchColumn();

        if ($inv) {
            releaseVoidedOrderSerials($conn, (int)$id);

            // 1. Mark POS order as void, KEEP total_amount for history
            $conn->prepare("UPDATE pos_orders SET status = 'void', void_reason = ? WHERE id = ?")->execute([$reason, $id]);

            // 2. Mark Journal as void
            $conn->prepare("UPDATE journal_entries SET status = 'void' WHERE journal_number = ?")->execute([$inv]);
        }

        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Transaksi POS berhasil di-Void']);
    } catch (Exception $e) {
        $conn->rollBack();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to void: ' . $e->getMessage()]);
    }
    exit;
}

// ─── SAVE ORDER ──────────────────────────────────────
elseif ($method === 'POST' && !$action) {
    $input = json_decode(file_get_contents('php://input'), true);

    if (empty($input['items']) || empty($input['total'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Cart is empty']);
        exit;
    }

    try {
        $conn->beginTransaction();

        // 0. Branch ID
        $branchId = isset($input['branch_id']) && is_numeric($input['branch_id']) ? (int)$input['branch_id'] : null;
        if (!$branchId) {
            $branchId = $conn->query("SELECT branch_id FROM branches WHERE is_active=1 LIMIT 1")->fetchColumn();
            if (!$branchId) throw new Exception("No active branch found.");
        }

        // 1. Payment Method COA
        $pmCoaId = null;
        if (!empty($input['payment_method_id'])) {
            $pmCoaId = $conn->prepare("SELECT coa_id FROM pos_payment_methods WHERE id=?")->execute([$input['payment_method_id']])
                ? $conn->prepare("SELECT coa_id FROM pos_payment_methods WHERE id=?") : null;
            $pmQ = $conn->prepare("SELECT coa_id FROM pos_payment_methods WHERE id=?");
            $pmQ->execute([$input['payment_method_id']]);
            $pmCoaId = $pmQ->fetchColumn() ?: null;
        }

        // 2. Variable Preparation
        $taxRate     = (float)($input['tax_rate'] ?? 0);
        $taxType     = $input['tax_type'] ?? 'exclude';
        $taxCoaId    = !empty($input['tax_coa_id']) ? (int)$input['tax_coa_id'] : null;
        $subtotalItems = array_reduce($input['items'] ?? [], function ($s, $i) {
            return $s + ($i['quantity'] * $i['price']);
        }, 0);

        // 3. Final Total & Tax Calculation
        // Trust the frontend total but force internal balance
        $finalTotal   = !empty($input['total']) ? (float)$input['total'] : $subtotalItems;

        if ($taxRate > 0) {
            if ($taxType === 'exclude') {
                // EXCLUDE: total usually = subtotal + tax
                $taxAmount = $finalTotal - $subtotalItems;
            } else {
                // INCLUDE: tax is inside the total
                $taxAmount = round($finalTotal - ($finalTotal / (1 + $taxRate / 100)), 2);
            }
        } else {
            // No tax specified, but if finalTotal > subtotal, treat diff as tax/adjustment
            $taxAmount = $finalTotal - $subtotalItems;
        }

        // 4. Create Order Header
        $inv = "INV-" . date('ymd') . "-" . rand(1000, 9999);
        $posType = $input['transaction_type'] ?? 'in'; // 'in' or 'out'

        $conn->prepare("INSERT INTO pos_orders (branch_id, invoice_no, transaction_type, total_amount, subtotal_amount, tax_amount, tax_rate, tax_type, cash_paid, cash_change, payment_method_id, coa_id, customer_name, created_by, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,'completed')")
            ->execute([
                $branchId,
                $inv,
                $posType,
                $finalTotal,
                $subtotalItems,
                $taxAmount,
                $taxRate,
                $taxType,
                $input['cash_paid'] ?? $finalTotal,
                $input['cash_change'] ?? 0,
                $input['payment_method_id'] ?? null,
                $pmCoaId,
                $input['customer_name'] ?? 'General Customer',
                $input['created_by'] ?? 1
            ]);
        $orderId = $conn->lastInsertId();

        // 4. Create Order Items
        $stmtItem = $conn->prepare("INSERT INTO pos_order_items (order_id, product_id, coa_id, category, product_name, quantity, price, subtotal) VALUES (?,?,?,?,?,?,?,?)");
        $stmtSerial = $conn->prepare("INSERT INTO pos_order_item_serials (order_item_id, order_id, product_id, serial_number, sequence_number, reset_batch, serial_uid) VALUES (?,?,?,?,?,?,?)");
        $revenueLegs = []; // aggregate revenue by COA
        $commissionLegs = []; // aggregate commission liabilities by COA
        $generatedSerials = [];

        $stmtMaxSequenceInBatch = $conn->prepare("SELECT COALESCE(MAX(sequence_number), 0) FROM pos_order_item_serials WHERE product_id = ? AND reset_batch = ?");

        foreach ($input['items'] as $item) {
            $iCoa = $item['coa_id'] ?? null;
            $iCat = $item['category'] ?? 'Revenue';
            $productData = null;
            if (!$iCoa) {
                $pQ = $conn->prepare("SELECT revenue_account_id, category, is_serial, ticket_prefix, ticket_start_no, ticket_last_no, ticket_reset_batch FROM pos_products WHERE id=?");
                $pQ->execute([$item['product_id']]);
                $productData = $pQ->fetch(PDO::FETCH_ASSOC);
                $iCoa = $productData['revenue_account_id'] ?? null;
                $iCat = $productData['category'] ?? 'Revenue';
            } else {
                $pQ = $conn->prepare("SELECT is_serial, ticket_prefix, ticket_start_no, ticket_last_no, ticket_reset_batch FROM pos_products WHERE id=?");
                $pQ->execute([$item['product_id']]);
                $productData = $pQ->fetch(PDO::FETCH_ASSOC);
            }
            $itemSubtotal = $item['quantity'] * $item['price'];
            $stmtItem->execute([$orderId, $item['product_id'], $iCoa, $iCat, $item['name'], $item['quantity'], $item['price'], $itemSubtotal]);
            $orderItemId = $conn->lastInsertId();

            if (!empty($productData['is_serial'])) {
                $serialConfigStmt = $conn->prepare("SELECT ticket_prefix, ticket_start_no, ticket_last_no, ticket_reset_batch FROM pos_products WHERE id = ? FOR UPDATE");
                $serialConfigStmt->execute([$item['product_id']]);
                $serialConfig = $serialConfigStmt->fetch(PDO::FETCH_ASSOC) ?: [];

                $prefix = (string)($serialConfig['ticket_prefix'] ?? '');
                $startNo = max(1, (int)($serialConfig['ticket_start_no'] ?? 1));
                $lastNo = $serialConfig['ticket_last_no'] !== null ? (int)$serialConfig['ticket_last_no'] : ($startNo - 1);
                $resetBatch = max(1, (int)($serialConfig['ticket_reset_batch'] ?? 1));
                $nextNo = max($startNo, $lastNo + 1);

                // Safety sync: if ticket_last_no is stale, continue from actual max used number in the same reset batch.
                $stmtMaxSequenceInBatch->execute([$item['product_id'], $resetBatch]);
                $maxUsedSequence = (int)$stmtMaxSequenceInBatch->fetchColumn();
                if ($maxUsedSequence >= $nextNo) {
                    $nextNo = $maxUsedSequence + 1;
                }

                $serialsForItem = [];

                for ($idx = 0; $idx < (int)$item['quantity']; $idx++) {
                    $sequenceNumber = $nextNo + $idx;
                    $serialNumber = $prefix . str_pad((string)$sequenceNumber, 4, '0', STR_PAD_LEFT);
                    $serialUid = generateSerialUid();
                    $stmtSerial->execute([$orderItemId, $orderId, $item['product_id'], $serialNumber, $sequenceNumber, $resetBatch, $serialUid]);
                    $serialsForItem[] = $serialNumber;
                }

                $newLastNo = $nextNo + ((int)$item['quantity']) - 1;
                $conn->prepare("UPDATE pos_products SET ticket_last_no = ? WHERE id = ?")->execute([$newLastNo, $item['product_id']]);
                $generatedSerials[] = [
                    'order_item_id' => (int)$orderItemId,
                    'product_id' => (int)$item['product_id'],
                    'product_name' => $item['name'],
                    'serial_numbers' => $serialsForItem
                ];
            }

            // Handle Commission
            $comAmt = (float)($item['commission_amt'] ?? 0);
            $comCoa = $item['commission_coa_id'] ?? null;

            if ($comAmt > 0 && $comCoa) {
                // New commission model:
                // Cash stays equal to selling price
                // Revenue is selling price + commission
                // Commission is also recorded as promotion expense
                $revenueAmt = $itemSubtotal + $comAmt;
                $commissionLegs[$comCoa] = ($commissionLegs[$comCoa] ?? 0) + $comAmt;
            } else {
                $revenueAmt = $itemSubtotal;
            }

            if ($iCoa) {
                $revenueLegs[$iCoa] = ($revenueLegs[$iCoa] ?? 0) + $revenueAmt;
            }
        }

        // 5. Auto Journal — BALANCED
        $conn->prepare("DELETE FROM journal_entries WHERE journal_number=?")->execute([$inv]);

        // Journal must balance to cash plus any commission expense posted.
        $totalCom = array_sum($commissionLegs);
        $journalTotal = $finalTotal + $totalCom;
        $cashAmount = $finalTotal;

        if ($pmCoaId && $finalTotal > 0) {
            $jDesc = "Penjualan Kasir (POS) " . $inv;
            $conn->prepare("INSERT INTO journal_entries (tenant_id,branch_id,source_module,journal_number,journal_date,description,total_debit,total_credit,status,created_by) VALUES (1,?,'POS',?,?,?,?,?,'posted',?)")
                ->execute([$branchId, $inv, date('Y-m-d'), $jDesc, $journalTotal, $journalTotal, $input['created_by'] ?? 1]);
            $journalId = $conn->lastInsertId();

            $jl = $conn->prepare("INSERT INTO journal_entry_lines (journal_id,coa_id,description,debit,credit,line_order) VALUES (?,?,?,?,?,?)");
            $lineOrder = 1;

            // DEBIT/CREDIT Kas/Bank equals actual selling price paid by customer.
            if ($posType === 'out') {
                $jl->execute([$journalId, $pmCoaId, "Pengeluaran POS $inv", 0, $cashAmount, $lineOrder++]);
            } else {
                $jl->execute([$journalId, $pmCoaId, "Pembayaran POS $inv", $cashAmount, 0, $lineOrder++]);
            }

            if ($taxType === 'include' && $taxAmount > 0 && $taxCoaId) {
                $revenueNetTotal = array_sum($revenueLegs) - $taxAmount;
                $totalRevGross = array_sum($revenueLegs);
                foreach ($revenueLegs as $rCoa => $rAmt) {
                    $netAmt = $totalRevGross > 0 ? round($rAmt / $totalRevGross * $revenueNetTotal, 2) : $rAmt;
                    $jl->execute([$journalId, $rCoa, "Pendapatan POS (net) $inv", 0, $netAmt, $lineOrder++]);
                }
                $jl->execute([$journalId, $taxCoaId, "PPN/Pajak POS $inv", 0, $taxAmount, $lineOrder++]);
            } else {
                foreach ($revenueLegs as $rCoa => $rAmt) {
                    if ($rAmt != 0) {
                        if ($posType === 'out') {
                            $jl->execute([$journalId, $rCoa, "Biaya POS $inv", $rAmt, 0, $lineOrder++]);
                        } else {
                            $jl->execute([$journalId, $rCoa, "Pendapatan POS $inv", 0, $rAmt, $lineOrder++]);
                        }
                    }
                }

                if ($taxAmount > 0 && $taxCoaId) {
                    $jl->execute([$journalId, $taxCoaId, "PPN/Pajak POS $inv", 0, $taxAmount, $lineOrder++]);
                }
            }

            // DEBIT: Biaya Komisi / Biaya Promosi
            foreach ($commissionLegs as $cCoa => $cAmt) {
                if ($cAmt > 0) {
                    $jl->execute([$journalId, $cCoa, "Promosi (Komisi) POS $inv", $cAmt, 0, $lineOrder++]);
                }
            }
        }

        $conn->commit();
        echo json_encode([
            'message'     => 'Order saved successfully',
            'invoice'     => $inv,
            'id'          => $orderId,
            'serials'     => $generatedSerials,
            'tax_amount'  => $taxAmount,
            'total'       => $finalTotal,
            'cash_paid'   => (float)($input['cash_paid']  ?? $finalTotal),
            'cash_change' => (float)($input['cash_change'] ?? 0),
        ]);
    } catch (Throwable $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        http_response_code(500);
        echo json_encode(['error' => 'Transaction failed: ' . $e->getMessage()]);
    }
}

function ensurePosSerialSchema(PDO $conn): void
{
    ensureColumnExists($conn, 'pos_products', 'ticket_prefix', "ALTER TABLE pos_products ADD COLUMN ticket_prefix VARCHAR(30) DEFAULT ''");
    ensureColumnExists($conn, 'pos_products', 'ticket_start_no', "ALTER TABLE pos_products ADD COLUMN ticket_start_no INT DEFAULT 1");
    ensureColumnExists($conn, 'pos_products', 'ticket_last_no', "ALTER TABLE pos_products ADD COLUMN ticket_last_no INT NULL");
    ensureColumnExists($conn, 'pos_products', 'ticket_reset_batch', "ALTER TABLE pos_products ADD COLUMN ticket_reset_batch INT NOT NULL DEFAULT 1");
    ensureColumnExists($conn, 'pos_order_items', 'void_serial_snapshot', "ALTER TABLE pos_order_items ADD COLUMN void_serial_snapshot TEXT NULL");
    $conn->exec("
        CREATE TABLE IF NOT EXISTS pos_order_item_serials (
            id INT PRIMARY KEY AUTO_INCREMENT,
            order_item_id INT NOT NULL,
            order_id INT NOT NULL,
            product_id INT NOT NULL,
            serial_number VARCHAR(100) NOT NULL,
            sequence_number INT NOT NULL,
            reset_batch INT NOT NULL DEFAULT 1,
            serial_uid VARCHAR(36) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_product_batch_sequence (product_id, reset_batch, sequence_number),
            UNIQUE KEY uq_serial_uid (serial_uid),
            KEY idx_order_item (order_item_id),
            KEY idx_order (order_id)
        )
    ");
    ensureColumnExists($conn, 'pos_order_item_serials', 'reset_batch', "ALTER TABLE pos_order_item_serials ADD COLUMN reset_batch INT NOT NULL DEFAULT 1");
    ensureColumnExists($conn, 'pos_order_item_serials', 'serial_uid', "ALTER TABLE pos_order_item_serials ADD COLUMN serial_uid VARCHAR(36) NULL");
    dropIndexIfExists($conn, 'pos_order_item_serials', 'uq_serial_number');
    dropIndexIfExists($conn, 'pos_order_item_serials', 'uq_product_sequence');
    dropIndexIfExists($conn, 'pos_order_item_serials', 'uq_product_serial');
    ensureIndexExists($conn, 'pos_order_item_serials', 'uq_product_batch_sequence', "ALTER TABLE pos_order_item_serials ADD UNIQUE KEY uq_product_batch_sequence (product_id, reset_batch, sequence_number)");
    ensureIndexExists($conn, 'pos_order_item_serials', 'uq_serial_uid', "ALTER TABLE pos_order_item_serials ADD UNIQUE KEY uq_serial_uid (serial_uid)");
}

function releaseVoidedOrderSerials(PDO $conn, int $orderId): void
{
    $serialStmt = $conn->prepare("
        SELECT
            s.id,
            s.order_item_id,
            s.product_id,
            s.serial_number,
            s.sequence_number,
            s.reset_batch
        FROM pos_order_item_serials s
        WHERE s.order_id = ?
        ORDER BY s.product_id, s.reset_batch, s.sequence_number
    ");
    $serialStmt->execute([$orderId]);
    $serialRows = $serialStmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$serialRows) {
        return;
    }

    $snapshotByItem = [];
    $groups = [];

    foreach ($serialRows as $row) {
        $snapshotByItem[$row['order_item_id']][] = $row['serial_number'];
        $groupKey = $row['product_id'] . ':' . $row['reset_batch'];
        $groups[$groupKey][] = $row;
    }

    $snapshotStmt = $conn->prepare("UPDATE pos_order_items SET void_serial_snapshot = ? WHERE id = ?");
    foreach ($snapshotByItem as $orderItemId => $serials) {
        $snapshotStmt->execute([json_encode(array_values($serials)), $orderItemId]);
    }

    $maxSeqStmt = $conn->prepare("SELECT COALESCE(MAX(sequence_number), 0) FROM pos_order_item_serials WHERE product_id = ? AND reset_batch = ?");
    $rangeCountStmt = $conn->prepare("SELECT COUNT(*) FROM pos_order_item_serials WHERE product_id = ? AND reset_batch = ? AND sequence_number BETWEEN ? AND ?");
    $deleteRangeStmt = $conn->prepare("DELETE FROM pos_order_item_serials WHERE product_id = ? AND reset_batch = ? AND sequence_number BETWEEN ? AND ?");
    $productConfigStmt = $conn->prepare("SELECT ticket_start_no FROM pos_products WHERE id = ?");
    $updateLastStmt = $conn->prepare("UPDATE pos_products SET ticket_last_no = ? WHERE id = ?");

    foreach ($groups as $rows) {
        $productId = (int)$rows[0]['product_id'];
        $resetBatch = (int)$rows[0]['reset_batch'];
        $sequences = array_map(fn($row) => (int)$row['sequence_number'], $rows);
        sort($sequences);

        $minSeq = $sequences[0];
        $maxSeq = $sequences[count($sequences) - 1];
        $voidCount = count($sequences);

        $maxSeqStmt->execute([$productId, $resetBatch]);
        $currentMax = (int)$maxSeqStmt->fetchColumn();
        if ($currentMax !== $maxSeq) {
            continue;
        }

        $expectedCount = ($maxSeq - $minSeq) + 1;
        if ($expectedCount !== $voidCount) {
            continue;
        }

        $rangeCountStmt->execute([$productId, $resetBatch, $minSeq, $maxSeq]);
        $rangeCount = (int)$rangeCountStmt->fetchColumn();
        if ($rangeCount !== $voidCount) {
            continue;
        }

        $deleteRangeStmt->execute([$productId, $resetBatch, $minSeq, $maxSeq]);

        $productConfigStmt->execute([$productId]);
        $productConfig = $productConfigStmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $startNo = max(1, (int)($productConfig['ticket_start_no'] ?? 1));
        $newLastNo = max($startNo - 1, $minSeq - 1);
        $updateLastStmt->execute([$newLastNo, $productId]);
    }
}

function ensureColumnExists(PDO $conn, string $tableName, string $columnName, string $alterSql): void
{
    $stmt = $conn->prepare("SHOW COLUMNS FROM `$tableName` LIKE ?");
    $stmt->execute([$columnName]);

    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
        $conn->exec($alterSql);
    }
}

function ensureIndexExists(PDO $conn, string $tableName, string $indexName, string $alterSql): void
{
    $stmt = $conn->prepare("SHOW INDEX FROM `$tableName` WHERE Key_name = ?");
    $stmt->execute([$indexName]);

    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
        $conn->exec($alterSql);
    }
}

function dropIndexIfExists(PDO $conn, string $tableName, string $indexName): void
{
    $stmt = $conn->prepare("SHOW INDEX FROM `$tableName` WHERE Key_name = ?");
    $stmt->execute([$indexName]);

    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        $conn->exec("ALTER TABLE `$tableName` DROP INDEX `$indexName`");
    }
}

function generateSerialUid(): string
{
    $hex = bin2hex(random_bytes(16));
    return sprintf(
        '%s-%s-%s-%s-%s',
        substr($hex, 0, 8),
        substr($hex, 8, 4),
        substr($hex, 12, 4),
        substr($hex, 16, 4),
        substr($hex, 20, 12)
    );
}

// End of file pos.php
