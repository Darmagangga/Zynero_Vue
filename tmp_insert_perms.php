<?php
require 'api-php/config.php';
try {
    $conn->exec("INSERT IGNORE INTO permissions (perm_key, label, perm_group) VALUES 
    ('report_neraca', 'View Balance Sheet', 'Finance'), 
    ('report_laba_rugi', 'View Profit & Loss', 'Finance'), 
    ('report_arus_kas', 'View Cash Flow', 'Finance')");
    echo "Permissions inserted\n";
} catch (Exception $e) {
    echo $e->getMessage() . "\n";
}
