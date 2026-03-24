<?php
require_once 'api-php/config.php';
$stmt = $conn->query("SELECT coa_code, coa_name, account_class FROM coa_accounts WHERE account_class In ('ASSET', 'LIABILITY', 'EQUITY', 'REVENUE', 'EXPENSE') ORDER BY coa_code ASC");
$accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($accounts, JSON_PRETTY_PRINT);
