<?php
require_once 'config.php';

try {
    // Create pos_payment_methods table
    $sql = "CREATE TABLE IF NOT EXISTS pos_payment_methods (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        coa_id INT DEFAULT NULL,
        is_active TINYINT DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);
    echo "Table 'pos_payment_methods' created successfully.<br>";

    // Add payment_method_id to pos_orders if it doesn't exist
    $stmt = $conn->query("SHOW COLUMNS FROM pos_orders LIKE 'payment_method_id'");
    if (!$stmt->fetch()) {
        $conn->exec("ALTER TABLE pos_orders ADD COLUMN payment_method_id INT DEFAULT NULL AFTER invoice_number");
        echo "Column 'payment_method_id' added to pos_orders.<br>";
    }

    // Insert Default Payment Methods if empty
    $stmt = $conn->query("SELECT COUNT(*) FROM pos_payment_methods");
    if ($stmt->fetchColumn() == 0) {
        $conn->exec("INSERT INTO pos_payment_methods (name) VALUES ('Cash'), ('Debit Card'), ('Credit Card'), ('QRIS')");
        echo "Default payment methods seeded.<br>";
    }

    // Add permissions
    $conn->exec("INSERT IGNORE INTO permissions (perm_key, label, perm_group) VALUES ('menu_payment_methods', 'Manage Payment Methods', 'Menu')");
    $conn->exec("INSERT IGNORE INTO role_permissions (role_id, perm_key) VALUES (1, 'menu_payment_methods')"); // Admin
    $conn->exec("INSERT IGNORE INTO role_permissions (role_id, perm_key) VALUES (2, 'menu_payment_methods')"); // Manager

    echo "Database setup for Payment Methods completed successfully.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
