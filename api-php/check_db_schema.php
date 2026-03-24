<?php
header("Content-Type: text/html; charset=UTF-8");
require_once 'config.php';

echo "<h1>Database Schema Checker</h1>";
echo "<p>Checking tables and columns in: <b>" . $db_name . "</b></p>";

try {
    // 1. Get all tables
    $tablesStmt = $conn->query("SHOW TABLES");
    $tables = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);

    echo "<table border='1' cellpadding='8' style='border-collapse: collapse; width: 100%; font-family: sans-serif;'>";
    echo "<tr style='background: #f4f4f4;'><th>Table Name</th><th>Count Row</th><th>Columns (Structure)</th></tr>";

    foreach ($tables as $table) {
        // Count rows
        $countStmt = $conn->query("SELECT COUNT(*) FROM `$table` shadow");
        $rowCount = $countStmt->fetchColumn();

        // Get columns
        $colsStmt = $conn->query("DESCRIBE `$table` ");
        $columns = $colsStmt->fetchAll(PDO::FETCH_ASSOC);

        $colList = array_map(function ($c) {
            return "<b>" . $c['Field'] . "</b> (" . $c['Type'] . ")";
        }, $columns);

        echo "<tr>";
        echo "<td><b>$table</b></td>";
        echo "<td align='center'>$rowCount</td>";
        echo "<td>" . implode(", ", $colList) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} catch (Exception $e) {
    echo "<h3 style='color:red'>❌ Error: " . $e->getMessage() . "</h3>";
}

echo "<hr><p>Compare this output with your localhost version to find missing tables or columns.</p>";
