<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $userId = $_GET['user_id'] ?? null;

        if ($userId) {
            $stmt = $conn->prepare("SELECT branch_id, access_all_branches FROM users WHERE user_id = ?");
            $stmt->execute([$userId]);
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($users) > 0) {
                $user = $users[0];

                if ($user['access_all_branches']) {
                    $stmt = $conn->query("SELECT * FROM branches WHERE is_active = 1 ORDER BY branch_name");
                    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
                    exit;
                }

                $stmt = $conn->prepare("
                    SELECT * FROM branches 
                    WHERE is_active = 1 
                    AND (
                        branch_id = ? 
                        OR branch_id IN (SELECT branch_id FROM user_branch_access WHERE user_id = ?)
                    )
                    ORDER BY branch_name
                ");
                $stmt->execute([$user['branch_id'], $userId]);
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
                exit;
            }
        }

        $stmt = $conn->query("SELECT * FROM branches WHERE is_active = 1 ORDER BY branch_name");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    if ($method === 'POST') {
        $body = json_decode(file_get_contents('php://input'), true);
        if (empty($body['branch_code']) || empty($body['branch_name'])) {
            http_response_code(400);
            echo json_encode(['statusMessage' => 'Missing fields']);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO branches (branch_code, branch_name, address, phone, is_active) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$body['branch_code'], $body['branch_name'], $body['address'] ?? null, $body['phone'] ?? null, !empty($body['is_active']) ? 1 : 0]);
        echo json_encode(['message' => 'Branch created']);
        exit;
    }

    if ($method === 'PUT') {
        $body = json_decode(file_get_contents('php://input'), true);
        if (empty($body['branch_id'])) {
            http_response_code(400);
            echo json_encode(['statusMessage' => 'ID required']);
            exit;
        }

        $stmt = $conn->prepare("UPDATE branches SET branch_code=?, branch_name=?, address=?, phone=?, is_active=? WHERE branch_id=?");
        $stmt->execute([$body['branch_code'], $body['branch_name'], $body['address'] ?? null, $body['phone'] ?? null, !empty($body['is_active']) ? 1 : 0, $body['branch_id']]);
        echo json_encode(['message' => 'Branch updated']);
        exit;
    }

    if ($method === 'DELETE') {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            http_response_code(400);
            echo json_encode(['statusMessage' => 'ID required']);
            exit;
        }

        $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM users WHERE branch_id = ?");
        $stmt->execute([$id]);
        $usage = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($usage['cnt'] > 0) {
            http_response_code(400);
            echo json_encode(['statusMessage' => 'Cannot delete: Branch is assigned to users.']);
            exit;
        }

        $stmt = $conn->prepare("DELETE FROM branches WHERE branch_id = ?");
        $stmt->execute([$id]);
        echo json_encode(['message' => 'Branch deleted']);
        exit;
    }
} catch (PDOException $e) {
    if ($e->errorInfo[1] == 1062) {
        http_response_code(400);
        echo json_encode(['statusMessage' => 'Branch Code already exists']);
    } else {
        http_response_code(500);
        echo json_encode(['statusMessage' => $e->getMessage()]);
    }
}
