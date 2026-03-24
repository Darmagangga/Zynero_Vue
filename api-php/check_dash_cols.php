<?php
require_once 'config.php';
header("Content-Type: text/plain");

function show_cols($conn, $table)
{
    echo "--- $table ---\n";
    try {
        $stmt = $conn->query("DESCRIBE $table");
        $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $c) {
            echo $c['Field'] . "\n";
        }
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
    echo "\n";
}

show_cols($conn, 'pos_orders');
show_cols($conn, 'pos_order_items');
show_cols($conn, 'journal_entries');
show_cols($conn, 'journal_entry_lines');
show_cols($conn, 'cash_transactions');
