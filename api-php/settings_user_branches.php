<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $userId = $_GET['user_id'] ?? null;
        if (!$userId) {
            http_response_code(400);
            echo json_encode(['statusMessage' => 'User ID Required']);
            exit;
        }

        $stmt = $conn->prepare("SELECT branch_id FROM user_branch_access WHERE user_id = ?");
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $branchIds = array_map(function ($r) {
            return $r['branch_id'];
        }, $rows);
        echo json_encode($branchIds);
        exit;
    }

    if ($method === 'POST') {
        $body = json_decode(file_get_contents('php://input'), true);
        $userId = $body['user_id'] ?? null;
        $branchIds = $body['branch_ids'] ?? [];

        if (!$userId) {
            http_response_code(400);
            echo json_encode(['statusMessage' => 'User ID Required']);
            exit;
        }

        if (!is_array($branchIds)) {
            http_response_code(400);
            echo json_encode(['statusMessage' => 'Branch IDs must be an array']);
            exit;
        }

        $conn->beginTransaction();
        $stmtDel = $conn->prepare("DELETE FROM user_branch_access WHERE user_id = ?");
        $stmtDel->execute([$userId]);

        if (count($branchIds) > 0) {
            $stmtIns = $conn->prepare("INSERT INTO user_branch_access (user_id, branch_id) VALUES (?, ?)");
            foreach ($branchIds as $bid) {
                $stmtIns->execute([$userId, $bid]);
            }
        }
        $conn->commit();

        echo json_encode(['message' => 'User branch access updated successfully']);
        exit;
    }
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    http_response_code(500);
    echo json_encode(['statusMessage' => $e->getMessage()]);
}
