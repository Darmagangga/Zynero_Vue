<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'config.php';

// ==========================================
// Auto-create Tables
// ==========================================
$conn->exec("CREATE TABLE IF NOT EXISTS purchase_invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nomor_invoice VARCHAR(50) UNIQUE,
    tgl_invoice DATE,
    tgl_jatuh_tempo DATE,
    supplier_id INT,
    ref_gr_id INT COMMENT 'ID from penerimaan_barang',
    branch_id INT,
    gudang_id INT COMMENT 'Required if standalone',
    uraian VARCHAR(255),
    uang VARCHAR(10) DEFAULT 'IDR',
    kurs DECIMAL(15,4) DEFAULT 1,
    status ENUM('draft','need_approve','approved','void') DEFAULT 'draft',
    subtotal DECIMAL(15,2) DEFAULT 0,
    diskon DECIMAL(15,2) DEFAULT 0,
    pajak DECIMAL(15,2) DEFAULT 0,
    total DECIMAL(15,2) DEFAULT 0,
    catatan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

$conn->exec("CREATE TABLE IF NOT EXISTS purchase_invoice_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pi_id INT NOT NULL,
    gr_item_id INT COMMENT 'ID from penerimaan_barang_items',
    product_id INT NOT NULL,
    satuan_id INT,
    konversi DECIMAL(10,4) DEFAULT 1,
    qty_invoice DECIMAL(15,4) DEFAULT 0,
    qty_dasar DECIMAL(15,4) DEFAULT 0,
    harga_satuan DECIMAL(15,4) DEFAULT 0,
    diskon DECIMAL(15,2) DEFAULT 0,
    subtotal DECIMAL(15,2) DEFAULT 0,
    use_batch BOOLEAN DEFAULT 0,
    use_serial BOOLEAN DEFAULT 0,
    cost_center VARCHAR(50),
    proyek VARCHAR(50),
    catatan TEXT,
    catatan2 TEXT,
    catatan3 TEXT,
    urutan INT DEFAULT 0
)");

// Cek dan tambah kolom diskon di items jika belum ada
try {
    $conn->exec("ALTER TABLE purchase_invoice_items ADD COLUMN diskon DECIMAL(15,2) DEFAULT 0 AFTER harga_satuan");
} catch (PDOException $e) { /* ignore duplicate column */
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;

// ============================================================
// GET Methods
// ============================================================
if ($method === 'GET') {
    if ($action === 'autonumber') {
        $branch_id = $_GET['branch_id'] ?? 1;
        $code = "PI.HO." . date('d.m.y');
        $stmt = $conn->prepare("SELECT nomor_invoice FROM purchase_invoices WHERE nomor_invoice LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute(["$code%"]);
        $last = $stmt->fetchColumn();
        if ($last) {
            $num = (int)substr($last, -4);
            $newNum = str_pad($num + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newNum = "0001";
        }
        echo json_encode(['nomor_invoice' => "$code.$newNum"]);
        exit;
    }

    if ($action === 'grn_list') {
        $search = $_GET['search'] ?? '';
        $supplier_id = $_GET['supplier_id'] ?? null;
        $page = (int)($_GET['page'] ?? 1);
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $where = "pb.status = 'approved'";
        $params = [];
        if ($search) {
            $where .= " AND (pb.nomor_gr LIKE ? OR pb.uraian LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        if ($supplier_id) {
            $where .= " AND pb.supplier_id = ?";
            $params[] = $supplier_id;
        }

        $countStmt = $conn->prepare("SELECT COUNT(*) FROM penerimaan_barang pb WHERE $where");
        $countStmt->execute($params);
        $total = $countStmt->fetchColumn();

        $sql = "SELECT pb.id, pb.nomor_gr, pb.tgl_terima, pb.uraian, pb.gudang_id, g.gnama as gudang_nama, k.nama as supplier_nama 
                FROM penerimaan_barang pb
                LEFT JOIN pos_contacts k ON pb.supplier_id = k.id
                LEFT JOIN pos_gudang g ON pb.gudang_id = g.id
                WHERE $where 
                ORDER BY pb.id DESC LIMIT $limit OFFSET $offset";
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['data' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'total' => $total, 'page' => $page]);
        exit;
    }

    if ($action === 'grn_detail') {
        $search = $_GET['search'] ?? '';
        $supplier_id = $_GET['supplier_id'] ?? null;

        $where = "pb.status = 'approved' AND (pi_check.pi_id IS NULL OR pi_check.qty_invoice < pbi.qty_terima)";
        $params = [];

        if (isset($_GET['gr_id'])) {
            $where .= " AND pb.id = ?";
            $params[] = $_GET['gr_id'];
        }

        if ($search) {
            $where .= " AND (p.name LIKE ? OR p.code LIKE ? OR pb.nomor_gr LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        if ($supplier_id) {
            $where .= " AND pb.supplier_id = ?";
            $params[] = $supplier_id;
        }

        // We want to list GRN items that have NOT been fully invoiced.
        $sql = "SELECT pbi.id as gr_item_id, pbi.gr_id, pb.nomor_gr, pb.tgl_terima, pb.gudang_id, g.gnama as gudang_nama,
                       pbi.product_id, p.code as product_code, p.name as product_name, p.is_batch, p.is_serial,
                       pbi.satuan_id, s.skode as satuan_code, pbi.konversi,
                       pbi.qty_terima, pb.supplier_id, k.nama as supplier_nama, pbi.harga_satuan, pbi.subtotal,
                       IFNULL(pi_check.qty_invoice, 0) as qty_invoiced
                FROM penerimaan_barang_items pbi
                JOIN penerimaan_barang pb ON pbi.gr_id = pb.id
                JOIN pos_products p ON pbi.product_id = p.id
                LEFT JOIN satuan s ON pbi.satuan_id = s.sid
                LEFT JOIN pos_contacts k ON pb.supplier_id = k.id
                LEFT JOIN pos_gudang g ON pb.gudang_id = g.id
                LEFT JOIN (
                    SELECT gr_item_id, SUM(qty_invoice) as qty_invoice, MAX(pi_id) as pi_id
                    FROM purchase_invoice_items
                    GROUP BY gr_item_id
                ) as pi_check ON pbi.id = pi_check.gr_item_id
                WHERE $where 
                ORDER BY pb.tgl_terima DESC, pb.id DESC LIMIT 50";
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($data as &$row) {
            $row['qty_sisa'] = max(0, $row['qty_terima'] - $row['qty_invoiced']);
            $row['qty_invoice'] = $row['qty_sisa']; // Default to invoice the rest
            $row['use_batch'] = $row['is_batch'] ? 1 : 0;
            $row['use_serial'] = $row['is_serial'] ? 1 : 0;
        }
        echo json_encode(['data' => $data]);
        exit;
    }

    // List PI atau Get Single PI
    if (isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $stmt = $conn->prepare("SELECT pi.*, k.nama as supplier_nama, g.gnama as gudang_nama, pb.nomor_gr 
                                FROM purchase_invoices pi 
                                LEFT JOIN pos_contacts k ON pi.supplier_id = k.id
                                LEFT JOIN pos_gudang g ON pi.gudang_id = g.id
                                LEFT JOIN penerimaan_barang pb ON pi.ref_gr_id = pb.id
                                WHERE pi.id = ?");
        $stmt->execute([$id]);
        $pi = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($pi) {
            $itemStmt = $conn->prepare("
                SELECT i.*, 
                       p.code as produk_kode, p.name as produk_nama, p.is_batch, p.is_serial,
                       s.skode as satuan_kode, pb.nomor_gr as nomor_invoice
                FROM purchase_invoice_items i 
                LEFT JOIN pos_products p ON i.product_id = p.id
                LEFT JOIN satuan s ON i.satuan_id = s.sid
                LEFT JOIN penerimaan_barang_items pbi ON i.gr_item_id = pbi.id
                LEFT JOIN penerimaan_barang pb ON pbi.gr_id = pb.id
                WHERE i.pi_id = ? ORDER BY i.urutan ASC
            ");
            $itemStmt->execute([$id]);
            $pi['items'] = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

            // Fetch batches if standalone
            // For standalone PI, ref_type = 'PI' for batches.
            // If from GRN, the GRN already has the batches, we might not need to show them in edit PI, 
            // but just in case it is standalone:
            foreach ($pi['items'] as &$item) {
                if (!$item['gr_item_id'] && ($item['is_batch'] || $item['is_serial'])) {
                    $bStmt = $conn->prepare("SELECT type, batch_no, tgl_produksi, tgl_expired, qty_in as qty, batch_no as serial_no FROM pos_batch_in WHERE ref_type='PI' AND ref_id=?");
                    $bStmt->execute([$item['id']]);
                    $item['batches'] = $bStmt->fetchAll(PDO::FETCH_ASSOC);
                } else {
                    $item['batches'] = [];
                }
            }
        }
        echo json_encode($pi);
        exit;
    }

    $limit = (int)($_GET['limit'] ?? 20);
    $offset = (int)($_GET['offset'] ?? 0);
    $search = $_GET['search'] ?? '';

    $where = "1=1";
    $params = [];
    if ($search) {
        $where .= " AND (pi.nomor_invoice LIKE ? OR pi.uraian LIKE ? OR k.nama LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $cStmt = $conn->prepare("SELECT COUNT(*) FROM purchase_invoices pi LEFT JOIN pos_contacts k ON pi.supplier_id = k.id WHERE $where");
    $cStmt->execute($params);
    $total = $cStmt->fetchColumn();

    $qStmt = $conn->prepare("SELECT pi.*, k.nama as supplier_nama, pb.nomor_gr 
                             FROM purchase_invoices pi 
                             LEFT JOIN pos_contacts k ON pi.supplier_id = k.id 
                             LEFT JOIN penerimaan_barang pb ON pi.ref_gr_id = pb.id
                             WHERE $where ORDER BY pi.id DESC LIMIT $limit OFFSET $offset");
    $qStmt->execute($params);
    echo json_encode(['data' => $qStmt->fetchAll(PDO::FETCH_ASSOC), 'total' => $total]);
    exit;
}

// ============================================================
// POST / UPDATE / VOID
// ============================================================
elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if ($action === 'void') {
        $id = (int)($_GET['id'] ?? $input['id'] ?? 0);
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID required']);
            exit;
        }

        $conn->beginTransaction();
        try {
            $pi = $conn->prepare("SELECT gudang_id, status, nomor_invoice FROM purchase_invoices WHERE id = ?");
            $pi->execute([$id]);
            $piRow = $pi->fetch(PDO::FETCH_ASSOC);
            $pi->closeCursor();

            if ($piRow['status'] === 'approved') {
                $items = $conn->prepare("SELECT * FROM purchase_invoice_items WHERE pi_id = ?");
                $items->execute([$id]);
                $itemRows = $items->fetchAll(PDO::FETCH_ASSOC);
                $items->closeCursor();

                foreach ($itemRows as $item) {
                    if (!$item['gr_item_id']) {
                        // It is STANDALONE, reverse stock and remove batch
                        $qsb = $conn->prepare("SELECT qty FROM stock_gudang WHERE product_id=? AND gudang_id=?");
                        $qsb->execute([$item['product_id'], $piRow['gudang_id']]);
                        $saldoSblm = (float)$qsb->fetchColumn() ?: 0;
                        $saldoSsdh = $saldoSblm - $item['qty_dasar'];

                        $conn->prepare("UPDATE stock_gudang SET qty = qty - ? WHERE product_id = ? AND gudang_id = ?")
                            ->execute([$item['qty_dasar'], $item['product_id'], $piRow['gudang_id']]);

                        $conn->prepare("INSERT INTO stock_movements (tgl_mutasi, jenis, ref_type, ref_id, ref_no, product_id, satuan_id, gudang_id, qty, qty_dasar, harga_satuan, total_nilai, saldo_setelum, saldo_sesudah, keterangan) VALUES (?, 'retur_beli', 'PI_VOID', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'VOID PI')")
                            ->execute([date('Y-m-d'), $id, $item['id'], $item['product_id'], $item['satuan_id'], $piRow['gudang_id'], $item['qty_invoice'], $item['qty_dasar'], $item['harga_satuan'], $item['subtotal'], $saldoSblm, $saldoSsdh]);
                    }
                }

                // Hapus batch inward jika standalone
                $conn->prepare("DELETE FROM pos_batch_in WHERE ref_type='PI' AND ref_id IN (SELECT id FROM purchase_invoice_items WHERE pi_id=?)")->execute([$id]);

                // Hapus jurnal
                $conn->prepare("DELETE FROM journal_entries WHERE journal_number = ?")->execute([$piRow['nomor_invoice']]);
            }

            $conn->prepare("UPDATE purchase_invoices SET status='void' WHERE id=?")->execute([$id]);
            $conn->commit();
            echo json_encode(['message' => 'PI di-void']);
        } catch (Exception $e) {
            $conn->rollBack();
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit;
    }

    // CREATE ATAU UPDATE
    $conn->beginTransaction();
    try {
        if (empty($input['supplier_id'])) throw new Exception("Supplier wajib dipilih");

        $isCreate = $action === 'create';
        $gudangId = !empty($input['gudang_id']) ? $input['gudang_id'] : null;

        // Auto Numbering
        if ($isCreate && !empty($input['auto_nomor'])) {
            $code = "PI.HO." . date('d.m.y');
            $stmt = $conn->prepare("SELECT nomor_invoice FROM purchase_invoices WHERE nomor_invoice LIKE ? ORDER BY id DESC LIMIT 1");
            $stmt->execute(["$code%"]);
            $last = $stmt->fetchColumn();
            if ($last) {
                $num = (int)substr($last, -4);
                $input['nomor_invoice'] = "$code." . str_pad($num + 1, 4, '0', STR_PAD_LEFT);
            } else {
                $input['nomor_invoice'] = "$code.0001";
            }
        }

        if ($isCreate) {
            $stmt = $conn->prepare("INSERT INTO purchase_invoices 
                (nomor_invoice, tgl_invoice, tgl_jatuh_tempo, supplier_id, ref_gr_id, branch_id, gudang_id, uraian, uang, kurs, status, subtotal, diskon, pajak, total, catatan) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $input['nomor_invoice'],
                $input['tgl_invoice'],
                $input['tgl_jatuh_tempo'] ?? null,
                $input['supplier_id'],
                $input['ref_gr_id'] ?? null,
                $input['branch_id'] ?? null,
                $gudangId,
                $input['uraian'] ?? null,
                $input['uang'] ?? 'IDR',
                $input['kurs'] ?? 1,
                $input['status'] ?? 'draft',
                $input['subtotal'] ?? 0,
                $input['diskon'] ?? 0,
                $input['pajak'] ?? 0,
                $input['total'] ?? 0,
                $input['catatan'] ?? null
            ]);
            $piId = $conn->lastInsertId();
        } else {
            $piId = (int)$input['id'];

            // Reverse logic if old status was approved
            $oldPi = $conn->prepare("SELECT status FROM purchase_invoices WHERE id=?");
            $oldPi->execute([$piId]);
            $oldStatus = $oldPi->fetchColumn();
            $oldPi->closeCursor();

            if ($oldStatus === 'approved') {
                $old = $conn->prepare("SELECT * FROM purchase_invoice_items WHERE pi_id=?");
                $old->execute([$piId]);
                $oldItems = $old->fetchAll(PDO::FETCH_ASSOC);

                foreach ($oldItems as $oi) {
                    if (!$oi['gr_item_id']) {
                        // Standalone -> reverse stock
                        $qsb = $conn->prepare("SELECT qty FROM stock_gudang WHERE product_id=? AND gudang_id=?");
                        $qsb->execute([$oi['product_id'], $gudangId]);
                        $saldoSblm = (float)$qsb->fetchColumn() ?: 0;
                        $saldoSsdh = $saldoSblm - $oi['qty_dasar'];

                        $conn->prepare("UPDATE stock_gudang SET qty=qty-? WHERE product_id=? AND gudang_id=?")->execute([$oi['qty_dasar'], $oi['product_id'], $gudangId]);
                        $conn->prepare("INSERT INTO stock_movements (tgl_mutasi, jenis, ref_type, ref_id, ref_no, product_id, satuan_id, gudang_id, qty, qty_dasar, harga_satuan, total_nilai, saldo_setelum, saldo_sesudah, keterangan) VALUES (?, 'retur_beli', 'PI_EDIT', ?, '', ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Reveral Edit PI')")
                            ->execute([date('Y-m-d'), $piId, $oi['product_id'], $oi['satuan_id'], $gudangId, $oi['qty_invoice'], $oi['qty_dasar'], $oi['harga_satuan'], $oi['subtotal'], $saldoSblm, $saldoSsdh]);
                    }
                }
                $conn->prepare("DELETE FROM pos_batch_in WHERE ref_type='PI' AND ref_id IN (SELECT id FROM purchase_invoice_items WHERE pi_id=?)")->execute([$piId]);
                $conn->prepare("DELETE FROM journal_entries WHERE journal_number = ?")->execute([$input['nomor_invoice']]);
            }

            $stmt = $conn->prepare("UPDATE purchase_invoices SET 
                tgl_invoice=?, tgl_jatuh_tempo=?, supplier_id=?, ref_gr_id=?, branch_id=?, gudang_id=?, uraian=?, uang=?, kurs=?, status=?, subtotal=?, diskon=?, pajak=?, total=?, catatan=?
                WHERE id=?");
            $stmt->execute([
                $input['tgl_invoice'],
                $input['tgl_jatuh_tempo'] ?? null,
                $input['supplier_id'],
                $input['ref_gr_id'] ?? null,
                $input['branch_id'] ?? null,
                $gudangId,
                $input['uraian'] ?? null,
                $input['uang'] ?? 'IDR',
                $input['kurs'] ?? 1,
                $input['status'] ?? 'draft',
                $input['subtotal'] ?? 0,
                $input['diskon'] ?? 0,
                $input['pajak'] ?? 0,
                $input['total'] ?? 0,
                $input['catatan'] ?? null,
                $piId
            ]);
            $conn->prepare("DELETE FROM purchase_invoice_items WHERE pi_id=?")->execute([$piId]);
        }

        // SAVE ITEMS
        $iStmt = $conn->prepare("INSERT INTO purchase_invoice_items 
            (pi_id, gr_item_id, product_id, satuan_id, konversi, qty_invoice, qty_dasar, harga_satuan, diskon, subtotal, use_batch, use_serial, cost_center, proyek, catatan, urutan)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

        $totalInvValue = 0;
        $inventoryLegs = []; // To collect mapped COA values (if from GRN -> GRNI/Clearing, if standalone -> Inventory COA)
        $isStandalone = empty($input['ref_gr_id']);

        $fallbackInvCoa = $conn->query("SELECT coa_id FROM coa_accounts WHERE account_subclass = 'INVENTORY' LIMIT 1")->fetchColumn();
        $fallbackAPCoa = $conn->query("SELECT coa_id FROM coa_accounts WHERE account_subclass = 'AP' LIMIT 1")->fetchColumn();
        if (!$fallbackAPCoa) $fallbackAPCoa = $conn->query("SELECT coa_id FROM coa_accounts WHERE account_subclass = 'OTHER_CURRENT_LIABILITY' LIMIT 1")->fetchColumn();

        foreach (($input['items'] ?? []) as $idx => $item) {
            if (empty($item['product_id']) || ($item['qty_invoice'] ?? 0) <= 0) continue;

            $qtyDasar = ($item['qty_invoice'] ?? 0) * ($item['konversi'] ?? 1);
            $subtotalL = ($item['qty_invoice'] ?? 0) * ($item['harga_satuan'] ?? 0) - ($item['diskon'] ?? 0);

            $iStmt->execute([
                $piId,
                $item['gr_item_id'] ?? null,
                $item['product_id'],
                $item['satuan_id'] ?? null,
                $item['konversi'] ?? 1,
                $item['qty_invoice'],
                $qtyDasar,
                $item['harga_satuan'] ?? 0,
                $item['diskon'] ?? 0,
                $subtotalL,
                !empty($item['use_batch']) ? 1 : 0,
                !empty($item['use_serial']) ? 1 : 0,
                $item['cost_center'] ?? null,
                $item['proyek'] ?? null,
                $item['catatan'] ?? null,
                $idx
            ]);
            $piItemId = $conn->lastInsertId();

            if ($input['status'] === 'approved') {
                if ($isStandalone) {
                    // STANDALONE -> Like GRN, we add stock directly
                    $qsb = $conn->prepare("SELECT qty FROM stock_gudang WHERE product_id=? AND gudang_id=?");
                    $qsb->execute([$item['product_id'], $gudangId]);
                    $saldoSblm = (float)$qsb->fetchColumn() ?: 0;
                    $saldoSsdh = $saldoSblm + $qtyDasar;

                    $conn->prepare("INSERT INTO stock_gudang (product_id,gudang_id,satuan_id,qty) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE qty = qty + ?")
                        ->execute([$item['product_id'], $gudangId, $item['satuan_id'] ?? null, $qtyDasar, $qtyDasar]);

                    $conn->prepare("INSERT INTO stock_movements (tgl_mutasi, jenis, ref_type, ref_id, ref_no, product_id, satuan_id, gudang_id, qty, qty_dasar, harga_satuan, total_nilai, saldo_setelum, saldo_sesudah) VALUES (?, 'masuk', 'PI', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                        ->execute([$input['tgl_invoice'], $piId, $input['nomor_invoice'], $item['product_id'], $item['satuan_id'] ?? null, $gudangId, $item['qty_invoice'], $qtyDasar, $item['harga_satuan'] ?? 0, $subtotalL, $saldoSblm, $saldoSsdh]);

                    // STANDALONE -> Save Batch
                    if (!empty($item['batches'])) {
                        $bStmt = $conn->prepare("INSERT INTO pos_batch_in (product_id,gudang_id,batch_no,type,tgl_produksi,tgl_expired,qty_in,qty_available,cost,ref_type,ref_id) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
                        $transStmt = $conn->prepare("INSERT INTO pos_batch_transactions (batch_in_id,product_id,gudang_id,mutation_type,qty,ref_type,ref_id) VALUES (?,?,?,?,?,?,?)");
                        foreach ($item['batches'] as $b) {
                            $bType = $b['type'] ?? 'batch';
                            $bNo = $bType === 'serial' ? ($b['serial_no'] ?? null) : ($b['batch_no'] ?? null);
                            if (empty($bNo)) continue;
                            $bQty = $b['qty'] ?? 1;

                            $bStmt->execute([$item['product_id'], $gudangId, $bNo, $bType, !empty($b['tgl_produksi']) ? $b['tgl_produksi'] : null, !empty($b['tgl_expired']) ? $b['tgl_expired'] : null, $bQty, $bQty, $item['harga_satuan'] ?? 0, 'PI', $piItemId]);
                            $newBatchId = $conn->lastInsertId();
                            $transStmt->execute([$newBatchId, $item['product_id'], $gudangId, 'in', $bQty, 'PI', $piItemId]);
                        }
                    }
                } // If NOT Standalone, GRN already added stock & batches

                // Journal Calculation
                $stmtCat = $conn->prepare("SELECT cp.persediaan_coa_id FROM pos_products p LEFT JOIN category_product cp ON p.category = cp.kbnama WHERE p.id = ?");
                $stmtCat->execute([$item['product_id']]);
                $catCoa = $stmtCat->fetchColumn();
                $stmtCat->closeCursor();

                // If standalone -> Debit INVENTORY COA. 
                // If from GRN -> For now, GRN posted Debit Inventory, Credit AP. So Invoice from GRN does nothing strictly, OR reverses AP and creates AP.
                // Wait, if GRN uses fallbackAPCoa, the PI could debit fallbackAPCoa and credit fallbackAPCoa (zero net effect). 
                // However, PI can have TAX and DISCOUNT. Let's just track the generic debit side.
                // To keep it simple, if it's standalone, debit inventory. If GRN, debit the AP account from GRN (which clears it).
                $debitCoa = $isStandalone ? ($catCoa ? $catCoa : $fallbackInvCoa) : $fallbackAPCoa;

                if ($debitCoa) {
                    if (!isset($inventoryLegs[$debitCoa])) $inventoryLegs[$debitCoa] = 0;
                    $inventoryLegs[$debitCoa] += $subtotalL;
                }
                $totalInvValue += $subtotalL;
            }
        }

        // ==========================================
        // AUTO JOURNAL PI
        // ==========================================
        if ($input['status'] === 'approved' && $totalInvValue > 0 && $fallbackAPCoa) {
            $nomorPi = $input['nomor_invoice'];
            $totalTax = (float)($input['pajak'] ?? 0);
            $totalDebitCredit = $totalInvValue + $totalTax; // Assuming Subtotal = totalInvValue

            $jStmt = $conn->prepare("INSERT INTO journal_entries (tenant_id, branch_id, source_module, journal_number, journal_date, description, total_debit, total_credit, status, created_by) VALUES (1, 1, 'PI', ?, ?, ?, ?, ?, 'posted', 1)");
            $jStmt->execute([$nomorPi, $input['tgl_invoice'], "Faktur Pembelian " . $nomorPi, $totalDebitCredit, $totalDebitCredit]);
            $journalId = $conn->lastInsertId();

            $jlStmt = $conn->prepare("INSERT INTO journal_entry_lines (journal_id, coa_id, description, debit, credit, line_order) VALUES (?, ?, ?, ?, ?, ?)");
            $lineOrder = 1;

            // Debit Legs
            foreach ($inventoryLegs as $coaId => $amount) {
                $desc = $isStandalone ? "Persediaan PI $nomorPi" : "Penyelesaian GRN via PI $nomorPi";
                $jlStmt->execute([$journalId, $coaId, $desc, $amount, 0, $lineOrder++]);
            }

            // Tax Leg (Debit PPN Masukan)
            if ($totalTax > 0) {
                // Find Vat In account
                // Just use first asset account starting with '1' if we don't have Vat In mapping specifically here
                $taxCoa = $conn->query("SELECT coa_id FROM coa_accounts WHERE coa_name LIKE '%PPN Masukan%' OR coa_name LIKE '%VAT In%' LIMIT 1")->fetchColumn();
                if (!$taxCoa) $taxCoa = $conn->query("SELECT coa_id FROM coa_accounts WHERE account_subclass='OTHER_CURRENT_ASSET' LIMIT 1")->fetchColumn();
                if ($taxCoa) {
                    $jlStmt->execute([$journalId, $taxCoa, "Pajak PI $nomorPi", $totalTax, 0, $lineOrder++]);
                } else {
                    $jlStmt->execute([$journalId, $fallbackInvCoa, "Pajak (No COA) PI $nomorPi", $totalTax, 0, $lineOrder++]);
                }
            }

            // Credit Leg (Accounts Payable)
            $jlStmt->execute([$journalId, $fallbackAPCoa, "Hutang Usaha PI $nomorPi", 0, $totalDebitCredit, $lineOrder++]);
        }

        $conn->commit();
        echo json_encode(['message' => 'Faktur Pembelian berhasil disimpan', 'id' => $piId, 'nomor_invoice' => $input['nomor_invoice']]);
    } catch (Exception $e) {
        $conn->rollBack();
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}
