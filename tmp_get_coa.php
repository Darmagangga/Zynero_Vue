<?php
require 'api-php/config.php';
$stmt = $conn->query("SELECT coa_id, coa_code, coa_name, account_class, account_subclass FROM coa_accounts WHERE is_postable = 1 ORDER BY coa_code ASC");
$accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($accounts, JSON_PRETTY_PRINT);
