<?php
require 'api-php/config.php';
$stmt = $conn->query("SELECT coa_id, coa_code, coa_name, account_class, account_subclass FROM coa_accounts WHERE account_subclass IN ('INVENTORY', 'AP')");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
