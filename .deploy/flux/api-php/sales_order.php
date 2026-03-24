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
// HELPER AUTO NUMBER
// =====================================
function generateSONumber($conn)
{
    $prefix = "SO.HO." . date('y.m.d') . ".";
    $stmt = $conn->prepare("SELECT nomor_so FROM sales_orders WHERE nomor_so LIKE ? ORDER BY id DESC LIMIT 1");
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
    // List SO
    if (!$action) {
        if (isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            $stmt = $conn->prepare("SELECT so.*, k.nama as customer_nama, g.gnama as gudang_nama 
                                    FROM sales_orders so 
                                    LEFT JOIN pos_contacts k ON so.customer_id = k.id
                                    LEFT JOIN pos_gudang g ON so.gudang_id = g.id
                                    WHERE so.id = ?");
            $stmt->execute([$id]);
            $po = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($po) {
                $itemStmt = $conn->prepare("SELECT i.*, p.code as produk_kode, p.name as produk_nama, s.skode as satuan_kode 
                                            FROM sales_order_items i 
                                            JOIN pos_products p ON i.product_id = p.id
                                            LEFT JOIN satuan s ON i.satuan_id = s.sid
                                            WHERE i.so_id = ? ORDER BY i.urutan ASC");
                $itemStmt->execute([$id]);
                $po['items'] = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
            }
            echo json_encode($po ?: null);
            exit;
        }

        // Pagination & Search
        $page = (int)($_GET['page'] ?? 1);
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $search = $_GET['search'] ?? '';

        $where = "1=1";
        $params = [];

        if ($search) {
            $where .= " AND (so.nomor_so LIKE ? OR k.nama LIKE ? OR so.uraian LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        $countStmt = $conn->prepare("SELECT COUNT(*) FROM sales_orders so LEFT JOIN pos_contacts k ON so.customer_id = k.id WHERE $where");
        $countStmt->execute($params);
        $total = $countStmt->fetchColumn();

        $sql = "SELECT so.id, so.nomor_so, so.tgl_so, so.status, so.total_transaksi as total, so.uraian, k.nama as customer_nama, g.gnama as gudang_nama 
                FROM sales_orders so 
                LEFT JOIN pos_contacts k ON so.customer_id = k.id
                LEFT JOIN pos_gudang g ON so.gudang_id = g.id
                WHERE $where 
                ORDER BY so.id DESC LIMIT $limit OFFSET $offset";

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['data' => $data, 'total' => $total, 'page' => $page]);
        exit;
    }
}

// =====================================
// POST: CREATE / UPDATE
// =====================================
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON']);
        exit;
    }

    try {
        $conn->beginTransaction();

        $tgl_so = $input['tgl_so'];
        $customer_id = $input['customer_id'];
        $branch_id = $input['branch_id'] ?? 1;
        $gudang_id = $input['gudang_id'] ?? null;
        $uraian = $input['uraian'] ?? '';
        $uang = $input['uang'] ?? 'IDR';
        $kurs = $input['kurs'] ?? 1;
        $status = $input['status'] ?? 'draft';
        $catatan = $input['catatan'] ?? '';
        
        $subtotal = $input['subtotal'] ?? 0;
        $diskon_persen = $input['diskon_persen'] ?? 0;
        $diskon_nominal = $input['diskon_nominal'] ?? 0;
        $total_pajak = $input['total_pajak'] ?? 0;
        $biaya_lain_persen = $input['biaya_lain_persen'] ?? 0;
        $biaya_lain_nominal = $input['biaya_lain_nominal'] ?? 0;
        $biaya_lain_coa_id = !empty($input['biaya_lain_coa_id']) ? $input['biaya_lain_coa_id'] : null;
        $termasuk_pajak = $input['termasuk_pajak'] ?? 0;
        $total_transaksi = $input['total_transaksi'] ?? 0;

        if ($action === 'create') {
            $nomor_so = !empty($input['nomor_so']) && empty($input['auto_nomor'])
                ? $input['nomor_so'] : generateSONumber($conn);

            $sql = "INSERT INTO sales_orders (nomor_so, tgl_so, customer_id, branch_id, gudang_id, uraian, uang, kurs, status, subtotal, diskon_persen, diskon_nominal, total_pajak, biaya_lain_persen, biaya_lain_nominal, biaya_lain_coa_id, termasuk_pajak, total_transaksi, catatan, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$nomor_so, $tgl_so, $customer_id, $branch_id, $gudang_id, $uraian, $uang, $kurs, $status, $subtotal, $diskon_persen, $diskon_nominal, $total_pajak, $biaya_lain_persen, $biaya_lain_nominal, $biaya_lain_coa_id, $termasuk_pajak, $total_transaksi, $catatan]);
            $so_id = $conn->lastInsertId();
        } else if ($action === 'update' && !empty($input['id'])) {
            $so_id = $input['id'];
            $nomor_so = $input['nomor_so'];

            $sql = "UPDATE sales_orders SET tgl_so=?, customer_id=?, branch_id=?, gudang_id=?, uraian=?, uang=?, kurs=?, status=?, subtotal=?, diskon_persen=?, diskon_nominal=?, total_pajak=?, biaya_lain_persen=?, biaya_lain_nominal=?, biaya_lain_coa_id=?, termasuk_pajak=?, total_transaksi=?, catatan=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$tgl_so, $customer_id, $branch_id, $gudang_id, $uraian, $uang, $kurs, $status, $subtotal, $diskon_persen, $diskon_nominal, $total_pajak, $biaya_lain_persen, $biaya_lain_nominal, $biaya_lain_coa_id, $termasuk_pajak, $total_transaksi, $catatan, $so_id]);

            // Clear old items
            $conn->prepare("DELETE FROM sales_order_items WHERE so_id=?")->execute([$so_id]);
        } else {
            throw new Exception("Invalid action or missing ID");
        }

        // Insert items
        if (!empty($input['items'])) {
            $sqlItem = "INSERT INTO sales_order_items (so_id, product_id, satuan_id, konversi, qty_pesan, qty_dasar, harga_satuan, diskon_persen, diskon_nominal, subtotal, pajak_id, pajak_persen, jml_pajak, total, catatan, cost_center, proyek, urutan) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmtItem = $conn->prepare($sqlItem);
            foreach ($input['items'] as $idx => $item) {
                $konversi = $item['konversi'] ?: 1;
                $qty = $item['qty_pesan'] ?: 0;
                $stmtItem->execute([
                    $so_id,
                    $item['product_id'],
                    $item['satuan_id'] ?: null,
                    $konversi,
                    $qty,
                    $qty * $konversi,
                    $item['harga_satuan'] ?: 0,
                    $item['diskon_persen'] ?: 0,
                    $item['diskon_nominal'] ?: 0,
                    $item['subtotal'] ?: 0,
                    !empty($item['pajak_id']) ? $item['pajak_id'] : null,
                    $item['pajak_persen'] ?: 0,
                    $item['jml_pajak'] ?: 0,
                    $item['total'] ?: 0,
                    $item['catatan'] ?? '',
                    $item['cost_center'] ?? '',
                    $item['proyek'] ?? '',
                    $idx
                ]);
            }
        }

        $conn->commit();
        echo json_encode(['message' => 'Success', 'id' => $so_id, 'nomor_so' => $nomor_so]);
    } catch (Exception $e) {
        $conn->rollBack();
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// =====================================
// GET: SO Detail for DO (action=so_detail)
// =====================================
if ($method === 'GET' && $action === 'so_detail') {
    // Used by delivery_order.php / Vue to pull SO lines
    // For now, not strictly necessary if handled inside Delivery API, but good to have
}

// =====================================
// DELETE
// =====================================
if ($method === 'DELETE' && isset($_GET['id'])) {
    $id = $_GET['id'];
    try {
        $conn->beginTransaction();
        $conn->prepare("DELETE FROM sales_order_items WHERE so_id = ?")->execute([$id]);
        $conn->prepare("DELETE FROM sales_orders WHERE id = ?")->execute([$id]);
        $conn->commit();
        echo json_encode(['message' => 'Deleted']);
    } catch (Exception $e) {
        $conn->rollBack();
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}
