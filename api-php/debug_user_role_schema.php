<?php
require 'config.php';

try {
    $stmt = $conn->query("DESCRIBE users");
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $col) {
        if ($col['Field'] === 'role') {
            echo json_encode($col);
            exit;
        }
    }
    echo "Role column not found";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
