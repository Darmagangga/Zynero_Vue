<?php
require_once 'c:/laragon/www/Zynero_Vue/api-php/config.php';

$sql = "CREATE TABLE IF NOT EXISTS accounting_periods (
    period_id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT DEFAULT 1,
    period_name VARCHAR(50), 
    start_date DATE NOT NULL, 
    end_date DATE NOT NULL, 
    is_locked BOOLEAN DEFAULT 0, 
    locked_at DATETIME, 
    locked_by INT, 
    notes TEXT, 
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

try {
    $conn->exec($sql);
    echo "Table accounting_periods checked/created successfully.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
