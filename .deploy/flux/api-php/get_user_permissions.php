<?php
require_once 'config.php';
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

if (!isset($_GET['user_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'User ID required']);
    exit;
}

$userId = $_GET['user_id'];

// ── SUPERUSER: user_id = 0 → return semua permission ──
if ($userId == 0) {
    $allPerms = $conn->query("SELECT perm_key FROM permissions")->fetchAll(PDO::FETCH_COLUMN);
    echo json_encode($allPerms);
    exit;
}

try {
    // 1. Get User Info (Role ID & Role Name)
    $stmt = $conn->prepare("SELECT role_id, role FROM users WHERE user_id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode([]); // No user found
        exit;
    }

    // 2. Resolve Role ID
    $roleId = $user['role_id'];

    // Fallback: If role_id is NULL, try to find ID by role name string
    if (!$roleId && !empty($user['role'])) {
        $stmtRole = $conn->prepare("SELECT id FROM roles WHERE name = ? OR name = ?");
        $stmtRole->execute([$user['role'], ucfirst($user['role'])]);
        $roleRow = $stmtRole->fetch(PDO::FETCH_ASSOC);
        if ($roleRow) {
            $roleId = $roleRow['id'];
        }
    }

    // 3. Fetch Permissions
    $permissions = [];
    if ($roleId) {
        $stmtPerms = $conn->prepare("SELECT perm_key FROM role_permissions WHERE role_id = ?");
        $stmtPerms->execute([$roleId]);
        $permissions = $stmtPerms->fetchAll(PDO::FETCH_COLUMN);
    }

    // 4. Return Permissions
    echo json_encode($permissions);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
