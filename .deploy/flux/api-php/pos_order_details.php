<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

require_once 'config.php';

$orderId = $_GET['order_id'] ?? null;
if (!$orderId) {
    http_response_code(400);
    echo json_encode(['error' => 'Order ID required']);
    exit;
}

try {
    // Order Header
    $stmt = $conn->prepare("
        SELECT o.*, pm.name as payment_method_name, b.branch_name, u.full_name as cashier_name
        FROM pos_orders o
        LEFT JOIN pos_payment_methods pm ON o.payment_method_id = pm.id
        LEFT JOIN branches b ON o.branch_id = b.branch_id
        LEFT JOIN users u ON o.created_by = u.user_id
        WHERE o.id = ?
    ");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        http_response_code(404);
        echo json_encode(['error' => 'Order not found']);
        exit;
    }

    // Order Items
    $stmtItems = $conn->prepare("SELECT * FROM pos_order_items WHERE order_id = ?");
    $stmtItems->execute([$orderId]);
    $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

    if ($items) {
        $serialStmt = $conn->prepare("
            SELECT order_item_id, serial_number
            FROM pos_order_item_serials
            WHERE order_id = ?
            ORDER BY sequence_number ASC, id ASC
        ");
        $serialStmt->execute([$orderId]);
        $serialRows = $serialStmt->fetchAll(PDO::FETCH_ASSOC);

        $serialMap = [];
        foreach ($serialRows as $row) {
            $serialMap[$row['order_item_id']][] = $row['serial_number'];
        }

        foreach ($items as &$item) {
            $snapshotSerials = [];
            if (!empty($item['void_serial_snapshot'])) {
                $decoded = json_decode($item['void_serial_snapshot'], true);
                if (is_array($decoded)) {
                    $snapshotSerials = array_values($decoded);
                }
            }

            $item['serial_numbers'] = $serialMap[$item['id']] ?? $snapshotSerials;
        }
        unset($item);
    }

    echo json_encode(['order' => $order, 'items' => $items, 'status' => 'success']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
