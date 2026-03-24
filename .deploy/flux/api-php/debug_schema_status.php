<?php
require 'config.php';

$tables = ['cash_transactions', 'journal_entries'];
$results = [];

foreach ($tables as $table) {
    try {
        $stmt = $conn->query("DESCRIBE $table");
        $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $col) {
            if ($col['Field'] === 'status') {
                $results[$table] = $col;
            }
        }
    } catch (Exception $e) {
        $results[$table] = "Error: " . $e->getMessage();
    }
}

echo json_encode($results);
