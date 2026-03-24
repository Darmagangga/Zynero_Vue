<?php
require_once 'config.php';

try {
    $db = new PDO("mysql:host=localhost;dbname=synero", "root", "");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Check if columns exist before adding them to avoid errors if script runs multiple times
    $columns = [
        'barcode' => 'VARCHAR(100) NULL AFTER code',
        'merk' => 'VARCHAR(100) NULL AFTER name',
        'berat' => 'DECIMAL(10,2) DEFAULT 0 AFTER price_sell',
        'stok_minimum' => 'INT DEFAULT 0 AFTER berat',
        'lokasi_rak' => 'VARCHAR(50) NULL AFTER stok_minimum',
        'is_taxable' => 'TINYINT DEFAULT 0 AFTER is_serial',
        'supplier_id' => 'INT NULL AFTER category',
        'image_url' => 'VARCHAR(255) NULL AFTER image_color'
    ];

    foreach ($columns as $columnName => $columnDef) {
        try {
            $db->exec("ALTER TABLE pos_products ADD COLUMN $columnName $columnDef");
            echo "Added $columnName\n";
        } catch (PDOException $e) {
            // 1060 Duplicate column name
            if ($e->errorInfo[1] != 1060) {
                echo "Error adding $columnName: " . $e->getMessage() . "\n";
            } else {
                echo "Column $columnName already exists.\n";
            }
        }
    }

    // Multi-Satuan Table
    $db->exec("CREATE TABLE IF NOT EXISTS pos_product_units (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        satuan_id INT NOT NULL,
        konversi DECIMAL(10,2) NOT NULL DEFAULT 1,
        barcode VARCHAR(100) NULL,
        FOREIGN KEY (product_id) REFERENCES pos_products(id) ON DELETE CASCADE
    )");
    echo "Table pos_product_units up to date.\n";

    // Multi-Harga Grosir Table
    $db->exec("CREATE TABLE IF NOT EXISTS pos_product_prices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        min_qty INT NOT NULL DEFAULT 1,
        price_sell DECIMAL(15,2) NOT NULL,
        FOREIGN KEY (product_id) REFERENCES pos_products(id) ON DELETE CASCADE
    )");
    echo "Table pos_product_prices up to date.\n";
} catch (Exception $e) {
    echo "Connection failed: " . $e->getMessage();
}
