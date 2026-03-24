<?php
require_once 'api-php/config.php';
$stmt = $conn->query("SELECT coa_code, coa_name, account_class FROM coa_accounts WHERE account_class In ('ASSET', 'LIABILITY', 'EQUITY') ORDER BY coa_code ASC");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    echo $row['coa_code'] . " | " . $row['coa_name'] . " | " . $row['account_class'] . "\n";
}
