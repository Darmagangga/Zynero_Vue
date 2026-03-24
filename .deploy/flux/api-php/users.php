<?php
// CORS Headers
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

// Helper to update associated branches
function updateAssociatedBranches($conn, $userId, $branches)
{
    if (!is_array($branches)) return;

    // Delete existing
    $stmt = $conn->prepare("DELETE FROM user_branch_access WHERE user_id = ?");
    $stmt->execute([$userId]);

    // Insert new
    if (!empty($branches)) {
        $sql = "INSERT INTO user_branch_access (user_id, branch_id) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        foreach ($branches as $branchId) {
            $stmt->execute([$userId, $branchId]);
        }
    }
}

if ($method === 'GET') {
    $id = isset($_GET['id']) ? $_GET['id'] : null;

    if ($id) {
        // Single User
        $stmt = $conn->prepare("SELECT user_id, username, full_name, role, is_active, branch_id, access_all_branches FROM users WHERE user_id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Fetch associated branches
            $stmtBranches = $conn->prepare("SELECT branch_id FROM user_branch_access WHERE user_id = ?");
            $stmtBranches->execute([$id]);
            $user['associated_branches'] = $stmtBranches->fetchAll(PDO::FETCH_COLUMN);
        }

        echo json_encode($user);
    } else {
        // List Users — sembunyikan superuser developer
        $sql = "SELECT u.user_id, u.username, u.full_name, u.role, u.is_active, u.last_login, u.created_at,
                       u.branch_id, u.access_all_branches, b.branch_name
                FROM users u
                LEFT JOIN branches b ON u.branch_id = b.branch_id
                WHERE u.username != 'devzynero'
                ORDER BY u.created_at DESC";
        $stmt = $conn->query($sql);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }
}

// POST: Create or Update User
elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = isset($_GET['action']) ? $_GET['action'] : 'create';

    if ($action === 'create') {
        // Blokir jika coba buat user dengan username superuser
        if (isset($input['username']) && $input['username'] === 'devzynero') {
            http_response_code(403);
            echo json_encode(['error' => 'Username tidak tersedia']);
            exit;
        }
        // Validation
        if (empty($input['username']) || empty($input['password']) || empty($input['full_name'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Username, Password, and Name are required']);
            exit;
        }

        $passwordHash = password_hash($input['password'], PASSWORD_DEFAULT);

        try {
            $conn->beginTransaction();

            $sql = "INSERT INTO users (username, password_hash, full_name, role, is_active, branch_id, access_all_branches) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $input['username'],
                $passwordHash,
                $input['full_name'],
                $input['role'] ?? 'staff',
                isset($input['is_active']) ? $input['is_active'] : 1,
                $input['branch_id'] ?? 1,
                isset($input['access_all_branches']) ? $input['access_all_branches'] : 0
            ]);

            $newUserId = $conn->lastInsertId();

            // Handle Associated Branches
            if (isset($input['associated_branches'])) {
                updateAssociatedBranches($conn, $newUserId, $input['associated_branches']);
            }

            $conn->commit();
            echo json_encode(['message' => 'User created successfully', 'id' => $newUserId]);
        } catch (PDOException $e) {
            $conn->rollBack();
            http_response_code(500);
            echo json_encode(['error' => 'Creation failed: ' . $e->getMessage()]);
        }
    } elseif ($action === 'update') {
        if (empty($input['user_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'User ID required']);
            exit;
        }
        // Proteksi: tidak bisa edit superuser
        $checkSu = $conn->prepare("SELECT username FROM users WHERE user_id = ?");
        $checkSu->execute([$input['user_id']]);
        $suCheck = $checkSu->fetchColumn();
        if ($suCheck === 'devzynero') {
            http_response_code(403);
            echo json_encode(['error' => 'User ini tidak dapat dimodifikasi']);
            exit;
        }

        $fields = [];
        $params = [];

        if (isset($input['full_name'])) {
            $fields[] = "full_name = ?";
            $params[] = $input['full_name'];
        }
        if (isset($input['role'])) {
            $fields[] = "role = ?";
            $params[] = $input['role'];
        }
        if (isset($input['is_active'])) {
            $fields[] = "is_active = ?";
            $params[] = $input['is_active'];
        }
        if (isset($input['branch_id'])) {
            $fields[] = "branch_id = ?";
            $params[] = $input['branch_id'];
        }
        if (isset($input['access_all_branches'])) {
            $fields[] = "access_all_branches = ?";
            $params[] = $input['access_all_branches'];
        }
        if (!empty($input['password'])) {
            $fields[] = "password_hash = ?";
            $params[] = password_hash($input['password'], PASSWORD_DEFAULT);
        }

        if (empty($fields)) {
            // Nothing to update in main table, but maybe associated branches
        } else {
            $fieldsQuery = implode(", ", $fields);
            $sql = "UPDATE users SET $fieldsQuery WHERE user_id = ?";
            $params[] = $input['user_id'];
        }

        try {
            $conn->beginTransaction();

            if (!empty($fields)) {
                $stmt = $conn->prepare($sql);
                $stmt->execute($params);
            }

            // Handle Associated Branches
            if (isset($input['associated_branches'])) {
                updateAssociatedBranches($conn, $input['user_id'], $input['associated_branches']);
            }

            $conn->commit();
            echo json_encode(['message' => 'User updated successfully']);
        } catch (PDOException $e) {
            $conn->rollBack();
            http_response_code(500);
            echo json_encode(['error' => 'Update failed: ' . $e->getMessage()]);
        }
    } elseif ($action === 'delete') {
        // Proteksi: tidak bisa hapus superuser
        $checkSu = $conn->prepare("SELECT username FROM users WHERE user_id = ?");
        $checkSu->execute([$input['user_id']]);
        $suUsername = $checkSu->fetchColumn();
        if ($suUsername === 'devzynero') {
            http_response_code(403);
            echo json_encode(['error' => 'User ini tidak dapat dihapus']);
            exit;
        }
        // ... delete logic remains same
        try {
            $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt->execute([$input['user_id']]);
            // Associated branches cascade usually, but distinct table:
            $conn->prepare("DELETE FROM user_branch_access WHERE user_id = ?")->execute([$input['user_id']]);
            echo json_encode(['message' => 'User deleted successfully']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Delete failed: ' . $e->getMessage()]);
        }
    }
}
