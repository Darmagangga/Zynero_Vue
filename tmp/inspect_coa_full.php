<?php
require_once 'api-php/config.php';
$stmt = $conn->query("SELECT * FROM coa_accounts LIMIT 1");
print_r($stmt->fetch(PDO::FETCH_ASSOC));
