<?php
require_once 'config.php';
$stmt = $conn->query("SELECT DISTINCT account_class FROM coa_accounts");
$rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo implode(", ", $rows);
