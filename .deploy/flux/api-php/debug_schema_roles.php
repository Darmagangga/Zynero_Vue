<?php
require 'config.php';
foreach (['roles', 'role_permissions', 'users'] as $t) {
    echo "Table: $t\n";
    $stmt = $conn->query("DESCRIBE $t");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo implode(' | ', $row) . "\n";
    }
    echo "\n";
}
