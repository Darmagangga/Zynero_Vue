<?php
require_once 'api-php/config.php';
$stmt = $conn->query("SELECT * FROM coa_accounts WHERE account_class In ('ASSET', 'LIABILITY', 'EQUITY') LIMIT 30");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $row) {
    echo "{$row['coa_code']} | {$row['coa_name']} | " . ($row['account_subclass'] ?? 'N/A') . " | " . ($row['account_group'] ?? 'N/A') . "\n";
}
