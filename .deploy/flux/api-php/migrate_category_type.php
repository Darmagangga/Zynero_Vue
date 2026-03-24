<?php
require_once 'config.php';
try {
    $stmt = $conn->query("SHOW COLUMNS FROM category_product LIKE 'category_type'");
    if (!$stmt->fetch()) {
        $conn->exec("ALTER TABLE category_product ADD COLUMN category_type ENUM('Revenue','Expense') DEFAULT 'Revenue'");
        echo "Column 'category_type' added to category_product.\n";
    } else {
        echo "Column 'category_type' already exists.\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
