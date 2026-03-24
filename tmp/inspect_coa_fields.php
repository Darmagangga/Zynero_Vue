<?php
require_once 'api-php/config.php';
$stmt = $conn->query("DESC coa_accounts");
$fields = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo implode(", ", $fields);
