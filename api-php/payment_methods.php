<?php
// CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;

// GET: FETCH PAYMENT METHODS OR FETCH COA (Cash/Bank)
if ($method === 'GET') {
    if ($action === 'coa') {
        // Fetch Cash & Bank accounts - based on confirmed schema coa_id, coa_code, coa_name
        $sql = "SELECT coa_id as id, coa_code as code, coa_name as name FROM coa_accounts 
                WHERE UPPER(account_class) LIKE '%CASH%' 
                   OR UPPER(account_class) LIKE '%BANK%'
                   OR UPPER(coa_name) LIKE '%KAS%'
                   OR UPPER(coa_name) LIKE '%BANK%'
                   OR coa_code LIKE '111%' -- Standard for Cash/Bank in some systems
                ORDER BY coa_code";
        $stmt = $conn->query($sql);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } else {
        // Fetch Payment Methods with COA mapping
        $sql = "SELECT m.*, c.coa_name as coa_name, c.coa_code as coa_code 
                FROM pos_payment_methods m 
                LEFT JOIN coa_accounts c ON m.coa_id = c.coa_id 
                ORDER BY m.name";
        $stmt = $conn->query($sql);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }
}

// POST: CREATE / UPDATE
elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (empty($input['name'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Name is required']);
        exit;
    }

    try {
        if ($action === 'create') {
            $sql = "INSERT INTO pos_payment_methods (name, coa_id) VALUES (?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$input['name'], $input['coa_id'] ?? null]);
            echo json_encode(['message' => 'Payment method created successfully', 'id' => $conn->lastInsertId()]);
        } elseif ($action === 'update') {
            if (empty($input['id'])) {
                http_response_code(400);
                echo json_encode(['error' => 'ID required']);
                exit;
            }

            $sql = "UPDATE pos_payment_methods SET name=?, coa_id=?, is_active=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $input['name'],
                $input['coa_id'] ?? null,
                isset($input['is_active']) ? $input['is_active'] : 1,
                $input['id']
            ]);
            echo json_encode(['message' => 'Payment method updated successfully']);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

// DELETE
elseif ($method === 'DELETE') {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID required']);
        exit;
    }

    try {
        $stmt = $conn->prepare("DELETE FROM pos_payment_methods WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['message' => 'Payment method deleted successfully']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Cannot delete payment method in use']);
    }
}
