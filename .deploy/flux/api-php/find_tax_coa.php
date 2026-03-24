<?php
require_once 'config.php';
header("Content-Type: text/plain");
try {
    $stmt = $conn->query("SELECT coa_id, coa_name, account_class FROM coa_accounts WHERE coa_name LIKE '%Tax%' OR coa_name LIKE '%PPN%' OR coa_name LIKE '%Pajak%' LIMIT 5");
    $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($accounts)) {
        echo "No tax accounts found. Searching for any Revenue/Income accounts...\n";
        $stmt = $conn->query("SELECT coa_id, coa_name, account_class FROM coa_accounts WHERE account_class = 'REVENUE' LIMIT 5");
        $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    print_r($accounts);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
