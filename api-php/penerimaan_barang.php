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

// ── AUTO-CREATE TABLES ───────────────────────────────────────────────────────
$conn->exec("CREATE TABLE IF NOT EXISTS penerimaan_barang (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nomor_gr        VARCHAR(50) NOT NULL UNIQUE,
    tgl_terima      DATE NOT NULL,
    supplier_id     INT,
    gudang_id       INT,
    branch_id       INT,
    uraian          VARCHAR(255),
    uang            VARCHAR(10) DEFAULT 'IDR',
    kurs            DECIMAL(15,4) DEFAULT 1,
    status          ENUM('draft','need_approve','approved','void') DEFAULT 'draft',
    catatan         TEXT,
    created_by      INT,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

$conn->exec("CREATE TABLE IF NOT EXISTS penerimaan_barang_items (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    gr_id           INT NOT NULL,
    po_id           INT,
    po_item_id      INT,
    nomor_po        VARCHAR(50),
    product_id      INT NOT NULL,
    satuan_id       INT,
    konversi        DECIMAL(15,4) DEFAULT 1,
    qty_terima      DECIMAL(15,4) DEFAULT 0,
    qty_dasar       DECIMAL(15,4) DEFAULT 0,
    harga_satuan    DECIMAL(15,4) DEFAULT 0,
    subtotal        DECIMAL(15,2) DEFAULT 0,
    catatan         VARCHAR(255),
    catatan2        VARCHAR(255),
    catatan3        VARCHAR(255),
    cost_center     VARCHAR(100),
    proyek          VARCHAR(100),
    use_batch       TINYINT(1) DEFAULT 0,
    use_serial      TINYINT(1) DEFAULT 0,
    urutan          INT DEFAULT 0
)");

$conn->exec("CREATE TABLE IF NOT EXISTS stock_gudang (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    product_id  INT NOT NULL,
    gudang_id   INT NOT NULL,
    satuan_id   INT,
    qty         DECIMAL(15,4) DEFAULT 0,
    UNIQUE KEY uniq_prod_gudang (product_id, gudang_id)
)");

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;

// ── GET ──────────────────────────────────────────────────────────────────────
if ($method === 'GET') {

    // Auto number
    if ($action === 'autonumber') {
        $branchId = $_GET['branch_id'] ?? null;
        $branchKode = 'HO';
        if ($branchId) {
            $r = $conn->prepare("SELECT branch_code FROM branches WHERE branch_id = ? LIMIT 1");
            $r->execute([(int)$branchId]);
            $b = $r->fetch(PDO::FETCH_ASSOC);
            $r->closeCursor();
            if ($b && !empty($b['branch_code'])) $branchKode = strtoupper($b['branch_code']);
        }
        $yy = date('y');
        $mm = date('m');
        $prefix = "GR.{$branchKode}.{$yy}.{$mm}.";
        $stmt = $conn->prepare("SELECT nomor_gr FROM penerimaan_barang WHERE nomor_gr LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$prefix . '%']);
        $last = $stmt->fetchColumn();
        $stmt->closeCursor();
        $seq = $last ? (int)end(explode('.', $last)) + 1 : 1;
        echo json_encode(['nomor_gr' => $prefix . str_pad($seq, 5, '0', STR_PAD_LEFT)]);
        exit;
    }

    // PO list for picker (per header) — only approved/partial, and has outstanding items
    if ($action === 'po_list') {
        $search     = $_GET['search'] ?? '';
        $supplierId = !empty($_GET['supplier_id']) ? (int)$_GET['supplier_id'] : null;
        $page       = max(1, (int)($_GET['page'] ?? 1));
        $limit      = 20;
        $offset     = ($page - 1) * $limit;
        $where      = "po.status IN ('approved','partial')";
        $params     = [];
        if ($supplierId) {
            $where .= " AND po.supplier_id = ?";
            $params[] = $supplierId;
        }
        if ($search) {
            $where .= " AND (po.nomor_po LIKE ? OR c.nama LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        $total = $conn->prepare("SELECT COUNT(*) FROM purchase_orders po LEFT JOIN pos_contacts c ON po.supplier_id=c.id WHERE $where");
        $total->execute($params);
        $totalRows = (int)$total->fetchColumn();
        $total->closeCursor();

        $stmt = $conn->prepare("SELECT po.id, po.nomor_po, po.tgl_po, po.supplier_id, c.nama as supplier_nama, po.uraian,
            po.gudang_id, g.gnama as gudang_nama
            FROM purchase_orders po 
            LEFT JOIN pos_contacts c ON po.supplier_id=c.id
            LEFT JOIN pos_gudang g ON po.gudang_id=g.id
            WHERE $where ORDER BY po.tgl_po DESC, po.id DESC LIMIT $limit OFFSET $offset");
        $stmt->execute($params);
        echo json_encode(['data' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'total' => $totalRows, 'page' => $page, 'per_page' => $limit]);
        exit;
    }

    // PO detail picker — all outstanding line items across POs (or for a specific po_id)
    if ($action === 'po_detail') {
        $search     = $_GET['search'] ?? '';
        $poId       = $_GET['po_id'] ?? null;
        $supplierId = !empty($_GET['supplier_id']) ? (int)$_GET['supplier_id'] : null;
        $page       = max(1, (int)($_GET['page'] ?? 1));
        $limit      = 20;
        $offset     = ($page - 1) * $limit;

        $where  = "po.status IN ('approved','partial')";
        $params = [];
        if ($supplierId) {
            $where .= " AND po.supplier_id = ?";
            $params[] = $supplierId;
        }
        if ($poId) {
            $where .= " AND poi.po_id = ?";
            $params[] = (int)$poId;
        }
        if ($search) {
            $where .= " AND (pr.code LIKE ? OR pr.name LIKE ? OR po.nomor_po LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        // Auto-add is_batch/is_serial columns to pos_products if not yet exist
        try {
            $conn->exec("ALTER TABLE pos_products ADD COLUMN IF NOT EXISTS is_batch TINYINT(1) DEFAULT 0");
            $conn->exec("ALTER TABLE pos_products ADD COLUMN IF NOT EXISTS is_serial TINYINT(1) DEFAULT 0");
        } catch (Exception $e) { /* ignore */
        }

        // Build inner query 
        $innerSql = "SELECT poi.id as po_item_id, poi.po_id, po.nomor_po, po.tgl_po, po.gudang_id, g.gnama as gudang_nama,
                pr.id as product_id, pr.code as produk_kode, pr.name as produk_nama,
                s.skode as satuan_kode, s.sid as satuan_id,
                poi.qty as qty_po,
                COALESCE((SELECT SUM(gi.qty_terima) FROM penerimaan_barang_items gi
                    INNER JOIN penerimaan_barang g ON gi.gr_id = g.id
                    WHERE gi.po_item_id = poi.id AND g.status != 'void'), 0) as qty_diterima,
                poi.harga_satuan,
                COALESCE(poi.konversi, 1) as konversi,
                COALESCE(pr.is_batch, 0) as use_batch,
                COALESCE(pr.is_serial, 0) as use_serial
            FROM purchase_order_items poi
            INNER JOIN purchase_orders po ON poi.po_id = po.id
            LEFT JOIN pos_gudang g ON po.gudang_id = g.id
            LEFT JOIN pos_products pr ON poi.product_id = pr.id
            LEFT JOIN satuan s ON poi.satuan_id = s.sid
            WHERE $where";

        // Count with outer filter
        $cntSql  = "SELECT COUNT(*) FROM ($innerSql) tmp WHERE (tmp.qty_po - tmp.qty_diterima) > 0";
        $cntStmt = $conn->prepare($cntSql);
        $cntStmt->execute($params);
        $totalRows = (int)$cntStmt->fetchColumn();
        $cntStmt->closeCursor();

        // Paged data
        $dataSql = "$innerSql HAVING (qty_po - qty_diterima) > 0 ORDER BY po.tgl_po DESC, poi.id ASC LIMIT $limit OFFSET $offset";
        $paged   = $conn->prepare($dataSql);
        $paged->execute($params);
        $rows = $paged->fetchAll(PDO::FETCH_ASSOC);
        $paged->closeCursor();

        foreach ($rows as &$r) {
            $r['qty_sisa'] = round((float)$r['qty_po'] - (float)$r['qty_diterima'], 4);
        }
        echo json_encode(['data' => $rows, 'total' => $totalRows, 'page' => $page, 'per_page' => $limit]);
        exit;
    }

    // Single GR
    if (isset($_GET['id'])) {
        $stmt = $conn->prepare("SELECT gr.*, c.nama as supplier_nama, g.gnama as gudang_nama FROM penerimaan_barang gr
            LEFT JOIN pos_contacts c ON gr.supplier_id = c.id
            LEFT JOIN pos_gudang g ON gr.gudang_id = g.id WHERE gr.id = ?");
        $stmt->execute([(int)$_GET['id']]);
        $gr = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        if ($gr) {
            $iStmt = $conn->prepare("SELECT gri.*, pr.code as produk_kode, pr.name as produk_nama, s.skode as satuan_kode
                FROM penerimaan_barang_items gri
                LEFT JOIN pos_products pr ON gri.product_id = pr.id
                LEFT JOIN satuan s ON gri.satuan_id = s.sid
                WHERE gri.gr_id = ? ORDER BY gri.urutan, gri.id");
            $iStmt->execute([$gr['id']]);
            $items = $iStmt->fetchAll(PDO::FETCH_ASSOC);
            $iStmt->closeCursor();
            foreach ($items as &$item) {
                $bStmt = $conn->prepare("SELECT batch_no, IF(type='serial', batch_no, '') as serial_no, type, qty_in as qty, tgl_produksi, tgl_expired FROM pos_batch_in WHERE ref_type='GRN' AND ref_id=? ORDER BY id");
                $bStmt->execute([$item['id']]);
                $item['batches'] = $bStmt->fetchAll(PDO::FETCH_ASSOC);
                $bStmt->closeCursor();
            }
            $gr['items'] = $items;
        }
        echo json_encode($gr ?: null);
        exit;
    }

    // List GRs
    $search = $_GET['search'] ?? '';
    $status = $_GET['status'] ?? '';
    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = 50;
    $offset = ($page - 1) * $limit;
    $where = ['1=1'];
    $params = [];
    if ($status) {
        $where[] = 'gr.status = ?';
        $params[] = $status;
    }
    if ($search) {
        $where[] = '(gr.nomor_gr LIKE ? OR c.nama LIKE ?)';
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    $w = implode(' AND ', $where);
    $stmt = $conn->prepare("SELECT gr.id, gr.nomor_gr, gr.tgl_terima, gr.status, gr.uraian,
        c.nama as supplier_nama, g.gnama as gudang_nama, gr.created_at
        FROM penerimaan_barang gr
        LEFT JOIN pos_contacts c ON gr.supplier_id = c.id
        LEFT JOIN pos_gudang g ON gr.gudang_id = g.id
        WHERE $w ORDER BY gr.tgl_terima DESC, gr.id DESC LIMIT $limit OFFSET $offset");
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

// ── POST ─────────────────────────────────────────────────────────────────────
elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if ($action === 'void') {
        $id = (int)($input['id'] ?? 0);
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID wajib']);
            exit;
        }
        // Reverse stock
        $items = $conn->prepare("SELECT * FROM penerimaan_barang_items WHERE gr_id = ?");
        $items->execute([$id]);
        $itemRows = $items->fetchAll(PDO::FETCH_ASSOC);
        $items->closeCursor();
        $gr = $conn->prepare("SELECT gudang_id, status FROM penerimaan_barang WHERE id = ?");
        $gr->execute([$id]);
        $grRow = $gr->fetch(PDO::FETCH_ASSOC);
        $gr->closeCursor();

        if ($grRow['status'] === 'approved') {
            foreach ($itemRows as $item) {
                // Determine closing balance before reverse
                $qsb = $conn->prepare("SELECT qty FROM stock_gudang WHERE product_id=? AND gudang_id=?");
                $qsb->execute([$item['product_id'], $grRow['gudang_id']]);
                $saldoSblm = (float)$qsb->fetchColumn() ?: 0;
                $saldoSsdh = $saldoSblm - $item['qty_dasar'];

                $conn->prepare("UPDATE stock_gudang SET qty = qty - ? WHERE product_id = ? AND gudang_id = ?")
                    ->execute([$item['qty_dasar'], $item['product_id'], $grRow['gudang_id']]);

                // Insert into stock_movements (reversal)
                $conn->prepare("INSERT INTO stock_movements (tgl_mutasi, jenis, ref_type, ref_id, ref_no, product_id, satuan_id, gudang_id, qty, qty_dasar, harga_satuan, total_nilai, saldo_setelum, saldo_sesudah, keterangan) VALUES (?, 'retur_beli', 'GRN_VOID', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'VOID GRN')")
                    ->execute([
                        date('Y-m-d'),
                        $id,
                        $item['id'],
                        $item['product_id'],
                        $item['satuan_id'],
                        $grRow['gudang_id'],
                        $item['qty_terima'],
                        $item['qty_dasar'],
                        $item['harga_satuan'],
                        $item['subtotal'],
                        $saldoSblm,
                        $saldoSsdh
                    ]);

                if (!empty($item['po_item_id'])) {
                    $conn->prepare("UPDATE purchase_order_items SET qty_diterima = qty_diterima - ? WHERE id = ?")
                        ->execute([$item['qty_dasar'], $item['po_item_id']]);
                }
            }
            $conn->prepare("DELETE FROM pos_batch_in WHERE ref_type='GRN' AND ref_id IN (SELECT id FROM penerimaan_barang_items WHERE gr_id=?)")->execute([$id]);
            $conn->prepare("DELETE FROM journal_entries WHERE journal_number = (SELECT nomor_gr FROM penerimaan_barang WHERE id = ?)")->execute([$id]);
        }
        $conn->prepare("UPDATE penerimaan_barang SET status='void' WHERE id=?")->execute([$id]);
        echo json_encode(['message' => 'GR di-void']);
        exit;
    }

    // CREATE / UPDATE
    if (empty($input['supplier_id']) || empty($input['gudang_id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Supplier dan Gudang wajib diisi']);
        exit;
    }

    $conn->beginTransaction();
    try {
        $gudangId = (int)$input['gudang_id'];

        // Auto nomor
        if (empty($input['nomor_gr']) || !empty($input['auto_nomor'])) {
            $branchKode = 'HO';
            if (!empty($input['branch_id'])) {
                $r = $conn->prepare("SELECT branch_code FROM branches WHERE branch_id = ? LIMIT 1");
                $r->execute([(int)$input['branch_id']]);
                $b = $r->fetch(PDO::FETCH_ASSOC);
                $r->closeCursor();
                if ($b && !empty($b['branch_code'])) $branchKode = strtoupper($b['branch_code']);
            }
            $yy = date('y');
            $mm = date('m');
            $prefix = "GR.{$branchKode}.{$yy}.{$mm}.";
            $lk = $conn->prepare("SELECT nomor_gr FROM penerimaan_barang WHERE nomor_gr LIKE ? ORDER BY id DESC LIMIT 1");
            $lk->execute([$prefix . '%']);
            $last = $lk->fetchColumn();
            $lk->closeCursor();
            $seq = $last ? (int)end(explode('.', $last)) + 1 : 1;
            $input['nomor_gr'] = $prefix . str_pad($seq, 5, '0', STR_PAD_LEFT);
        }

        if ($action === 'create') {
            $chk = $conn->prepare("SELECT id FROM penerimaan_barang WHERE nomor_gr = ? LIMIT 1");
            $chk->execute([$input['nomor_gr']]);
            $dup = $chk->fetchColumn();
            $chk->closeCursor();
            if ($dup) {
                $conn->rollBack();
                http_response_code(409);
                echo json_encode(['error' => 'Nomor GR sudah digunakan']);
                exit;
            }

            $stmt = $conn->prepare("INSERT INTO penerimaan_barang (nomor_gr,tgl_terima,supplier_id,gudang_id,branch_id,uraian,uang,kurs,status,catatan,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $input['nomor_gr'],
                $input['tgl_terima'],
                $input['supplier_id'],
                $gudangId,
                $input['branch_id'] ?? null,
                $input['uraian'] ?? null,
                $input['uang'] ?? 'IDR',
                $input['kurs'] ?? 1,
                $input['status'] ?? 'draft',
                $input['catatan'] ?? null,
                $input['created_by'] ?? null
            ]);
            $grId = $conn->lastInsertId();
        } else {
            $grId = (int)($input['id'] ?? 0);
            $oldGr = $conn->prepare("SELECT status FROM penerimaan_barang WHERE id=?");
            $oldGr->execute([$grId]);
            $oldStatus = $oldGr->fetchColumn();
            $oldGr->closeCursor();

            if ($oldStatus === 'approved') {
                $old = $conn->prepare("SELECT * FROM penerimaan_barang_items WHERE gr_id=?");
                $old->execute([$grId]);
                $oldItems = $old->fetchAll(PDO::FETCH_ASSOC);
                $old->closeCursor();
                foreach ($oldItems as $oi) {
                    $qsb = $conn->prepare("SELECT qty FROM stock_gudang WHERE product_id=? AND gudang_id=?");
                    $qsb->execute([$oi['product_id'], $gudangId]);
                    $saldoSblm = (float)$qsb->fetchColumn() ?: 0;
                    $saldoSsdh = $saldoSblm - $oi['qty_dasar'];

                    $conn->prepare("UPDATE stock_gudang SET qty=qty-? WHERE product_id=? AND gudang_id=?")
                        ->execute([$oi['qty_dasar'], $oi['product_id'], $gudangId]);

                    $conn->prepare("INSERT INTO stock_movements (tgl_mutasi, jenis, ref_type, ref_id, ref_no, product_id, satuan_id, gudang_id, qty, qty_dasar, harga_satuan, total_nilai, saldo_setelum, saldo_sesudah, keterangan) VALUES (?, 'retur_beli', 'GRN_EDIT', ?, '', ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Reveral Edit GRN')")
                        ->execute([
                            date('Y-m-d'),
                            $grId,
                            $oi['product_id'],
                            $oi['satuan_id'],
                            $gudangId,
                            $oi['qty_terima'],
                            $oi['qty_dasar'],
                            $oi['harga_satuan'],
                            $oi['subtotal'],
                            $saldoSblm,
                            $saldoSsdh
                        ]);

                    if (!empty($oi['po_item_id'])) {
                        $conn->prepare("UPDATE purchase_order_items SET qty_diterima=qty_diterima-? WHERE id=?")
                            ->execute([$oi['qty_dasar'], $oi['po_item_id']]);
                    }
                }
                $conn->prepare("DELETE FROM pos_batch_in WHERE ref_type='GRN' AND ref_id IN (SELECT id FROM penerimaan_barang_items WHERE gr_id=?)")->execute([$grId]);
            }

            $conn->prepare("UPDATE penerimaan_barang SET tgl_terima=?,supplier_id=?,gudang_id=?,branch_id=?,uraian=?,uang=?,kurs=?,status=?,catatan=? WHERE id=?")
                ->execute([
                    $input['tgl_terima'],
                    $input['supplier_id'],
                    $gudangId,
                    $input['branch_id'] ?? null,
                    $input['uraian'] ?? null,
                    $input['uang'] ?? 'IDR',
                    $input['kurs'] ?? 1,
                    $input['status'] ?? 'draft',
                    $input['catatan'] ?? null,
                    $grId
                ]);
            $conn->prepare("DELETE FROM penerimaan_barang_items WHERE gr_id=?")->execute([$grId]);
        }

        // Save items, update stock, batch/serial
        $iStmt = $conn->prepare("INSERT INTO penerimaan_barang_items
            (gr_id,po_id,po_item_id,nomor_po,product_id,satuan_id,konversi,qty_terima,qty_dasar,harga_satuan,subtotal,catatan,catatan2,catatan3,cost_center,proyek,use_batch,use_serial,urutan)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

        foreach (($input['items'] ?? []) as $idx => $item) {
            if (empty($item['product_id']) || ($item['qty_terima'] ?? 0) <= 0) continue;
            $qtyDasar = ($item['qty_terima'] ?? 0) * ($item['konversi'] ?? 1);
            $subtotal = ($item['qty_terima'] ?? 0) * ($item['harga_satuan'] ?? 0);
            $iStmt->execute([
                $grId,
                $item['po_id'] ?? null,
                $item['po_item_id'] ?? null,
                $item['nomor_po'] ?? null,
                $item['product_id'],
                $item['satuan_id'] ?? null,
                $item['konversi'] ?? 1,
                $item['qty_terima'],
                $qtyDasar,
                $item['harga_satuan'] ?? 0,
                $subtotal,
                $item['catatan'] ?? null,
                $item['catatan2'] ?? null,
                $item['catatan3'] ?? null,
                $item['cost_center'] ?? null,
                $item['proyek'] ?? null,
                !empty($item['use_batch']) ? 1 : 0,
                !empty($item['use_serial']) ? 1 : 0,
                $idx
            ]);
            $grItemId = $conn->lastInsertId();

            if ($input['status'] === 'approved') {
                // Get saldo sebelum
                $qsb = $conn->prepare("SELECT qty FROM stock_gudang WHERE product_id=? AND gudang_id=?");
                $qsb->execute([$item['product_id'], $gudangId]);
                $saldoSblm = (float)$qsb->fetchColumn() ?: 0;
                $saldoSsdh = $saldoSblm + $qtyDasar;

                // Update stock per gudang (upsert)
                $conn->prepare("INSERT INTO stock_gudang (product_id,gudang_id,satuan_id,qty) VALUES (?,?,?,?)
                    ON DUPLICATE KEY UPDATE qty = qty + ?")
                    ->execute([$item['product_id'], $gudangId, $item['satuan_id'] ?? null, $qtyDasar, $qtyDasar]);

                // Insert into stock movements log
                $conn->prepare("INSERT INTO stock_movements (tgl_mutasi, jenis, ref_type, ref_id, ref_no, product_id, satuan_id, gudang_id, qty, qty_dasar, harga_satuan, total_nilai, saldo_setelum, saldo_sesudah) VALUES (?, 'masuk', 'GRN', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([
                        $input['tgl_terima'],
                        $grId,
                        $input['nomor_gr'],
                        $item['product_id'],
                        $item['satuan_id'] ?? null,
                        $gudangId,
                        $item['qty_terima'],
                        $qtyDasar,
                        $item['harga_satuan'] ?? 0,
                        $subtotal,
                        $saldoSblm,
                        $saldoSsdh
                    ]);

                // Update po_item qty_diterima
                if (!empty($item['po_item_id'])) {
                    $conn->prepare("UPDATE purchase_order_items SET qty_diterima = qty_diterima + ? WHERE id=?")
                        ->execute([$qtyDasar, $item['po_item_id']]);
                }

                // Save batch/serial
                $bStmt = $conn->prepare("INSERT INTO pos_batch_in (product_id,gudang_id,batch_no,type,tgl_produksi,tgl_expired,qty_in,qty_available,cost,ref_type,ref_id) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
                $transStmt = $conn->prepare("INSERT INTO pos_batch_transactions (batch_in_id,product_id,gudang_id,mutation_type,qty,ref_type,ref_id) VALUES (?,?,?,?,?,?,?)");

                foreach (($item['batches'] ?? []) as $b) {
                    $bType = $b['type'] ?? 'batch';
                    $bNo = $bType === 'serial' ? ($b['serial_no'] ?? null) : ($b['batch_no'] ?? null);
                    if (empty($bNo)) continue;
                    $bQty = $b['qty'] ?? 1;

                    $bStmt->execute([
                        $item['product_id'],
                        $gudangId,
                        $bNo,
                        $bType,
                        !empty($b['tgl_produksi']) ? $b['tgl_produksi'] : null,
                        !empty($b['tgl_expired']) ? $b['tgl_expired'] : null,
                        $bQty,
                        $bQty,
                        $item['harga_satuan'] ?? 0,
                        'GRN',
                        $grItemId
                    ]);
                    $newBatchId = $conn->lastInsertId();

                    $transStmt->execute([
                        $newBatchId,
                        $item['product_id'],
                        $gudangId,
                        'in',
                        $bQty,
                        'GRN',
                        $grItemId
                    ]);
                }
            }
        }

        // Update PO status per po_id
        $poIds = array_unique(array_filter(array_column($input['items'] ?? [], 'po_id')));
        foreach ($poIds as $poId) {
            $chkItems = $conn->prepare("SELECT SUM(qty) as total_po, SUM(qty_diterima) as total_diterima FROM purchase_order_items WHERE po_id=?");
            $chkItems->execute([$poId]);
            $totals = $chkItems->fetch(PDO::FETCH_ASSOC);
            $chkItems->closeCursor();
            $newStatus = ($totals['total_diterima'] >= $totals['total_po']) ? 'done' : 'partial';
            $conn->prepare("UPDATE purchase_orders SET status=? WHERE id=?")->execute([$newStatus, $poId]);
        }

        // ==========================================
        // AUTOMATIC ACCOUNTING JOURNAL FOR GRN
        // ==========================================
        $nomorGr = $input['nomor_gr'];

        // 1. Hapus Jurnal Lama Jika Ada (karena operasi update mengulangi jurnal)
        $conn->prepare("DELETE FROM journal_entries WHERE journal_number = ?")->execute([$nomorGr]);

        // 2. Kumpulkan nilai inventory berdasarkan COA Persediaan masing-masing produk
        $inventoryLegs = [];
        $totalGrnValue = 0;

        $fallbackInvCoa = $conn->query("SELECT coa_id FROM coa_accounts WHERE account_subclass = 'INVENTORY' LIMIT 1")->fetchColumn();
        $payablesCoa = $conn->query("SELECT coa_id FROM coa_accounts WHERE account_subclass = 'AP' LIMIT 1")->fetchColumn();

        if (!$payablesCoa) {
            $payablesCoa = $conn->query("SELECT coa_id FROM coa_accounts WHERE account_subclass = 'OTHER_CURRENT_LIABILITY' LIMIT 1")->fetchColumn();
        }

        foreach (($input['items'] ?? []) as $item) {
            if (empty($item['product_id']) || ($item['qty_terima'] ?? 0) <= 0) continue;

            $subtotal = ($item['qty_terima'] ?? 0) * ($item['harga_satuan'] ?? 0);
            if ($subtotal <= 0) continue;

            // Cari coa persediaan dari kategori produk
            $stmtCat = $conn->prepare("SELECT cp.persediaan_coa_id FROM pos_products p LEFT JOIN category_product cp ON p.category = cp.kbnama WHERE p.id = ?");
            $stmtCat->execute([$item['product_id']]);
            $catCoa = $stmtCat->fetchColumn();
            $stmtCat->closeCursor();

            $invCoaId = $catCoa ? $catCoa : $fallbackInvCoa;

            if ($invCoaId) {
                if (!isset($inventoryLegs[$invCoaId])) $inventoryLegs[$invCoaId] = 0;
                $inventoryLegs[$invCoaId] += $subtotal;
                $totalGrnValue += $subtotal;
            }
        }

        // 3. Buat Jurnal Baru jika ada nilai
        if ($input['status'] === 'approved' && $totalGrnValue > 0 && $payablesCoa) {
            // Header
            $jStmt = $conn->prepare("INSERT INTO journal_entries (tenant_id, branch_id, source_module, journal_number, journal_date, description, total_debit, total_credit, status, created_by) VALUES (1, 1, 'GRN', ?, ?, ?, ?, ?, 'posted', ?)");
            $jDesc = "Penerimaan Barang (GRN) " . $nomorGr;
            $jStmt->execute([
                $nomorGr,
                $input['tgl_terima'] ?? date('Y-m-d'),
                $jDesc,
                $totalGrnValue,
                $totalGrnValue,
                1 // Admin/System
            ]);
            $journalId = $conn->lastInsertId();

            // Lines
            $jlStmt = $conn->prepare("INSERT INTO journal_entry_lines (journal_id, coa_id, description, debit, credit, line_order) VALUES (?, ?, ?, ?, ?, ?)");
            $lineOrder = 1;

            // Debit Leg(s) - Persediaan bertambah
            foreach ($inventoryLegs as $coaId => $amount) {
                $jlStmt->execute([$journalId, $coaId, "Persediaan GRN " . $nomorGr, $amount, 0, $lineOrder++]);
            }

            // Credit Leg - Hutang Belum Ditagih (menggunakan AP sementara)
            $jlStmt->execute([$journalId, $payablesCoa, "Hutang Penerimaan GRN " . $nomorGr, 0, $totalGrnValue, $lineOrder++]);
        }
        // ==========================================

        $conn->commit();
        echo json_encode(['message' => $action === 'create' ? 'GR berhasil dibuat' : 'GR diperbarui', 'id' => $grId, 'nomor_gr' => $input['nomor_gr']]);
    } catch (Exception $e) {
        $conn->rollBack();
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

// ── DELETE ───────────────────────────────────────────────────────────────────
elseif ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID wajib']);
        exit;
    }
    $chk = $conn->prepare("SELECT status FROM penerimaan_barang WHERE id=?");
    $chk->execute([$id]);
    $row = $chk->fetch(PDO::FETCH_ASSOC);
    $chk->closeCursor();
    if (!$row) {
        http_response_code(404);
        echo json_encode(['error' => 'GR tidak ditemukan']);
        exit;
    }
    if ($row['status'] === 'approved') {
        http_response_code(403);
        echo json_encode(['error' => 'GR yang sudah approved tidak dapat dihapus']);
        exit;
    }
    $conn->prepare("DELETE FROM journal_entries WHERE journal_number = (SELECT nomor_gr FROM penerimaan_barang WHERE id = ?)")->execute([$id]);
    $conn->prepare("DELETE FROM pos_batch_in WHERE ref_type='GRN' AND ref_id IN (SELECT id FROM penerimaan_barang_items WHERE gr_id=?)")->execute([$id]);
    $conn->prepare("DELETE FROM penerimaan_barang_items WHERE gr_id=?")->execute([$id]);
    $conn->prepare("DELETE FROM penerimaan_barang WHERE id=?")->execute([$id]);
    echo json_encode(['message' => 'GR dihapus']);
}
