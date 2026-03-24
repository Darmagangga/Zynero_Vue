<?php
require 'config.php';
$rows = $conn->query('SELECT coa_id, coa_code, coa_name FROM coa_accounts LIMIT 50')->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);
