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

try {
    // GET: List Permissions OR List Roles
    if ($method === 'GET') {
        $type = isset($_GET['type']) ? $_GET['type'] : 'roles';

        if ($type === 'permissions') {
            // Get All Available Permissions
            $stmt = $conn->query("SELECT * FROM permissions ORDER BY perm_group, label");
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        } elseif ($type === 'roles') {
            // Get Roles with their Permissions
            $roles = $conn->query("SELECT * FROM roles ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

            // Fetch permissions for each role
            foreach ($roles as &$role) {
                $stmt = $conn->prepare("SELECT perm_key FROM role_permissions WHERE role_id = ?");
                $stmt->execute([$role['id']]);
                $role['permissions'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
            }
            echo json_encode($roles);
        }
    }

    // POST: Create / Update / Delete Role
    elseif ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $action = $_GET['action'] ?? 'create';

        if ($action === 'delete') {
            $id = $input['id'] ?? ($_GET['id'] ?? null);
            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'Role ID required']);
                exit;
            }
            if ($id == 1) {
                http_response_code(400);
                echo json_encode(['error' => 'Tidak diperbolehkan menghapus Role Utama (Admin)']);
                exit;
            }

            try {
                $conn->beginTransaction();
                $stmtUser = $conn->prepare("SELECT COUNT(*) FROM users WHERE role_id = ?");
                $stmtUser->execute([$id]);
                if ($stmtUser->fetchColumn() > 0) {
                    $conn->rollBack();
                    http_response_code(400);
                    echo json_encode(['error' => "Gagal menghapus: Masih ada pengguna yang menggunakan role ini."]);
                    exit;
                }
                $conn->prepare("DELETE FROM role_permissions WHERE role_id = ?")->execute([$id]);
                $conn->prepare("DELETE FROM roles WHERE id = ?")->execute([$id]);
                $conn->commit();
                echo json_encode(['message' => 'Role berhasil dihapus']);
            } catch (Exception $e) {
                if ($conn->inTransaction()) $conn->rollBack();
                throw $e;
            }
        } elseif ($action === 'create') {
            $conn->beginTransaction();
            $stmt = $conn->prepare("INSERT INTO roles (name, description) VALUES (?, ?)");
            $stmt->execute([$input['name'], $input['description'] ?? '']);
            $roleId = $conn->lastInsertId();

            if (!empty($input['permissions'])) {
                $stmtPerm = $conn->prepare("INSERT INTO role_permissions (role_id, perm_key) VALUES (?, ?)");
                foreach ($input['permissions'] as $perm) {
                    $stmtPerm->execute([$roleId, $perm]);
                }
            }
            $conn->commit();
            echo json_encode(['message' => 'Role created successfully']);
        } elseif ($action === 'update') {
            $conn->beginTransaction();
            $stmt = $conn->prepare("UPDATE roles SET name = ?, description = ? WHERE id = ?");
            $stmt->execute([$input['name'], $input['description'] ?? '', $input['id']]);

            $stmt = $conn->prepare("DELETE FROM role_permissions WHERE role_id = ?");
            $stmt->execute([$input['id']]);

            if (!empty($input['permissions'])) {
                $stmtPerm = $conn->prepare("INSERT INTO role_permissions (role_id, perm_key) VALUES (?, ?)");
                foreach ($input['permissions'] as $perm) {
                    $stmtPerm->execute([$input['id'], $perm]);
                }
            }
            $conn->commit();
            echo json_encode(['message' => 'Role updated successfully']);
        }
    }

    // DELETE Role (Standard REST)
    elseif ($method === 'DELETE') {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'Role ID required']);
            exit;
        }
        if ($id == 1) {
            http_response_code(400);
            echo json_encode(['error' => 'Tidak diperbolehkan menghapus Role Utama (Admin)']);
            exit;
        }
        // Reuse same logic for DELETE method if needed
        $stmtUser = $conn->prepare("SELECT COUNT(*) FROM users WHERE role_id = ?");
        $stmtUser->execute([$id]);
        if ($stmtUser->fetchColumn() > 0) {
            http_response_code(400);
            echo json_encode(['error' => "Gagal menghapus: Masih ada pengguna yang menggunakan role ini."]);
            exit;
        }
        $conn->beginTransaction();
        $conn->prepare("DELETE FROM role_permissions WHERE role_id = ?")->execute([$id]);
        $conn->prepare("DELETE FROM roles WHERE id = ?")->execute([$id]);
        $conn->commit();
        echo json_encode(['message' => 'Role berhasil dihapus']);
    }
} catch (Throwable $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
