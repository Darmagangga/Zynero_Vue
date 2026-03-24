<?php
require_once __DIR__ . '/config.php';

try {
    $conn->exec("ALTER TABLE pos_products ADD COLUMN commission_coa_id INT(11) NULL DEFAULT NULL");
} catch (Exception $e) {
    echo $e->getMessage() . "\n";
}

try {
    $conn->exec("ALTER TABLE pos_products ADD COLUMN commission_type VARCHAR(20) DEFAULT 'percentage'");
} catch (Exception $e) {
    echo $e->getMessage() . "\n";
}

try {
    $conn->exec("ALTER TABLE pos_products ADD COLUMN commission_amount DECIMAL(15,2) DEFAULT 0");
} catch (Exception $e) {
    echo $e->getMessage() . "\n";
}

echo "Done.";
