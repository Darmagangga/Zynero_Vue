<?php
$db = new PDO('mysql:host=localhost;dbname=synero', 'root', '');
try {
    $db->exec("CREATE TABLE IF NOT EXISTS satuan (
        sid INT AUTO_INCREMENT PRIMARY KEY,
        skode VARCHAR(20) NOT NULL,
        snama VARCHAR(50) NOT NULL,
        snilai DOUBLE DEFAULT 1,
        sbarcode VARCHAR(50) DEFAULT NULL,
        keterangan TEXT,
        saktif INT DEFAULT 1
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    echo "Table satuan created successfully.";
} catch (PDOException $e) {
    echo $e->getMessage();
}
