<?php
require_once 'config.php';
header("Content-Type: text/plain");
try {
    $tables = ['journal_entries', 'pos_orders', 'pos_order_items'];
    foreach ($tables as $t) {
        echo "--- $t ---\n";
        $stmt = $conn->query("DESCRIBE $t");
        $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $c) {
            echo "{$c['Field']} ({$c['Type']})\n";
        }
        echo "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
