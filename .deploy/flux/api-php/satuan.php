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

$method = $_SERVER['REQUEST_METHOD'];

// GET: FETCH ITEMS
if ($method === 'GET') {
    $stmt = $conn->query("SELECT * FROM satuan ORDER BY skode");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

// POST: CREATE / UPDATE
elseif ($method === 'POST') {
    $action = $_GET['action'] ?? null;
    $input = json_decode(file_get_contents('php://input'), true);

    if (empty($input['skode']) || empty($input['snama'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Kode and Nama are required']);
        exit;
    }

    try {
        if ($action === 'create') {
            $sql = "INSERT INTO satuan (skode, snama, snilai, keterangan) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $input['skode'],
                $input['snama'],
                isset($input['snilai']) ? (float)$input['snilai'] : 1.0,
                $input['keterangan'] ?? null
            ]);
            echo json_encode(['message' => 'Satuan created successfully', 'id' => $conn->lastInsertId()]);
        } elseif ($action === 'update') {
            if (empty($input['sid'])) {
                http_response_code(400);
                echo json_encode(['error' => 'ID required for update']);
                exit;
            }

            $sql = "UPDATE satuan SET skode=?, snama=?, snilai=?, keterangan=? WHERE sid=?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $input['skode'],
                $input['snama'],
                isset($input['snilai']) ? (float)$input['snilai'] : 1.0,
                $input['keterangan'] ?? null,
                $input['sid']
            ]);
            echo json_encode(['message' => 'Satuan updated successfully']);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            echo json_encode(['error' => 'Kode Satuan sudah terdaftar!']);
        } else {
            echo json_encode(['error' => $e->getMessage()]);
        }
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
        $stmt = $conn->prepare("DELETE FROM satuan WHERE sid = ?");
        $stmt->execute([$id]);
        echo json_encode(['message' => 'Satuan deleted successfully']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Cannot delete, item might be in use']);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
