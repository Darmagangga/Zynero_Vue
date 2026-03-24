<?php
require_once 'config.php';

try {
    // Columns to ensure exist on pos_products
    $columnsToAdd = [
        'revenue_account_id' => 'INT DEFAULT NULL',
        'persediaan_account_id' => 'INT DEFAULT NULL',
        'hpp_account_id' => 'INT DEFAULT NULL',
        'category_id' => 'INT DEFAULT NULL'
    ];

    foreach ($columnsToAdd as $colName => $colDef) {
        $stmt = $conn->query("SHOW COLUMNS FROM pos_products LIKE '$colName'");
        $exists = $stmt->fetch();

        if (!$exists) {
            $conn->exec("ALTER TABLE pos_products ADD COLUMN $colName $colDef");
            echo "Column '$colName' added to pos_products.<br>";
        } else {
            echo "Column '$colName' already exists.<br>";
        }
    }

    // Columns to ensure exist on category_product
    $catColumnsToAdd = [
        'retur_penjualan_coa_id' => 'INT DEFAULT NULL',
        'diskon_jual_coa_id' => 'INT DEFAULT NULL',
        'retur_pembelian_coa_id' => 'INT DEFAULT NULL',
        'diskon_beli_coa_id' => 'INT DEFAULT NULL',
        'konsinyasi_coa_id' => 'INT DEFAULT NULL'
    ];

    foreach ($catColumnsToAdd as $colName => $colDef) {
        $stmt = $conn->query("SHOW COLUMNS FROM category_product LIKE '$colName'");
        if (!$stmt->fetch()) {
            $conn->exec("ALTER TABLE category_product ADD COLUMN $colName $colDef");
            echo "Column '$colName' added to category_product.<br>";
        }
    }

    // Add permissions for Product Master if not exists
    $conn->exec("INSERT IGNORE INTO permissions (perm_key, label, perm_group) VALUES ('menu_products', 'Manage Products', 'Menu')");
    $conn->exec("INSERT IGNORE INTO role_permissions (role_id, perm_key) VALUES (1, 'menu_products')"); // Admin
    $conn->exec("INSERT IGNORE INTO role_permissions (role_id, perm_key) VALUES (2, 'menu_products')"); // Manager

    echo "Permissions updated.<br>";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
