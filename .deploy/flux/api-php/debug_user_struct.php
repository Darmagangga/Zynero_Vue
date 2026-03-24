<?php
require_once 'config.php';
header('Content-Type: text/plain');

try {
    echo "=== Table: users ===\n";
    $stmt = $conn->query("DESCRIBE users");
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $col) {
        echo $col['Field'] . " (" . $col['Type'] . ")\n";
    }

    echo "\n=== Table: roles ===\n";
    $stmt = $conn->query("DESCRIBE roles");
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $col) {
        echo $col['Field'] . " (" . $col['Type'] . ")\n";
    }

    echo "\n=== Data: users (sample) ===\n";
    $stmt = $conn->query("SELECT user_id, username, role, role_id FROM users LIMIT 5");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($rows);
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage();
}
