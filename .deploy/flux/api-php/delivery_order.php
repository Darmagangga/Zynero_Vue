<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;

// =====================================
// HELPER AUTO NUMBER DO
// =====================================
function generateDONumber($conn)
{
    $prefix = "DO.HO." . date('y.m.d') . ".";
    $stmt = $conn->prepare("SELECT nomor_do FROM delivery_orders WHERE nomor_do LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$prefix . "%"]);
    $last = $stmt->fetchColumn();

    if ($last) {
        $lastNum = (int)substr($last, -4);
        $newNum = $lastNum + 1;
    } else {
        $newNum = 1;
    }
    return $prefix . str_pad($newNum, 4, '0', STR_PAD_LEFT);
}

// =====================================
// GET / LIST
// =====================================
if ($method === 'GET') {
    // Generate autonumber
    if ($action === 'autonumber') {
        echo json_encode(['nomor_do' => generateDONumber($conn)]);
        exit;
    }

    // Get List SO Approved for DO Creation
    if ($action === 'so_list') {
        // Find approved SOs
        // Simplification: Not checking completely fulfilled SOs thoroughly without complex joins yet.
        $stmt = $conn->query("
            SELECT so.id, so.nomor_so, so.tgl_so, c.nama as customer_nama
            FROM sales_orders so
            JOIN pos_contacts c ON so.customer_id = c.id
            WHERE so.status IN ('approved', 'partial_dr')
            ORDER BY so.tgl_so DESC
        ");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    if ($action === 'so_list_items') {
        $stmt = $conn->query("
            SELECT i.id, i.qty_pesan, i.qty_dikirim, p.code as produk_kode, p.name as produk_nama, s.skode as satuan_kode,
                   so.id as so_id, so.nomor_so, so.tgl_so, c.nama as customer_nama, so.customer_id, so.gudang_id
            FROM sales_order_items i
            JOIN sales_orders so ON i.so_id = so.id
            JOIN pos_products p ON i.product_id = p.id
            LEFT JOIN satuan s ON i.satuan_id = s.sid
            JOIN pos_contacts c ON so.customer_id = c.id
            WHERE so.status IN ('approved', 'partial_dr') AND (i.qty_pesan - i.qty_dikirim) > 0
            ORDER BY so.tgl_so DESC, i.id ASC
        ");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    // Get single DO details
    if (!$action) {
        if (isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            $stmt = $conn->prepare("
                SELECT do.*, k.nama as customer_nama, g.gnama as gudang_nama, so.nomor_so as ref_so_nomor
                FROM delivery_orders do 
                LEFT JOIN pos_contacts k ON do.customer_id = k.id
                LEFT JOIN pos_gudang g ON do.gudang_id = g.id
                LEFT JOIN sales_orders so ON do.ref_so_id = so.id
                WHERE do.id = ?
            ");
            $stmt->execute([$id]);
            $do_data = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($do_data) {
                $itemStmt = $conn->prepare("
                    SELECT i.*, p.code as produk_kode, p.name as produk_nama, s.skode as satuan_kode, so.nomor_so as so_nomor
                    FROM delivery_order_items i 
                    JOIN pos_products p ON i.product_id = p.id
                    LEFT JOIN satuan s ON i.satuan_id = s.sid
                    LEFT JOIN sales_order_items soi ON i.so_item_id = soi.id
                    LEFT JOIN sales_orders so ON soi.so_id = so.id
                    WHERE i.do_id = ? ORDER BY i.urutan ASC
                ");
                $itemStmt->execute([$id]);
                $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($items as &$it) {
                    $tbStmt = $conn->prepare("
                        SELECT o.qty_out, i.id, i.batch_no, i.tgl_produksi, i.tgl_expired, i.type
                        FROM pos_batch_out o
                        JOIN pos_batch_in i ON o.batch_in_id = i.id
                        WHERE o.ref_type = 'DO' AND o.ref_id = ? AND o.product_id = ?
                    ");
                    $tbStmt->execute([$id, $it['product_id']]);
                    $it['batches'] = $tbStmt->fetchAll(PDO::FETCH_ASSOC);
                }
                $do_data['items'] = $items;
            }
            echo json_encode($do_data ?: null);
            exit;
        }

        // Pagination & Search for Delivery Orders
        $page = (int)($_GET['page'] ?? 1);
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $search = $_GET['search'] ?? '';
        $status = $_GET['status'] ?? '';

        $where = "1=1";
        $params = [];

        if ($search) {
            $where .= " AND (do.nomor_do LIKE ? OR k.nama LIKE ? OR do.uraian LIKE ? OR so.nomor_so LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        if ($status) {
            $where .= " AND do.status = ?";
            $params[] = $status;
        }

        $countStmt = $conn->prepare("
            SELECT COUNT(*) FROM delivery_orders do 
            LEFT JOIN pos_contacts k ON do.customer_id = k.id 
            LEFT JOIN sales_orders so ON do.ref_so_id = so.id
            WHERE $where
        ");
        $countStmt->execute($params);
        $total = $countStmt->fetchColumn();

        $sql = "SELECT do.id, do.nomor_do, do.tgl_do, do.status, do.uraian, k.nama as customer_nama, g.gnama as gudang_nama, so.nomor_so as ref_so_nomor 
                FROM delivery_orders do 
                LEFT JOIN pos_contacts k ON do.customer_id = k.id
                LEFT JOIN pos_gudang g ON do.gudang_id = g.id
                LEFT JOIN sales_orders so ON do.ref_so_id = so.id
                WHERE $where 
                ORDER BY do.tgl_do DESC, do.id DESC 
                LIMIT $limit OFFSET $offset";

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['data' => $data, 'total' => $total, 'page' => $page]);
        exit;
    }
}

// =====================================
// POST: CREATE / UPDATE / APPROVE / VOID
// =====================================
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if ($action === 'approve') {
        $id = $input['id'] ?? null;
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID wajib']);
            exit;
        }

        try {
            $conn->beginTransaction();

            $doCheck = $conn->prepare("SELECT status, nomor_do, gudang_id, tgl_do FROM delivery_orders WHERE id=? AND status='need_approve'");
            $doCheck->execute([$id]);
            $doData = $doCheck->fetch(PDO::FETCH_ASSOC);

            if (!$doData) {
                throw new Exception("DO tidak valid atau sudah diapprove");
            }

            $stmt = $conn->prepare("UPDATE delivery_orders SET status='approved' WHERE id=?");
            $stmt->execute([$id]);

            // Cari atau buat Gudang Transit
            $trStmt = $conn->query("SELECT id FROM pos_gudang WHERE gnama LIKE '%Transit%' OR gnama LIKE '%Pengiriman%' LIMIT 1");
            $transit_gudang_id = $trStmt->fetchColumn();
            if (!$transit_gudang_id) {
                $conn->query("INSERT INTO pos_gudang (gkode, gnama, glokasi, is_active) VALUES ('G-TRANSIT', 'Gudang Transit / Pengiriman', '1', 1)");
                $transit_gudang_id = $conn->lastInsertId();
            }

            // Deduct Stock and Update SO 
            $itemsStmt = $conn->prepare("SELECT * FROM delivery_order_items WHERE do_id=?");
            $itemsStmt->execute([$id]);
            $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($items as $item) {
                $qtyDasar = (float)$item['qty_dasar'];

                // 1. UPDATE GUDANG ASAL (Keluaran)
                $qsb = $conn->prepare("SELECT qty FROM stock_gudang WHERE product_id=? AND gudang_id=?");
                $qsb->execute([$item['product_id'], $doData['gudang_id']]);
                $saldoSblm = (float)$qsb->fetchColumn() ?: 0;
                $saldoSsdh = $saldoSblm - $qtyDasar;

                $conn->prepare("UPDATE stock_gudang SET qty = qty - ? WHERE product_id=? AND gudang_id=?")
                    ->execute([$qtyDasar, $item['product_id'], $doData['gudang_id']]);

                // Insert into stock_movements (Gudang Asal)
                $conn->prepare("INSERT INTO stock_movements (tgl_mutasi, jenis, ref_type, ref_id, ref_no, product_id, satuan_id, gudang_id, gudang_tujuan_id, qty, qty_dasar, harga_satuan, total_nilai, saldo_setelum, saldo_sesudah, keterangan) VALUES (?, 'mutasi_keluar', 'DO_APPROVE', ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?, 'DO: Pindah ke Gudang Transit')")
                    ->execute([$doData['tgl_do'], $id, $doData['nomor_do'], $item['product_id'], $item['satuan_id'], $doData['gudang_id'], $transit_gudang_id, $item['qty_kirim'], $qtyDasar, $saldoSblm, $saldoSsdh]);

                // 2. UPDATE GUDANG TRANSIT (Masukan)
                $qTrans = $conn->prepare("SELECT qty FROM stock_gudang WHERE product_id=? AND gudang_id=?");
                $qTrans->execute([$item['product_id'], $transit_gudang_id]);
                if ($qTrans->rowCount() > 0) {
                    $saldoTransitSblm = (float)$qTrans->fetchColumn();
                    $conn->prepare("UPDATE stock_gudang SET qty = qty + ? WHERE product_id=? AND gudang_id=?")->execute([$qtyDasar, $item['product_id'], $transit_gudang_id]);
                } else {
                    $saldoTransitSblm = 0;
                    $conn->prepare("INSERT INTO stock_gudang (product_id, gudang_id, satuan_id, qty) VALUES (?, ?, ?, ?)")->execute([$item['product_id'], $transit_gudang_id, $item['satuan_id'], $qtyDasar]);
                }
                $saldoTransitSsdh = $saldoTransitSblm + $qtyDasar;

                $conn->prepare("INSERT INTO stock_movements (tgl_mutasi, jenis, ref_type, ref_id, ref_no, product_id, satuan_id, gudang_id, gudang_tujuan_id, qty, qty_dasar, harga_satuan, total_nilai, saldo_setelum, saldo_sesudah, keterangan) VALUES (?, 'mutasi_masuk', 'DO_APPROVE', ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?, 'DO: Masuk ke Gudang Transit')")
                    ->execute([$doData['tgl_do'], $id, $doData['nomor_do'], $item['product_id'], $item['satuan_id'], $transit_gudang_id, $doData['gudang_id'], $item['qty_kirim'], $qtyDasar, $saldoTransitSblm, $saldoTransitSsdh]);

                // Update batch transactions
                $bStmt = $conn->prepare("SELECT batch_in_id, qty_out FROM pos_batch_out WHERE ref_type='DO' AND ref_id=? AND product_id=?");
                $bStmt->execute([$id, $item['product_id']]);
                $doBatches = $bStmt->fetchAll(PDO::FETCH_ASSOC);

                $transStmt = $conn->prepare("INSERT INTO pos_batch_transactions (batch_in_id, product_id, gudang_id, mutation_type, qty, ref_type, ref_id) VALUES (?,?,?,?,?,?,?)");
                $potongBatch = $conn->prepare("UPDATE pos_batch_in SET qty_available = qty_available - ? WHERE id=?");

                foreach ($doBatches as $b) {
                    $potongBatch->execute([$b['qty_out'], $b['batch_in_id']]);
                    $transStmt->execute([$b['batch_in_id'], $item['product_id'], $doData['gudang_id'], 'out', $b['qty_out'], 'DO', $id]);
                }

                // Update SO Item qty_dikirim
                if (!empty($item['so_item_id'])) {
                    $conn->prepare("UPDATE sales_order_items SET qty_dikirim = qty_dikirim + ? WHERE id=?")
                        ->execute([$qtyDasar, $item['so_item_id']]);
                }
            }

            // Update SO status based on total qty
            $soIdCheck = $conn->prepare("SELECT ref_so_id FROM delivery_orders WHERE id=?");
            $soIdCheck->execute([$id]);
            $refSoId = $soIdCheck->fetchColumn();

            if ($refSoId) {
                $chkItems = $conn->prepare("SELECT SUM(qty_dasar) as total_so, SUM(qty_dikirim) as total_dikirim FROM sales_order_items WHERE so_id=?");
                $chkItems->execute([$refSoId]);
                $totals = $chkItems->fetch(PDO::FETCH_ASSOC);

                if ($totals['total_so'] > 0) {
                    $newStatus = ($totals['total_dikirim'] >= $totals['total_so']) ? 'completed' : 'partial_dr';
                    $conn->prepare("UPDATE sales_orders SET status=? WHERE id=? AND status != 'completed'")->execute([$newStatus, $refSoId]);
                }
            }

            $conn->commit();
            echo json_encode(['message' => 'DO berhasil diapprove']);
        } catch (Exception $e) {
            $conn->rollBack();
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit;
    }

    if ($action === 'unapprove') {
        $id = $input['id'] ?? null;
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID wajib']);
            exit;
        }

        try {
            $conn->beginTransaction();
            $dstmt = $conn->prepare("SELECT status, gudang_id, nomor_do, ref_so_id FROM delivery_orders WHERE id=?");
            $dstmt->execute([$id]);
            $doData = $dstmt->fetch(PDO::FETCH_ASSOC);

            if ($doData['status'] !== 'approved') {
                throw new Exception("DO saat ini bukan berstatus Approved.");
            }

            // Tarik master gudang transit
            $trStmt = $conn->query("SELECT id FROM pos_gudang WHERE gnama LIKE '%Transit%' OR gnama LIKE '%Pengiriman%' LIMIT 1");
            $transit_gudang_id = $trStmt->fetchColumn();

            $itemsStmt = $conn->prepare("SELECT * FROM delivery_order_items WHERE do_id=?");
            $itemsStmt->execute([$id]);
            $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($items as $item) {
                $qtyDasar = (float)$item['qty_dasar'];

                if ($transit_gudang_id) {
                    // 1. Tarik kembali dari Gudang Transit (Keluaran)
                    $qTrans = $conn->prepare("SELECT qty FROM stock_gudang WHERE product_id=? AND gudang_id=?");
                    $qTrans->execute([$item['product_id'], $transit_gudang_id]);
                    $saldoTransitSblm = (float)$qTrans->fetchColumn() ?: 0;
                    $saldoTransitSsdh = $saldoTransitSblm - $qtyDasar;

                    $conn->prepare("UPDATE stock_gudang SET qty = qty - ? WHERE product_id=? AND gudang_id=?")
                        ->execute([$qtyDasar, $item['product_id'], $transit_gudang_id]);

                    $conn->prepare("INSERT INTO stock_movements (tgl_mutasi, jenis, ref_type, ref_id, ref_no, product_id, satuan_id, gudang_id, gudang_tujuan_id, qty, qty_dasar, harga_satuan, total_nilai, saldo_setelum, saldo_sesudah, keterangan) VALUES (?, 'mutasi_keluar', 'DO_UNAPPROVE', ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?, 'Batal DO: Keluar dari Transit')")
                        ->execute([date('Y-m-d'), $id, $doData['nomor_do'], $item['product_id'], $item['satuan_id'], $transit_gudang_id, $doData['gudang_id'], $item['qty_kirim'], $qtyDasar, $saldoTransitSblm, $saldoTransitSsdh]);
                }

                // 2. Kembalikan ke Gudang Asal (Masukan)
                $qsb = $conn->prepare("SELECT qty FROM stock_gudang WHERE product_id=? AND gudang_id=?");
                $qsb->execute([$item['product_id'], $doData['gudang_id']]);
                $saldoSblm = (float)$qsb->fetchColumn() ?: 0;
                $saldoSsdh = $saldoSblm + $qtyDasar;

                $conn->prepare("UPDATE stock_gudang SET qty = qty + ? WHERE product_id=? AND gudang_id=?")
                    ->execute([$qtyDasar, $item['product_id'], $doData['gudang_id']]);

                // Insert into stock_movements (kembali ke Gudang Asal)
                $conn->prepare("INSERT INTO stock_movements (tgl_mutasi, jenis, ref_type, ref_id, ref_no, product_id, satuan_id, gudang_id, gudang_tujuan_id, qty, qty_dasar, harga_satuan, total_nilai, saldo_setelum, saldo_sesudah, keterangan) VALUES (?, 'mutasi_masuk', 'DO_UNAPPROVE', ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?, 'Batal DO: Masuk kembali ke Gudang Asal')")
                    ->execute([date('Y-m-d'), $id, $doData['nomor_do'], $item['product_id'], $item['satuan_id'], $doData['gudang_id'], $transit_gudang_id, $item['qty_kirim'], $qtyDasar, $saldoSblm, $saldoSsdh]);

                // Revert batch transactions
                $bStmt = $conn->prepare("SELECT batch_in_id, qty_out FROM pos_batch_out WHERE ref_type='DO' AND ref_id=? AND product_id=?");
                $bStmt->execute([$id, $item['product_id']]);
                $doBatches = $bStmt->fetchAll(PDO::FETCH_ASSOC);

                $transStmt = $conn->prepare("INSERT INTO pos_batch_transactions (batch_in_id, product_id, gudang_id, mutation_type, qty, ref_type, ref_id) VALUES (?,?,?,?,?,?,?)");
                $kembaliBatch = $conn->prepare("UPDATE pos_batch_in SET qty_available = qty_available + ? WHERE id=?");

                foreach ($doBatches as $b) {
                    $kembaliBatch->execute([$b['qty_out'], $b['batch_in_id']]);
                    $transStmt->execute([$b['batch_in_id'], $item['product_id'], $doData['gudang_id'], 'in', $b['qty_out'], 'DO_UNAPPROVE', $id]);
                }

                // Revert SO Item qty_dikirim
                if (!empty($item['so_item_id'])) {
                    $conn->prepare("UPDATE sales_order_items SET qty_dikirim = qty_dikirim - ? WHERE id=?")
                        ->execute([$qtyDasar, $item['so_item_id']]);
                }
            }

            // Revert SO status based on total qty
            if ($doData['ref_so_id']) {
                $chkItems = $conn->prepare("SELECT SUM(qty_dasar) as total_so, SUM(qty_dikirim) as total_dikirim FROM sales_order_items WHERE so_id=?");
                $chkItems->execute([$doData['ref_so_id']]);
                $totals = $chkItems->fetch(PDO::FETCH_ASSOC);

                if ($totals['total_so'] > 0) {
                    $newStatus = ($totals['total_dikirim'] >= $totals['total_so']) ? 'completed' : (($totals['total_dikirim'] > 0) ? 'partial_dr' : 'approved');
                    $conn->prepare("UPDATE sales_orders SET status=? WHERE id=?")->execute([$newStatus, $doData['ref_so_id']]);
                }
            }

            $stmt = $conn->prepare("UPDATE delivery_orders SET status='draft' WHERE id=?");
            $stmt->execute([$id]);
            $conn->commit();
            echo json_encode(['message' => 'DO berhasil dikembalikan ke Draft']);
        } catch (Exception $e) {
            $conn->rollBack();
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit;
    }

    if ($action === 'void') {
        $id = $input['id'] ?? null;
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID wajib']);
            exit;
        }

        try {
            $conn->beginTransaction();
            $dstmt = $conn->prepare("SELECT status, gudang_id, nomor_do, ref_so_id FROM delivery_orders WHERE id=?");
            $dstmt->execute([$id]);
            $doData = $dstmt->fetch(PDO::FETCH_ASSOC);

            if ($doData['status'] === 'approved') {
                $trStmt = $conn->query("SELECT id FROM pos_gudang WHERE gnama LIKE '%Transit%' OR gnama LIKE '%Pengiriman%' LIMIT 1");
                $transit_gudang_id = $trStmt->fetchColumn();

                $itemsStmt = $conn->prepare("SELECT * FROM delivery_order_items WHERE do_id=?");
                $itemsStmt->execute([$id]);
                $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($items as $item) {
                    $qtyDasar = (float)$item['qty_dasar'];

                    if ($transit_gudang_id) {
                        $qTrans = $conn->prepare("SELECT qty FROM stock_gudang WHERE product_id=? AND gudang_id=?");
                        $qTrans->execute([$item['product_id'], $transit_gudang_id]);
                        $saldoTransitSblm = (float)$qTrans->fetchColumn() ?: 0;
                        $saldoTransitSsdh = $saldoTransitSblm - $qtyDasar;
                        $conn->prepare("UPDATE stock_gudang SET qty = qty - ? WHERE product_id=? AND gudang_id=?")->execute([$qtyDasar, $item['product_id'], $transit_gudang_id]);
                        $conn->prepare("INSERT INTO stock_movements (tgl_mutasi, jenis, ref_type, ref_id, ref_no, product_id, satuan_id, gudang_id, gudang_tujuan_id, qty, qty_dasar, harga_satuan, total_nilai, saldo_setelum, saldo_sesudah, keterangan) VALUES (?, 'mutasi_keluar', 'DO_VOID', ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?, 'VOID DO: Keluar dari Transit')")
                            ->execute([date('Y-m-d'), $id, $doData['nomor_do'], $item['product_id'], $item['satuan_id'], $transit_gudang_id, $doData['gudang_id'], $item['qty_kirim'], $qtyDasar, $saldoTransitSblm, $saldoTransitSsdh]);
                    }

                    $qsb = $conn->prepare("SELECT qty FROM stock_gudang WHERE product_id=? AND gudang_id=?");
                    $qsb->execute([$item['product_id'], $doData['gudang_id']]);
                    $saldoSblm = (float)$qsb->fetchColumn() ?: 0;
                    $saldoSsdh = $saldoSblm + $qtyDasar;

                    $conn->prepare("UPDATE stock_gudang SET qty = qty + ? WHERE product_id=? AND gudang_id=?")
                        ->execute([$qtyDasar, $item['product_id'], $doData['gudang_id']]);

                    $conn->prepare("INSERT INTO stock_movements (tgl_mutasi, jenis, ref_type, ref_id, ref_no, product_id, satuan_id, gudang_id, gudang_tujuan_id, qty, qty_dasar, harga_satuan, total_nilai, saldo_setelum, saldo_sesudah, keterangan) VALUES (?, 'mutasi_masuk', 'DO_VOID', ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?, 'VOID DO: Masuk kembali ke Gudang Asal')")
                        ->execute([date('Y-m-d'), $id, $doData['nomor_do'], $item['product_id'], $item['satuan_id'], $doData['gudang_id'], $transit_gudang_id, $item['qty_kirim'], $qtyDasar, $saldoSblm, $saldoSsdh]);

                    // Revert batch transactions
                    $bStmt = $conn->prepare("SELECT batch_in_id, qty_out FROM pos_batch_out WHERE ref_type='DO' AND ref_id=? AND product_id=?");
                    $bStmt->execute([$id, $item['product_id']]);
                    $doBatches = $bStmt->fetchAll(PDO::FETCH_ASSOC);

                    $transStmt = $conn->prepare("INSERT INTO pos_batch_transactions (batch_in_id, product_id, gudang_id, mutation_type, qty, ref_type, ref_id) VALUES (?,?,?,?,?,?,?)");
                    $kembaliBatch = $conn->prepare("UPDATE pos_batch_in SET qty_available = qty_available + ? WHERE id=?");

                    foreach ($doBatches as $b) {
                        $kembaliBatch->execute([$b['qty_out'], $b['batch_in_id']]);
                        $transStmt->execute([$b['batch_in_id'], $item['product_id'], $doData['gudang_id'], 'in', $b['qty_out'], 'DO_VOID', $id]);
                    }

                    // Revert SO Item qty_dikirim
                    if (!empty($item['so_item_id'])) {
                        $conn->prepare("UPDATE sales_order_items SET qty_dikirim = qty_dikirim - ? WHERE id=?")
                            ->execute([$qtyDasar, $item['so_item_id']]);
                    }
                }

                // Revert SO status based on total qty
                if ($doData['ref_so_id']) {
                    $chkItems = $conn->prepare("SELECT SUM(qty_dasar) as total_so, SUM(qty_dikirim) as total_dikirim FROM sales_order_items WHERE so_id=?");
                    $chkItems->execute([$doData['ref_so_id']]);
                    $totals = $chkItems->fetch(PDO::FETCH_ASSOC);

                    if ($totals['total_so'] > 0) {
                        $newStatus = ($totals['total_dikirim'] >= $totals['total_so']) ? 'completed' : (($totals['total_dikirim'] > 0) ? 'partial_dr' : 'approved');
                        $conn->prepare("UPDATE sales_orders SET status=? WHERE id=?")->execute([$newStatus, $doData['ref_so_id']]);
                    }
                }
            }

            $stmt = $conn->prepare("UPDATE delivery_orders SET status='void', catatan=CONCAT(catatan, ' | Void reason: ', ?) WHERE id=? AND status NOT IN ('completed','void')");
            $stmt->execute([$input['alasan'] ?? '', $id]);
            $conn->commit();
            echo json_encode(['message' => 'DO berhasil divoid']);
        } catch (Exception $e) {
            $conn->rollBack();
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit;
    }

    // CREATE OR UPDATE
    if (!$input) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON']);
        exit;
    }

    try {
        $conn->beginTransaction();

        $tgl_do = $input['tgl_do'];
        $customer_id = $input['customer_id'];
        $branch_id = $input['branch_id'] ?? 1;
        $gudang_id = $input['gudang_id'] ?? null;
        $ref_so_id = !empty($input['ref_so_id']) ? $input['ref_so_id'] : null;
        $uraian = $input['uraian'] ?? '';
        $status = $input['status'] ?? 'draft';
        // Mencegah tembus status langsung tanpa action khusus
        if (in_array($status, ['approved', 'unapprove_action', 'void', 'completed', 'partial_dr'])) {
            $status = 'need_approve';
        }

        $catatan = $input['catatan'] ?? '';
        $alamat_pengiriman = $input['alamat_pengiriman'] ?? '';
        $pengirim_nama = $input['pengirim_nama'] ?? '';

        if ($action === 'create') {
            $nomor_do = !empty($input['nomor_do']) && empty($input['auto_nomor'])
                ? $input['nomor_do'] : generateDONumber($conn);

            $sql = "INSERT INTO delivery_orders (nomor_do, tgl_do, ref_so_id, customer_id, branch_id, gudang_id, uraian, status, catatan, created_by, alamat_pengiriman, pengirim_nama) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$nomor_do, $tgl_do, $ref_so_id, $customer_id, $branch_id, $gudang_id, $uraian, $status, $catatan, $alamat_pengiriman, $pengirim_nama]);
            $do_id = $conn->lastInsertId();
        } else if ($action === 'update' && !empty($input['id'])) {
            $do_id = $input['id'];
            $nomor_do = $input['nomor_do'];

            // Proteksi agar DO yang sudah diproses tidak bisa diedit sembarangan
            $chk = $conn->prepare("SELECT status FROM delivery_orders WHERE id=?");
            $chk->execute([$do_id]);
            $currentStatus = $chk->fetchColumn();
            if (in_array($currentStatus, ['approved', 'completed', 'partial_dr', 'void'])) {
                throw new Exception("DO sudah diproses (Status: $currentStatus) dan tidak bisa diedit/disimpan ulang.");
            }

            $sql = "UPDATE delivery_orders SET tgl_do=?, ref_so_id=?, customer_id=?, branch_id=?, gudang_id=?, uraian=?, status=?, catatan=?, alamat_pengiriman=?, pengirim_nama=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$tgl_do, $ref_so_id, $customer_id, $branch_id, $gudang_id, $uraian, $status, $catatan, $alamat_pengiriman, $pengirim_nama, $do_id]);

            // Clear old items
            $conn->prepare("DELETE FROM pos_batch_out WHERE ref_type='DO' AND ref_id=?")->execute([$do_id]);
            $conn->prepare("DELETE FROM delivery_order_items WHERE do_id=?")->execute([$do_id]);
        } else {
            throw new Exception("Invalid action or missing ID");
        }

        // Insert items
        if (!empty($input['items'])) {
            $sqlItem = "INSERT INTO delivery_order_items (do_id, so_item_id, product_id, satuan_id, konversi, qty_kirim, qty_dasar, use_batch, use_serial, catatan, urutan) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmtItem = $conn->prepare($sqlItem);
            foreach ($input['items'] as $idx => $item) {
                if (empty($item['product_id'])) continue;
                $konversi = $item['konversi'] ?: 1;
                $qty = $item['qty_kirim'] ?: 0;
                $stmtItem->execute([
                    $do_id,
                    !empty($item['so_item_id']) ? $item['so_item_id'] : null,
                    $item['product_id'],
                    $item['satuan_id'] ?: null,
                    $konversi,
                    $qty,
                    $qty * $konversi, // qty_dasar
                    isset($item['use_batch']) ? $item['use_batch'] : 0,
                    isset($item['use_serial']) ? $item['use_serial'] : 0,
                    $item['catatan'] ?? '',
                    $idx
                ]);

                if (!empty($item['batches'])) {
                    $bStmt = $conn->prepare("INSERT INTO pos_batch_out (batch_in_id, product_id, gudang_id, qty_out, ref_type, ref_id) VALUES (?, ?, ?, ?, 'DO', ?)");
                    foreach ($item['batches'] as $b) {
                        if (empty($b['qty_out']) || empty($b['id'])) continue;
                        $bgudang = $b['gudang_id'] ?? $gudang_id;
                        $bStmt->execute([
                            $b['id'],
                            $item['product_id'],
                            $bgudang,
                            $b['qty_out'],
                            $do_id
                        ]);
                    }
                }
            }
        }

        // If DO is approved, we could deduct stock here, but typically stock deduction is handled 
        // via triggers or separate logic depending on the full system implementation.
        // We will leave the stock logic out unless specified by a stock module directly.

        $conn->commit();
        echo json_encode(['message' => 'Success', 'id' => $do_id, 'nomor_do' => $nomor_do]);
    } catch (Exception $e) {
        $conn->rollBack();
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// =====================================
// DELETE
// =====================================
if ($method === 'DELETE' && isset($_GET['id'])) {
    $id = $_GET['id'];
    try {
        $conn->beginTransaction();
        $conn->prepare("DELETE FROM pos_batch_out WHERE ref_type='DO' AND ref_id=?")->execute([$id]);
        $conn->prepare("DELETE FROM delivery_order_items WHERE do_id = ?")->execute([$id]);
        $conn->prepare("DELETE FROM delivery_orders WHERE id = ?")->execute([$id]);
        $conn->commit();
        echo json_encode(['message' => 'Deleted']);
    } catch (Exception $e) {
        $conn->rollBack();
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}
