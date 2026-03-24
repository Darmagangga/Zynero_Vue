<?php
require_once 'config.php';
header("Content-Type: text/plain");

function check_and_add_column($conn, $table, $column, $definition)
{
    $stmt = $conn->query("DESCRIBE $table");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array($column, $columns)) {
        echo "Adding $column to $table...\n";
        $conn->exec("ALTER TABLE $table ADD COLUMN $column $definition");
        return true;
    }
    echo "$column already exists in $table.\n";
    return false;
}

try {
    // 1. pos_orders: add payment_method_id (INT) and coa_id (INT)
    // The screenshot showed 'payment_method'. Let's see if we should rename or keep both.
    // Usually we want ID for linking and COA for journal.
    check_and_add_column($conn, 'pos_orders', 'payment_method_id', 'INT DEFAULT NULL AFTER invoice_no');
    check_and_add_column($conn, 'pos_orders', 'coa_id', 'INT DEFAULT NULL AFTER payment_method_id');

    // 2. pos_order_items: add coa_id (INT)
    check_and_add_column($conn, 'pos_order_items', 'coa_id', 'INT DEFAULT NULL AFTER product_id');

    echo "\nSchema updated successfully.\n";

    echo "\n--- pos_orders ---\n";
    $stmt = $conn->query("DESCRIBE pos_orders");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

    echo "\n--- pos_order_items ---\n";
    $stmt = $conn->query("DESCRIBE pos_order_items");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
