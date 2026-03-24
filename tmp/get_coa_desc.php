<?php
require_once 'api-php/config.php';
$stmt = $conn->query("DESC coa_accounts");
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_PRETTY_PRINT);
