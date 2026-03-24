<?php
require_once 'config.php';
header('Content-Type: text/plain');

try {
    // 1. Find User 'kasir' or similar
    echo "Finding user 'kasir'...\n";
    $stmtUser = $conn->prepare("SELECT user_id, username, role, role_id FROM users WHERE username LIKE ? LIMIT 1");
    $stmtUser->execute(['%kasir%']);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo "User 'kasir' not found. Listing all usernames:\n";
        $all = $conn->query("SELECT username, role, role_id FROM users")->fetchAll(PDO::FETCH_ASSOC);
        print_r($all);
        exit;
    }

    echo "Found User: {$user['username']} (ID: {$user['user_id']}, Role String: {$user['role']}, Role ID: {$user['role_id']})\n";

    // 2. Find Role Record
    $roleName = $user['role'];
    $roleId = $user['role_id'];

    if (!$roleId) {
        echo "User has NO role_id. Attempting to match by name '{$roleName}'...\n";
        $stmtRole = $conn->prepare("SELECT id, name FROM roles WHERE name = ? OR name = ?");
        $stmtRole->execute([$roleName, ucfirst($roleName)]);
        $role = $stmtRole->fetch(PDO::FETCH_ASSOC);

        if ($role) {
            echo "MATCHED Role: {$role['name']} (ID: {$role['id']})\n";
            $roleId = $role['id'];
        } else {
            echo "FAILED to match role name '{$roleName}' in roles table.\n";
            $allRoles = $conn->query("SELECT * FROM roles")->fetchAll(PDO::FETCH_ASSOC);
            echo "Available Roles:\n";
            print_r($allRoles);
            exit;
        }
    } else {
        echo "User has role_id: {$roleId}. Checking role details...\n";
        $stmtRole = $conn->prepare("SELECT id, name FROM roles WHERE id = ?");
        $stmtRole->execute([$roleId]);
        $role = $stmtRole->fetch(PDO::FETCH_ASSOC);
        echo "Role Name: {$role['name']}\n";
    }

    // 3. Check Permissions for Role ID
    echo "Checking permissions for Role ID {$roleId}...\n";
    $stmtPerms = $conn->prepare("SELECT perm_key FROM role_permissions WHERE role_id = ?");
    $stmtPerms->execute([$roleId]);
    $perms = $stmtPerms->fetchAll(PDO::FETCH_COLUMN);

    if (empty($perms)) {
        echo "WARNING: No permissions found for Role ID {$roleId}!\n";
    } else {
        echo "Permissions found (" . count($perms) . "):\n";
        print_r($perms);
    }
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage();
}
