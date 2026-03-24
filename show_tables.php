<?php
require 'api-php/config.php';
$stmt = $conn->query("SHOW TABLES");
$tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
file_put_contents('tables.json', json_encode($tables, JSON_PRETTY_PRINT));
echo "Done saving to JSON.\n";
