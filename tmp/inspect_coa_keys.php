<?php
require_once 'api-php/config.php';
$stmt = $conn->query("SELECT * FROM coa_accounts LIMIT 1");
$row = $stmt->fetch(PDO::FETCH_ASSOC);
echo json_encode(array_keys($row));
