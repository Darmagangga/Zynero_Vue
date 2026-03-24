<?php
require 'config.php';
$fp = fopen('schema_final.txt', 'w');
foreach (['roles', 'role_permissions', 'users'] as $t) {
    fwrite($fp, "Table: $t\n");
    $stmt = $conn->query("DESCRIBE $t");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fwrite($fp, implode(' | ', $row) . "\n");
    }
    fwrite($fp, "\n");
}
fclose($fp);
echo "Done";
