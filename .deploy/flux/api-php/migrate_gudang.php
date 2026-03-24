<?php
require_once 'config.php';

try {
    $db = new PDO("mysql:host=localhost;dbname=synero", "root", "");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create pos_gudang table
    $sql = "CREATE TABLE IF NOT EXISTS pos_gudang (
        id INT AUTO_INCREMENT PRIMARY KEY,
        gkode VARCHAR(50) NOT NULL,
        gnama VARCHAR(100) NOT NULL,
        gdivisi VARCHAR(100) NULL,
        glokasi VARCHAR(100) NOT NULL,
        galamat TEXT NULL,
        galamat2 TEXT NULL,
        gkota VARCHAR(100) NULL,
        gkodepos VARCHAR(20) NULL,
        gtelp VARCHAR(50) NULL,
        gfax VARCHAR(50) NULL,
        gcatatan TEXT NULL,
        is_active TINYINT DEFAULT 1,
        stok_booking TINYINT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";

    $db->exec($sql);
    echo "Table pos_gudang created successfully.\n";
} catch (Exception $e) {
    echo "Connection failed: " . $e->getMessage();
}
