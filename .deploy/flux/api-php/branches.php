<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

require_once 'config.php';

// Auto-create table if not exists
$conn->exec("CREATE TABLE IF NOT EXISTS branches (
    branch_id   INT AUTO_INCREMENT PRIMARY KEY,
    branch_code VARCHAR(20) NOT NULL UNIQUE,
    branch_name VARCHAR(100) NOT NULL,
    address     TEXT,
    phone       VARCHAR(20),
    is_active   TINYINT(1) DEFAULT 1,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Seed default if empty
$cnt = $conn->query("SELECT COUNT(*) FROM branches")->fetchColumn();
if ($cnt == 0) {
    $conn->exec("INSERT INTO branches (branch_code, branch_name, is_active) VALUES ('HO', 'Head Office', 1)");
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $userId = $_GET['user_id'] ?? null;

    // If user_id passed → return only branches this user can access
    if ($userId) {
        // Check user's access_all_branches
        $uStmt = $conn->prepare("SELECT branch_id, access_all_branches FROM users WHERE id = ?");
        $uStmt->execute([$userId]);
        $user = $uStmt->fetch(PDO::FETCH_ASSOC);

        if ($user && !$user['access_all_branches']) {
            // Return only their branch
            $stmt = $conn->prepare("
                SELECT branch_id as id, branch_code as code, branch_name as name, address, phone, is_active
                FROM branches
                WHERE branch_id = ? AND is_active = 1
                ORDER BY branch_name
            ");
            $stmt->execute([$user['branch_id']]);
        } else {
            // Access all branches
            $stmt = $conn->prepare("
                SELECT branch_id as id, branch_code as code, branch_name as name, address, phone, is_active
                FROM branches
                WHERE is_active = 1
                ORDER BY branch_name
            ");
            $stmt->execute();
        }
    } else {
        // Return all active branches
        $stmt = $conn->prepare("
            SELECT branch_id as id, branch_code as code, branch_name as name, address, phone, is_active
            FROM branches
            WHERE is_active = 1
            ORDER BY branch_name
        ");
        $stmt->execute();
    }

    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $_GET['action'] ?? 'create';

    if ($action === 'create') {
        if (empty($input['branch_code']) || empty($input['branch_name'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Kode dan Nama Cabang wajib diisi']);
            exit;
        }
        try {
            $stmt = $conn->prepare("INSERT INTO branches (branch_code, branch_name, address, phone, is_active) VALUES (?,?,?,?,?)");
            $stmt->execute([
                strtoupper($input['branch_code']),
                $input['branch_name'],
                $input['address'] ?? null,
                $input['phone'] ?? null,
                $input['is_active'] ?? 1
            ]);
            echo json_encode(['message' => 'Cabang berhasil ditambahkan', 'id' => $conn->lastInsertId()]);
        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                http_response_code(409);
                echo json_encode(['error' => 'Kode Cabang sudah digunakan']);
            } else {
                http_response_code(500);
                echo json_encode(['error' => $e->getMessage()]);
            }
        }
    } elseif ($action === 'update') {
        $id = $input['id'] ?? null;
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID wajib']);
            exit;
        }
        $stmt = $conn->prepare("UPDATE branches SET branch_code=?, branch_name=?, address=?, phone=?, is_active=? WHERE branch_id=?");
        $stmt->execute([
            strtoupper($input['branch_code']),
            $input['branch_name'],
            $input['address'] ?? null,
            $input['phone'] ?? null,
            $input['is_active'] ?? 1,
            $id
        ]);
        echo json_encode(['message' => 'Cabang berhasil diupdate']);
    }
} elseif ($method === 'DELETE') {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID wajib']);
        exit;
    }
    $conn->prepare("UPDATE branches SET is_active = 0 WHERE branch_id = ?")->execute([$id]);
    echo json_encode(['message' => 'Cabang dinonaktifkan']);
}
