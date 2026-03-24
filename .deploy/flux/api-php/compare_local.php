<?php
require_once 'c:\laragon\www\Zynero_Vue\api-php\config.php';

$tablesStmt = $conn->query("SHOW TABLES");
$tables = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);

echo "Table List and Counts (Localhost):\n";
foreach ($tables as $table) {
    $countStmt = $conn->query("SELECT COUNT(*) FROM `$table` shadow");
    $rowCount = $countStmt->fetchColumn();
    echo "- $table: $rowCount\n";
}
