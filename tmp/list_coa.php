<?php
require_once 'api-php/config.php';
$stmt = $conn->query("SELECT * FROM coa_accounts LIMIT 15");
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_PRETTY_PRINT);
