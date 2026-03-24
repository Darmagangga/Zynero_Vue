<?php
require_once 'config.php';
header("Content-Type: text/plain");

try {
    echo "Checking pos_orders table...\n";
    $stmt = $conn->query("DESCRIBE pos_orders");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('payment_method_id', $columns)) {
        echo "Adding payment_method_id column...\n";
        $conn->exec("ALTER TABLE pos_orders ADD COLUMN payment_method_id INT DEFAULT NULL AFTER invoice_no");
    }

    if (!in_array('customer_name', $columns)) {
        echo "Adding customer_name column...\n";
        $conn->exec("ALTER TABLE pos_orders ADD COLUMN customer_name VARCHAR(255) DEFAULT NULL AFTER payment_method_id");
    }

    echo "Table pos_orders updated successfully.\n";

    echo "\nCurrent Columns:\n";
    $stmt = $conn->query("DESCRIBE pos_orders");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
