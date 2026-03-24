<?php
require_once 'config.php';
header('Content-Type: text/plain');

try {
    echo "Finding 'Staff' role...\n";
    $stmt = $conn->prepare("SELECT id, name FROM roles WHERE name LIKE ? OR name LIKE ?");
    $stmt->execute(['staff', 'Staff']);
    $role = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$role) {
        echo "Role 'Staff' not found. Creating it...\n";
        $conn->prepare("INSERT INTO roles (name, description) VALUES ('Staff', 'Standard user role')")->execute();
        $roleId = $conn->lastInsertId();
    } else {
        $roleId = $role['id'];
        echo "Found Role: " . $role['name'] . " (ID: $roleId)\n";
    }

    // Permissions to add
    $perms = ['menu_dashboard', 'menu_pos', 'menu_pos_history'];

    echo "Adding permissions: " . implode(", ", $perms) . "\n";

    $stmtInsert = $conn->prepare("INSERT IGNORE INTO role_permissions (role_id, perm_key) VALUES (?, ?)");

    foreach ($perms as $perm) {
        $stmtInsert->execute([$roleId, $perm]);
    }

    echo "SUCCESS: Permissions added to Staff role.\n";
    echo "Please re-login as Staff to see the changes.\n";
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
