<?php
require 'config.php';
echo "COUNT: " . $conn->query('SELECT COUNT(*) FROM coa_accounts')->fetchColumn() . "\n";
print_r($conn->query('SELECT coa_id, coa_code, coa_name FROM coa_accounts')->fetchAll(PDO::FETCH_ASSOC));
