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

if ($method === 'GET') {
    if ($action === 'next_number') {
        $product_id = $_GET['product_id'] ?? null;
        $type = $_GET['type'] ?? 'serial';
        $prefix = $_GET['prefix'] ?? '';

        if (!$product_id) {
            echo json_encode(['next_number' => 1]);
            exit;
        }

        $stmt = $conn->prepare("
            SELECT batch_no
            FROM pos_batch_in
            WHERE product_id = :product_id
              AND type = :type
              AND batch_no IS NOT NULL
              AND batch_no != ''
              AND (:prefix = '' OR batch_no LIKE CONCAT(:prefix, '%'))
            ORDER BY id DESC
        ");
        $stmt->execute([
            'product_id' => $product_id,
            'type' => $type,
            'prefix' => $prefix
        ]);

        $maxNumber = 0;
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $batchNo = (string) ($row['batch_no'] ?? '');
            $numericPart = $prefix !== '' && strpos($batchNo, $prefix) === 0
                ? substr($batchNo, strlen($prefix))
                : preg_replace('/\D+/', '', $batchNo);

            if ($numericPart !== '' && ctype_digit($numericPart)) {
                $maxNumber = max($maxNumber, (int) $numericPart);
            }
        }

        echo json_encode(['next_number' => $maxNumber + 1]);
        exit;
    }

    if ($action === 'available') {
        $gudang_id = $_GET['gudang_id'] ?? null;
        $product_id = $_GET['product_id'] ?? null;

        if (!$product_id) {
            echo json_encode([]);
            exit;
        }

        $params = ["product_id" => $product_id];
        $where = "product_id = :product_id AND qty_available > 0";

        if ($gudang_id) {
            $where .= " AND gudang_id = :gudang_id";
            $params["gudang_id"] = $gudang_id;
        }

        // Fetch batches that still have qty mapped. Usually qty_available is updated
        // or we compute it on the fly: qty_in - COALESCE(SUM(pos_batch_out.qty_out), 0)
        /* 
           If qty_available is maintained, we can just use qty_available.
           Let's compute on the fly just to be safe.
        */
        $sql = "
            SELECT * FROM (
                SELECT b.id, b.product_id, b.gudang_id, b.batch_no, b.type, 
                       b.tgl_produksi, b.tgl_expired, b.qty_in,
                       (b.qty_in - COALESCE((SELECT SUM(qty_out) FROM pos_batch_out WHERE batch_in_id = b.id AND ref_type != 'void'), 0)) as qty_sisa
                FROM pos_batch_in b
                WHERE b.product_id = :product_id
        ";
        
        if ($gudang_id) {
            $sql .= " AND b.gudang_id = :gudang_id ";
        }
        
        $sql .= ") as t WHERE qty_sisa > 0 ORDER BY tgl_expired ASC, tgl_produksi ASC";

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $batches = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode($batches);
        exit;
    }
}
